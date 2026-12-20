<?php

class AuthController
{
    public static function loginForm(): void
    {
        view('auth', ['title' => 'Вход', 'reg' => false]);
    }

    public static function registerForm(): void
    {
        view('auth', ['title' => 'Регистрация', 'reg' => true]);
    }

    private static function enter(int $id): never
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        go(safe_next($_GET['next'] ?? null) ?? '/profile');
    }

    public static function login(): void
    {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $key = [substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45), $email];
        q('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
        if (
            q(
                'SELECT COUNT(*) FROM login_attempts WHERE ip=? AND email=? AND created_at>NOW()-INTERVAL 15 MINUTE',
                $key,
            )->fetchColumn() >= 5
        ) {
            flash('Слишком много попыток. Подождите 15 минут.', '/login');
        }
        $u = q('SELECT * FROM users WHERE email=?', [$email])->fetch();
        if ($u && !$u['is_blocked'] && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            q('DELETE FROM login_attempts WHERE ip=? AND email=?', $key);
            self::enter((int) $u['id']);
        }
        q('INSERT INTO login_attempts (ip,email) VALUES (?,?)', $key);
        flash('Неверный email или пароль.', substr($_SERVER['REQUEST_URI'], strlen(BASE)));
    }

    public static function register(): void
    {
        $d = array_map('trim', [$_POST['name'] ?? '', $_POST['email'] ?? '', $_POST['phone'] ?? '']);
        $d[1] = strtolower($d[1]);
        $pass = $_POST['password'] ?? '';
        if ($d[0] === '' || !filter_var($d[1], FILTER_VALIDATE_EMAIL) || strlen($d[2]) < 6 || strlen($pass) < 8) {
            flash('Заполните все поля. Пароль от 8 символов.', substr($_SERVER['REQUEST_URI'], strlen(BASE)));
        }
        if (empty($_POST['terms'])) {
            flash(
                'Чтобы создать аккаунт, примите пользовательское соглашение.',
                substr($_SERVER['REQUEST_URI'], strlen(BASE)),
            );
        }
        if (q('SELECT 1 FROM users WHERE email=?', [$d[1]])->fetch()) {
            flash('Этот email уже занят.', substr($_SERVER['REQUEST_URI'], strlen(BASE)));
        }
        q('INSERT INTO users (name,email,phone,password_hash,terms_accepted_at) VALUES (?,?,?,?,NOW())', [
            ...$d,
            password_hash($pass, PASSWORD_DEFAULT),
        ]);
        self::enter((int) db()->lastInsertId());
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        go('/');
    }
}
