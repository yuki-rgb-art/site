<?php

class PaymentController
{
    public static function bookingCheckout(int $id): void
    {
        release_expired_unpaid_bookings();
        $u = auth();
        if (!test_payments_enabled()) {
            flash('Демонстрационная оплата доступна только на локальной версии сайта.', '/profile');
        }
        $booking = q(
            "SELECT b.*, GROUP_CONCAT(s.number ORDER BY s.number SEPARATOR ', ') nums FROM bookings b JOIN booking_seats bs ON bs.booking_id=b.id JOIN seats s ON s.id=bs.seat_id WHERE b.id=? AND b.user_id=? GROUP BY b.id",
            [$id, $u['id']],
        )->fetch();
        if (!$booking || $booking['status'] !== 'active' || (int) $booking['paid'] === 1) {
            flash('Эту бронь нельзя оплатить.', '/profile');
        }
        view('checkout', [
            'title' => 'Оплата бронирования',
            'kind' => 'booking',
            'item' => $booking,
            'amount' => (float) $booking['total'],
            'back' => '/profile',
        ]);
    }

    public static function tournamentCheckout(int $id): void
    {
        $u = auth();
        if (!test_payments_enabled()) {
            flash('Демонстрационная оплата доступна только на локальной версии сайта.', "/tournaments/$id");
        }
        $item = q(
            "SELECT t.id, t.title, t.fee amount, tt.name team_name, tt.roster FROM tournaments t JOIN registrations r ON r.tournament_id=t.id AND r.user_id=? JOIN tournament_teams tt ON tt.tournament_id=t.id AND tt.captain_user_id=r.user_id AND tt.status='active' WHERE t.id=? AND t.status='open' AND r.status='pending' AND r.expires_at>NOW()",
            [$u['id'], $id],
        )->fetch();
        if (!$item) {
            flash('Заявка на оплату не найдена или срок оплаты истёк.', "/tournaments/$id");
        }
        view('checkout', [
            'title' => 'Оплата участия в турнире',
            'kind' => 'tournament',
            'item' => $item,
            'amount' => (float) $item['amount'],
            'back' => "/tournaments/$id",
        ]);
    }

    public static function payBooking(int $id): void
    {
        release_expired_unpaid_bookings();
        $u = auth();
        if (!test_payments_enabled()) {
            flash('Демонстрационная оплата доступна только на локальной версии сайта.', '/profile');
        }
        $method = (string) ($_POST['method'] ?? '');
        $ok = (new PaymentService())->payBooking($id, (int) $u['id'], $method);
        flash(
            $ok ? 'Оплата подтверждена. Бронь оплачена.' : 'Не удалось оплатить бронь. Проверьте её статус.',
            '/profile',
            $ok ? 'ok' : 'err',
        );
    }

    public static function pay(int $id): void
    {
        $u = auth();
        if (!test_payments_enabled()) {
            flash('Демонстрационная оплата доступна только на локальной версии сайта.', "/tournaments/$id");
        }
        $method = (string) ($_POST['method'] ?? '');
        $ok = (new PaymentService())->payTournament((int) $u['id'], $id, $method);
        flash(
            $ok
                ? 'Взнос оплачен. Участие команды подтверждено.'
                : 'Не удалось оплатить взнос. Возможно, срок оплаты истёк.',
            "/tournaments/$id",
            $ok ? 'ok' : 'err',
        );
    }
}
