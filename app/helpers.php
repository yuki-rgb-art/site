<?php

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES);
}

function valid_team_name(string $name): bool
{
    return preg_match('/^[\p{L}\p{N}][\p{L}\p{N} ._-]{1,31}$/uD', $name) === 1;
}

function clean_team_players($raw, int $teamSize): ?array
{
    if (!is_array($raw) || count($raw) !== $teamSize || $teamSize < 2 || $teamSize > 10) {
        return null;
    }
    $players = [];
    $seen = [];
    foreach ($raw as $value) {
        if (!is_string($value)) {
            return null;
        }
        $name = trim((string) (preg_replace('/\s+/u', ' ', $value) ?? $value));
        if (preg_match('/^[\p{L}\p{N}][\p{L}\p{N}_. -]{1,23}$/uD', $name) !== 1) {
            return null;
        }
        if (function_exists('mb_strtolower')) {
            $key = mb_strtolower($name, 'UTF-8');
        } else {
            $upper = preg_split('//u', 'АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ', -1, PREG_SPLIT_NO_EMPTY);
            $lower = preg_split('//u', 'абвгдеёжзийклмнопрстуфхцчшщъыьэюя', -1, PREG_SPLIT_NO_EMPTY);
            $key = strtolower(strtr($name, array_combine($upper, $lower)));
        }
        if (isset($seen[$key])) {
            return null;
        }
        $seen[$key] = true;
        $players[] = $name;
    }
    return $players;
}

function team_roster_items(string $roster): array
{
    $normalized = str_replace(["\\r\\n", "\\n", "\\r", '/n', '<br>', '<br/>', '<br />'], "\n", $roster);
    $items = preg_split('/\R/u', $normalized) ?: [];
    return array_values(array_filter(array_map('trim', $items), static fn($item) => $item !== ''));
}

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}

function url(string $path): string
{
    return BASE . $path;
}

function go(string $to): never
{
    header('Location: ' . (str_starts_with($to, '/') ? BASE : '') . $to);
    exit();
}

function flash(string $m, string $to, string $kind = 'err'): never
{
    $_SESSION['flash'] = $m;
    $_SESSION['flash_kind'] = $kind === 'ok' ? 'ok' : 'err';
    go($to);
}

function q(string $sql, array $p = []): PDOStatement
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s;
}

function user(): ?array
{
    return isset($_SESSION['uid'])
        ? (q('SELECT * FROM users WHERE id=? AND is_blocked=0', [$_SESSION['uid']])->fetch() ?:
            null)
        : null;
}

function safe_next(?string $n): ?string
{
    return $n !== null &&
        preg_match(
            '#^/(booking|profile|tournaments(/\d+)?|checkout/(booking|tournament)/\d+|admin(/tournaments/\d+)?)$#',
            $n,
        )
        ? $n
        : null;
}

function auth(): array
{
    return user() ?? go('/login' . (($n = safe_next(ROUTE_PATH)) ? '?next=' . $n : ''));
}

function hold_minutes(): int
{
    return max(0, (int) ((require dirname(__DIR__) . '/config/config.php')['booking_hold_minutes'] ?? 15));
}

function pay_deadline(array $b): ?string
{
    return hold_minutes()
        ? date('H:i', max(strtotime($b['starts_at']), strtotime($b['created_at'])) + hold_minutes() * 60)
        : null;
}

function release_expired_unpaid_bookings(): void
{
    $minutes = hold_minutes();
    if ($minutes > 0) {
        q(
            "UPDATE bookings SET status='cancelled' WHERE status='active' AND paid=0 AND NOW()>DATE_ADD(GREATEST(starts_at, created_at), INTERVAL ? MINUTE)",
            [$minutes],
        );
    }
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function test_payments_enabled(): bool
{
    $v = (require dirname(__DIR__) . '/config/config.php')['test_payments'] ?? null;
    if ($v !== null) {
        return (bool) $v;
    }
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    return $host === 'localhost' ||
        !str_contains($host, '.') ||
        preg_match('/\.(local|test|localhost)$/', $host) === 1 ||
        (filter_var($host, FILTER_VALIDATE_IP) !== false &&
            filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);
}

function view(string $__view, array $data = []): void
{
    extract($data);
    $dir = dirname(__DIR__) . '/views';
    require "$dir/partials/header.php";
    require "$dir/pages/$__view.php";
    require "$dir/partials/footer.php";
}

function notFound(): void
{
    http_response_code(404);
    view('404');
}

function contacts(): array
{
    return (require dirname(__DIR__) . '/config/config.php')['contacts'];
}

function social_links(): array
{
    return [
        ['key' => 'vk', 'label' => 'ВКонтакте'],
        ['key' => 'telegram', 'label' => 'Telegram'],
        ['key' => 'youtube', 'label' => 'YouTube'],
    ];
}

function social_icon(string $key): string
{
    $marks = [
        'vk' => [
            'viewBox' => '0 0 448 512',
            'color' => '#0077FF',
            'path' =>
                'M31.4907 63.4907C0 94.9813 0 145.671 0 247.04V264.96C0 366.329 0 417.019 31.4907 448.509C62.9813 480 113.671 480 215.04 480H232.96C334.329 480 385.019 480 416.509 448.509C448 417.019 448 366.329 448 264.96V247.04C448 145.671 448 94.9813 416.509 63.4907C385.019 32 334.329 32 232.96 32H215.04C113.671 32 62.9813 32 31.4907 63.4907ZM75.6 168.267H126.747C128.427 253.76 166.133 289.973 196 297.44V168.267H244.16V242C273.653 238.827 304.64 205.227 315.093 168.267H363.253C359.313 187.435 351.46 205.583 340.186 221.579C328.913 237.574 314.461 251.071 297.733 261.227C316.41 270.499 332.907 283.63 346.132 299.751C359.357 315.873 369.01 334.618 374.453 354.747H321.44C316.555 337.262 306.614 321.61 292.865 309.754C279.117 297.899 262.173 290.368 244.16 288.107V354.747H238.373C136.267 354.747 78.0267 284.747 75.6 168.267Z',
        ],
        'telegram' => [
            'viewBox' => '0 0 496 512',
            'color' => '#229ED9',
            'path' =>
                'M248 8C111.033 8 0 119.033 0 256S111.033 504 248 504 496 392.967 496 256 384.967 8 248 8ZM362.952 176.66c-3.732 39.215-19.881 134.378-28.1 178.3-3.476 18.584-10.322 24.816-16.948 25.425-14.4 1.326-25.338-9.517-39.287-18.661-21.827-14.308-34.158-23.215-55.346-37.177-24.485-16.135-8.612-25 5.342-39.5 3.652-3.793 67.107-61.51 68.335-66.746.153-.655.3-3.1-1.154-4.384s-3.59-.849-5.135-.5q-3.283.746-104.608 69.142-14.845 10.194-26.894 9.934c-8.855-.191-25.888-5.006-38.551-9.123-15.531-5.048-27.875-7.717-26.8-16.291q.84-6.7 18.45-13.7 108.446-47.248 144.628-62.3c68.872-28.647 83.183-33.623 92.511-33.789 2.052-.034 6.639.474 9.61 2.885a10.452 10.452 0 0 1 3.53 6.716A43.765 43.765 0 0 1 362.952 176.66Z',
        ],
        'youtube' => [
            'viewBox' => '0 0 576 512',
            'color' => '#FF0000',
            'path' =>
                'M549.655 124.083c-6.281-23.65-24.787-42.276-48.284-48.597C458.781 64 288 64 288 64S117.22 64 74.629 75.486c-23.497 6.322-42.003 24.947-48.284 48.597-11.412 42.867-11.412 132.305-11.412 132.305s0 89.438 11.412 132.305c6.281 23.65 24.787 41.5 48.284 47.821C117.22 448 288 448 288 448s170.78 0 213.371-11.486c23.497-6.321 42.003-24.171 48.284-47.821 11.412-42.867 11.412-132.305 11.412-132.305s0-89.438-11.412-132.305zm-317.51 213.508V175.185l142.739 81.205-142.739 81.201z',
        ],
    ];
    if (!isset($marks[$key])) {
        return '';
    }
    $mark = $marks[$key];
    return '<svg class="social-mark social-mark-' .
        e($key) .
        '" viewBox="' .
        e($mark['viewBox']) .
        '" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path fill="' .
        e($mark['color']) .
        '" d="' .
        $mark['path'] .
        '"/></svg>';
}

function icon(string $name): string
{
    static $p = [
        'monitor' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'map' =>
            '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'crown' => '<path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5L3 8z"/>',
        'trophy' =>
            '<path d="M8 4h8v5a4 4 0 0 1-8 0V4z"/><path d="M8 6H4v1a4 4 0 0 0 4 4M16 6h4v1a4 4 0 0 1-4 4M12 13v4M8 20h8M10 17h4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'phone' =>
            '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'pin' =>
            '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'gamepad' =>
            '<path d="M6 9h12a3 3 0 0 1 3 3.2l-.6 4.2A2.2 2.2 0 0 1 16.2 17L15 15H9l-1.2 2a2.2 2.2 0 0 1-4.2-.6L3 12.2A3 3 0 0 1 6 9z"/><path d="M8 11.5v2M7 12.5h2M16 12h.01M18 13.5h.01"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'back' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'chevron' => '<path d="M6 9l6 6 6-6"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' .
        ($p[$name] ?? '') .
        '</svg>';
}

function plural(int $n, array $f): string
{
    $n = abs($n) % 100;
    $d = $n % 10;
    return $n > 10 && $n < 20 ? $f[2] : ($d === 1 ? $f[0] : ($d >= 2 && $d <= 4 ? $f[1] : $f[2]));
}

function money($n): string
{
    return number_format((float) $n, 0, '', "\u{00A0}") . "\u{00A0}₽";
}

function tournament_prize_info(array $t): array
{
    $type = (string) ($t['prize_type'] ?? 'none');
    if (!in_array($type, ['none', 'money', 'goods', 'mixed'], true)) {
        $type = 'none';
    }
    if ($type === 'none') {
        return ['type' => 'none', 'awards' => [], 'cash_total' => 0.0, 'has_prizes' => false];
    }
    $labels = [1 => '1 место', 2 => '2 место', 3 => '3 место', 4 => '4 место'];
    $awards = [];
    $total = 0.0;
    foreach ($labels as $place => $label) {
        $amount = max(
            0,
            (float) ($t[
                'prize_' .
                    match ($place) {
                        1 => 'first',
                        2 => 'second',
                        3 => 'third',
                        4 => 'fourth',
                    } .
                    '_amount'
            ] ?? 0),
        );
        $item = trim(
            (string) ($t[
                'prize_' .
                    match ($place) {
                        1 => 'first',
                        2 => 'second',
                        3 => 'third',
                        4 => 'fourth',
                    } .
                    '_item'
            ] ?? ''),
        );
        if ($type === 'goods') {
            $amount = 0;
        }
        if ($type === 'money') {
            $item = '';
        }
        if ($amount > 0 || $item !== '') {
            $awards[] = ['place' => $place, 'label' => $label, 'amount' => $amount, 'item' => $item];
            $total += $amount;
        }
    }
    return [
        'type' => $type,
        'awards' => $awards,
        'cash_total' => $total,
        'has_prizes' => $type !== 'none' && (bool) $awards,
    ];
}
const RU_MONTHS = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
function ru_date(string $dt): string
{
    $t = strtotime($dt);
    return date('j', $t) . ' ' . RU_MONTHS[(int) date('n', $t) - 1];
}

function date_box(string $dt): string
{
    $t = strtotime($dt);
    return '<div class="date"><b>' .
        date('j', $t) .
        '</b><span>' .
        RU_MONTHS[(int) date('n', $t) - 1] .
        '</span></div>';
}
const TOURNAMENT_GAMES = [
    'Counter-Strike 2' => 'counter-strike-2.png',
    'Dota 2' => 'dota-2.png',
    'Valorant' => 'valorant.png',
    'Deadlock' => 'deadlock.png',
];

function game_logo(string $game): array
{
    $key = strtolower(trim($game));
    $aliases = [
        'counter-strike 2' => 'Counter-Strike 2',
        'counter strike 2' => 'Counter-Strike 2',
        'cs2' => 'Counter-Strike 2',
        'dota 2' => 'Dota 2',
        'dota2' => 'Dota 2',
        'valorant' => 'Valorant',
        'deadlock' => 'Deadlock',
    ];
    $canonical = $aliases[$key] ?? null;
    $file = $canonical !== null ? TOURNAMENT_GAMES[$canonical] : 'unknown-game.svg';
    return ['src' => url('/img/games/' . $file), 'name' => $game, 'known' => $canonical !== null];
}

function game_logo_img(string $game, string $class = 'game-logo'): string
{
    $logo = game_logo($game);
    return '<img class="' .
        e($class) .
        '" src="' .
        e($logo['src']) .
        '" alt="Логотип ' .
        e($game) .
        '" width="180" height="64" loading="lazy" decoding="async" onerror="this.onerror=null;this.src=' .
        "'" .
        e(url('/img/games/unknown-game.svg')) .
        "'" .
        '">';
}

function slots(int $taken, int $max): string
{
    $max = min($max, 64);
    $taken = min($taken, $max);
    return '<div class="slots" aria-hidden="true">' .
        str_repeat('<i class="f"></i>', $taken) .
        str_repeat('<i></i>', $max - $taken) .
        '</div>';
}

function bonus_table(): array
{
    $b = (require dirname(__DIR__) . '/config/config.php')['bonuses'] ?? [];
    ksort($b);
    return $b;
}

function bonus_minutes(int $hours): int
{
    return (int) (bonus_table()[$hours] ?? 0);
}

function bonus_balance(int $uid): int
{
    return max(
        0,
        (int) q(
            "SELECT COALESCE(SUM(IF(paid=1, bonus_earned, 0)) - SUM(bonus_used), 0) FROM bookings WHERE user_id=? AND status IN ('active','completed')",
            [$uid],
        )->fetchColumn(),
    );
}

const PLAYER_RANKS = [['Новичок', 0], ['Игрок', 5], ['Ветеран', 20], ['Король лобби', 50]];
function player_rank(float $hours): array
{
    $i = 0;
    foreach (PLAYER_RANKS as $k => [, $from]) {
        if ($hours >= $from) {
            $i = $k;
        }
    }
    $next = PLAYER_RANKS[$i + 1] ?? null;
    return [
        'name' => PLAYER_RANKS[$i][0],
        'level' => $i + 1,
        'next_name' => $next[0] ?? null,
        'left' => $next ? $next[1] - $hours : 0,
        'pct' => $next ? (int) round((($hours - PLAYER_RANKS[$i][1]) / ($next[1] - PLAYER_RANKS[$i][1])) * 100) : 100,
    ];
}

function hours_fmt(float $h): string
{
    return str_replace(',0', '', number_format($h, 1, ',', ''));
}

function initials(string $name): string
{
    preg_match_all('/(?<![\p{L}\p{N}])\p{L}/u', $name, $m);
    $s = implode('', array_slice($m[0], 0, 2)) ?: '?';
    return function_exists('mb_strtoupper') ? mb_strtoupper($s) : strtoupper($s);
}

function when_text(string $start, string $end): string
{
    $now = time();
    $s = strtotime($start);
    $e = strtotime($end);
    if ($now >= $s && $now < $e) {
        return 'Идёт сейчас';
    }
    $d = $s - $now;
    if ($d < 0) {
        return '';
    }
    if ($d < 3600) {
        return 'Через ' . max(1, intdiv($d, 60)) . ' мин';
    }
    if ($d < 86400) {
        return 'Через ' . intdiv($d, 3600) . ' ч ' . intdiv($d % 3600, 60) . ' мин';
    }
    $days = intdiv($d, 86400);
    return 'Через ' . $days . ' ' . plural($days, ['день', 'дня', 'дней']);
}
