<?php
$_me = user();
$_nav = ['/' => 'Главная', '/booking' => 'Бронирование', '/tournaments' => 'Турниры'];
$_here = fn(string $p) => $p === '/' ? ROUTE_PATH === '/' : str_starts_with(ROUTE_PATH, $p);
$_body = preg_replace('/[^a-z]/', '', explode('/', ROUTE_PATH)[1] ?? '') ?: 'home';
?>
<!DOCTYPE html>
<html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= e($title ?? 'Страница не найдена') ?> — Lobby King</title>
        <meta
            name="description"
            content="Lobby King — компьютерный клуб: мощные ПК, VIP-комната, консоли и турниры. Выберите место на схеме зала и забронируйте онлайн.">
        <meta name="theme-color" content="#0c0e16">
        <link rel="icon" type="image/svg+xml" href="<?= BASE ?>/brand/icon.svg">
        <link rel="icon" type="image/png" sizes="512x512" href="<?= BASE ?>/brand/icon.png">
        <link rel="apple-touch-icon" href="<?= BASE ?>/brand/icon.png">
        <script>
            window.BASE = <?= json_encode(BASE) ?>;
        </script>
        <link
            rel="preload"
            as="font"
            type="font/woff2"
            crossorigin
            href="<?= BASE ?>/fonts/pt-sans-cyrillic-400-normal.woff2">
        <link
            rel="preload"
            as="font"
            type="font/woff2"
            crossorigin
            href="<?= BASE ?>/fonts/oswald-cyrillic-600-normal.woff2">
        <link
            rel="stylesheet"
            href="<?= BASE ?>/css/style.css?v=<?= filemtime(dirname(__DIR__, 2) . '/public/css/style.css') ?>">
        <script src="<?= BASE ?>/js/site.js" defer></script>
    </head>
    <body class="page-<?= $_body ?>">
        <header class="site-header">
            <div class="wrap bar">
                <a class="logo" href="<?= url('/') ?>" aria-label="Lobby King — на главную"><img src="<?= BASE ?>/brand/logo.svg?v=<?= filemtime(dirname(__DIR__, 2) . '/public/brand/logo.svg') ?>" alt="Lobby King" width="187" height="44"></a> <button class="burger" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="nav"><span></span><span></span><span></span></button>
                <nav id="nav" aria-label="Основное меню">
                    <?php foreach ($_nav as $_p => $_t): ?><a href="<?= url($_p) ?>"<?= $_here($_p) ? ' class="on" aria-current="page"' : '' ?>><?= $_t ?></a><?php endforeach; ?><?php if ($_me): ?><a href="<?= url('/profile') ?>" class="<?= $_here('/profile') ? 'on' : '' ?>">Профиль</a><?php else: ?><a href="<?= url('/login') ?>" class="cta">Войти</a><?php endif; ?>
                </nav>
            </div>
        </header>
        <main class="wrap">
            <?php if (!empty($_SESSION['flash'])): ?>
                <?php $_m = (string) $_SESSION['flash']; ?>
                <div class="flash <?= ($_SESSION['flash_kind'] ?? 'err') === 'ok' ? 'ok' : 'err' ?>" role="status">
                    <span><?= e($_m) ?></span><button type="button" class="flash-x" aria-label="Закрыть">×</button>
                </div>
                <?php unset($_SESSION['flash'], $_SESSION['flash_kind']); ?><?php endif; ?><?php if (!empty($_SESSION['clear_pick'])): ?><?php unset($_SESSION['clear_pick']); ?>
                <script>
                    try {
                        sessionStorage.removeItem('pick');
                    } catch (e) {}
                </script>
            <?php endif; ?>
