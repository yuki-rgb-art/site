<?php

declare(strict_types=1);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = '';
if (PHP_SAPI !== 'cli-server') {
    $pub = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $base =
        $pub !== '' && ($path === $pub || str_starts_with($path, "$pub/"))
            ? $pub
            : preg_replace('#/public$#', '', $pub);
}
define('BASE', $base);
$path = substr($path, strlen($base)) ?: '/';
define('ROUTE_PATH', $path);
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}
$root = dirname(__DIR__);
$config = require "$root/config/config.php";
date_default_timezone_set($config['timezone']);
require "$root/config/db.php";
require "$root/app/router.php";
require "$root/app/helpers.php";
require "$root/app/services/PaymentService.php";
require "$root/app/services/TournamentBracketService.php";
foreach (glob("$root/app/controllers/*.php") as $file) {
    require $file;
}
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => is_https(),
    'path' => BASE !== '' ? BASE . '/' : '/',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf(), (string) ($_POST['csrf'] ?? ''))) {
    http_response_code(419);
    exit('Сессия устарела, обновите страницу.');
}

$router = new Router();
$router->get('/', [HomeController::class, 'index']);
$router->get('/terms', [PageController::class, 'terms']);
foreach (['login', 'register'] as $p) {
    $router->get("/$p", [AuthController::class, $p . 'Form']);
    $router->post("/$p", [AuthController::class, $p]);
}
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/booking', [BookingController::class, 'index']);
$router->get('/api/seats', [BookingController::class, 'busy']);
$router->post('/booking', [BookingController::class, 'store']);
$router->get('/profile', [ProfileController::class, 'index']);
$router->post('/profile', [ProfileController::class, 'update']);
$router->get('/checkout/booking/{id}', [PaymentController::class, 'bookingCheckout']);
$router->post('/pay/booking/{id}', [PaymentController::class, 'payBooking']);
$router->get('/checkout/tournament/{id}', [PaymentController::class, 'tournamentCheckout']);
$router->get('/tournaments', [TournamentController::class, 'index']);
$router->get('/tournaments/{id}', [TournamentController::class, 'show']);
$router->post('/pay/{id}', [PaymentController::class, 'pay']);
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/admin/tournaments/{id}', [AdminController::class, 'editTournament']);
$router->post('/admin', [AdminController::class, 'action']);
$router->post('/tournaments/{id}', [TournamentController::class, 'join']);
$router->post('/tournaments/{id}/cancel', [TournamentController::class, 'leave']);

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], $path);
} catch (DbException $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<p style="font:16px sans-serif;padding:2em">' . e($e->getMessage()) . '</p>';
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo 'Ошибка базы данных. Проверьте, что MySQL запущен и настройки в config/config.php верны.';
}
