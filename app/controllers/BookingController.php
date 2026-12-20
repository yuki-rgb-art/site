<?php

class BookingController
{
    private const OVERLAP = "SELECT bs.seat_id FROM booking_seats bs JOIN bookings b ON b.id=bs.booking_id WHERE b.status='active' AND b.starts_at<? AND b.ends_at>?";

    private static function period(array $in): ?array
    {
        $start = DateTime::createFromFormat('Y-m-d H:i', ($in['date'] ?? '') . ' ' . ($in['time'] ?? ''));
        $hours = (int) ($in['hours'] ?? 0);
        $late = (user()['role'] ?? '') === 'admin' ? '-1 hour' : 'now';
        if (!$start || $start < new DateTime($late) || $start > new DateTime('+14 days') || $hours < 1 || $hours > 5) {
            return null;
        }
        $end = (clone $start)->modify("+$hours hours");
        return [$start->format('Y-m-d H:i:00'), $end->format('Y-m-d H:i:00'), $hours];
    }

    public static function index(): void
    {
        release_expired_unpaid_bookings();
        view('booking', [
            'title' => 'Бронирование',
            'seats' => q(
                'SELECT s.*, z.name zone, z.color, z.price_per_hour price, z.book_whole whole FROM seats s JOIN zones z ON z.id=s.zone_id ORDER BY s.number',
            )->fetchAll(),
        ]);
    }

    public static function busy(): void
    {
        release_expired_unpaid_bookings();
        header('Content-Type: application/json');
        $p = self::period($_GET);
        if (!$p) {
            http_response_code(422);
            echo '{"error":"Выберите будущее время."}';
            return;
        }
        $day = [];
        foreach (
            q(
                "SELECT bs.seat_id s, DATE_FORMAT(b.starts_at,'%H:%i') a, DATE_FORMAT(b.ends_at,'%H:%i') z FROM booking_seats bs JOIN bookings b ON b.id=bs.booking_id WHERE b.status='active' AND b.starts_at<? AND b.ends_at>? ORDER BY b.starts_at",
                [date('Y-m-d', strtotime(substr($p[0], 0, 10) . ' +1 day')), substr($p[0], 0, 10)],
            )
            as $r
        ) {
            $day[$r['s']][] = $r['a'] . '–' . $r['z'];
        }
        echo json_encode(['busy' => q(self::OVERLAP, [$p[1], $p[0]])->fetchAll(PDO::FETCH_COLUMN), 'day' => $day]);
    }

    public static function store(): void
    {
        release_expired_unpaid_bookings();
        $u = user() ?? go('/login?next=/booking');
        $p = self::period($_POST);
        $ids = array_map('intval', array_filter(explode(',', $_POST['seats'] ?? '')));
        if (!$p || !$ids) {
            flash('Проверьте время и выбранные места.', '/booking');
        }
        $all = q('SELECT s.id, s.zone_id, z.book_whole FROM seats s JOIN zones z ON z.id=s.zone_id')->fetchAll();
        $rooms = [];
        foreach ($all as $s) {
            if ($s['book_whole'] && in_array($s['id'], $ids)) {
                $rooms[] = $s['zone_id'];
            }
        }
        foreach ($all as $s) {
            if (in_array($s['zone_id'], $rooms)) {
                $ids[] = $s['id'];
            }
        }
        $ids = array_values(array_unique($ids));
        sort($ids);
        $adm = $u['role'] === 'admin';
        if (!$adm && count($ids) > 8) {
            flash('За одну бронь можно взять не больше 8 мест.', '/booking');
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        db()->beginTransaction();
        q('SELECT id FROM users WHERE id=? FOR UPDATE', [$u['id']]);
        $seats = q(
            "SELECT s.id, s.status, z.price_per_hour price FROM seats s JOIN zones z ON z.id=s.zone_id WHERE s.id IN ($in) ORDER BY s.id FOR UPDATE",
            $ids,
        )->fetchAll();
        $busy = q(self::OVERLAP, [$p[1], $p[0]])->fetchAll(PDO::FETCH_COLUMN);
        if (
            count($seats) !== count($ids) ||
            array_intersect($ids, $busy) ||
            in_array('repair', array_column($seats, 'status'))
        ) {
            db()->rollBack();
            flash('Одно из мест уже недоступно. Выберите другое.', '/booking');
        }
        if (
            !$adm &&
            q("SELECT COUNT(*) FROM bookings WHERE user_id=? AND status='active' AND ends_at>NOW()", [
                $u['id'],
            ])->fetchColumn() >= 3
        ) {
            db()->rollBack();
            flash('Можно держать не больше 3 активных броней.', '/booking');
        }
        preg_match('/^.{0,200}/su', trim((string) ($_POST['comment'] ?? '')), $cm);
        $bonus = 0;
        if (!$adm) {
            $bonus = bonus_balance((int) $u['id']);
            if ($bonus > 0) {
                $end = (new DateTime($p[1]))->modify("+$bonus minutes")->format('Y-m-d H:i:s');
                if (array_intersect($ids, q(self::OVERLAP, [$end, $p[0]])->fetchAll(PDO::FETCH_COLUMN))) {
                    $bonus = 0;
                } else {
                    $p[1] = $end;
                }
            }
        }
        q('INSERT INTO bookings (user_id,starts_at,ends_at,total,guest,comment,bonus_used) VALUES (?,?,?,?,?,?,?)', [
            $u['id'],
            $p[0],
            $p[1],
            array_sum(array_column($seats, 'price')) * $p[2],
            $adm ? (trim($_POST['guest'] ?? '') ?: null) : null,
            $cm[0] !== '' ? $cm[0] : null,
            $bonus,
        ]);
        $bid = db()->lastInsertId();
        foreach ($ids as $id) {
            q('INSERT INTO booking_seats VALUES (?,?)', [$bid, $id]);
        }
        db()->commit();
        $_SESSION['clear_pick'] = true;
        flash(
            $bonus ? "Бронь оформлена. К концу добавлены бонусные минуты: $bonus." : 'Бронь оформлена.',
            '/profile',
            'ok',
        );
    }
}
