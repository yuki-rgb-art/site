<?php

class ProfileController
{
    public static function index(): void
    {
        $u = auth();
        release_expired_unpaid_bookings();
        $st = q(
            "SELECT COUNT(*) n, COALESCE(SUM(TIMESTAMPDIFF(MINUTE, starts_at, ends_at)), 0) mins FROM bookings WHERE user_id=? AND status IN ('active','completed') AND ends_at<=NOW()",
            [$u['id']],
        )->fetch();
        $cups = (int) q(
            "SELECT COUNT(*) FROM registrations r JOIN tournaments t ON t.id=r.tournament_id WHERE r.user_id=? AND r.status='confirmed' AND t.status<>'cancelled'",
            [$u['id']],
        )->fetchColumn();
        view('profile', [
            'title' => 'Профиль',
            'u' => $u,
            'hours' => round($st['mins'] / 60, 1),
            'played' => (int) $st['n'],
            'cups' => $cups,
            'bookings' => q(
                'SELECT b.*, GROUP_CONCAT(s.number ORDER BY s.number) nums FROM bookings b JOIN booking_seats bs ON bs.booking_id=b.id JOIN seats s ON s.id=bs.seat_id WHERE b.user_id=? GROUP BY b.id ORDER BY b.starts_at DESC',
                [$u['id']],
            )->fetchAll(),
            'mine' => q(
                "SELECT t.*, r.status my FROM registrations r JOIN tournaments t ON t.id=r.tournament_id WHERE r.user_id=? AND t.status<>'cancelled' AND (r.status='confirmed' OR (r.status='pending' AND r.expires_at>NOW())) ORDER BY t.starts_at",
                [$u['id']],
            )->fetchAll(),
        ]);
    }

    public static function update(): void
    {
        $u = auth();

        if (isset($_POST['upload_avatar'])) {
            self::uploadAvatar($u);
        }

        if (isset($_POST['remove_avatar'])) {
            q('UPDATE users SET avatar=NULL WHERE id=?', [$u['id']]);
            self::deleteAvatarFile($u['avatar'] ?? null);
            flash('Фотография профиля удалена.', '/profile#settings', 'ok');
        }

        if (isset($_POST['cancel'])) {
            $n = q(
                "UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=? AND status='active' AND paid=0",
                [(int) $_POST['cancel'], $u['id']],
            )->rowCount();
            flash(
                $n ? 'Неоплаченная бронь отменена, места освобождены.' : 'Не удалось отменить бронь. Возможно, она уже оплачена или отменена.',
                '/profile',
                $n ? 'ok' : 'err',
            );
        }

        if (isset($_POST['new'])) {
            $old = (string) ($_POST['old'] ?? '');
            $new = (string) ($_POST['new'] ?? '');
            if (!password_verify($old, $u['password_hash'])) {
                flash('Неверный старый пароль.', '/profile#settings');
            }
            if (strlen($new) < 8) {
                flash('Новый пароль должен содержать не менее 8 символов.', '/profile#settings');
            }
            q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            flash('Пароль успешно изменён.', '/profile#settings', 'ok');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $nameLength = preg_match_all('/./us', $name);
        $phoneLength = preg_match_all('/./us', $phone);
        if (
            $name === '' ||
            $nameLength === false ||
            $nameLength > 80 ||
            $phoneLength === false ||
            $phoneLength < 6 ||
            $phoneLength > 20
        ) {
            flash('Проверьте имя и номер телефона.', '/profile#settings');
        }
        q('UPDATE users SET name=?, phone=? WHERE id=?', [$name, $phone, $u['id']]);
        flash('Личные данные сохранены.', '/profile#settings', 'ok');
    }

    private static function uploadAvatar(array $u): void
    {
        if (!isset($_FILES['avatar']) || !is_array($_FILES['avatar'])) {
            flash('Выберите изображение.', '/profile#settings');
        }

        $file = $_FILES['avatar'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $message = match ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Файл слишком большой. Максимальный размер — 2 МБ.',
                UPLOAD_ERR_NO_FILE => 'Сначала выберите изображение.',
                default => 'Не удалось загрузить файл. Попробуйте ещё раз.',
            };
            flash($message, '/profile#settings');
        }

        $size = (int) ($file['size'] ?? 0);
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($size < 1 || $size > 2 * 1024 * 1024 || !is_uploaded_file($tmp)) {
            flash('Файл пустой, слишком большой или загружен некорректно. Максимум — 2 МБ.', '/profile#settings');
        }

        $image = @getimagesize($tmp);
        if (!$image || empty($image['mime'])) {
            flash('Выберите обычное изображение JPG, PNG или WebP.', '/profile#settings');
        }
        $width = (int) ($image[0] ?? 0);
        $height = (int) ($image[1] ?? 0);
        if ($width < 80 || $height < 80 || $width > 4000 || $height > 4000) {
            flash('Изображение должно быть не меньше 80×80 и не больше 4000×4000 пикселей.', '/profile#settings');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime]) || $mime !== $image['mime']) {
            flash('Поддерживаются только изображения JPG, PNG и WebP.', '/profile#settings');
        }

        $directory = dirname(__DIR__, 2) . '/public/uploads/avatars';
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            flash('Не удалось подготовить папку для фотографий.', '/profile#settings');
        }

        try {
            $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        } catch (Throwable $e) {
            flash('Не удалось подготовить имя файла. Попробуйте ещё раз.', '/profile#settings');
        }
        $destination = $directory . '/' . $filename;
        if (!@move_uploaded_file($tmp, $destination)) {
            flash('Не удалось сохранить фотографию. Проверьте права на папку uploads.', '/profile#settings');
        }

        try {
            q('UPDATE users SET avatar=? WHERE id=?', [$filename, $u['id']]);
        } catch (Throwable $e) {
            @unlink($destination);
            throw $e;
        }

        self::deleteAvatarFile($u['avatar'] ?? null);
        flash('Фотография профиля обновлена.', '/profile#settings', 'ok');
    }

    private static function deleteAvatarFile(?string $filename): void
    {
        if (!$filename || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $filename)) {
            return;
        }
        $path = dirname(__DIR__, 2) . '/public/uploads/avatars/' . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
