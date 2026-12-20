</main>
<footer class="site-footer">
<div class="wrap foot">
    <div>
        <a class="logo" href="<?= url('/') ?>"><img src="<?= BASE ?>/brand/logo.svg?v=<?= filemtime(dirname(__DIR__, 2) . '/public/brand/logo.svg') ?>" alt="Lobby King" width="187" height="44"></a>
        <p>Игровой клуб с мощными ПК, VIP-комнатой и консолями. Выбирайте место на схеме зала и приходите играть.</p>
    </div>
    <div>
        <h4>Контакты</h4>
        <ul>
            <li><?= e(contacts()['address']) ?></li>
            <li><?= e(contacts()['hours'] ?? 'Круглосуточно, 24/7') ?></li>
            <li>
                <a href="tel:<?= e(preg_replace('/[^+0-9]/', '', contacts()['phone'])) ?>"><?= e(contacts()['phone']) ?></a>
            </li>
        </ul>
    </div>
    <div>
        <h4>Разделы</h4>
        <ul>
            <li><a href="<?= url('/') ?>">Главная</a></li>
            <li><a href="<?= url('/booking') ?>">Бронирование</a></li>
            <li><a href="<?= url('/tournaments') ?>">Турниры</a></li>
            <li><a href="<?= url('/terms') ?>">Пользовательское соглашение</a></li>
        </ul>
    </div>
    <div>
        <h4>Мы в соцсетях</h4>
        <div class="footer-socials" aria-label="Социальные сети клуба">
            <?php foreach (social_links() as $s): ?><a class="social-icon-link" href="<?= url('/') ?>" aria-label="<?= e($s['label']) ?> — главная страница Lobby King" title="<?= e($s['label']) ?>"><span class="social-icon-box"><?= social_icon($s['key']) ?></span><span><?= e($s['label']) ?></span></a><?php endforeach; ?>
        </div>
    </div>
</div>
<div class="footer-copy">
    <div class="wrap">© 2026 Lobby King. Все права защищены.</div>
</div>
</footer>
</body>
</html>
