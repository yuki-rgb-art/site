<?php

class HomeController
{
    public static function index(): void
    {
        $total = (int) q("SELECT COUNT(*) FROM seats WHERE status='active'")->fetchColumn();
        $free = (int) q(
            "SELECT COUNT(*) FROM seats s WHERE s.status='active' AND NOT EXISTS (SELECT 1 FROM booking_seats bs JOIN bookings b ON b.id=bs.booking_id WHERE bs.seat_id=s.id AND b.status='active' AND b.starts_at<=NOW() AND b.ends_at>NOW())",
        )->fetchColumn();
        $paidFee = q("SELECT MIN(fee) FROM tournaments WHERE fee>0 AND status<>'cancelled'")->fetchColumn();
        $paidFee = $paidFee !== null ? (float) $paidFee : 300.0;
        view('home', [
            'title' => 'Главная',
            'paidFee' => $paidFee,
            'zones' => q(
                'SELECT z.*, (SELECT specs FROM seats s WHERE s.zone_id=z.id LIMIT 1) specs, (SELECT COUNT(*) FROM seats s WHERE s.zone_id=z.id) seats_count FROM zones z ORDER BY z.id',
            )->fetchAll(),
            'open' => true,
            'free' => $free,
            'total' => $total,
            'games' => (require dirname(__DIR__, 2) . '/config/config.php')['games'] ?? [],
            'socials' => social_links(),
            'next' => q(
                "SELECT t.*, (SELECT COUNT(*) FROM tournament_teams tt WHERE tt.tournament_id=t.id AND tt.status='active') AS taken FROM tournaments t WHERE t.status<>'cancelled' AND t.starts_at>NOW() ORDER BY (t.fee > 0) ASC, t.starts_at LIMIT 3",
            )->fetchAll(),
            'ongoing' => q(
                "SELECT t.*, (SELECT COUNT(*) FROM tournament_teams tt WHERE tt.tournament_id=t.id AND tt.status='active') AS taken FROM tournaments t WHERE t.status<>'cancelled' AND t.starts_at<=NOW() AND DATE_ADD(t.starts_at, INTERVAL t.duration_hours HOUR)>NOW() ORDER BY (t.fee > 0) ASC, t.starts_at LIMIT 3",
            )->fetchAll(),
            'recent' => q(
                "SELECT t.*, (SELECT COUNT(*) FROM tournament_teams tt WHERE tt.tournament_id=t.id AND tt.status='active') AS taken FROM tournaments t WHERE t.status<>'cancelled' AND DATE_ADD(t.starts_at, INTERVAL t.duration_hours HOUR)<=NOW() ORDER BY (t.fee > 0) ASC, t.starts_at DESC LIMIT 3",
            )->fetchAll(),
        ]);
    }
}
