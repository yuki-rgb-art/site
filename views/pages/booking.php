<?php
$_z = [];
foreach ($seats as $s) {
    $_z[(int) $s['zone_id']] = [
        'name' => $s['zone'],
        'color' => $s['color'],
        'price' => (int) $s['price'],
    ];
}
$_vh = max(520, $seats ? max(array_column($seats, 'y')) + 90 : 0);
$_hrs = [1 => '1 час', 2 => '2 часа', 3 => '3 часа', 4 => '4 часа', 5 => '5 часов'];
$_in = !empty($_me);
$_bal = $_in && ($_me['role'] ?? '') !== 'admin' ? bonus_balance((int) $_me['id']) : 0;
?>
<div class="page-head">
    <h1>Бронирование мест</h1>
</div>

<form
    method="post"
    id="form"
    data-auth="<?= $_in ? 1 : 0 ?>"
    data-balance="<?= (int) $_bal ?>"
    data-admin="<?= ($_me['role'] ?? '') === 'admin' ? 1 : 0 ?>">
    <?= field() ?><input type="hidden" name="seats" id="ids">
    <div class="book">
        <div class="book-main">
            <div class="panel">
                <div class="when">
                    <div class="field">
                        <label for="date">Дата</label><input type="date" name="date" id="date" required>
                    </div>
                    <div class="field">
                        <label for="time">Начало</label><select name="time" id="time"><?php for ($h = 0; $h < 24; $h++) { echo "<option value=\"$h:00\">" . sprintf('%02d', $h) . ':00</option>'; } ?></select>
                    </div>
                    <div class="field">
                        <label for="hours">Длительность</label><select name="hours" id="hours"><?php foreach ($_hrs as $i => $t) { echo "<option value=\"$i\">$t" . (bonus_minutes($i) ? ' (бонус +' . bonus_minutes($i) . ' мин)' : '') . '</option>'; } ?></select>
                    </div>
                </div>
                <?php if (($_me['role'] ?? '') === 'admin'): ?>
                    <div class="field">
                        <label for="guest">Гость с улицы или по телефону</label><input id="guest" name="guest" maxlength="80" placeholder="Имя и телефон">
                    </div>
                <?php endif; ?>
                <div class="quick">
                    <button type="button" class="chip" data-day="0">Сегодня</button><button type="button" class="chip" data-day="1">Завтра</button><button type="button" class="chip" data-day="2">Послезавтра</button>
                </div>
            </div>

            <div class="panel">
                <div class="hall-head">
                    <div class="legend" aria-label="Обозначения">
                        <span><i class="sw"></i>Свободно</span><span><i class="sw s-on"></i>Выбрано</span><span><i class="sw s-busy"></i>Занято</span><span><i class="sw s-repair"></i>На ремонте</span>
                    </div>
                    <div class="zlegend">
                        <?php foreach ($_z as $z): ?><span class="zl" style="--c:<?= e($z['color']) ?>"><i></i><?= e($z['name']) ?> <b><?= $z['price'] ?>&nbsp;₽/ч</b></span><?php endforeach; ?>
                    </div>
                </div>
                <div class="hall-scroll">
                    <svg class="map" id="map" viewBox="0 0 900 <?= $_vh ?>" role="group" aria-label="План зала">
                        <defs>
                            <pattern
                                id="hatch"
                                width="7"
                                height="7"
                                patternUnits="userSpaceOnUse"
                                patternTransform="rotate(45)">
                                <rect width="7" height="7" fill="#161a26" />
                                <line x1="0" y1="0" x2="0" y2="7" stroke="#3a4158" stroke-width="2.5" />
                            </pattern>
                        </defs>
                        <?php require __DIR__ . '/../partials/walls.php'; ?>
                        <?php foreach ($seats as $s): ?>
                            <?php
                            $_tv = str_contains($s['specs'], 'PlayStation') || str_contains($s['zone'], 'Консол');
                            $_rot = (int) $s['rot'];
                            ?>
                            <g
                                class="seat<?= $s['status'] === 'repair' ? ' repair' : '' ?>"
                                style="--c:<?= e($s['color']) ?>"
                                transform="translate(<?= (int) $s['x'] ?>,<?= (int) $s['y'] ?>)"
                                tabindex="0"
                                role="checkbox"
                                aria-checked="false"
                                data-id="<?= (int) $s['id'] ?>"
                                data-num="<?= (int) $s['number'] ?>"
                                data-zone="<?= e($s['zone']) ?>"
                                data-specs="<?= e($s['specs']) ?>"
                                data-color="<?= e($s['color']) ?>"
                                data-price="<?= (int) $s['price'] ?>"
                                data-room="<?= $s['whole'] ? (int) $s['zone_id'] : '' ?>">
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
                                <text class="no" x="30" y="<?= $_rot === 180 ? 22 : 56 ?>">
                                    <?= (int) $s['number'] ?>
                                </text>
                            </g>
                        <?php endforeach; ?>
                    </svg>
                </div>
                <p class="hint-scroll">Схема шире экрана — проведите по ней пальцем вправо и влево.</p>
            </div>
        </div>

        <aside class="book-side">
            <div class="panel summary">
                <h2>Ваша бронь <button type="button" class="clear" id="clear" hidden>Сбросить</button></h2>
                <p class="sum-when" id="when"></p>
                <ul class="sel-list" id="sel" aria-live="polite"></ul>
                <p class="sel-empty" id="empty">
                    Нажмите на свободное место на схеме. VIP-комната бронируется целиком.
                </p>
                <?php if ($_bal): ?>
                    <p class="bonus">Бонусных минут на счёте: <b><?= $_bal ?></b>. Мы добавим их к концу этой брони.</p>
                <?php endif; ?>
                <div class="field" style="margin:12px 0">
                    <label for="comment">Комментарий или просьба</label><textarea name="comment" id="comment" rows="2" maxlength="200" style="min-height:64px" placeholder="Например: установите Minecraft"></textarea>
                </div>
                <div class="sum-total"><span>Итого</span><b id="total">0 ₽</b></div>
                <p class="msg" id="msg" aria-live="polite"></p>
                <button type="button" class="peek" id="peek" aria-expanded="false" aria-controls="sel" disabled><span id="peek-t">Выберите места</span><?= icon('chevron') ?></button> <button id="go" disabled><span class="go-long">Выберите места</span><span class="go-short">Далее</span></button>
                <?php if (hold_minutes()): ?>
                    <p class="note">
                        Бронь без оплаты держится <?= hold_minutes() ?> мин после начала, затем места освобождаются.
                    </p>
                <?php endif; ?>
                <?php if (!$_in): ?>
                    <p class="note">
                        Вы не вошли в аккаунт — выбор сохранится. Войдите при подтверждении, и места останутся отмеченными. <a href="<?= url('/login?next=/booking') ?>">Войти</a> · <a href="<?= url('/register?next=/booking') ?>">Регистрация</a>
                    </p>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</form>
<div class="tip" id="tip" role="tooltip"></div>
<script src="<?= BASE ?>/js/booking.js"></script>
