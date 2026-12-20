<?php

function install_schema(PDO $pdo): void
{
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    foreach (preg_split('/;\s*(?:\R|$)/', $sql) as $stmt) {
        if (trim($stmt) !== '') {
            $pdo->exec($stmt);
        }
    }
}

function tournament_description(string $game, bool $paid): string
{
    $formats = [
        'Counter-Strike 2' => 'командный формат 5×5, матчи на картах до двух побед, плей-офф на выбывание.',
        'Dota 2' => 'командный формат 5×5, матчи до одной победы в группе и серия до двух побед в финале.',
        'Valorant' => 'командный формат 5×5, матчи на картах до двух побед, плей-офф на выбывание.',
        'Deadlock' => 'командный формат 6×6, матчи в кастомном лобби и сетка на выбывание.',
    ];
    $format =
        $formats[$game] ??
        'командный формат 5×5, состав команды фиксируется при регистрации, формат проведения указан в сетке турнира.';
    return "Формат: $format\n" .
        'Призы и награды указаны отдельно в блоке призового фонда турнира.' .
        "\n" .
        'Правила: капитан подаёт заявку от команды. Состав указывается при регистрации, замены согласуются с администратором. Спорные ситуации решает судья клуба.' .
        ($paid
            ? ' Взнос указан за команду; в демонстрационной версии его можно подтвердить на сайте.'
            : ' Участие бесплатное.');
}

function seed_database(PDO $pdo): void
{
    $pdo->beginTransaction();
    $zones = [
        ['Обычная', 180, '#4f8cff', 0, 14, 60, 90, 7, 50, 'RTX 4060, 16 ГБ, 165 Гц'],
        ['VIP', 280, '#f0b429', 0, 6, 60, 270, 3, 70, 'RTX 4070 Super, 32 ГБ, 240 Гц'],
        ['VIP-комната', 350, '#b16cff', 1, 6, 390, 270, 3, 70, 'RTX 4080 Super, 32 ГБ, 240 Гц'],
        ['Консоли', 400, '#35c48d', 0, 4, 640, 90, 1, 65, 'PlayStation 5, ТВ 55″'],
    ];
    $zq = $pdo->prepare('INSERT INTO zones (name, price_per_hour, color, book_whole) VALUES (?,?,?,?)');
    $sq = $pdo->prepare('INSERT INTO seats (zone_id, number, x, y, specs) VALUES (?,?,?,?,?)');
    $number = 1;
    foreach ($zones as [$name, $price, $color, $whole, $count, $x, $y, $cols, $dy, $specs]) {
        $zq->execute([$name, $price, $color, $whole]);
        $zoneId = $pdo->lastInsertId();
        for ($i = 0; $i < $count; $i++) {
            $sq->execute([
                $zoneId,
                $number++,
                $x + ($i % $cols) * 70 + ($i % $cols > 3 ? 30 : 0),
                $y + intdiv($i, $cols) * $dy,
                $specs,
            ]);
        }
    }

    $games = ['Counter-Strike 2', 'Dota 2', 'Valorant', 'Deadlock'];
    $tq = $pdo->prepare(
        'INSERT INTO tournaments (title, game, description, starts_at, fee, max_players, team_size, max_teams, bracket_type, prize_type, prize_first_amount, prize_second_amount, prize_third_amount, prize_first_item, prize_second_item, prize_third_item) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    );
    for ($i = 1; $i <= 15; $i++) {
        $game = $games[$i % count($games)];
        $date = (new DateTime("+$i days"))->setTime(18, 0)->format('Y-m-d H:i:s');
        $teamSize = $game === 'Deadlock' ? 6 : 5;
        $prizeType = $i % 2 === 0 ? 'money' : 'goods';
        $tq->execute([
            "Кубок клуба №$i",
            $game,
            tournament_description($game, $i % 2 === 0),
            $date,
            $i % 2 ? 0 : 300,
            8 * $teamSize,
            $teamSize,
            8,
            'single_elimination',
            $prizeType,
            $i % 2 === 0 ? 8000 : 0,
            $i % 2 === 0 ? 5000 : 0,
            $i % 2 === 0 ? 2000 : 0,
            $i % 2 === 0 ? null : '10 часов игры в клубе',
            $i % 2 === 0 ? null : '5 часов игры в клубе',
            $i % 2 === 0 ? null : '3 часа игры в клубе',
        ]);
    }
    $pdo->prepare(
        'INSERT INTO tournaments (title,game,description,starts_at,duration_hours,result_summary,fee,max_players,team_size,max_teams,bracket_type,status,prize_type,prize_first_item,prize_second_item,prize_third_item) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    )->execute([
        'Демо-турнир: вечерняя сетка',
        'Counter-Strike 2',
        'Демонстрационный командный турнир 5×5. Здесь можно следить за ходом матчей и результатами.',
        (new DateTime('-1 hour'))->format('Y-m-d H:i:s'),
        3,
        null,
        0,
        20,
        5,
        4,
        'single_elimination',
        'closed',
        'goods',
        '10 часов игры в клубе',
        '5 часов игры в клубе',
        '3 часа игры в клубе',
    ]);
    $pdo->prepare(
        'INSERT INTO tournaments (title,game,description,starts_at,duration_hours,result_summary,fee,max_players,team_size,max_teams,bracket_type,status,prize_type,prize_first_amount,prize_second_amount,prize_third_amount,prize_first_item,prize_second_item) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    )->execute([
        'Прошедший турнир: Deadlock Night',
        'Deadlock',
        'Демонстрационная запись завершённого командного турнира 6×6.',
        (new DateTime('-3 days'))->format('Y-m-d H:i:s'),
        3,
        '1 место — Alpha Squad; 2 место — Red District.',
        0,
        24,
        6,
        4,
        'single_elimination',
        'closed',
        'mixed',
        5000,
        3000,
        1000,
        'Игровая гарнитура',
        'Сертификаты клуба',
    ]);

    $admin = (require __DIR__ . '/../config/config.php')['admin'];
    $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?,?,?,?,'admin')")->execute([
        $admin['name'],
        strtolower($admin['email']),
        '+70000000000',
        password_hash($admin['password'], PASSWORD_DEFAULT),
    ]);
    $pdo->commit();
}

function ensure_schema(PDO $pdo): void
{
    $has = fn() => (bool) $pdo->query("SHOW TABLES LIKE 'zones'")->fetchColumn();
    if ($has()) {
        return;
    }
    $pdo->query("SELECT GET_LOCK('club_install', 20)");
    try {
        if (!$has()) {
            install_schema($pdo);
            seed_database($pdo);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('club_install')");
    }
}

function expire_unpaid(PDO $pdo): void
{
    $min = (int) ((require __DIR__ . '/../config/config.php')['booking_hold_minutes'] ?? 15);
    if ($min > 0) {
        $pdo->exec(
            "UPDATE bookings SET status='no_show' WHERE status='active' AND paid=0 AND GREATEST(starts_at, created_at) < NOW() - INTERVAL $min MINUTE",
        );
    }
}

function migrate(PDO $pdo): void
{
    $tariffUpdates = [['Обычная', 150, 180], ['VIP', 250, 280], ['VIP-комната', 300, 350], ['Консоли', 200, 400]];
    $tariffUpdate = $pdo->prepare('UPDATE zones SET price_per_hour=? WHERE name=? AND price_per_hour=?');
    foreach ($tariffUpdates as [$zoneName, $oldPrice, $newPrice]) {
        $tariffUpdate->execute([$newPrice, $zoneName, $oldPrice]);
    }
    if (
        !str_contains(
            (string) ($pdo->query("SHOW COLUMNS FROM bookings LIKE 'status'")->fetch()['Type'] ?? ''),
            'no_show',
        )
    ) {
        $pdo->exec(
            "ALTER TABLE bookings MODIFY status ENUM('active','cancelled','completed','no_show') NOT NULL DEFAULT 'active'",
        );
    }
    foreach (
        $pdo->query("SELECT id, game, fee FROM tournaments WHERE description LIKE 'Турнир по игре %.'")->fetchAll()
        as $t
    ) {
        $pdo->prepare('UPDATE tournaments SET description=? WHERE id=?')->execute([
            tournament_description($t['game'], $t['fee'] > 0),
            $t['id'],
        ]);
    }
    if (!$pdo->query("SHOW COLUMNS FROM bookings LIKE 'paid'")->fetch()) {
        $pdo->exec('ALTER TABLE bookings ADD paid TINYINT NOT NULL DEFAULT 0, ADD guest VARCHAR(255) NULL');
    }
    if (!$pdo->query("SHOW COLUMNS FROM bookings LIKE 'bonus_used'")->fetch()) {
        $pdo->exec(
            'ALTER TABLE bookings ADD bonus_used INT NOT NULL DEFAULT 0, ADD bonus_earned INT NOT NULL DEFAULT 0',
        );
    }
    if (!$pdo->query("SHOW COLUMNS FROM bookings LIKE 'comment'")->fetch()) {
        $pdo->exec('ALTER TABLE bookings ADD comment VARCHAR(255) NULL');
    }
    if (!$pdo->query("SHOW COLUMNS FROM bookings LIKE 'cancel_reason'")->fetch()) {
        $pdo->exec('ALTER TABLE bookings ADD cancel_reason VARCHAR(500) NULL');
    }
    if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'terms_accepted_at'")->fetch()) {
        $pdo->exec('ALTER TABLE users ADD terms_accepted_at DATETIME NULL');
    }
    if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'")->fetch()) {
        $pdo->exec('ALTER TABLE users ADD avatar VARCHAR(100) NULL AFTER terms_accepted_at');
    }
    if (!$pdo->query("SHOW COLUMNS FROM seats LIKE 'rot'")->fetch()) {
        $pdo->exec('ALTER TABLE seats ADD rot SMALLINT NOT NULL DEFAULT 0');
    }
    if (!$pdo->query("SHOW COLUMNS FROM tournaments LIKE 'duration_hours'")->fetch()) {
        $pdo->exec('ALTER TABLE tournaments ADD duration_hours TINYINT UNSIGNED NOT NULL DEFAULT 3');
    }
    if (!$pdo->query("SHOW COLUMNS FROM tournaments LIKE 'result_summary'")->fetch()) {
        $pdo->exec('ALTER TABLE tournaments ADD result_summary VARCHAR(500) NULL');
    }
    if (!$pdo->query("SHOW COLUMNS FROM tournaments LIKE 'stream_url'")->fetch()) {
        $pdo->exec('ALTER TABLE tournaments ADD stream_url VARCHAR(255) NULL');
    }
    $prizeColumns = [
        'prize_type' =>
            "ALTER TABLE tournaments ADD prize_type ENUM('none','money','goods','mixed') NOT NULL DEFAULT 'none'",
        'prize_first_amount' => 'ALTER TABLE tournaments ADD prize_first_amount DECIMAL(10,2) NOT NULL DEFAULT 0',
        'prize_second_amount' => 'ALTER TABLE tournaments ADD prize_second_amount DECIMAL(10,2) NOT NULL DEFAULT 0',
        'prize_third_amount' => 'ALTER TABLE tournaments ADD prize_third_amount DECIMAL(10,2) NOT NULL DEFAULT 0',
        'prize_fourth_amount' => 'ALTER TABLE tournaments ADD prize_fourth_amount DECIMAL(10,2) NOT NULL DEFAULT 0',
        'prize_first_item' => 'ALTER TABLE tournaments ADD prize_first_item VARCHAR(180) NULL',
        'prize_second_item' => 'ALTER TABLE tournaments ADD prize_second_item VARCHAR(180) NULL',
        'prize_third_item' => 'ALTER TABLE tournaments ADD prize_third_item VARCHAR(180) NULL',
        'prize_fourth_item' => 'ALTER TABLE tournaments ADD prize_fourth_item VARCHAR(180) NULL',
    ];
    foreach ($prizeColumns as $column => $alter) {
        if (!$pdo->query("SHOW COLUMNS FROM tournaments LIKE '$column'")->fetch()) {
            $pdo->exec($alter);
        }
    }
    $hadTeamSize = (bool) $pdo->query("SHOW COLUMNS FROM tournaments LIKE 'team_size'")->fetch();
    if (!$hadTeamSize) {
        $pdo->exec('ALTER TABLE tournaments ADD team_size TINYINT UNSIGNED NOT NULL DEFAULT 5');
        $pdo->exec("UPDATE tournaments SET team_size=6 WHERE game='Deadlock'");
    }
    $hadMaxTeams = (bool) $pdo->query("SHOW COLUMNS FROM tournaments LIKE 'max_teams'")->fetch();
    if (!$hadMaxTeams) {
        $pdo->exec('ALTER TABLE tournaments ADD max_teams SMALLINT UNSIGNED NOT NULL DEFAULT 8');
        $pdo->exec(
            'UPDATE tournaments SET max_teams=GREATEST(2,LEAST(32,CEIL(max_players/team_size))) WHERE max_players>0',
        );
    }
    if (!$pdo->query("SHOW COLUMNS FROM tournaments LIKE 'bracket_type'")->fetch()) {
        $pdo->exec(
            "ALTER TABLE tournaments ADD bracket_type ENUM('single_elimination','double_elimination','round_robin') NOT NULL DEFAULT 'single_elimination'",
        );
    }
    $bracketEnum = (string) ($pdo->query("SHOW COLUMNS FROM tournaments LIKE 'bracket_type'")->fetch()['Type'] ?? '');
    if (!str_contains($bracketEnum, 'double_elimination')) {
        $pdo->exec(
            "ALTER TABLE tournaments MODIFY bracket_type ENUM('single_elimination','double_elimination','round_robin') NOT NULL DEFAULT 'single_elimination'",
        );
    }
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS tournament_teams (id INT AUTO_INCREMENT PRIMARY KEY, tournament_id INT NOT NULL, name VARCHAR(100) NOT NULL, captain_user_id INT NULL, captain_name VARCHAR(80) NOT NULL, roster TEXT NOT NULL, status ENUM('active','withdrawn') NOT NULL DEFAULT 'active', final_place SMALLINT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY (tournament_id, name), UNIQUE KEY uniq_tournament_final_place (tournament_id, final_place), FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE, FOREIGN KEY (captain_user_id) REFERENCES users(id) ON DELETE SET NULL, INDEX (tournament_id, status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    );
    if (!$pdo->query("SHOW COLUMNS FROM tournament_teams LIKE 'final_place'")->fetch()) {
        $pdo->exec('ALTER TABLE tournament_teams ADD final_place SMALLINT UNSIGNED NULL AFTER status');
    }
    if (!$pdo->query("SHOW INDEX FROM tournament_teams WHERE Key_name='uniq_tournament_final_place'")->fetch()) {
        $pdo->exec(
            'ALTER TABLE tournament_teams ADD UNIQUE KEY uniq_tournament_final_place (tournament_id, final_place)',
        );
    }
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS tournament_matches (id INT AUTO_INCREMENT PRIMARY KEY, tournament_id INT NOT NULL, round_no SMALLINT UNSIGNED NOT NULL, match_no SMALLINT UNSIGNED NOT NULL, stage_label VARCHAR(40) NOT NULL, bracket_side ENUM('single','winners','losers','grand_final') NOT NULL DEFAULT 'single', winner_next_match_id INT NULL, winner_next_slot TINYINT UNSIGNED NULL, loser_next_match_id INT NULL, loser_next_slot TINYINT UNSIGNED NULL, team1_id INT NULL, team2_id INT NULL, score1 SMALLINT UNSIGNED NULL, score2 SMALLINT UNSIGNED NULL, winner_team_id INT NULL, status ENUM('scheduled','completed') NOT NULL DEFAULT 'scheduled', FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE, FOREIGN KEY (team1_id) REFERENCES tournament_teams(id) ON DELETE SET NULL, FOREIGN KEY (team2_id) REFERENCES tournament_teams(id) ON DELETE SET NULL, FOREIGN KEY (winner_team_id) REFERENCES tournament_teams(id) ON DELETE SET NULL, UNIQUE KEY (tournament_id, round_no, match_no), INDEX (tournament_id, round_no)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    );
    $pdo->exec(
        "INSERT IGNORE INTO registrations (user_id,tournament_id,status,expires_at) SELECT tt.captain_user_id,tt.tournament_id,IF(t.fee>0,'pending','confirmed'),IF(t.fee>0,DATE_ADD(NOW(),INTERVAL 15 MINUTE),NULL) FROM tournament_teams tt JOIN tournaments t ON t.id=tt.tournament_id WHERE tt.captain_user_id IS NOT NULL AND tt.status='active'",
    );
    foreach (
        [
            'bracket_side' =>
                "ALTER TABLE tournament_matches ADD bracket_side ENUM('single','winners','losers','grand_final') NOT NULL DEFAULT 'single'",
            'winner_next_match_id' => 'ALTER TABLE tournament_matches ADD winner_next_match_id INT NULL',
            'winner_next_slot' => 'ALTER TABLE tournament_matches ADD winner_next_slot TINYINT UNSIGNED NULL',
            'loser_next_match_id' => 'ALTER TABLE tournament_matches ADD loser_next_match_id INT NULL',
            'loser_next_slot' => 'ALTER TABLE tournament_matches ADD loser_next_slot TINYINT UNSIGNED NULL',
        ]
        as $column => $alter
    ) {
        if (!$pdo->query("SHOW COLUMNS FROM tournament_matches LIKE '$column'")->fetch()) {
            $pdo->exec($alter);
        }
    }
    $pdo->exec("UPDATE tournaments SET team_size=6 WHERE game='Deadlock'");
    $pdo->exec("UPDATE tournaments SET team_size=5 WHERE game<>'Deadlock'");
    $pdo->exec("UPDATE tournaments SET status='cancelled' WHERE game IN ('EA FC','Tekken 8') AND status<>'cancelled'");
    $pdo->exec(
        'UPDATE tournaments SET max_teams=GREATEST(2, LEAST(32, CEIL(max_players / team_size))) WHERE max_teams=8 AND max_players>0',
    );
    foreach (
        $pdo
            ->query(
                "SELECT id, game, fee, description FROM tournaments WHERE description LIKE '%личный зачёт%' OR description LIKE '%1×1%' OR description LIKE '%личный формат%' OR description LIKE 'Турнир по игре %.'",
            )
            ->fetchAll(PDO::FETCH_ASSOC)
        as $oldTournament
    ) {
        $pdo->prepare('UPDATE tournaments SET description=? WHERE id=?')->execute([
            tournament_description($oldTournament['game'], (float) $oldTournament['fee'] > 0),
            $oldTournament['id'],
        ]);
    }

    if (!$pdo->query("SHOW COLUMNS FROM payments LIKE 'booking_id'")->fetch()) {
        $pdo->exec('ALTER TABLE payments ADD booking_id INT NULL, ADD INDEX (booking_id)');
    }
    $paymentStatus = (string) ($pdo->query("SHOW COLUMNS FROM payments LIKE 'status'")->fetch()['Type'] ?? '');
    if (!str_contains($paymentStatus, 'cancelled')) {
        $pdo->exec(
            "ALTER TABLE payments MODIFY status ENUM('pending','paid','failed','cancelled') NOT NULL DEFAULT 'pending'",
        );
    }
    if (!$pdo->query("SHOW COLUMNS FROM payments LIKE 'method'")->fetch()) {
        $pdo->exec(
            "ALTER TABLE payments ADD method ENUM('cash','demo_card','demo_sbp') NOT NULL DEFAULT 'cash' AFTER status",
        );
    }
    if (
        !(int) $pdo
            ->query(
                "SELECT COUNT(*) FROM tournaments WHERE starts_at<=NOW() AND DATE_ADD(starts_at, INTERVAL duration_hours HOUR)>NOW() AND status<>'cancelled'",
            )
            ->fetchColumn()
    ) {
        $demoLive = $pdo
            ->query("SELECT id FROM tournaments WHERE title='Демо-турнир: вечерняя сетка' ORDER BY id LIMIT 1")
            ->fetchColumn();
        if ($demoLive) {
            $pdo->prepare(
                "UPDATE tournaments SET starts_at=DATE_SUB(NOW(), INTERVAL 1 HOUR), duration_hours=3, status='closed' WHERE id=?",
            )->execute([$demoLive]);
        } else {
            $pdo->exec(
                "INSERT INTO tournaments (title,game,description,starts_at,duration_hours,fee,max_players,team_size,max_teams,bracket_type,status,prize_type,prize_first_item,prize_second_item,prize_third_item) VALUES ('Демо-турнир: вечерняя сетка','Counter-Strike 2','Демонстрационный командный турнир 5×5. Здесь можно следить за ходом матчей и результатами.',DATE_SUB(NOW(), INTERVAL 1 HOUR),3,0,20,5,4,'single_elimination','closed','goods','10 часов игры в клубе','5 часов игры в клубе','3 часа игры в клубе')",
            );
        }
    }
    if (
        !(int) $pdo
            ->query(
                "SELECT COUNT(*) FROM tournaments WHERE DATE_ADD(starts_at, INTERVAL duration_hours HOUR)<=NOW() AND status<>'cancelled'",
            )
            ->fetchColumn()
    ) {
        $pdo->exec(
            "INSERT INTO tournaments (title,game,description,starts_at,duration_hours,result_summary,fee,max_players,team_size,max_teams,bracket_type,status,prize_type,prize_first_amount,prize_second_amount,prize_third_amount,prize_first_item,prize_second_item) VALUES ('Прошедший турнир: Deadlock Night','Deadlock','Демонстрационная запись завершённого командного турнира 6×6.',DATE_SUB(NOW(), INTERVAL 3 DAY),3,'1 место — Alpha Squad; 2 место — Red District.',0,24,6,4,'single_elimination','closed','mixed',5000,3000,1000,'Игровая гарнитура','Сертификаты клуба')",
        );
    }
    $pdo->exec(
        "UPDATE tournaments SET prize_type='money', prize_first_amount=8000, prize_second_amount=5000, prize_third_amount=2000 WHERE prize_type='none' AND title LIKE 'Кубок клуба №%' AND fee>0",
    );
    $pdo->exec(
        "UPDATE tournaments SET prize_type='goods', prize_first_item='10 часов игры в клубе', prize_second_item='5 часов игры в клубе', prize_third_item='3 часа игры в клубе' WHERE prize_type='none' AND title LIKE 'Кубок клуба №%' AND fee=0",
    );
    $pdo->exec(
        "UPDATE tournaments SET prize_type='goods', prize_first_item='10 часов игры в клубе', prize_second_item='5 часов игры в клубе', prize_third_item='3 часа игры в клубе' WHERE prize_type='none' AND title='Демо-турнир: вечерняя сетка'",
    );
    $pdo->exec(
        "UPDATE tournaments SET prize_type='mixed', prize_first_amount=5000, prize_second_amount=3000, prize_third_amount=1000, prize_first_item='Игровая гарнитура', prize_second_item='Сертификаты клуба' WHERE prize_type='none' AND title='Прошедший турнир: Deadlock Night'",
    );
    $pdo->exec(
        "UPDATE tournaments SET description=REPLACE(description,'Призы: 1 место — 10 часов игры в клубе, 2 место — 5 часов, 3 место — 3 часа.','Призы и награды указаны отдельно в блоке призового фонда турнира.') WHERE description LIKE '%Призы: 1 место — 10 часов игры в клубе%'",
    );
    $demoSets = [
        [
            'Демо-турнир: вечерняя сетка',
            [
                ['North Wolves', 'Илья', 'Илья\nМаксим\nАртём\nДенис\nКирилл'],
                ['Pixel Force', 'Алексей', 'Алексей\nЕгор\nРоман\nПавел\nМарк'],
                ['Night Shift', 'Дмитрий', 'Дмитрий\nАнтон\nСергей\nИван\nНикита'],
                ['Last Round', 'Михаил', 'Михаил\nВлад\nТимур\nОлег\nРуслан'],
            ],
        ],
        [
            'Прошедший турнир: Deadlock Night',
            [
                ['Alpha Squad', 'Александр', 'Александр\nМатвей\nГлеб\nДаниил\nЕвгений\nБорис'],
                ['Bravo Team', 'Кирилл', 'Кирилл\nМаксим\nАртём\nДенис\nИгорь\nЛев'],
                ['Blue Comets', 'Роман', 'Роман\nЕгор\nСемён\nПавел\nНикита\nМарк'],
                ['Red District', 'Дмитрий', 'Дмитрий\nАнтон\nСергей\nИван\nОлег\nРуслан'],
            ],
        ],
    ];
    foreach ($demoSets as [$demoTitle, $demoTeams]) {
        $demoId = $pdo->prepare('SELECT id FROM tournaments WHERE title=? LIMIT 1');
        $demoId->execute([$demoTitle]);
        $tid = (int) $demoId->fetchColumn();
        if (
            !$tid ||
            (int) $pdo->query("SELECT COUNT(*) FROM tournament_teams WHERE tournament_id=$tid")->fetchColumn() > 0
        ) {
            continue;
        }
        $teamInsert = $pdo->prepare(
            'INSERT INTO tournament_teams (tournament_id,name,captain_name,roster) VALUES (?,?,?,?)',
        );
        foreach ($demoTeams as [$teamName, $captain, $roster]) {
            $teamInsert->execute([$tid, $teamName, $captain, $roster]);
        }
        if ($demoTitle === 'Прошедший турнир: Deadlock Night') {
            $pdo->prepare('UPDATE tournaments SET result_summary=? WHERE id=?')->execute([
                '1 место — Alpha Squad; 2 место — Red District.',
                $tid,
            ]);
        }
        if (class_exists('TournamentBracketService')) {
            $type = $pdo->prepare(
                "UPDATE tournaments SET bracket_type='single_elimination', max_teams=GREATEST(max_teams,4) WHERE id=?",
            );
            $type->execute([$tid]);
            try {
                TournamentBracketService::generate($pdo, $tid);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
            if ($demoTitle === 'Прошедший турнир: Deadlock Night') {
                $firstRound = $pdo->prepare(
                    'SELECT * FROM tournament_matches WHERE tournament_id=? AND round_no=1 ORDER BY match_no',
                );
                $firstRound->execute([$tid]);
                $roundOne = $firstRound->fetchAll(PDO::FETCH_ASSOC);
                $winners = [];
                foreach ($roundOne as $index => $match) {
                    if (!$match['team1_id'] || !$match['team2_id']) {
                        continue;
                    }
                    $winner = $index === 0 ? (int) $match['team1_id'] : (int) $match['team2_id'];
                    $score1 = $winner === (int) $match['team1_id'] ? 2 : 0;
                    $score2 = $winner === (int) $match['team2_id'] ? 2 : 0;
                    $pdo->prepare(
                        "UPDATE tournament_matches SET score1=?, score2=?, winner_team_id=?, status='completed' WHERE id=?",
                    )->execute([$score1, $score2, $winner, $match['id']]);
                    $winners[] = $winner;
                }
                $final = $pdo->prepare(
                    'SELECT id FROM tournament_matches WHERE tournament_id=? AND round_no=2 AND match_no=1',
                );
                $final->execute([$tid]);
                $finalId = $final->fetchColumn();
                if ($finalId && count($winners) >= 2) {
                    $pdo->prepare(
                        "UPDATE tournament_matches SET team1_id=?, team2_id=?, score1=2, score2=1, winner_team_id=?, status='completed' WHERE id=?",
                    )->execute([$winners[0], $winners[1], $winners[0], $finalId]);
                }
            }
        }
    }
    $pastDemoId = (int) $pdo
        ->query("SELECT id FROM tournaments WHERE title='Прошедший турнир: Deadlock Night' ORDER BY id LIMIT 1")
        ->fetchColumn();
    if ($pastDemoId) {
        $pdo->prepare('UPDATE tournaments SET result_summary=? WHERE id=?')->execute([
            '1 место — Alpha Squad; 2 место — Red District.',
            $pastDemoId,
        ]);
        $demoPlaces = ['Alpha Squad' => 1, 'Red District' => 2, 'Bravo Team' => 3, 'Blue Comets' => 4];
        $placeUpdate = $pdo->prepare('UPDATE tournament_teams SET final_place=? WHERE tournament_id=? AND name=?');
        foreach ($demoPlaces as $teamName => $place) {
            $placeUpdate->execute([$place, $pastDemoId, $teamName]);
        }
    }

    if (!$pdo->query("SELECT 1 FROM tournaments WHERE game='Deadlock' LIMIT 1")->fetch()) {
        $ins = $pdo->prepare(
            "INSERT INTO tournaments (title, game, description, starts_at, fee, max_players, team_size, max_teams, bracket_type) VALUES (?,?,?,?,?,?,6,2,'single_elimination')",
        );
        foreach ([[2, 0], [7, 300], [12, 0]] as $n => [$days, $fee]) {
            $ins->execute([
                'Кубок клуба по Deadlock №' . ($n + 1),
                'Deadlock',
                tournament_description('Deadlock', $fee > 0),
                (new DateTime("+$days days"))->setTime(19, 0)->format('Y-m-d H:i:s'),
                $fee,
                12,
            ]);
        }
    }
    if ($pdo->query("SHOW COLUMNS FROM seats LIKE 'plan'")->fetch()) {
        return;
    }
    $pdo->exec('ALTER TABLE seats ADD plan TINYINT NOT NULL DEFAULT 1');
    $u = $pdo->prepare('UPDATE seats SET x=?, y=?, rot=? WHERE number=?');
    foreach (range(0, 6) as $i) {
        $x = 330 + $i * 66;
        $u->execute([$x, 300, 180, $i + 1]);
        $u->execute([$x, 362, 0, $i + 8]);
    }
    foreach ([330, 400, 470] as $i => $x) {
        $u->execute([$x, 26, 0, 15 + $i]);
        $u->execute([$x, 150, 180, 18 + $i]);
    }
    foreach ([30, 100, 170] as $i => $x) {
        $u->execute([$x, 26, 0, 21 + $i]);
        $u->execute([$x, 150, 180, 24 + $i]);
    }
    foreach ([604, 672, 740, 808] as $i => $x) {
        $u->execute([$x, 26, 0, 27 + $i]);
    }
}
