<?php

class TournamentController
{
    private const TAKEN = "(SELECT COUNT(*) FROM tournament_teams tt WHERE tt.tournament_id=t.id AND tt.status='active')";

    public static function index(): void
    {
        q(
            "UPDATE tournament_teams tt JOIN registrations r ON r.tournament_id=tt.tournament_id AND r.user_id=tt.captain_user_id SET tt.status='withdrawn' WHERE tt.status='active' AND r.status='pending' AND r.expires_at<=NOW()",
        );
        q("UPDATE registrations SET status='cancelled', expires_at=NULL WHERE status='pending' AND expires_at<=NOW()");
        $filter = $_GET['filter'] ?? 'all';
        $feeFilter = ['free' => ' AND t.fee=0', 'paid' => ' AND t.fee>0'][$filter] ?? '';
        $where = "WHERE t.starts_at>NOW() AND t.status<>'cancelled'" . str_replace('t.', '', $feeFilter);
        $pages = max(1, (int) ceil(q("SELECT COUNT(*) FROM tournaments t $where")->fetchColumn() / 6));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        $list = q(
            'SELECT t.*, ' .
                self::TAKEN .
                " taken, 'upcoming' AS row_state FROM tournaments t $where ORDER BY (t.fee > 0) ASC, starts_at LIMIT 6 OFFSET " .
                ($page - 1) * 6,
        )->fetchAll();
        $ongoing = q(
            'SELECT t.*, ' .
                self::TAKEN .
                " taken, 'ongoing' AS row_state FROM tournaments t WHERE t.status<>'cancelled' AND t.starts_at<=NOW() AND DATE_ADD(t.starts_at, INTERVAL t.duration_hours HOUR)>NOW() " .
                $feeFilter .
                ' ORDER BY (t.fee > 0) ASC, t.starts_at LIMIT 6',
        )->fetchAll();
        $past = q(
            'SELECT t.*, ' .
                self::TAKEN .
                " taken, 'past' AS row_state FROM tournaments t WHERE t.status<>'cancelled' AND DATE_ADD(t.starts_at, INTERVAL t.duration_hours HOUR)<=NOW() " .
                $feeFilter .
                ' ORDER BY (t.fee > 0) ASC, t.starts_at DESC LIMIT 6',
        )->fetchAll();
        $paidFee = q("SELECT MIN(fee) FROM tournaments WHERE fee>0 AND status<>'cancelled'")->fetchColumn();
        $paidFee = $paidFee !== null ? (float) $paidFee : 300.0;
        view(
            'tournaments',
            compact('list', 'ongoing', 'past', 'page', 'pages', 'filter', 'paidFee') + [
                'title' => 'Командные турниры',
                'socials' => social_links(),
            ],
        );
    }

    public static function show(int $id): void
    {
        q(
            "UPDATE tournament_teams tt JOIN registrations r ON r.tournament_id=tt.tournament_id AND r.user_id=tt.captain_user_id SET tt.status='withdrawn' WHERE tt.tournament_id=? AND tt.status='active' AND r.status='pending' AND r.expires_at<=NOW()",
            [$id],
        );
        q(
            "UPDATE registrations SET status='cancelled', expires_at=NULL WHERE tournament_id=? AND status='pending' AND expires_at<=NOW()",
            [$id],
        );
        $t = q('SELECT t.*, ' . self::TAKEN . ' taken FROM tournaments t WHERE t.id=?', [$id])->fetch();
        if (!$t) {
            notFound();
            return;
        }
        $u = user();
        $mine = $u
            ? q(
                "SELECT id, name FROM tournament_teams WHERE tournament_id=? AND captain_user_id=? AND status='active' LIMIT 1",
                [$id, $u['id']],
            )->fetch()
            : null;
        $myRegistration = $u
            ? q('SELECT status, expires_at FROM registrations WHERE tournament_id=? AND user_id=?', [
                $id,
                $u['id'],
            ])->fetch()
            : null;
        $teams = q(
            "SELECT id,name,captain_name,roster,final_place FROM tournament_teams WHERE tournament_id=? AND status='active' ORDER BY id",
            [$id],
        )->fetchAll();
        $matches = q(
            'SELECT m.*, a.name AS team1_name, b.name AS team2_name, w.name AS winner_name FROM tournament_matches m LEFT JOIN tournament_teams a ON a.id=m.team1_id LEFT JOIN tournament_teams b ON b.id=m.team2_id LEFT JOIN tournament_teams w ON w.id=m.winner_team_id WHERE m.tournament_id=? ORDER BY m.round_no,m.match_no',
            [$id],
        )->fetchAll();
        $rounds = [];
        foreach ($matches as $match) {
            $side = $match['bracket_side'] ?? 'single';
            $rounds[$side][$match['round_no']]['label'] = $match['stage_label'];
            $rounds[$side][$match['round_no']]['matches'][] = $match;
        }
        $standings =
            $t['bracket_type'] === 'round_robin' && $matches ? TournamentBracketService::standings(db(), $id) : [];
        $placements =
            $t['bracket_type'] !== 'round_robin'
                ? array_values(array_filter($teams, static fn(array $team): bool => $team['final_place'] !== null))
                : [];
        usort($placements, static fn(array $a, array $b): int => (int) $a['final_place'] <=> (int) $b['final_place']);
        view('tournament', [
            'title' => $t['title'],
            't' => $t,
            'mine' => $mine,
            'me' => $u,
            'myRegistration' => $myRegistration,
            'teams' => $teams,
            'rounds' => $rounds,
            'standings' => $standings,
            'placements' => $placements,
        ]);
    }

    public static function join(int $id): void
    {
        $u = auth();
        $teamName = trim((string) ($_POST['team_name'] ?? ''));
        $t = q("SELECT * FROM tournaments WHERE id=? AND status='open' AND starts_at>NOW()", [$id])->fetch();
        if (!$t) {
            flash('Регистрация на этот турнир закрыта.', "/tournaments/$id");
        }
        if (!valid_team_name($teamName)) {
            flash(
                'Название команды: 2–32 символа, буквы, цифры, пробел, точка, дефис или подчёркивание.',
                "/tournaments/$id",
            );
        }
        $players = clean_team_players($_POST['player_names'] ?? null, (int) $t['team_size']);
        if ($players === null) {
            flash(
                'Заполните игровые ники всех ' .
                    (int) $t['team_size'] .
                    ' участников. Ники должны быть длиной 2–24 символа, без ссылок и повторов.',
                "/tournaments/$id",
            );
        }
        db()->beginTransaction();
        $locked = q("SELECT * FROM tournaments WHERE id=? AND status='open' AND starts_at>NOW() FOR UPDATE", [
            $id,
        ])->fetch();
        q(
            "UPDATE tournament_teams tt JOIN registrations r ON r.tournament_id=tt.tournament_id AND r.user_id=tt.captain_user_id SET tt.status='withdrawn' WHERE tt.tournament_id=? AND tt.status='active' AND r.status='pending' AND r.expires_at<=NOW()",
            [$id],
        );
        q(
            "UPDATE registrations SET status='cancelled', expires_at=NULL WHERE tournament_id=? AND status='pending' AND expires_at<=NOW()",
            [$id],
        );
        $taken = (int) q("SELECT COUNT(*) FROM tournament_teams WHERE tournament_id=? AND status='active'", [
            $id,
        ])->fetchColumn();
        $hasBracket = (bool) q('SELECT 1 FROM tournament_matches WHERE tournament_id=? LIMIT 1', [$id])->fetch();
        $already = q("SELECT 1 FROM tournament_teams WHERE tournament_id=? AND captain_user_id=? AND status='active'", [
            $id,
            $u['id'],
        ])->fetch();
        if (!$locked || $already || $taken >= (int) $t['max_teams'] || $hasBracket) {
            db()->rollBack();
            flash(
                $already
                    ? 'Вы уже зарегистрировали команду на этот турнир.'
                    : ($hasBracket
                        ? 'Сетка уже сформирована, регистрация закрыта.'
                        : 'Регистрация закрыта или все места заняты.'),
                "/tournaments/$id",
            );
        }
        try {
            $roster = implode("\n", $players);
            q(
                'INSERT INTO tournament_teams (tournament_id,name,captain_user_id,captain_name,roster) VALUES (?,?,?,?,?)',
                [$id, $teamName, $u['id'], $u['name'], $roster],
            );
            $registrationStatus = (float) $t['fee'] > 0 ? 'pending' : 'confirmed';
            $expiresAt = $registrationStatus === 'pending' ? date('Y-m-d H:i:s', time() + 15 * 60) : null;
            q(
                'INSERT INTO registrations (user_id,tournament_id,status,expires_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), expires_at=VALUES(expires_at)',
                [$u['id'], $id, $registrationStatus, $expiresAt],
            );
            db()->commit();
        } catch (PDOException $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                flash('Команда с таким названием уже зарегистрирована.', "/tournaments/$id");
            }
            throw $e;
        }
        flash(
            $t['fee'] > 0
                ? 'Команда зарегистрирована. Перейдите к оплате на сайте, чтобы подтвердить участие.'
                : 'Команда успешно зарегистрирована. Участие бесплатное.',
            "/tournaments/$id",
            'ok',
        );
    }

    public static function leave(int $id): void
    {
        $u = auth();
        $n = q(
            "UPDATE tournament_teams tt JOIN tournaments t ON t.id=tt.tournament_id SET tt.status='withdrawn' WHERE tt.tournament_id=? AND tt.captain_user_id=? AND tt.status='active' AND t.starts_at>NOW() AND NOT EXISTS (SELECT 1 FROM tournament_matches m WHERE m.tournament_id=t.id)",
            [$id, $u['id']],
        )->rowCount();
        if ($n) {
            q("UPDATE registrations SET status='cancelled', expires_at=NULL WHERE tournament_id=? AND user_id=?", [
                $id,
                $u['id'],
            ]);
        }
        flash(
            $n ? 'Команда снята с турнира.' : 'Снять команду сейчас нельзя. Обратитесь к администратору клуба.',
            "/tournaments/$id",
            $n ? 'ok' : 'err',
        );
    }
}
