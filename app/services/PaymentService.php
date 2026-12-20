<?php

class PaymentService
{
    protected function charge(float $amount, string $method = 'demo_card'): bool
    {
        return $amount >= 0 && in_array($method, ['demo_card', 'demo_sbp'], true);
    }

    public function payBooking(int $id, ?int $userId = null, string $method = 'cash'): bool
    {
        if ($userId !== null && !in_array($method, ['demo_card', 'demo_sbp'], true)) {
            return false;
        }
        if ($userId === null) {
            $method = 'cash';
        }
        db()->beginTransaction();
        $b = q("SELECT * FROM bookings WHERE id=? AND status='active' AND paid=0 FOR UPDATE", [$id])->fetch();
        if (!$b || ($userId && ($b['user_id'] != $userId || !$this->charge((float) $b['total'], $method)))) {
            db()->rollBack();
            return false;
        }
        $hrs = (int) round(
            ((strtotime($b['ends_at']) - strtotime($b['starts_at'])) / 60 - (int) $b['bonus_used']) / 60,
        );
        $earn = empty($b['guest']) ? bonus_minutes($hrs) : 0;
        q('UPDATE bookings SET paid=1, bonus_earned=? WHERE id=?', [$earn, $id]);
        q("INSERT INTO payments (user_id,booking_id,amount,type,status,method) VALUES (?,?,?,'booking','paid',?)", [
            $b['user_id'],
            $id,
            $b['total'],
            $method,
        ]);
        db()->commit();
        return true;
    }

    public function confirmRegistration(int $regId): bool
    {
        db()->beginTransaction();
        $r = q(
            "SELECT r.id, r.user_id, r.tournament_id, t.fee, t.max_teams FROM registrations r JOIN tournaments t ON t.id=r.tournament_id WHERE r.id=? AND r.status='pending' FOR UPDATE",
            [$regId],
        )->fetch();
        $taken = $r
            ? (int) q(
                "SELECT COUNT(*) FROM registrations WHERE tournament_id=? AND id<>? AND (status='confirmed' OR (status='pending' AND expires_at>NOW()))",
                [$r['tournament_id'], $regId],
            )->fetchColumn()
            : 0;
        if (!$r || $taken >= $r['max_teams']) {
            db()->rollBack();
            return false;
        }
        q(
            "INSERT INTO payments (user_id,registration_id,amount,type,status,method) VALUES (?,?,?,'tournament','paid','cash')",
            [$r['user_id'], $r['id'], $r['fee']],
        );
        q("UPDATE registrations SET status='confirmed', expires_at=NULL WHERE id=?", [$r['id']]);
        db()->commit();
        return true;
    }

    public function payTournament(int $userId, int $tournamentId, string $method = 'demo_card'): bool
    {
        if (!in_array($method, ['demo_card', 'demo_sbp'], true)) {
            return false;
        }
        db()->beginTransaction();
        q('SELECT id FROM tournaments WHERE id=? FOR UPDATE', [$tournamentId]);
        $r = q(
            "SELECT r.id, t.fee FROM registrations r JOIN tournaments t ON t.id=r.tournament_id JOIN tournament_teams tt ON tt.tournament_id=r.tournament_id AND tt.captain_user_id=r.user_id AND tt.status='active' WHERE r.user_id=? AND r.tournament_id=? AND r.status='pending' AND r.expires_at>NOW() AND t.status='open' FOR UPDATE",
            [$userId, $tournamentId],
        )->fetch();
        if (!$r || !$this->charge((float) $r['fee'], $method)) {
            db()->rollBack();
            return false;
        }
        q(
            "INSERT INTO payments (user_id,registration_id,amount,type,status,method) VALUES (?,?,?,'tournament','paid',?)",
            [$userId, $r['id'], $r['fee'], $method],
        );
        q("UPDATE registrations SET status='confirmed', expires_at=NULL WHERE id=?", [$r['id']]);
        db()->commit();
        return true;
    }
}
