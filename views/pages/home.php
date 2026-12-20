<?php
$_info = contacts();
$_photos = glob(dirname(__DIR__, 2) . '/public/img/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
$_hero = null;
foreach (['jpg', 'jpeg', 'png', 'webp', 'svg'] as $_x) {
    if (is_file(dirname(__DIR__, 2) . "/public/hero.$_x")) {
        $_hero = "/hero.$_x";
        break;
    }
}
$_cfg = require dirname(__DIR__, 2) . '/config/config.php';
$_map = trim((string) ($_cfg['map_embed'] ?? ''));
$_pt = $_map === '' ? $_cfg['map_point'] ?? null : null;
if ($_pt) {
    [$_lon, $_lat] = array_map('floatval', $_pt);
    $_map = "https://yandex.ru/map-widget/v1/?ll=$_lon%2C$_lat&z=16&pt=$_lon,$_lat,pm2vvl&lang=ru_RU";
}
?>
<section class="top<?= $_hero ? ' hero-bg' : ' solo' ?>"<?= $_hero ? ' style="--hero:url(\'' . e(url($_hero)) . '\')"' : '' ?>>
    <div class="hero-copy">
        <p class="eyebrow">Компьютерный клуб</p>
        <h1>Lobby King</h1>
        <p class="lead">Игровые компьютеры, VIP-комната и PlayStation 5.</p>
        <div class="hero-actions">
            <a class="btn btn-lg" href="<?= url('/booking') ?>">Выбрать место</a><a class="btn btn-lg ghost" href="#tariffs">Посмотреть тарифы</a>
        </div>
        <dl class="info">
            <div>
                <dt>Часы работы</dt>
                <dd><?= e($_info['hours'] ?? 'Круглосуточно, 24/7') ?></dd>
            </div>
            <div>
                <dt>Адрес</dt>
                <dd><?= e($_info['address']) ?></dd>
            </div>
            <div>
                <dt>Телефон</dt>
                <dd><?= e($_info['phone']) ?></dd>
            </div>
        </dl>
    </div>
</section>
<section class="sec" id="tariffs">
    <h2>Цены и бонусные минуты</h2>
    <p class="note">
        Платите только за часы брони. После оплаты брони от 3 часов вам начисляются бонусные минуты, при следующей брони они тратятся первыми.
    </p>
    <?php $_pk = bonus_table(); ?>
    <div class="tariffs">
        <?php foreach ($zones as $z): ?>
            <?php $_u = $z['price_per_hour'] * ($z['book_whole'] ? $z['seats_count'] : 1); ?>
            <article class="tariff" style="--c:<?= e($z['color']) ?>">
                <h3><?= e($z['name']) ?></h3>
                <p class="tp-price"><b><?= money($_u) ?></b> / час</p>
                <p class="tp-who">
                    <?= $z['book_whole'] ? 'вся комната на ' . (int) $z['seats_count'] . ' человек' : 'за одно место' ?>
                </p>
                <p class="tp-specs"><?= e($z['specs'] ?? '') ?></p>
                <?php if ($_pk): ?>
                    <ul class="tp-pack">
                        <li class="tp-h"><span>Пакет</span><span>Цена</span><span>Бонус</span></li>
                        <?php foreach ($_pk as $h => $m): ?>
                            <li>
                                <span><?= $h ?> <?= plural($h, ['час', 'часа', 'часов']) ?></span><b><?= money($_u * $h) ?></b><em><?= $m >= 60 && $m % 60 === 0 ? '+' . $m / 60 . ' ч' : '+' . $m . ' мин' ?></em>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if ($games): ?>
        <p class="games">Установлены: <?= e(implode(', ', $games)) ?>.</p>
    <?php endif; ?>
</section>
<?php if ($next || $ongoing || $recent): ?>
    <section class="sec tournament-home">
        <div class="section-heading">
            <div>
                <h2>Турниры клуба</h2>
                <p class="muted">
                    Участие — бесплатно или от <?= money($paidFee) ?> за команду.
                </p>
            </div>
            <a href="<?= url('/tournaments') ?>">Все турниры →</a>
        </div>
        <?php if ($ongoing): ?>
            <h3 class="subsection-title">Идут сейчас</h3>
            <?php
            $rows = array_map(fn($t) => $t + ['row_state' => 'ongoing'], $ongoing);
            require __DIR__ . '/../partials/t_rows.php';
            ?><?php endif; ?>
        <?php if ($next): ?>
            <h3 class="subsection-title">Ближайшие</h3>
            <?php
            $rows = array_map(fn($t) => $t + ['row_state' => 'upcoming'], $next);
            require __DIR__ . '/../partials/t_rows.php';
            ?><?php endif; ?>
        <?php if ($recent): ?>
            <h3 class="subsection-title">Недавно прошли</h3>
            <?php
            $rows = array_map(fn($t) => $t + ['row_state' => 'past'], $recent);
            require __DIR__ . '/../partials/t_rows.php';
            ?><?php endif; ?>
        <div class="home-social-row">
            <p class="social-hint">
                Анонсы и результаты — в соцсетях клуба и в разделе <a href="<?= url('/tournaments') ?>">«Турниры»</a>.
            </p>
            <div class="home-social-icons" aria-label="Социальные сети клуба">
                <?php foreach ($socials as $s): ?><a class="social-static-icon" href="<?= url('/') ?>" aria-label="<?= e($s['label']) ?> — главная страница Lobby King" title="<?= e($s['label']) ?>"><?= social_icon($s['key']) ?></a><?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?><?php if ($_photos): ?>
    <section class="sec">
        <h2>Клуб изнутри</h2>
        <div class="photos" data-gallery>
            <?php foreach ($_photos as $i => $f): ?>
                <button class="photo-trigger" type="button" data-photo-index="<?= (int) $i ?>" aria-label="Открыть фотографию <?= (int) $i + 1 ?>"> <img src="<?= url('/img/' . rawurlencode(basename($f))) ?>" alt="Игровая зона клуба, фотография <?= (int) $i + 1 ?>" loading="lazy"> </button>
            <?php endforeach; ?>
        </div>
        <dialog class="photo-dialog" aria-label="Просмотр фотографий клуба">
            <button class="photo-close" type="button" aria-label="Закрыть">×</button> <button class="photo-nav photo-prev" type="button" aria-label="Предыдущая фотография">‹</button> <img class="photo-dialog-img" src="" alt=""> <button class="photo-nav photo-next" type="button" aria-label="Следующая фотография">›</button>
            <p class="photo-count" aria-live="polite"></p>
        </dialog>
    </section>
<?php endif; ?>
<section class="sec">
    <h2>Как нас найти</h2>
    <div class="contact<?= $_map === '' ? ' solo' : '' ?>">
        <div class="panel">
            <dl class="info stack">
                <div>
                    <dt>Адрес</dt>
                    <dd><?= e($_info['address']) ?></dd>
                </div>
                <div>
                    <dt>Часы работы</dt>
                    <dd><?= e($_info['hours'] ?? 'Круглосуточно, 24/7') ?></dd>
                </div>
                <div>
                    <dt>Телефон</dt>
                    <dd>
                        <a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $_info['phone'])) ?>"><?= e($_info['phone']) ?></a>
                    </dd>
                </div>
            </dl>
            <?php if ($_pt): ?>
                <p style="margin:18px 0 0">
                    <a href="https://yandex.ru/maps/?pt=<?= $_lon ?>,<?= $_lat ?>&amp;z=16&amp;l=map" target="_blank" rel="noopener">Открыть в Яндекс.Картах</a>
                </p>
            <?php endif; ?>
        </div>
        <?php if ($_map !== ''): ?><iframe class="map-embed" src="<?= e($_map) ?>" title="Карта: как добраться" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe><?php endif; ?>
    </div>
</section>
<?php
$_bt = implode(
    ', ',
    array_map(fn($h, $m) => "$h ч: +$m мин", array_keys(bonus_table()), bonus_table()),
);
$_faq = [
    [
        'Как забронировать место?',
        'Откройте раздел «Бронирование», выберите дату, время и длительность, отметьте места на схеме зала и подтвердите. Для брони нужен аккаунт.',
    ],
    [
        'Как работают бонусные минуты?',
        ($_bt ? "После оплаты брони на ваш счёт начисляются минуты: $_bt. " : '') .
        'При следующей брони они тратятся первыми: автоматически добавляются к её концу, платить за них не нужно. Бонусы привязаны к аккаунту, их нельзя передать или обменять на деньги. Если бронь отменили, начисленные за неё минуты сгорают, а потраченные возвращаются.',
    ],
    [
        'Можно ли отменить бронь?',
        'Да, не позднее чем за час до начала, если она не оплачена. Оплаченную бронь отменяет администратор клуба.',
    ],
    [
        'Что будет, если я опоздаю?',
        hold_minutes()
            ? 'Неоплаченная бронь держится ' .
                hold_minutes() .
                ' минут после начала, потом места освобождаются. Оплаченная бронь остаётся за вами.'
            : 'Бронь остаётся за вами на всё время сеанса.',
    ],
    ['Как оплатить?', 'В клубе на ресепшене. Ничего заранее переводить не нужно.'],
    [
        'Можно ли попросить установить игру?',
        'Да. В бронировании есть поле «Комментарий или просьба», напишите там название игры. Администратор увидит его до вашего прихода.',
    ],
    [
        'Сколько мест можно забронировать?',
        'До 8 мест в одной брони, до 3 активных броней одновременно, на 14 дней вперёд. VIP-комната бронируется целиком.',
    ],
    ['Клуб работает ночью?', 'Да, мы открыты круглосуточно, без выходных.'],
];
?>
<section class="sec faq-sec">
    <div class="faq-head">
        <h2>Частые вопросы</h2>
    </div>
    <div class="faq">
        <?php foreach ($_faq as [$q, $a]): ?>
            <details>
                <summary><?= e($q) ?></summary>
                <p><?= e($a) ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</section>
