<?php
$btn = fn($action, $id, $label, $ask = '') => '<form method="post"' .
    ($ask !== '' ? ' data-confirm="' . e($ask) . '"' : '') .
    '>' .
    field() .
    '<input type="hidden" name="id" value="' .
    (int) $id .
    '"><button name="action" value="' .
    $action .
    '">' .
    $label .
    '</button></form>';
?>
<h1>Админка</h1>
<div class="chips">
    <a class="chip" href="#overview">Обзор</a><a class="chip" href="#bookings">Брони</a><a class="chip" href="#history">История</a><a class="chip" href="#zones">Зоны</a><a class="chip" href="#plan-h">План зала</a><a class="chip" href="#tournaments">Турниры</a><a class="chip" href="#users">Пользователи</a>
</div>
<section id="overview" class="admin-overview">
    <div class="grid admin-stats-grid">
        <?php foreach ($stats as $k => $v): ?>
            <div class="card admin-stat-card">
                <span><?= e($k) ?></span><strong><?= e(number_format((float) $v, 0, ',', ' ')) ?><?= $k === 'Оплачено, ₽' ? ' ₽' : '' ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card admin-revenue-card">
        <div class="section-heading">
            <div>
                <h2>Поступления за 7 дней</h2>
                <p class="muted">Оплаченные бронирования и взносы за турниры</p>
            </div>
            <b><?= number_format(array_sum(array_column($revenueDays, 'amount')), 0, ',', ' ') ?> ₽</b>
        </div>
        <?php $_maxRevenue = max(1, ...array_column($revenueDays, 'amount')); ?>
        <div class="admin-revenue-chart" aria-label="График поступлений за последние семь дней">
            <?php foreach ($revenueDays as $_day): ?>
                <?php $_height = $_day['amount'] > 0 ? max(8, (int) round(($_day['amount'] / $_maxRevenue) * 100)) : 3; ?>
                <div class="admin-revenue-day">
                    <span class="admin-revenue-value"><?= $_day['amount'] > 0 ? number_format($_day['amount'], 0, ',', ' ') . ' ₽' : '—' ?></span>
                    <div class="admin-revenue-track"><i style="height:<?= $_height ?>%"></i></div>
                    <small><?= e($_day['label']) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<h2 id="bookings">Брони</h2>
<?php
if (!$bookings) {
    echo '<p>Активных броней нет.</p>';
}
?>
<?php foreach ($bookings as $b): ?>
    <div class="card line">
        <span><?= date('d.m H:i', strtotime($b['starts_at'])) ?>–<?= date('H:i', strtotime($b['ends_at'])) ?>, <b>места <?= e($b['nums']) ?></b>, <?= e($b['guest'] ?: $b['name'] . ', ' . $b['phone']) ?>, <?= $b['status'] === 'cancelled' ? '0 ₽' : (int) $b['total'] . ' ₽' ?><?= !empty($b['comment']) ? '<br><em class="cmt">Просьба: ' . e($b['comment']) . '</em>' : '' ?></span><?= ($b['paid'] ? '<b>Оплачено</b>' : $btn('paid', $b['id'], 'Принять оплату')) . (!$b['paid'] && strtotime($b['starts_at']) <= time() ? $btn('noshow', $b['id'], 'Не пришёл', 'Отметить «не пришёл»? Места освободятся.') : '') ?>
        <form method="post" class="admin-cancel-booking" data-confirm="Отменить бронь? Места освободятся.">
            <?= field() ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
            <label class="muted">Причина отмены (необязательно)<textarea name="cancel_reason" maxlength="500" rows="2" placeholder="Например: отмена по просьбе клиента"></textarea></label>
            <button name="action" value="cancel">Отменить бронь</button>
        </form>
    </div>
<?php endforeach; ?>
<h2 id="history">История броней</h2>
<form method="get" action="<?= url('/admin') ?>#history" class="search">
    <input name="q" value="<?= e($q) ?>" placeholder="Имя, телефон, email или номер места" aria-label="Поиск по броням"><label class="filter-date">С даты<input type="date" name="from" value="<?= e($from) ?>"></label><label class="filter-date">По дату<input type="date" name="to" value="<?= e($to) ?>"></label><select name="st" aria-label="Состояние брони"><?php foreach (['' => 'Все', 'upcoming' => 'Предстоящие', 'past' => 'Прошедшие', 'cancelled' => 'Отменённые', 'no_show' => 'Неявка'] as $k => $v): ?>
            <option value="<?= $k ?>"<?= $st === $k ? ' selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?></select><button>Найти</button><?php if ($q !== '' || $st !== '' || $from !== '' || $to !== ''): ?><a class="btn ghost" href="<?= url('/admin') ?>#history">Сбросить</a><?php endif; ?>
</form>
<?php
if (!$history) {
    echo '<p class="muted">Ничего не найдено.</p>';
}
?>
<?php foreach ($history as $b): ?>
    <?php
    $_end = strtotime($b['ends_at']) <= time();
    [$_cls, $_lbl] = match (true) {
        $b['status'] === 'cancelled' => ['off', 'Отменена'],
        $b['status'] === 'no_show' => ['off', 'Неявка'],
        $_end => ['', 'Прошла'],
        default => ['on', 'Активна'],
    };
    ?>
    <div class="card line">
        <span><?= date('d.m.Y H:i', strtotime($b['starts_at'])) ?>–<?= date('H:i', strtotime($b['ends_at'])) ?>, <b>места <?= e($b['nums']) ?></b>, <?= e($b['guest'] ?: $b['name'] . ', ' . $b['phone']) ?>, <?= (int) $b['total'] ?> ₽<?= !empty($b['comment']) ? '<br><em class="cmt">Просьба: ' . e($b['comment']) . '</em>' : '' ?><?= !empty($b['cancel_reason']) ? '<br><em class="cmt">Причина отмены: ' . e($b['cancel_reason']) . '</em>' : '' ?></span><span class="row"><span class="badge <?= $_cls ?>"><?= $_lbl ?></span><?= $b['paid'] && $b['status'] !== 'cancelled' ? '<span class="badge free">Оплачено</span>' : ($b['status'] === 'cancelled' ? '<span class="badge off">Сумма не учитывается</span>' : '') ?></span>
    </div>
<?php endforeach; ?><?php if (count($history) >= 100) { echo '<p class="muted">Показаны первые 100 броней. Уточните поиск.</p>'; } ?>
<h2 id="zones">Зоны</h2>
<?php foreach ($zones as $z): ?>
    <form method="post" class="card line">
        <?= field() ?><input type="hidden" name="id" value="<?= $z['id'] ?>"><input name="name" maxlength="50" aria-label="Название зоны" value="<?= e($z['name']) ?>" required><input type="color" name="color" aria-label="Цвет зоны" value="<?= e($z['color']) ?>"><input type="number" name="price" min="1" aria-label="Цена за час, ₽" value="<?= (int) $z['price_per_hour'] ?>"><button name="action" value="zone">Сохранить</button>
    </form>
<?php endforeach; ?>
<h2 id="plan-h">План зала</h2>
<p>Перетащите место мышью или пальцем, позиция сохранится сама.</p>
<svg id="plan" viewBox="0 0 900 <?= max(520, max(array_column($seats, 'y') ?: [0]) + 90) ?>">
    <defs>
        <pattern id="hatch" width="7" height="7" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
            <rect width="7" height="7" fill="#161a26" />
            <line x1="0" y1="0" x2="0" y2="7" stroke="#3a4158" stroke-width="2.5" />
        </pattern>
    </defs>
    <?php require __DIR__ . '/../partials/walls.php'; ?>
    <?php foreach ($seats as $s): ?>
        <?php $_tv = str_contains($s['specs'], 'PlayStation') || str_contains($s['zone'] ?? '', 'Консол'); $_rot = (int) ($s['rot'] ?? 0); ?>
        <g class="seat hall-seat<?= $s['status'] === 'repair' ? ' repair' : '' ?>" style="--c:<?= e($s['color']) ?>" data-id="<?= (int) $s['id'] ?>" transform="translate(<?= (int) $s['x'] ?>,<?= (int) $s['y'] ?>)">
            <rect class="pad" width="60" height="68" rx="8" />
            <g transform="rotate(<?= $_rot ?> 30 34)">
                <?php if ($_tv): ?>
                    <rect class="desk" x="2" y="2" width="56" height="12" rx="2" />
                    <rect class="mon" x="5" y="5" width="50" height="5" />
                    <path class="kbd" d="M20 22h20q9 10 3 11l-6-4H23l-6 4q-6-1 3-11z" />
                <?php else: ?>
                    <rect class="desk" x="2" y="3" width="56" height="30" rx="3" />
                    <rect class="mon" x="13" y="7" width="34" height="5" rx="1" />
                    <rect class="kbd" x="14" y="20" width="23" height="8" rx="1" />
                    <rect class="kbd" x="42" y="20" width="6" height="8" rx="3" />
                <?php endif; ?>
                <rect class="chair" x="14" y="37" width="32" height="27" rx="10" />
            </g>
            <text class="no" x="30" y="<?= $_rot === 180 ? 22 : 56 ?>"><?= (int) $s['number'] ?></text>
        </g>
    <?php endforeach; ?>
</svg>
<form method="post" class="card line">
    <?= field() ?><select name="id" aria-label="Зона"><?php foreach ($zones as $z): ?>
            <option value="<?= (int) $z['id'] ?>"><?= e($z['name']) ?></option>
        <?php endforeach; ?></select><button name="action" value="add">Добавить место</button>
</form>
<script>
    (() => {
        const s = document.getElementById('plan'),
            csrf = <?= json_encode(csrf()) ?>;
        let g, dx, dy, pos;
        const pt = e => new DOMPoint(e.clientX, e.clientY).matrixTransform(s.getScreenCTM().inverse()),
            fit = (v, a, b) => Math.min(b, Math.max(a, Math.round(v / 10) * 10)),
            fail = () => alert('Не удалось сохранить, обновите страницу');
        s.onpointerdown = e => {
            g = e.target.closest('g');
            if (!g) return;
            const p = pt(e),
                m = g.transform.baseVal[0].matrix;
            dx = p.x - m.e;
            dy = p.y - m.f;
            pos = null;
            s.setPointerCapture(e.pointerId);
        };
        s.onpointermove = e => {
            if (!g) return;
            const p = pt(e);
            pos = [fit(p.x - dx, 10, 830), fit(p.y - dy, 10, 900)];
            g.setAttribute('transform', `translate(${pos})`);
        };
        s.onpointerup = () => {
            if (g && pos)
                fetch(location.href, {
                    method: 'POST',
                    body: new URLSearchParams({ csrf, action: 'move', id: g.dataset.id, x: pos[0], y: pos[1] })
                })
                    .then(r => r.ok || fail())
                    .catch(fail);
            g = null;
        };
    })();
</script>
<h2>Места</h2>
<div class="grid">
    <?php foreach ($seats as $s): ?>
        <div class="card line">
            <span>№<?= $s['number'] ?>: <?= $s['status'] === 'repair' ? 'ремонт' : 'работает' ?></span><?= $btn('seat', $s['id'], $s['status'] === 'repair' ? 'Вернуть' : 'В ремонт') . $btn('delete', $s['id'], 'Удалить', 'Удалить место №' . (int) $s['number'] . '?') ?>
        </div>
    <?php endforeach; ?>
</div>
<h2>Новый командный турнир</h2>
<form method="post" class="card form tournament-create-form">
    <?= field() ?>
    <div>
        <label for="new-ttitle">Название турнира</label><input id="new-ttitle" name="title" maxlength="120" placeholder="Например, Lobby King Cup" required>
    </div>
    <div class="game-select-field">
        <label for="new-tgame">Игра</label>
        <div class="row">
            <select id="new-tgame" name="game"><?php foreach (array_keys(TOURNAMENT_GAMES) as $_game): ?>
                    <option data-logo="<?= e(game_logo($_game)['src']) ?>"><?= e($_game) ?></option>
                <?php endforeach; ?></select><img class="game-logo admin-game-preview" data-game-logo-preview src="<?= e(game_logo('Counter-Strike 2')['src']) ?>" alt="Логотип выбранной игры">
        </div>
    </div>
    <div>
        <label for="new-tdesc">Описание и правила</label><textarea name="description" id="new-tdesc" rows="4" placeholder="Формат, призы, правила"></textarea>
    </div>
    <div>
        <label for="new-tdate">Дата и время начала</label><input id="new-tdate" type="datetime-local" name="date" required>
    </div>
    <div>
        <label for="new-tduration">Продолжительность, часов</label><input id="new-tduration" type="number" name="duration" min="1" max="12" value="3" required>
    </div>
    <div>
        <label for="new-team-size">Размер команды</label><select id="new-team-size" name="team_size">
            <option value="5">5 на 5</option>
            <option value="6">6 на 6</option>
            <option value="2">2 на 2</option>
            <option value="3">3 на 3</option>
            <option value="4">4 на 4</option>
        </select>
    </div>
    <div>
        <label for="new-max-teams">Максимум команд</label><input id="new-max-teams" type="number" name="max_teams" min="2" max="32" value="8" required>
    </div>
    <div>
        <label for="new-bracket">Формат турнира</label><select id="new-bracket" name="bracket_type">
            <option value="single_elimination">Плей-офф на выбывание</option>
            <option value="double_elimination">Двойное выбывание (верхняя и нижняя сетки)</option>
            <option value="round_robin">Каждая команда играет с каждой</option>
        </select>
    </div>
    <div>
        <label for="new-tstream">Ссылка на трансляцию или запись</label><input id="new-tstream" type="url" name="stream_url" placeholder="https://...">
    </div>
    <div>
        <label for="new-tfee">Взнос за команду, ₽</label><input id="new-tfee" type="number" name="fee" min="0" max="100000" step="50" value="300"><small class="field-hint">300 ₽ — стандартный платный турнир. Укажите 0, чтобы сделать участие бесплатным.</small>
    </div>
    <?php
    $prizeValues = [];
    require __DIR__ . '/../partials/prize_fields.php';
    ?>
    <p class="hint">
        В двойном выбывании участвуют 4, 8, 16 или 32 команды. Для остальных форматов можно выбрать другое количество.
    </p>
    <button name="action" value="tournament">Добавить турнир</button>
</form>
<h2 id="tournaments">Командные турниры</h2>
<form method="get" action="<?= url('/admin') ?>#tournaments" class="search admin-tournament-filters">
    <select name="ts" aria-label="Статус турнира">
        <option value="">Все статусы</option>
        <?php foreach (['open' => 'Регистрация открыта', 'closed' => 'Запись закрыта', 'cancelled' => 'Отменён'] as $_key => $_label): ?>
            <option value="<?= $_key ?>"<?= $tournamentStatus === $_key ? ' selected' : '' ?>><?= $_label ?></option>
        <?php endforeach; ?></select><select name="tg" aria-label="Игра">
        <option value="">Все игры</option>
        <?php foreach (array_keys(TOURNAMENT_GAMES) as $_game): ?>
            <option value="<?= e($_game) ?>"<?= $tournamentGame === $_game ? ' selected' : '' ?>>
                <?= e($_game) ?>
            </option>
        <?php endforeach; ?></select><button>Применить</button><?php if ($tournamentStatus !== '' || $tournamentGame !== ''): ?><a class="btn ghost" href="<?= url('/admin') ?>#tournaments">Сбросить</a><?php endif; ?>
</form>
<?php if (!$tournaments): ?>
    <p class="muted">Турниры по выбранным фильтрам не найдены.</p>
<?php endif; ?><?php foreach ($tournaments as $t): ?><?php $_lbl = ['open' => 'открыта', 'closed' => 'закрыта', 'cancelled' => 'отменён'][$t['status']] ?? $t['status']; $_bracket = match ($t['bracket_type']) { 'round_robin' => 'круговой формат', 'double_elimination' => 'двойное выбывание', default => 'плей-офф', }; $_prizeInfo = tournament_prize_info($t); ?>
    <div class="card line tournament-admin-row">
        <span><b><?= e($t['title']) ?></b><small><?= e($t['game']) ?> · <?= (int) $t['team_size'] ?>×<?= (int) $t['team_size'] ?> · <?= (int) $t['team_count'] ?>/<?= (int) $t['max_teams'] ?> команд · <?= e($_bracket) ?></small><small><?= ru_date($t['starts_at']) ?> <?= date('H:i', strtotime($t['starts_at'])) ?> · <?= e($_lbl) ?></small><?php if ($_prizeInfo['has_prizes']): ?><small class="admin-prize-summary">Призы: <?= $_prizeInfo['cash_total'] > 0 ? money($_prizeInfo['cash_total']) : 'материальные награды' ?></small><?php endif; ?></span> <span class="row"><a class="btn sm" href="<?= url('/admin/tournaments/' . (int) $t['id']) ?>">Управление</a><?php if ($t['status'] !== 'cancelled') { echo $btn('close', $t['id'], $t['status'] === 'open' ? 'Закрыть запись' : 'Открыть запись') . $btn( 'tournament_cancel', $t['id'], 'Отменить', 'Отменить турнир? Все команды будут сняты.', ); } echo $btn( 'tournament_delete', $t['id'], 'Удалить', 'Удалить турнир вместе с командами, сеткой, заявками и связанными демонстрационными платежами? Это нельзя отменить.', ); ?></span>
    </div>
<?php endforeach; ?>
<h2 id="users">Пользователи</h2>
<?php foreach ($users as $u): ?>
    <div class="card line">
        <span><?= e($u['name']) ?>, <?= e($u['email']) ?><?= $u['is_blocked'] ? ' (заблокирован)' : '' ?></span><?php if ($u['role'] !== 'admin') { echo $btn( 'reset', $u['id'], 'Сбросить пароль', 'Сбросить пароль пользователя? Старый перестанет работать.', ) . $btn( 'block', $u['id'], $u['is_blocked'] ? 'Разблокировать' : 'Заблокировать', $u['is_blocked'] ? '' : 'Заблокировать пользователя? Его активные брони будут отменены.', ); } ?>
    </div>
<?php endforeach; ?>
