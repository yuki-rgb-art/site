<?php
$_bal = bonus_balance((int) $u['id']);
$_rk = player_rank((float) $hours);
$_live = fn($b) => $b['status'] === 'active' && strtotime($b['ends_at']) > time();
$upcoming = array_reverse(array_values(array_filter($bookings, $_live)));
$history = array_values(array_filter($bookings, fn($b) => !$_live($b)));
$_wd = ['вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб'];
$_since = ru_date($u['created_at']) . ' ' . date('Y', strtotime($u['created_at']));
$_avatar = (string) ($u['avatar'] ?? '');
$_avatarUrl = preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $_avatar)
    ? url('/uploads/avatars/' . $_avatar)
    : null;
?>
<div class="pf" data-tabs>
    <section class="pf-hero">
        <div class="pf-cover" aria-hidden="true"></div>
        <div class="pf-head">
            <div class="pf-avatar" aria-label="Фотография профиля">
                <?php if ($_avatarUrl): ?><img src="<?= e($_avatarUrl) ?>" alt="Аватар пользователя"><?php else: ?><span><?= e(initials($u['name'])) ?></span><?php endif; ?>
            </div>
            <div class="pf-id">
                <h1>
                    <?= e($u['name']) ?><?php if ($u['role'] === 'admin'): ?><span class="badge on">Администратор</span><?php endif; ?>
                </h1>
                <p class="pf-meta"><span><?= e($u['email']) ?></span><span>В клубе с <?= $_since ?></span></p>
            </div>
            <div class="pf-actions">
                <form method="post" action="<?= url('/logout') ?>">
                    <?= field() ?><button class="btn ghost">Выйти</button>
                </form>
            </div>
        </div>
        <div class="pf-rank">
            <div class="pf-rank-top">
                <span class="pf-rank-name"><?= icon('crown') ?><?= e($_rk['name']) ?></span> <span class="pf-rank-note"><?= $_rk['next_name'] ? 'До уровня «' . e($_rk['next_name']) . '» ещё ' . hours_fmt($_rk['left']) . ' ч игры' : 'Высший уровень — вы король лобби' ?></span>
            </div>
            <div
                class="pf-bar"
                role="progressbar"
                aria-label="Прогресс до следующего уровня"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="<?= $_rk['pct'] ?>">
                <i style="width:<?= max(3, $_rk['pct']) ?>%"></i>
            </div>
            <ol class="pf-tiers" aria-label="Уровни по сыгранным часам">
                <?php foreach (PLAYER_RANKS as $i => [$_n, $_from]): ?>
                    <li class="<?= $i + 1 < $_rk['level'] ? 'done' : ($i + 1 === $_rk['level'] ? 'now' : '') ?>">
                        <?= e($_n) ?><small><?= $_from ?> ч</small>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>

    <div class="pf-stats">
        <div class="pf-stat glow">
            <span class="k"><?= icon('crown') ?>Бонусные минуты</span><b><?= $_bal ?></b><small><?= $_bal ? 'Спишутся первыми при брони' : 'Начисляются за брони от 3 часов' ?></small>
        </div>
        <div class="pf-stat">
            <span class="k"><?= icon('clock') ?>Сыграно часов</span><b><?= hours_fmt((float) $hours) ?></b><small>по завершённым броням</small>
        </div>
        <div class="pf-stat">
            <span class="k"><?= icon('monitor') ?>Броней</span><b><?= count($bookings) ?></b><small><?= $upcoming ? 'активных: ' . count($upcoming) : 'активных нет' ?></small>
        </div>
        <div class="pf-stat">
            <span class="k"><?= icon('trophy') ?>Турниров</span><b><?= (int) $cups ?></b><small>с подтверждённым участием</small>
        </div>
    </div>

    <div class="pf-tabs" role="tablist" aria-label="Разделы профиля">
        <button type="button" role="tab" data-tab="bookings" aria-selected="true">Брони<span class="n"><?= count($upcoming) ?></span></button> <button type="button" role="tab" data-tab="tournaments" aria-selected="false">Турниры<span class="n"><?= count($mine) ?></span></button> <button type="button" role="tab" data-tab="settings" aria-selected="false">Настройки</button>
    </div>

    <section class="pf-pane" data-pane="bookings" role="tabpanel">
        <h2 class="pf-h">Ближайшие брони</h2>
        <?php if (!$upcoming): ?>
            <div class="empty pf-empty">
                <span class="pf-empty-ic"><?= icon('monitor') ?></span><b>Активных броней нет</b>Выберите место на схеме зала — бронь появится здесь.<a class="btn" href="<?= url('/booking') ?>">Выбрать место</a>
            </div>
        <?php else: ?>
            <div class="pf-list">
                <?php foreach ($upcoming as $b): ?>
                    <?php
                    $_t = strtotime($b['starts_at']);
                    $_h = (strtotime($b['ends_at']) - $_t) / 3600;
                    ?>
                    <article class="pf-ticket">
                        <div class="pf-stub">
                            <em><?= $_wd[(int) date('w', $_t)] ?></em><b><?= date('j', $_t) ?></b><span><?= RU_MONTHS[(int) date('n', $_t) - 1] ?></span>
                        </div>
                        <div class="pf-t-body">
                            <div class="pf-t-top">
                                <div>
                                    <div class="pf-time">
                                        <?= date('H:i', $_t) ?>–<?= date('H:i', strtotime($b['ends_at'])) ?><small><?= hours_fmt($_h) ?> ч</small>
                                    </div>
                                    <?php if ($_eta = when_text($b['starts_at'], $b['ends_at'])): ?>
                                        <div class="pf-eta"><?= $_eta ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="pf-sum"><?= money($b['total']) ?></div>
                            </div>
                            <div class="pf-seats">
                                <span>Места</span><?php foreach (explode(',', $b['nums']) as $_n): ?><span class="pf-seat"><?= (int) $_n ?></span><?php endforeach; ?>
                            </div>
                            <?php if (!empty($b['bonus_used']) || !empty($b['bonus_earned'])): ?>
                                <div class="pf-tags">
                                    <?php if (!empty($b['bonus_used'])): ?><span class="badge on">Бонус в этой брони: +<?= (int) $b['bonus_used'] ?> мин</span><?php endif; ?>
                                    <?php if (!empty($b['bonus_earned'])): ?><span class="badge free">Начислено бонусных минут: <?= (int) $b['bonus_earned'] ?></span><?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($b['comment'])): ?>
                                <p class="pf-note">Ваш комментарий: <?= e($b['comment']) ?></p>
                            <?php endif; ?>
                            <?php if (!$b['paid'] && ($_dl = pay_deadline($b))): ?>
                                <p class="pf-note">Оплатите до <b><?= $_dl ?></b>, иначе места освободятся.</p>
                            <?php endif; ?>
                            <div class="b-actions">
                                <?php if ($b['paid']): ?><span class="badge free">Оплачено</span>
                                <?php else: ?>
                                    <?php if (test_payments_enabled()): ?><a class="btn sm" href="<?= url('/checkout/booking/' . (int) $b['id']) ?>">Оплатить на сайте</a><?php else: ?><span class="badge paid">Оплата в клубе</span><?php endif; ?>
                                    <form method="post" action="<?= url('/profile') ?>" class="inline-form">
                                        <?= field() ?><button class="btn ghost sm" name="cancel" value="<?= (int) $b['id'] ?>" data-confirm="Отменить бронь?">Отменить</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <h2 class="pf-h">История</h2>
        <?php if (!$history): ?>
            <div class="empty"><b>Здесь пока пусто</b>Завершённые и отменённые брони будут храниться тут.</div>
        <?php else: ?>
            <div class="pf-hist">
                <?php foreach ($history as $b): ?>
                    <?php $_t = strtotime($b['starts_at']); ?>
                    <div class="pf-row">
                        <span class="d"><?= ru_date($b['starts_at']) ?><small><?= date('Y', $_t) ?></small></span> <span class="t"><?= date('H:i', $_t) ?>–<?= date('H:i', strtotime($b['ends_at'])) ?></span> <span class="s">Места: <?= e(str_replace(',', ', ', $b['nums'])) ?></span> <span class="m"><?= money($b['total']) ?></span>
                        <?php if ($b['status'] === 'cancelled'): ?><span class="badge off">Отменена</span><?php elseif ($b['status'] === 'no_show'): ?><span class="badge off">Неявка</span><?php else: ?><span class="badge">Завершена</span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="pf-pane" data-pane="tournaments" role="tabpanel">
        <h2 class="pf-h">Мои турниры</h2>
        <?php if (!$mine): ?>
            <div class="empty pf-empty">
                <span class="pf-empty-ic"><?= icon('trophy') ?></span><b>Вы пока не записаны</b>Посмотрите ближайшие турниры и займите место.<a class="btn" href="<?= url('/tournaments') ?>">К турнирам</a>
            </div>
        <?php else: ?>
            <div class="pf-list">
                <?php foreach ($mine as $t): ?>
                    <a class="pf-tcard" href="<?= url('/tournaments/' . (int) $t['id']) ?>"> <span class="pf-tic"><?= game_logo_img((string) $t['game'], 'game-logo game-logo-profile') ?></span> <span class="pf-tn"><b><?= e($t['title']) ?></b><small><?= e($t['game']) ?> · <?= ru_date($t['starts_at']) ?>, <?= date('H:i', strtotime($t['starts_at'])) ?></small></span> <span class="badge <?= $t['my'] === 'confirmed' ? 'free' : 'paid' ?>"><?= $t['my'] === 'confirmed' ? 'Участие подтверждено' : 'Ждёт оплаты' ?></span> </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="pf-pane" data-pane="settings" role="tabpanel">
        <div class="pf-settings">
            <div class="panel pf-avatar-panel">
                <div class="pf-avatar-panel-head">
                    <div class="pf-avatar-preview" data-avatar-preview>
                        <?php if ($_avatarUrl): ?><img src="<?= e($_avatarUrl) ?>" alt="Текущая фотография профиля"><?php else: ?><span><?= e(initials($u['name'])) ?></span><?php endif; ?>
                    </div>
                    <div>
                        <h3>Фотография профиля</h3>
                        <p class="hint">JPG, PNG или WebP. До 2 МБ. Квадратные фотографии выглядят лучше.</p>
                    </div>
                </div>
                <form
                    method="post"
                    action="<?= url('/profile') ?>"
                    enctype="multipart/form-data"
                    class="pf-avatar-form">
                    <?= field() ?> <input type="hidden" name="upload_avatar" value="1">
                    <div>
                        <label for="avatar-file">Выберите изображение</label><input id="avatar-file" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required data-avatar-input>
                        <p class="hint" data-avatar-feedback role="status">Фотография появится здесь до сохранения.</p>
                    </div>
                    <button type="submit">Загрузить фотографию</button>
                </form>
                <?php if ($_avatarUrl): ?>
                    <form method="post" action="<?= url('/profile') ?>" class="pf-avatar-remove">
                        <?= field() ?><button class="btn ghost sm" name="remove_avatar" value="1" data-confirm="Удалить фотографию профиля?">Удалить фотографию</button>
                    </form>
                <?php endif; ?>
            </div>
            <form method="post" class="panel form">
                <?= field() ?>
                <div>
                    <h3>Личные данные</h3>
                    <p class="hint">Имя и телефон видит администратор клуба при брони.</p>
                </div>
                <div>
                    <label for="pname">Имя</label><input id="pname" name="name" value="<?= e($u['name']) ?>" autocomplete="name" required>
                </div>
                <div>
                    <label for="pphone">Телефон</label><input id="pphone" name="phone" value="<?= e($u['phone']) ?>" autocomplete="tel" required>
                </div>
                <div><label for="pmail">Email</label><input id="pmail" value="<?= e($u['email']) ?>" disabled></div>
                <button>Сохранить</button>
            </form>
            <form method="post" class="panel form">
                <?= field() ?>
                <div>
                    <h3>Смена пароля</h3>
                    <p class="hint">Новый пароль — от 8 символов.</p>
                </div>
                <div>
                    <label for="pold">Старый пароль</label><input id="pold" type="password" name="old" autocomplete="current-password" required>
                </div>
                <div>
                    <label for="pnew">Новый пароль</label><input id="pnew" type="password" name="new" autocomplete="new-password" placeholder="Не короче 8 символов" required>
                </div>
                <button>Сменить пароль</button>
            </form>
            <div class="panel pf-doc">
                <h3>Документы</h3>
                <p>
                    <?= !empty($u['terms_accepted_at']) ? 'Пользовательское соглашение принято ' . ru_date($u['terms_accepted_at']) . ' ' . date('Y', strtotime($u['terms_accepted_at'])) . '.' : 'Правила пользования сайтом и клубом.' ?>
                </p>
                <a class="btn ghost sm" href="<?= url('/terms') ?>">Открыть соглашение</a>
            </div>
        </div>
    </section>

</div>
