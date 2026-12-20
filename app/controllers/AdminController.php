<?php

class AdminController
{
    private static function guard(): void
    {
        if (auth()['role'] !== 'admin') {
            notFound();
            exit();
        }
    }

    public static function index(): void
    {
        self::guard();
        $count = fn($sql) => q($sql)->fetchColumn();
        $q = trim((string) ($_GET['q'] ?? ''));
        $st = (string) ($_GET['st'] ?? '');
        $validDate = static function (string $value): string {
            if ($value === '') {
                return '';
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            return $date && $date->format('Y-m-d') === $value ? $value : '';
        };
        $from = $validDate((string) ($_GET['from'] ?? ''));
        $to = $validDate((string) ($_GET['to'] ?? ''));
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        $where = [];
        $args = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $or = 'u.name LIKE ? OR u.phone LIKE ? OR u.email LIKE ? OR b.guest LIKE ? OR b.comment LIKE ? OR b.cancel_reason LIKE ?';
            array_push($args, $like, $like, $like, $like, $like, $like);
            if (ctype_digit($q) && strlen($q) <= 3) {
                $or .=
                    ' OR EXISTS (SELECT 1 FROM booking_seats x JOIN seats y ON y.id=x.seat_id WHERE x.booking_id=b.id AND y.number=?)';
                $args[] = (int) $q;
            }
            $where[] = "($or)";
        }
        $states = [
            'upcoming' => "b.status='active' AND b.ends_at>NOW()",
            'past' => "b.status='active' AND b.ends_at<=NOW()",
            'cancelled' => "b.status='cancelled'",
            'no_show' => "b.status='no_show'",
        ];
        if (isset($states[$st])) {
            $where[] = $states[$st];
        } else {
            $st = '';
        }
        if ($from !== '') {
            $where[] = 'b.starts_at >= ?';
            $args[] = $from . ' 00:00:00';
        }
        if ($to !== '') {
            $where[] = 'b.starts_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $args[] = $to;
        }
        $history = q(
            "SELECT b.*, u.name, u.phone, u.email, GROUP_CONCAT(s.number ORDER BY s.number SEPARATOR ', ') nums FROM bookings b JOIN users u ON u.id=b.user_id JOIN booking_seats bs ON bs.booking_id=b.id JOIN seats s ON s.id=bs.seat_id" .
                ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
                ' GROUP BY b.id ORDER BY b.starts_at DESC LIMIT 100',
            $args,
        )->fetchAll();
        $revenueTotal = (int) $count(
            "SELECT (SELECT COALESCE(SUM(total),0) FROM bookings WHERE paid=1 AND status IN ('active','completed')) + (SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN registrations r ON r.id=p.registration_id JOIN tournaments t ON t.id=r.tournament_id WHERE p.type='tournament' AND p.status='paid' AND r.status='confirmed' AND t.status<>'cancelled')",
        );
        $revenueRows = q("SELECT day_key, SUM(amount) AS amount FROM (
            SELECT DATE(b.created_at) AS day_key, b.total AS amount FROM bookings b WHERE b.paid=1 AND b.status IN ('active','completed') AND b.created_at >= CURDATE() - INTERVAL 6 DAY
            UNION ALL
            SELECT DATE(p.created_at) AS day_key, p.amount FROM payments p JOIN registrations r ON r.id=p.registration_id JOIN tournaments t ON t.id=r.tournament_id WHERE p.type='tournament' AND p.status='paid' AND r.status='confirmed' AND t.status<>'cancelled' AND p.created_at >= CURDATE() - INTERVAL 6 DAY
        ) revenue_rows GROUP BY day_key ORDER BY day_key")->fetchAll();
        $revenueMap = [];
        foreach ($revenueRows as $row) {
            $revenueMap[$row['day_key']] = (float) $row['amount'];
        }
        $revenueDays = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $day = date('Y-m-d', strtotime("-$offset days"));
            $revenueDays[] = [
                'date' => $day,
                'label' => date('d.m', strtotime($day)),
                'amount' => $revenueMap[$day] ?? 0,
            ];
        }
        $tournamentStatus = (string) ($_GET['ts'] ?? '');
        if (!in_array($tournamentStatus, ['open', 'closed', 'cancelled'], true)) {
            $tournamentStatus = '';
        }
        $tournamentGame = (string) ($_GET['tg'] ?? '');
        if (!in_array($tournamentGame, array_keys(TOURNAMENT_GAMES), true)) {
            $tournamentGame = '';
        }
        $tournamentWhere = [];
        $tournamentArgs = [];
        if ($tournamentStatus !== '') {
            $tournamentWhere[] = 't.status=?';
            $tournamentArgs[] = $tournamentStatus;
        }
        if ($tournamentGame !== '') {
            $tournamentWhere[] = 't.game=?';
            $tournamentArgs[] = $tournamentGame;
        }
        $tournamentSql =
            "SELECT t.*, (SELECT COUNT(*) FROM tournament_teams tt WHERE tt.tournament_id=t.id AND tt.status='active') AS team_count FROM tournaments t";
        if ($tournamentWhere) {
            $tournamentSql .= ' WHERE ' . implode(' AND ', $tournamentWhere);
        }
        $tournamentSql .= ' ORDER BY t.starts_at DESC LIMIT 100';
        view('admin', [
            'title' => 'Админка',
            'history' => $history,
            'q' => $q,
            'st' => $st,
            'from' => $from,
            'to' => $to,
            'tournamentStatus' => $tournamentStatus,
            'tournamentGame' => $tournamentGame,
            'revenueDays' => $revenueDays,
            'stats' => [
                'Активные брони' => $count("SELECT COUNT(*) FROM bookings WHERE status='active' AND ends_at>NOW()"),
                'Брони сегодня' => $count('SELECT COUNT(*) FROM bookings WHERE DATE(starts_at)=CURDATE()'),
                'Пользователи' => $count('SELECT COUNT(*) FROM users'),
                'Команды' => $count("SELECT COUNT(*) FROM tournament_teams WHERE status='active'"),
                'Турниры' => $count("SELECT COUNT(*) FROM tournaments WHERE status<>'cancelled'"),
                'Оплачено, ₽' => $revenueTotal,
            ],
            'bookings' => q(
                "SELECT b.*, u.name, u.phone, GROUP_CONCAT(s.number ORDER BY s.number SEPARATOR ', ') nums FROM bookings b JOIN users u ON u.id=b.user_id JOIN booking_seats bs ON bs.booking_id=b.id JOIN seats s ON s.id=bs.seat_id WHERE b.status='active' AND b.ends_at>NOW() GROUP BY b.id ORDER BY b.starts_at",
            )->fetchAll(),
            'zones' => q('SELECT * FROM zones ORDER BY id')->fetchAll(),
            'seats' => q(
                'SELECT s.*, z.color FROM seats s JOIN zones z ON z.id=s.zone_id ORDER BY s.number',
            )->fetchAll(),
            'tournaments' => q($tournamentSql, $tournamentArgs)->fetchAll(),
            'users' => q('SELECT id,name,email,role,is_blocked,created_at FROM users ORDER BY id')->fetchAll(),
        ]);
    }

    public static function editTournament(int $id): void
    {
        self::guard();
        $t = q('SELECT * FROM tournaments WHERE id=?', [$id])->fetch();
        if (!$t) {
            notFound();
            return;
        }
        $teams = q("SELECT * FROM tournament_teams WHERE tournament_id=? AND status='active' ORDER BY id", [
            $id,
        ])->fetchAll();
        $matches = q(
            "SELECT m.*, a.name AS team1_name, b.name AS team2_name, w.name AS winner_name FROM tournament_matches m LEFT JOIN tournament_teams a ON a.id=m.team1_id LEFT JOIN tournament_teams b ON b.id=m.team2_id LEFT JOIN tournament_teams w ON w.id=m.winner_team_id WHERE m.tournament_id=? ORDER BY FIELD(m.bracket_side, 'single', 'winners', 'losers', 'grand_final'),m.round_no,m.match_no",
            [$id],
        )->fetchAll();
        $matchGroups = [];
        foreach ($matches as $match) {
            $key = $match['bracket_side'] . ':' . $match['round_no'];
            $matchGroups[$key]['side'] = $match['bracket_side'];
            $matchGroups[$key]['label'] = $match['stage_label'];
            $matchGroups[$key]['matches'][] = $match;
        }
        view('admin_tournament', [
            'title' => 'Турнир: ' . $t['title'],
            't' => $t,
            'teams' => $teams,
            'matches' => $matches,
            'matchGroups' => $matchGroups,
        ]);
    }

    private static function tournamentFields(string $back): array
    {
        $date = strtotime($_POST['date'] ?? '');
        $title = trim((string) ($_POST['title'] ?? ''));
        $game = trim((string) ($_POST['game'] ?? ''));
        $allowedGames = array_keys(TOURNAMENT_GAMES);
        $fee = (float) ($_POST['fee'] ?? 0);
        $maxTeams = (int) ($_POST['max_teams'] ?? 0);
        $teamSize = (int) ($_POST['team_size'] ?? 5);
        $duration = (int) ($_POST['duration'] ?? 3);
        $result = trim((string) ($_POST['result_summary'] ?? ''));
        $stream = trim((string) ($_POST['stream_url'] ?? ''));
        $bracket = (string) ($_POST['bracket_type'] ?? 'single_elimination');
        $prizeType = (string) ($_POST['prize_type'] ?? 'none');
        $validStream =
            $stream === '' ||
            (filter_var($stream, FILTER_VALIDATE_URL) && str_starts_with(strtolower($stream), 'https://'));
        if (
            !$date ||
            $title === '' ||
            !in_array($game, $allowedGames, true) ||
            $maxTeams < 2 ||
            $maxTeams > 32 ||
            $teamSize < 2 ||
            $teamSize > 10 ||
            $fee < 0 ||
            !is_finite($fee) ||
            $fee > 100000 ||
            $duration < 1 ||
            $duration > 12 ||
            !in_array($bracket, ['single_elimination', 'double_elimination', 'round_robin'], true) ||
            preg_match('/^.{0,500}$/us', $result) !== 1 ||
            !$validStream ||
            strlen($stream) > 255 ||
            !in_array($prizeType, ['none', 'money', 'goods', 'mixed'], true)
        ) {
            flash('Проверьте поля турнира: команды, размер состава, формат, призы и ссылку на трансляцию.', $back);
        }
        $amounts = [];
        $items = [];
        $cashTotal = 0.0;
        $hasItems = false;
        $rawAmounts = is_array($_POST['prize_amounts'] ?? null) ? $_POST['prize_amounts'] : [];
        $rawItems = is_array($_POST['prize_items'] ?? null) ? $_POST['prize_items'] : [];
        foreach ([1 => 'first', 2 => 'second', 3 => 'third', 4 => 'fourth'] as $place => $key) {
            $amountValue = $rawAmounts[$place] ?? '0';
            $itemValue = $rawItems[$place] ?? '';
            if (!is_scalar($amountValue) || !is_scalar($itemValue)) {
                flash('Проверьте значения призов.', $back);
            }
            $rawAmount = trim((string) $amountValue);
            if ($rawAmount === '') {
                $rawAmount = '0';
            }
            if (!is_numeric($rawAmount)) {
                flash('Денежные призы должны быть указаны числами.', $back);
            }
            $amount = round((float) $rawAmount, 2);
            $item = trim((string) $itemValue);
            if (
                !is_finite($amount) ||
                $amount < 0 ||
                $amount > 1000000 ||
                $amount !== floor($amount) ||
                preg_match('/^.{0,180}$/us', $item) !== 1
            ) {
                flash('Укажите целые суммы от 0 до 1 000 000 ₽ и описания призов до 180 символов.', $back);
            }
            if ($prizeType === 'goods') {
                $amount = 0;
            }
            if ($prizeType === 'money') {
                $item = '';
            }
            if ($prizeType === 'none') {
                $amount = 0;
                $item = '';
            }
            $amounts[$key] = $amount;
            $items[$key] = $item !== '' ? $item : null;
            $cashTotal += $amount;
            $hasItems = $hasItems || $item !== '';
        }
        if (
            ($prizeType === 'money' && $cashTotal <= 0) ||
            ($prizeType === 'goods' && !$hasItems) ||
            ($prizeType === 'mixed' && ($cashTotal <= 0 || !$hasItems))
        ) {
            flash('Для выбранного типа призов заполните денежные суммы и/или описания наград для мест.', $back);
        }
        return [
            $title,
            $game,
            trim((string) ($_POST['description'] ?? '')),
            date('Y-m-d H:i:s', $date),
            $duration,
            $result !== '' ? $result : null,
            $stream !== '' ? $stream : null,
            $fee,
            $maxTeams,
            $teamSize,
            $bracket,
            $prizeType,
            $amounts['first'],
            $amounts['second'],
            $amounts['third'],
            $amounts['fourth'],
            $items['first'],
            $items['second'],
            $items['third'],
            $items['fourth'],
        ];
    }

    public static function action(): void
    {
        self::guard();
        $id = (int) ($_POST['id'] ?? 0);
        switch ($_POST['action'] ?? '') {
            case 'cancel':
                $reason = trim((string) ($_POST['cancel_reason'] ?? ''));
                $reason = mb_substr($reason, 0, 500);
                db()->beginTransaction();
                $updated = q("UPDATE bookings SET status='cancelled', paid=0, bonus_earned=0, cancel_reason=? WHERE id=? AND status='active'", [
                    $reason !== '' ? $reason : null,
                    $id,
                ]);
                if ($updated->rowCount() > 0) {
                    q("UPDATE payments SET status='cancelled' WHERE booking_id=? AND status='paid'", [$id]);
                }
                db()->commit();
                break;
            case 'noshow':
                q("UPDATE bookings SET status='no_show' WHERE id=? AND status='active' AND paid=0", [$id]);
                break;
            case 'seat':
                q("UPDATE seats SET status=IF(status='active','repair','active') WHERE id=?", [$id]);
                q(
                    "UPDATE bookings b JOIN booking_seats bs ON bs.booking_id=b.id JOIN seats s ON s.id=bs.seat_id SET b.status='cancelled', b.paid=0, b.bonus_earned=0 WHERE s.id=? AND s.status='repair' AND b.status='active' AND b.ends_at>NOW()",
                    [$id],
                );
                q(
                    "UPDATE payments p JOIN booking_seats bs ON bs.booking_id=p.booking_id SET p.status='cancelled' WHERE bs.seat_id=? AND p.type='booking' AND p.status='paid'",
                    [$id],
                );
                break;
            case 'paid':
                (new PaymentService())->payBooking($id);
                break;
            case 'move':
                q('UPDATE seats SET x=?, y=? WHERE id=?', [
                    max(10, min(830, (int) $_POST['x'])),
                    max(10, min(900, (int) $_POST['y'])),
                    $id,
                ]);
                http_response_code(204);
                exit();
            case 'add':
                [$num, $y] = q('SELECT COALESCE(MAX(number),0)+1, COALESCE(MAX(y),20)+70 FROM seats')->fetch(
                    PDO::FETCH_NUM,
                );
                q(
                    'INSERT INTO seats (zone_id,number,x,y,specs) SELECT zone_id,?,60,?,specs FROM seats WHERE zone_id=? LIMIT 1',
                    [$num, min(900, $y), $id],
                );
                break;
            case 'delete':
                if (q('SELECT 1 FROM booking_seats WHERE seat_id=?', [$id])->fetch()) {
                    flash('У места есть история броней. Отправьте его в ремонт.', '/admin');
                }
                q('DELETE FROM seats WHERE id=?', [$id]);
                break;
            case 'reset':
                $pw = bin2hex(random_bytes(5));
                q("UPDATE users SET password_hash=? WHERE id=? AND role<>'admin'", [
                    password_hash($pw, PASSWORD_DEFAULT),
                    $id,
                ]);
                q('DELETE l FROM login_attempts l JOIN users u ON u.email=l.email WHERE u.id=?', [$id]);
                flash("Временный пароль: $pw", '/admin', 'ok');
            case 'zone':
                $name = trim($_POST['name'] ?? '');
                $color = $_POST['color'] ?? '';
                if (!preg_match('/^.{1,50}$/us', $name) || !preg_match('/^#[0-9a-f]{6}$/i', $color)) {
                    flash('Проверьте название и цвет зоны.', '/admin');
                }
                if (($price = (float) ($_POST['price'] ?? 0)) <= 0) {
                    flash('Цена должна быть больше нуля.', '/admin');
                }
                q('UPDATE zones SET name=?, color=?, price_per_hour=? WHERE id=?', [
                    $name,
                    strtolower($color),
                    $price,
                    $id,
                ]);
                break;
            case 'tournament':
                $f = self::tournamentFields('/admin');
                q(
                    'INSERT INTO tournaments (title,game,description,starts_at,duration_hours,result_summary,stream_url,fee,max_players,max_teams,team_size,bracket_type,prize_type,prize_first_amount,prize_second_amount,prize_third_amount,prize_fourth_amount,prize_first_item,prize_second_item,prize_third_item,prize_fourth_item) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [
                        $f[0],
                        $f[1],
                        $f[2],
                        $f[3],
                        $f[4],
                        $f[5],
                        $f[6],
                        $f[7],
                        $f[8] * $f[9],
                        $f[8],
                        $f[9],
                        $f[10],
                        $f[11],
                        $f[12],
                        $f[13],
                        $f[14],
                        $f[15],
                        $f[16],
                        $f[17],
                        $f[18],
                        $f[19],
                    ],
                );
                break;
            case 'tournament_save':
                $back = "/admin/tournaments/$id";
                if (!q('SELECT 1 FROM tournaments WHERE id=?', [$id])->fetch()) {
                    flash('Турнир не найден.', '/admin');
                }
                $f = self::tournamentFields($back);
                $current = q('SELECT team_size,bracket_type FROM tournaments WHERE id=?', [$id])->fetch();
                $taken = (int) q("SELECT COUNT(*) FROM tournament_teams WHERE tournament_id=? AND status='active'", [
                    $id,
                ])->fetchColumn();
                $hasMatches = (bool) q('SELECT 1 FROM tournament_matches WHERE tournament_id=? LIMIT 1', [
                    $id,
                ])->fetch();
                if ($f[8] < $taken) {
                    flash("Уже зарегистрировано команд: $taken. Лимит нельзя сделать меньше.", $back);
                }
                if ($taken > 0 && $f[9] !== (int) $current['team_size']) {
                    flash('Размер команды нельзя менять после регистрации составов.', $back);
                }
                if ($hasMatches && $f[10] !== $current['bracket_type']) {
                    flash(
                        'Нельзя менять формат после создания сетки. Сначала сформируйте новую сетку через соответствующую кнопку.',
                        $back,
                    );
                }
                q(
                    'UPDATE tournaments SET title=?, game=?, description=?, starts_at=?, duration_hours=?, result_summary=?, stream_url=?, fee=?, max_players=?, max_teams=?, team_size=?, bracket_type=?, prize_type=?, prize_first_amount=?, prize_second_amount=?, prize_third_amount=?, prize_fourth_amount=?, prize_first_item=?, prize_second_item=?, prize_third_item=?, prize_fourth_item=? WHERE id=?',
                    [
                        $f[0],
                        $f[1],
                        $f[2],
                        $f[3],
                        $f[4],
                        $f[5],
                        $f[6],
                        $f[7],
                        $f[8] * $f[9],
                        $f[8],
                        $f[9],
                        $f[10],
                        $f[11],
                        $f[12],
                        $f[13],
                        $f[14],
                        $f[15],
                        $f[16],
                        $f[17],
                        $f[18],
                        $f[19],
                        $id,
                    ],
                );
                flash('Турнир сохранён.', '/admin/tournaments/' . $id, 'ok');
            case 'team_add':
                $t = q('SELECT team_size,max_teams FROM tournaments WHERE id=?', [$id])->fetch();
                if (!$t) {
                    flash('Турнир не найден.', '/admin');
                }
                $name = trim((string) ($_POST['team_name'] ?? ''));
                $captain = trim((string) ($_POST['captain_name'] ?? ''));
                $players = clean_team_players($_POST['player_names'] ?? null, (int) $t['team_size']);
                $count = (int) q("SELECT COUNT(*) FROM tournament_teams WHERE tournament_id=? AND status='active'", [
                    $id,
                ])->fetchColumn();
                if (
                    !valid_team_name($name) ||
                    !preg_match('/^[\p{L}\p{M}][\p{L}\p{M} .\'-]{1,59}$/uD', $captain) ||
                    $players === null ||
                    $count >= (int) $t['max_teams']
                ) {
                    flash(
                        'Проверьте название, имя капитана и игровые ники: требуется ровно ' .
                            (int) $t['team_size'] .
                            ' уникальных ников длиной 2–24 символа.',
                        "/admin/tournaments/$id",
                    );
                }
                if (q('SELECT 1 FROM tournament_teams WHERE tournament_id=? AND name=?', [$id, $name])->fetch()) {
                    flash('Команда с таким названием уже есть в этом турнире.', "/admin/tournaments/$id");
                }
                q('INSERT INTO tournament_teams (tournament_id,name,captain_name,roster) VALUES (?,?,?,?)', [
                    $id,
                    $name,
                    $captain,
                    implode("\n", $players),
                ]);
                q('DELETE FROM tournament_matches WHERE tournament_id=?', [$id]);
                q('UPDATE tournament_teams SET final_place=NULL WHERE tournament_id=?', [$id]);
                q(
                    "UPDATE tournaments SET status=IF(starts_at>NOW(),'open',status) WHERE id=? AND status<>'cancelled'",
                    [$id],
                );
                flash('Команда добавлена. При необходимости сформируйте сетку заново.', "/admin/tournaments/$id", 'ok');
            case 'team_remove':
                $teamId = (int) ($_POST['team_id'] ?? 0);
                q("UPDATE tournament_teams SET status='withdrawn' WHERE id=? AND tournament_id=?", [$teamId, $id]);
                q('DELETE FROM tournament_matches WHERE tournament_id=?', [$id]);
                q('UPDATE tournament_teams SET final_place=NULL WHERE tournament_id=?', [$id]);
                q(
                    "UPDATE tournaments SET status=IF(starts_at>NOW(),'open',status) WHERE id=? AND status<>'cancelled'",
                    [$id],
                );
                flash('Команда снята. Сетку нужно сформировать заново.', "/admin/tournaments/$id", 'ok');
            case 'bracket_generate':
                try {
                    db()->beginTransaction();
                    $total = TournamentBracketService::generate(db(), $id);
                    q("UPDATE tournaments SET status='closed' WHERE id=? AND status<>'cancelled'", [$id]);
                    db()->commit();
                    flash("Сетка сформирована. Создано матчей: $total.", "/admin/tournaments/$id", 'ok');
                } catch (Throwable $e) {
                    if (db()->inTransaction()) {
                        db()->rollBack();
                    }
                    flash(
                        $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось сформировать сетку.',
                        "/admin/tournaments/$id",
                    );
                }
            case 'match_result':
                $matchId = (int) ($_POST['match_id'] ?? 0);
                try {
                    db()->beginTransaction();
                    TournamentBracketService::saveResult(
                        db(),
                        $id,
                        $matchId,
                        (int) ($_POST['score1'] ?? -1),
                        (int) ($_POST['score2'] ?? -1),
                    );
                    $bracketType = q('SELECT bracket_type FROM tournaments WHERE id=?', [$id])->fetchColumn();
                    if ($bracketType === 'round_robin') {
                        $pending = (int) q(
                            "SELECT COUNT(*) FROM tournament_matches WHERE tournament_id=? AND status<>'completed'",
                            [$id],
                        )->fetchColumn();
                        if ($pending === 0) {
                            $table = TournamentBracketService::standings(db(), $id);
                            if ($table) {
                                q('UPDATE tournaments SET result_summary=? WHERE id=?', [
                                    '1 место — ' . $table[0]['name'] . '.',
                                    $id,
                                ]);
                            }
                        }
                    } else {
                        $resetPending = (int) q(
                            "SELECT COUNT(*) FROM tournament_matches WHERE tournament_id=? AND stage_label='Решающая серия' AND status<>'completed'",
                            [$id],
                        )->fetchColumn();
                        if ($resetPending > 0) {
                            q('UPDATE tournaments SET result_summary=NULL WHERE id=?', [$id]);
                        }
                        if ($resetPending === 0) {
                            $champion = q(
                                "SELECT tt.name FROM tournament_matches m JOIN tournament_teams tt ON tt.id=m.winner_team_id WHERE m.tournament_id=? AND m.status='completed' AND m.winner_team_id IS NOT NULL AND m.stage_label IN ('Финал','Гранд-финал','Решающая серия') ORDER BY m.id DESC LIMIT 1",
                                [$id],
                            )->fetchColumn();
                            if ($champion) {
                                q('UPDATE tournaments SET result_summary=? WHERE id=?', [
                                    'Победитель — ' . $champion . '.',
                                    $id,
                                ]);
                            }
                        }
                    }
                    db()->commit();
                    flash('Результат сохранён.', "/admin/tournaments/$id", 'ok');
                } catch (Throwable $e) {
                    if (db()->inTransaction()) {
                        db()->rollBack();
                    }
                    flash(
                        $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось сохранить результат.',
                        "/admin/tournaments/$id",
                    );
                }
            case 'placements_save':
                $teamIds = array_map(
                    'intval',
                    q("SELECT id FROM tournament_teams WHERE tournament_id=? AND status='active' ORDER BY id", [
                        $id,
                    ])->fetchAll(PDO::FETCH_COLUMN),
                );
                try {
                    $validPlacements = TournamentBracketService::validatePlacements(
                        $teamIds,
                        $_POST['placements'] ?? [],
                    );
                } catch (RuntimeException $e) {
                    flash($e->getMessage(), "/admin/tournaments/$id");
                }
                try {
                    db()->beginTransaction();
                    $lockedIds = array_map(
                        'intval',
                        q(
                            "SELECT id FROM tournament_teams WHERE tournament_id=? AND status='active' ORDER BY id FOR UPDATE",
                            [$id],
                        )->fetchAll(PDO::FETCH_COLUMN),
                    );
                    if ($lockedIds !== $teamIds) {
                        throw new RuntimeException(
                            'Состав команд изменился. Обновите страницу и повторите сохранение.',
                        );
                    }
                    q('UPDATE tournament_teams SET final_place=NULL WHERE tournament_id=?', [$id]);
                    foreach ($validPlacements as $teamId => $place) {
                        q(
                            "UPDATE tournament_teams SET final_place=? WHERE id=? AND tournament_id=? AND status='active'",
                            [$place, $teamId, $id],
                        );
                    }
                    db()->commit();
                    flash(
                        'Итоговые места сохранены. Для 3-го и 4-го места отдельный матч не требуется.',
                        "/admin/tournaments/$id",
                        'ok',
                    );
                } catch (Throwable $e) {
                    if (db()->inTransaction()) {
                        db()->rollBack();
                    }
                    flash(
                        $e instanceof RuntimeException
                            ? $e->getMessage()
                            : 'Не удалось сохранить итоговые места. Попробуйте ещё раз.',
                        "/admin/tournaments/$id",
                    );
                }
            case 'tournament_cancel':
                $paid = (int) q(
                    "SELECT COUNT(*) FROM registrations r JOIN tournaments t ON t.id=r.tournament_id WHERE r.tournament_id=? AND r.status='confirmed' AND t.fee>0",
                    [$id],
                )->fetchColumn();
                q("UPDATE tournaments SET status='cancelled' WHERE id=?", [$id]);
                q(
                    "UPDATE registrations SET status='cancelled', expires_at=NULL WHERE tournament_id=? AND status IN ('pending','confirmed')",
                    [$id],
                );
                q("UPDATE tournament_teams SET status='withdrawn' WHERE tournament_id=? AND status='active'", [$id]);
                flash(
                    $paid ? "Турнир отменён. Верните взнос участникам вручную: $paid." : 'Турнир отменён.',
                    '/admin',
                    'ok',
                );
            case 'tournament_delete':
                try {
                    db()->beginTransaction();
                    $exists = q('SELECT id FROM tournaments WHERE id=? FOR UPDATE', [$id])->fetchColumn();
                    if (!$exists) {
                        db()->rollBack();
                        flash('Турнир уже удалён или не существует.', '/admin#tournaments');
                    }
                    q(
                        'DELETE p FROM payments p INNER JOIN registrations r ON r.id=p.registration_id WHERE r.tournament_id=?',
                        [$id],
                    );
                    q('DELETE FROM registrations WHERE tournament_id=?', [$id]);
                    q('DELETE FROM tournaments WHERE id=?', [$id]);
                    db()->commit();
                    flash(
                        'Турнир, команды, заявки и связанные демонстрационные платежи удалены.',
                        '/admin#tournaments',
                        'ok',
                    );
                } catch (Throwable $e) {
                    if (db()->inTransaction()) {
                        db()->rollBack();
                    }
                    flash(
                        'Не удалось удалить турнир. Проверьте связанные данные и попробуйте ещё раз.',
                        '/admin#tournaments',
                    );
                }
            case 'close':
                $current = q('SELECT status FROM tournaments WHERE id=?', [$id])->fetchColumn();
                if (
                    $current === 'closed' &&
                    q('SELECT 1 FROM tournament_matches WHERE tournament_id=? LIMIT 1', [$id])->fetch()
                ) {
                    flash('Сетка уже сформирована. Регистрация остаётся закрытой.', '/admin');
                }
                q(
                    "UPDATE tournaments SET status=IF(status='open','closed','open') WHERE id=? AND status<>'cancelled'",
                    [$id],
                );
                break;
            case 'remove':
                q("UPDATE registrations SET status='cancelled' WHERE id=?", [$id]);
                break;
            case 'regpaid':
                if (!(new PaymentService())->confirmRegistration($id)) {
                    flash('Не удалось подтвердить: запись уже оплачена или мест не осталось.', '/admin');
                }
                break;
            case 'block':
                q("UPDATE users SET is_blocked=1-is_blocked WHERE id=? AND role<>'admin'", [$id]);
                q(
                    "UPDATE bookings b JOIN users u ON u.id=b.user_id SET b.status='cancelled', b.paid=0, b.bonus_earned=0 WHERE u.id=? AND u.is_blocked=1 AND b.status='active' AND b.ends_at>NOW()",
                    [$id],
                );
                q(
                    "UPDATE payments p JOIN bookings b ON b.id=p.booking_id SET p.status='cancelled' WHERE b.user_id=? AND b.status='cancelled' AND p.type='booking' AND p.status='paid'",
                    [$id],
                );
                break;
        }
        flash('Сохранено.', '/admin', 'ok');
    }
}
