<?php $_f = ['all' => 'Все', 'free' => 'Бесплатные', 'paid' => 'Платные']; ?>
<div class="page-head">
    <h1>Турниры Lobby King</h1>
</div>
<div class="filters" role="group" aria-label="Фильтр турниров">
    <?php foreach ($_f as $k => $v): ?><a class="chip<?= $filter === $k ? ' on' : '' ?>" href="?filter=<?= $k ?>"<?= $filter === $k ? ' aria-current="true"' : '' ?>><?= $v ?></a><?php endforeach; ?>
</div>
<section class="sec tournament-group">
    <div class="section-heading">
        <div>
            <h2>Ближайшие турниры</h2>
            <p class="muted">Запись на предстоящие соревнования.</p>
        </div>
    </div>
    <?php if (!$list): ?>
        <div class="empty"><b>Ближайших турниров пока нет</b>Загляните в раздел текущих и прошедших событий.</div>
    <?php else: ?><?php $rows = $list; require __DIR__ . '/../partials/t_rows.php'; ?><?php if ($pages > 1): ?>
            <nav class="pager" aria-label="Страницы">
                <?php for ($i = 1; $i <= $pages; $i++): ?><?php if ($i === $page): ?><span aria-current="page"><?= $i ?></span><?php else: ?><a href="?filter=<?= e($filter) ?>&amp;page=<?= $i ?>"><?= $i ?></a><?php endif; ?><?php endfor; ?>
            </nav>
        <?php endif; ?><?php endif; ?>
</section>
<section class="sec tournament-group">
    <div class="section-heading">
        <div>
            <h2>Идут сейчас</h2>
            <p class="muted">Соревнования, которые проходят в клубе в данный момент.</p>
        </div>
        <span class="live-dot-label">● В процессе</span>
    </div>
    <?php if (!$ongoing): ?>
        <div class="empty"><b>Сейчас турниров нет</b>Следите за расписанием — ближайшие события появятся здесь.</div>
    <?php else: ?><?php $rows = $ongoing; require __DIR__ . '/../partials/t_rows.php'; ?><?php endif; ?>
</section>
<section class="sec tournament-group">
    <div class="section-heading">
        <div>
            <h2>Прошедшие турниры</h2>
            <p class="muted">Архив соревнований и опубликованные результаты.</p>
        </div>
    </div>
    <?php if (!$past): ?>
        <div class="empty">
            <b>Завершённых турниров пока нет</b>После проведения соревнование появится в этом разделе.
        </div>
    <?php else: ?><?php $rows = $past; require __DIR__ . '/../partials/t_rows.php'; ?><?php endif; ?>
</section>
<section class="social-tournament">
    <div>
        <p class="eyebrow">Lobby King · новости и матчи</p>
        <h2>Следите за турнирами в соцсетях</h2>
        <p>Анонсы, ход соревнований, фотографии и итоговые результаты — на площадках клуба.</p>
    </div>
    <div class="social-actions" aria-label="Социальные сети клуба">
        <?php foreach ($socials as $s): ?><a class="social-button" href="<?= url('/') ?>" aria-label="<?= e($s['label']) ?> — главная страница Lobby King" title="<?= e($s['label']) ?>"><?= social_icon($s['key']) ?><span><?= e($s['label']) ?></span></a><?php endforeach; ?>
    </div>
</section>
