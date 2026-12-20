<?php

class TournamentBracketService
{
    private static function nextPowerOfTwo(int $n): int
    {
        $size = 1;
        while ($size < $n) {
            $size *= 2;
        }
        return $size;
    }

    private static function seedOrder(int $size): array
    {
        $seeds = [1, 2];
        while (count($seeds) < $size) {
            $next = [];
            $total = count($seeds) * 2 + 1;
            foreach ($seeds as $seed) {
                $next[] = $seed;
                $next[] = $total - $seed;
            }
            $seeds = $next;
        }
        return $seeds;
    }

    private static function stageLabel(int $round, int $rounds): string
    {
        return match ($rounds - $round) {
            0 => 'Финал',
            1 => 'Полуфинал',
            2 => 'Четвертьфинал',
            default => 'Раунд ' . $round,
        };
    }

    private static function create(
        PDO $pdo,
        int $tournamentId,
        int $round,
        int $match,
        string $label,
        string $side,
        ?int $a = null,
        ?int $b = null,
        ?int $winner = null,
    ): int {
        $status = $winner !== null ? 'completed' : 'scheduled';
        $s = $pdo->prepare(
            'INSERT INTO tournament_matches (tournament_id,round_no,match_no,stage_label,bracket_side,team1_id,team2_id,winner_team_id,status) VALUES (?,?,?,?,?,?,?,?,?)',
        );
        $s->execute([$tournamentId, $round, $match, $label, $side, $a, $b, $winner, $status]);
        return (int) $pdo->lastInsertId();
    }

    private static function setTarget(PDO $pdo, int $matchId, string $kind, ?int $targetId, ?int $slot): void
    {
        if (!in_array($kind, ['winner', 'loser'], true)) {
            return;
        }
        $s = $pdo->prepare("UPDATE tournament_matches SET {$kind}_next_match_id=?, {$kind}_next_slot=? WHERE id=?");
        $s->execute([$targetId, $slot, $matchId]);
    }

    public static function generate(PDO $pdo, int $tournamentId): int
    {
        $t = $pdo->prepare('SELECT bracket_type FROM tournaments WHERE id=?');
        $t->execute([$tournamentId]);
        $type = $t->fetchColumn();
        if (!$type) {
            throw new RuntimeException('Турнир не найден.');
        }
        $s = $pdo->prepare("SELECT id FROM tournament_teams WHERE tournament_id=? AND status='active' ORDER BY id");
        $s->execute([$tournamentId]);
        $teams = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
        if (count($teams) < 2) {
            throw new RuntimeException('Для сетки нужны минимум две команды.');
        }
        $pdo->prepare('DELETE FROM tournament_matches WHERE tournament_id=?')->execute([$tournamentId]);
        $pdo->prepare('UPDATE tournament_teams SET final_place=NULL WHERE tournament_id=?')->execute([$tournamentId]);

        if ($type === 'round_robin') {
            return self::generateRoundRobin($pdo, $tournamentId, $teams);
        }
        if ($type === 'double_elimination') {
            return self::generateDouble($pdo, $tournamentId, $teams);
        }
        if ($type !== 'single_elimination') {
            throw new RuntimeException('Неизвестный формат сетки.');
        }
        return self::generateSingle($pdo, $tournamentId, $teams);
    }

    private static function generateSingle(PDO $pdo, int $tournamentId, array $teams): int
    {
        $size = self::nextPowerOfTwo(count($teams));
        $rounds = (int) log($size, 2);
        $slots = array_fill(0, $size, null);
        foreach (self::seedOrder($size) as $position => $seed) {
            $slots[$position] = $teams[$seed - 1] ?? null;
        }
        $grid = [];
        $inserted = 0;
        for ($round = 1; $round <= $rounds; $round++) {
            $nextSlots = [];
            $matchNo = 1;
            for ($i = 0; $i < count($slots); $i += 2) {
                $a = $slots[$i];
                $b = $slots[$i + 1];
                $winner = $a === null ? $b : ($b === null ? $a : null);
                $grid[$round][$matchNo] = self::create(
                    $pdo,
                    $tournamentId,
                    $round,
                    $matchNo,
                    self::stageLabel($round, $rounds),
                    'single',
                    $a,
                    $b,
                    $winner,
                );
                $nextSlots[] = $winner;
                $matchNo++;
                $inserted++;
            }
            $slots = $nextSlots;
        }
        for ($round = 1; $round < $rounds; $round++) {
            foreach ($grid[$round] as $matchNo => $matchId) {
                $nextMatchNo = (int) ceil($matchNo / 2);
                self::setTarget($pdo, $matchId, 'winner', $grid[$round + 1][$nextMatchNo], $matchNo % 2 ? 1 : 2);
            }
        }
        return $inserted;
    }

    private static function generateRoundRobin(PDO $pdo, int $tournamentId, array $teams): int
    {
        $entries = $teams;
        if (count($entries) % 2 !== 0) {
            $entries[] = null;
        }
        $n = count($entries);
        $inserted = 0;
        for ($round = 1; $round < $n; $round++) {
            $matchNo = 1;
            for ($i = 0; $i < $n / 2; $i++) {
                $a = $entries[$i];
                $b = $entries[$n - 1 - $i];
                if ($a !== null && $b !== null) {
                    self::create($pdo, $tournamentId, $round, $matchNo, 'Тур ' . $round, 'single', $a, $b);
                    $matchNo++;
                    $inserted++;
                }
            }
            $last = array_pop($entries);
            array_splice($entries, 1, 0, [$last]);
        }
        return $inserted;
    }

    private static function generateDouble(PDO $pdo, int $tournamentId, array $teams): int
    {
        $count = count($teams);
        $size = self::nextPowerOfTwo($count);
        if ($count !== $size || $count < 4 || $count > 32) {
            throw new RuntimeException('Для двойного выбывания нужно ровно 4, 8, 16 или 32 команды.');
        }
        $winnerRounds = (int) log($size, 2);
        $ids = ['w' => [], 'l' => [], 'g' => null];
        $slots = [];
        foreach (self::seedOrder($size) as $position => $seed) {
            $slots[$position] = $teams[$seed - 1];
        }

        for ($round = 1; $round <= $winnerRounds; $round++) {
            $next = [];
            $matchNo = 1;
            for ($i = 0; $i < count($slots); $i += 2) {
                $ids['w'][$round][$matchNo] = self::create(
                    $pdo,
                    $tournamentId,
                    $round,
                    $matchNo,
                    self::stageLabel($round, $winnerRounds),
                    'winners',
                    $slots[$i],
                    $slots[$i + 1],
                );
                $next[] = null;
                $matchNo++;
            }
            $slots = $next;
        }

        $lowerRounds = 2 * ($winnerRounds - 1);
        for ($round = 1; $round <= $lowerRounds; $round++) {
            $matches = (int) ($size / 2 ** (int) ceil($round / 2) / 2);
            for ($matchNo = 1; $matchNo <= $matches; $matchNo++) {
                $label = $round === $lowerRounds ? 'Финал нижней сетки' : 'Нижняя сетка · раунд ' . $round;
                $ids['l'][$round][$matchNo] = self::create(
                    $pdo,
                    $tournamentId,
                    $winnerRounds + $round,
                    $matchNo,
                    $label,
                    'losers',
                );
            }
        }
        $ids['g'] = self::create(
            $pdo,
            $tournamentId,
            $winnerRounds + $lowerRounds + 1,
            1,
            'Гранд-финал',
            'grand_final',
        );

        for ($round = 1; $round <= $winnerRounds; $round++) {
            foreach ($ids['w'][$round] as $matchNo => $matchId) {
                if ($round < $winnerRounds) {
                    $nextMatch = (int) ceil($matchNo / 2);
                    self::setTarget($pdo, $matchId, 'winner', $ids['w'][$round + 1][$nextMatch], $matchNo % 2 ? 1 : 2);
                } else {
                    self::setTarget($pdo, $matchId, 'winner', $ids['g'], 1);
                }
                if ($round === 1) {
                    $lowerMatch = (int) ceil($matchNo / 2);
                    self::setTarget($pdo, $matchId, 'loser', $ids['l'][1][$lowerMatch], $matchNo % 2 ? 1 : 2);
                } else {
                    $lowerRound = 2 * ($round - 1);
                    self::setTarget($pdo, $matchId, 'loser', $ids['l'][$lowerRound][$matchNo], 2);
                }
            }
        }
        for ($round = 1; $round <= $lowerRounds; $round++) {
            foreach ($ids['l'][$round] as $matchNo => $matchId) {
                if ($round === $lowerRounds) {
                    self::setTarget($pdo, $matchId, 'winner', $ids['g'], 2);
                } elseif ($round % 2 === 1) {
                    self::setTarget($pdo, $matchId, 'winner', $ids['l'][$round + 1][$matchNo], 1);
                } else {
                    $nextMatch = (int) ceil($matchNo / 2);
                    self::setTarget($pdo, $matchId, 'winner', $ids['l'][$round + 1][$nextMatch], $matchNo % 2 ? 1 : 2);
                }
            }
        }
        return array_sum(array_map('count', $ids['w'])) + array_sum(array_map('count', $ids['l'])) + 1;
    }

    public static function saveResult(PDO $pdo, int $tournamentId, int $matchId, int $score1, int $score2): void
    {
        if ($score1 < 0 || $score2 < 0 || $score1 === $score2) {
            throw new RuntimeException('Укажите разные неотрицательные счета команд.');
        }
        $s = $pdo->prepare('SELECT * FROM tournament_matches WHERE id=? AND tournament_id=?');
        $s->execute([$matchId, $tournamentId]);
        $match = $s->fetch(PDO::FETCH_ASSOC);
        if (!$match || !$match['team1_id'] || !$match['team2_id']) {
            throw new RuntimeException('В этом матче ещё не определены обе команды.');
        }
        $winner = $score1 > $score2 ? (int) $match['team1_id'] : (int) $match['team2_id'];
        $loser = $winner === (int) $match['team1_id'] ? (int) $match['team2_id'] : (int) $match['team1_id'];
        $oldWinner = $match['winner_team_id'] !== null ? (int) $match['winner_team_id'] : null;
        if ($match['status'] === 'completed' && $oldWinner !== $winner) {
            foreach (['winner_next_match_id', 'loser_next_match_id'] as $targetKey) {
                if (!empty($match[$targetKey])) {
                    $progress = $pdo->prepare('SELECT status FROM tournament_matches WHERE id=?');
                    $progress->execute([(int) $match[$targetKey]]);
                    if ($progress->fetchColumn() === 'completed') {
                        throw new RuntimeException(
                            'Следующий матч уже сыгран. Чтобы изменить победителя, сформируйте сетку заново и внесите результаты ещё раз.',
                        );
                    }
                }
            }
        }

        $typeQuery = $pdo->prepare('SELECT bracket_type FROM tournaments WHERE id=?');
        $typeQuery->execute([$tournamentId]);
        $isDoubleGrandFinal =
            $typeQuery->fetchColumn() === 'double_elimination' &&
            $match['bracket_side'] === 'grand_final' &&
            $match['stage_label'] === 'Гранд-финал';
        $reset = null;
        if ($isDoubleGrandFinal) {
            $resetQuery = $pdo->prepare(
                "SELECT id,status FROM tournament_matches WHERE tournament_id=? AND stage_label='Решающая серия' LIMIT 1",
            );
            $resetQuery->execute([$tournamentId]);
            $reset = $resetQuery->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($reset && $reset['status'] === 'completed' && $oldWinner !== $winner) {
                throw new RuntimeException('Решающая серия уже сыграна. Не меняйте результат первого финала.');
            }
        }

        $up = $pdo->prepare(
            "UPDATE tournament_matches SET score1=?, score2=?, winner_team_id=?, status='completed' WHERE id=?",
        );
        $up->execute([$score1, $score2, $winner, $matchId]);

        foreach ([['winner', $winner], ['loser', $loser]] as [$kind, $teamId]) {
            $targetId = $match[$kind . '_next_match_id'] ?? null;
            $slot = (int) ($match[$kind . '_next_slot'] ?? 0);
            if (!$targetId || !in_array($slot, [1, 2], true)) {
                continue;
            }
            $column = $slot === 1 ? 'team1_id' : 'team2_id';
            $pdo->prepare("UPDATE tournament_matches SET $column=? WHERE id=?")->execute([$teamId, (int) $targetId]);
        }

        if ($isDoubleGrandFinal) {
            if ($winner === (int) $match['team2_id']) {
                if (!$reset) {
                    $roundQuery = $pdo->prepare(
                        'SELECT COALESCE(MAX(round_no),0)+1 FROM tournament_matches WHERE tournament_id=?',
                    );
                    $roundQuery->execute([$tournamentId]);
                    $nextRound = (int) $roundQuery->fetchColumn();
                    self::create(
                        $pdo,
                        $tournamentId,
                        $nextRound,
                        1,
                        'Решающая серия',
                        'grand_final',
                        (int) $match['team1_id'],
                        (int) $match['team2_id'],
                    );
                } else {
                    $pdo->prepare('UPDATE tournament_matches SET team1_id=?, team2_id=? WHERE id=?')->execute([
                        (int) $match['team1_id'],
                        (int) $match['team2_id'],
                        (int) $reset['id'],
                    ]);
                }
            } elseif ($reset && $reset['status'] !== 'completed') {
                $pdo->prepare('DELETE FROM tournament_matches WHERE id=?')->execute([(int) $reset['id']]);
            }
        }
    }

    public static function validatePlacements(array $teamIds, mixed $submitted): array
    {
        if (!is_array($submitted)) {
            throw new RuntimeException('Некорректные данные итоговых мест.');
        }
        $teamIds = array_values(array_unique(array_map('intval', $teamIds)));
        if (!$teamIds) {
            throw new RuntimeException('Нет команд для сохранения итоговых мест.');
        }
        $allowedIds = array_fill_keys($teamIds, true);
        foreach ($submitted as $submittedId => $_value) {
            if (!ctype_digit((string) $submittedId) || !isset($allowedIds[(int) $submittedId])) {
                throw new RuntimeException('В форме есть неизвестная команда. Обновите страницу.');
            }
        }
        $seen = [];
        $result = [];
        foreach ($teamIds as $teamId) {
            $raw = $submitted[$teamId] ?? '';
            if (!is_scalar($raw)) {
                throw new RuntimeException('Некорректное значение итогового места.');
            }
            $value = trim((string) $raw);
            if ($value === '') {
                continue;
            }
            if (!ctype_digit($value) || (int) $value < 1 || (int) $value > count($teamIds)) {
                throw new RuntimeException('Выберите место от 1 до ' . count($teamIds) . '.');
            }
            $place = (int) $value;
            if (isset($seen[$place])) {
                throw new RuntimeException('Одно и то же место нельзя назначить двум командам.');
            }
            $seen[$place] = true;
            $result[$teamId] = $place;
        }
        return $result;
    }

    public static function standings(PDO $pdo, int $tournamentId): array
    {
        $teamQuery = $pdo->prepare("SELECT id,name FROM tournament_teams WHERE tournament_id=? AND status='active'");
        $teamQuery->execute([$tournamentId]);
        $table = [];
        foreach ($teamQuery->fetchAll(PDO::FETCH_ASSOC) as $team) {
            $table[(int) $team['id']] = [
                'id' => (int) $team['id'],
                'name' => $team['name'],
                'played' => 0,
                'wins' => 0,
                'losses' => 0,
                'points' => 0,
                'scored' => 0,
                'conceded' => 0,
            ];
        }
        $matchQuery = $pdo->prepare(
            "SELECT team1_id,team2_id,score1,score2,winner_team_id FROM tournament_matches WHERE tournament_id=? AND status='completed'",
        );
        $matchQuery->execute([$tournamentId]);
        foreach ($matchQuery->fetchAll(PDO::FETCH_ASSOC) as $match) {
            $a = (int) $match['team1_id'];
            $b = (int) $match['team2_id'];
            if (!isset($table[$a], $table[$b]) || $match['score1'] === null || $match['score2'] === null) {
                continue;
            }
            $s1 = (int) $match['score1'];
            $s2 = (int) $match['score2'];
            foreach ([[$a, $s1, $s2], [$b, $s2, $s1]] as [$id, $scored, $conceded]) {
                $table[$id]['played']++;
                $table[$id]['scored'] += $scored;
                $table[$id]['conceded'] += $conceded;
                if ((int) $match['winner_team_id'] === $id) {
                    $table[$id]['wins']++;
                    $table[$id]['points'] += 3;
                } else {
                    $table[$id]['losses']++;
                }
            }
        }
        $rows = array_values($table);
        usort($rows, static function (array $a, array $b): int {
            return [$b['points'], $b['wins'], $b['scored'] - $b['conceded'], $b['scored']] <=> [
                $a['points'],
                $a['wins'],
                $a['scored'] - $a['conceded'],
                $a['scored'],
            ];
        });
        return $rows;
    }
}
