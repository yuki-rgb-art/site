<?php
$_free = max(0, (int) $t['max_teams'] - (int) $t['taken']);
$_paid = (float) $t['fee'] > 0;
$_teamSize = (int) $t['team_size'];
$_live =
    strtotime($t['starts_at']) <= time() &&
    strtotime($t['starts_at']) + (int) $t['duration_hours'] * 3600 > time();
$_past = strtotime($t['starts_at']) + (int) $t['duration_hours'] * 3600 <= time();
$_closed = $t['status'] !== 'open' || strtotime($t['starts_at']) < time() || !empty($rounds);
$_format = match ($t['bracket_type']) {
    'round_robin' => 'Каждая команда играет с каждой',
    'double_elimination' => 'Двойное выбывание: верхняя и нижняя сетки',
    default => 'Плей-офф на выбывание',
};
?><a class="back" href="<?= url('/tournaments') ?>"><?= icon('back') ?> Все турниры</a>
<div class="t-hero">
    <div class="card tournament-main-card">
        <div class="t-game-heading"><?= game_logo_img((string) $t['game'], 'game-logo game-logo-detail') ?></div>
        <span class="badge <?= $_paid ? 'paid' : 'free' ?>"><?= $_paid ? 'Взнос за команду' : 'Бесплатный турнир' ?></span>
        <?php if ($t['status'] === 'cancelled'): ?><span class="badge off">Отменён</span><?php elseif ($_live): ?><span class="badge live-badge">Идёт сейчас</span><?php elseif ($_past): ?><span class="badge">Завершён</span><?php endif; ?>
        <h1 style="margin-top:12px"><?= e($t['title']) ?></h1>
        <p class="muted desc"><?= nl2br(e($t['description'])) ?></p>
        <?php $_prizes = tournament_prize_info($t); ?>
        <?php if ($_prizes['has_prizes']): ?>
            <section class="tournament-prize-panel" aria-label="Призовой фонд турнира">
                <div class="tournament-prize-heading">
                    <span> <?= $_prizes['cash_total'] > 0 ? 'Денежный призовой фонд' : 'Материальные награды' ?></span><?php if ($_prizes['cash_total'] > 0): ?><strong><?= money($_prizes['cash_total']) ?></strong><?php endif; ?>
                </div>
                <div class="tournament-prize-awards">
                    <?php foreach ($_prizes['awards'] as $_award): ?>
                        <article class="tournament-prize-award place-<?= (int) $_award['place'] ?>">
                            <span class="prize-place-label"><?= e($_award['label']) ?></span>
                            <?php if ($_award['amount'] > 0): ?><b class="prize-money"><?= money($_award['amount']) ?></b><?php endif; ?>
                            <?php if ($_award['item'] !== ''): ?><span class="prize-item"><?= e($_award['item']) ?></span><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
        <div class="facts">
            <div class="fact"><span>Игра</span><b><?= e($t['game']) ?></b></div>
            <div class="fact"><span>Формат команды</span><b><?= $_teamSize ?>×<?= $_teamSize ?></b></div>
            <div class="fact">
                <span>Дата и время</span><b><?= ru_date($t['starts_at']) ?>, <?= date('H:i', strtotime($t['starts_at'])) ?></b>
            </div>
            <div class="fact"><span>Продолжительность</span><b><?= (int) $t['duration_hours'] ?> ч.</b></div>
            <div class="fact"><span>Система</span><b><?= e($_format) ?></b></div>
            <div class="fact"><span>Команды</span><b><?= (int) $t['taken'] ?> из <?= (int) $t['max_teams'] ?></b></div>
            <div class="fact"><span>Взнос за команду</span><b><?= $_paid ? money($t['fee']) : 'Бесплатно' ?></b></div>
        </div>
        <div class="team-capacity">
            <div class="team-capacity-label"><span>Заявки от команд</span><b><?= $_free ?> свободно</b></div>
            <?= slots((int) $t['taken'], (int) $t['max_teams']) ?>
        </div>
        <?php if (!empty($t['result_summary'])): ?>
            <div class="t-result-panel">
                <b>Итоги турнира</b>
                <p><?= e($t['result_summary']) ?></p>
            </div>
        <?php endif; ?>
        <?php if (!empty($t['stream_url'])): ?>
            <p class="stream-action">
                <a class="btn" href="<?= e($t['stream_url']) ?>" target="_blank" rel="noopener noreferrer"><?= $_past ? 'Смотреть запись турнира' : 'Смотреть турнир' ?> ↗</a>
            </p>
        <?php endif; ?>
    </div>
    <div class="panel team-register-panel">
        <?php if ($_past || $t['status'] === 'cancelled'): ?>
            <h3><?= $t['status'] === 'cancelled' ? 'Турнир отменён' : 'Турнир завершён' ?></h3>
            <p class="muted">Регистрация закрыта. Посмотрите другие командные турниры клуба.</p>
            <a class="btn ghost" style="width:100%" href="<?= url('/tournaments') ?>">Все турниры</a>
        <?php elseif ($mine): ?>
            <h3>Ваша команда участвует</h3>
            <p class="muted"><b><?= e($mine['name']) ?></b> зарегистрирована на этот турнир.</p>
            <?php if ($_paid && ($myRegistration['status'] ?? '') === 'pending'): ?>
                <div class="checkout-pending">
                    <b>Осталось подтвердить участие</b><span>Взнос за команду: <?= money($t['fee']) ?>. Оплата доступна в течение 15 минут после регистрации.</span><a class="btn" href="<?= url('/checkout/tournament/' . (int) $t['id']) ?>">Перейти к оплате</a>
                </div>
            <?php elseif (!$_paid || ($myRegistration['status'] ?? '') === 'confirmed'): ?>
                <span class="badge free">Участие подтверждено<?= $_paid ? ' · оплачено' : '' ?></span>
            <?php endif; ?>
            <?php if (!empty($rounds)): ?>
                <p class="muted">Сетка уже доступна ниже на странице.</p>
            <?php elseif ($_closed): ?>
                <p class="muted">Регистрация закрыта, ожидайте формирования сетки.</p>
            <?php endif; ?>
            <?php if (!$_closed && empty($rounds)): ?>
                <form
                    method="post"
                    action="<?= url('/tournaments/' . (int) $t['id'] . '/cancel') ?>"
                    data-confirm="Снять команду с турнира?">
                    <?= field() ?><button class="btn ghost" style="width:100%">Снять команду</button>
                </form>
            <?php endif; ?>
        <?php elseif (!$_free || $_closed): ?>
            <h3>Регистрация закрыта</h3>
            <p class="muted">Свободных мест может не остаться или организатор уже завершил набор команд.</p>
            <a class="btn ghost" style="width:100%" href="<?= url('/tournaments') ?>">Другие турниры</a>
        <?php elseif (!$me): ?>
            <h3>Заявка от команды</h3>
            <p class="muted">Капитан входит в аккаунт и подаёт заявку от имени всей команды.</p>
            <div class="stack">
                <a class="btn btn-lg" href="<?= url('/login?next=/tournaments/' . (int) $t['id']) ?>">Войти как капитан</a> <a class="btn ghost" href="<?= url('/register?next=/tournaments/' . (int) $t['id']) ?>">Создать аккаунт</a>
            </div>
        <?php else: ?>
            <h3>Зарегистрировать команду</h3>
            <p class="muted">
                Капитан: <b><?= e($me['name']) ?></b>. Укажите название команды и игровые ники всех участников.
            </p>
            <form method="post" class="form team-signup-form">
                <?= field() ?>
                <div>
                    <label for="team_name">Название команды</label><input id="team_name" name="team_name" maxlength="32" minlength="2" pattern="[A-Za-zА-Яа-яЁё0-9][A-Za-zА-Яа-яЁё0-9 _.\-]{1,31}" placeholder="Например, North Wolves" autocomplete="off" required><small class="field-hint">2–32 символа: буквы, цифры, пробел, точка, дефис или подчёркивание.</small>
                </div>
                <fieldset class="roster-fields">
                    <legend>Состав команды · <?= $_teamSize ?> игроков</legend>
                    <?php for ($_player = 0; $_player < $_teamSize; $_player++): ?>
                        <label class="roster-field" for="player-nick-<?= $_player ?>"><span><?= $_player === 0 ? 'Игровой ник капитана' : 'Игровой ник игрока ' . ($_player + 1) ?></span><input id="player-nick-<?= $_player ?>" name="player_names[]" type="text" minlength="2" maxlength="24" pattern="[A-Za-zА-Яа-яЁё0-9][A-Za-zА-Яа-яЁё0-9_. \-]{1,23}" placeholder="Например, Player<?= $_player + 1 ?>" autocomplete="off" required></label>
                    <?php endfor; ?>
                </fieldset>
                <p class="field-hint">
                    Каждый ник — от 2 до 24 символов. Повторяющиеся ники, ссылки и произвольный текст не принимаются.
                </p>
                <?php if ($_paid): ?>
                    <p class="hint">
                        Взнос <?= money($t['fee']) ?> за всю команду. После регистрации его можно будет оплатить на сайте.
                    </p>
                <?php else: ?>
                    <p class="hint">Участие бесплатное. После отправки заявки команда появится в списке участников.</p>
                <?php endif; ?>
                <button class="btn-lg" style="width:100%">Зарегистрировать команду</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($teams): ?>
    <section class="sec team-list-section">
        <div class="section-heading">
            <div>
                <h2>Команды турнира</h2>
                <p class="muted">Каждый состав состоит из <?= $_teamSize ?> игроков.</p>
            </div>
            <span class="muted"><?= count($teams) ?> команд<?= plural(count($teams), ['а', 'ы', '']) ?></span>
        </div>
        <div class="team-list-grid">
            <?php foreach ($teams as $team): ?>
                <article class="team-card">
                    <div class="team-card-top">
                        <span class="team-number">#<?= (int) $team['id'] ?></span>
                        <h3><?= e($team['name']) ?></h3>
                    </div>
                    <p class="muted team-captain">Капитан: <?= e($team['captain_name']) ?></p>
                    <details>
                        <summary>Состав команды</summary>
                        <ol class="team-roster-list">
                            <?php foreach (team_roster_items((string) $team['roster']) as $_playerIndex => $_playerName): ?>
                                <li>
                                    <span class="player-number">Игрок <?= (int) $_playerIndex + 1 ?></span><b class="player-nick"><?= e($_playerName) ?></b>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </details>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
<?php if ($placements): ?>
    <section class="sec final-placements-section">
        <div class="section-heading">
            <div>
                <h2>Итоговые места</h2>
                <p class="muted">Результаты турнира по итоговому распределению команд.</p>
            </div>
        </div>
        <div class="table-scroll">
            <table class="standings-table final-placements-table">
                <thead>
                    <tr>
                        <th>Место</th>
                        <th>Команда</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($placements as $_team): ?>
                        <tr>
                            <td><b><?= (int) $_team['final_place'] ?> место</b></td>
                            <td><b><?= e($_team['name']) ?></b></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php if ($t['bracket_type'] === 'round_robin' && $standings): ?>
    <section class="sec standings-section">
        <div class="section-heading">
            <div>
                <h2>Турнирная таблица</h2>
                <p class="muted">За победу начисляется 3 очка. При равенстве учитывается разница счёта.</p>
            </div>
        </div>
        <div class="table-scroll">
            <table class="standings-table">
                <thead>
                    <tr>
                        <th>Место</th>
                        <th>Команда</th>
                        <th>И</th>
                        <th>В</th>
                        <th>П</th>
                        <th>Счёт</th>
                        <th>Очки</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($standings as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><b><?= e($row['name']) ?></b></td>
                            <td><?= (int) $row['played'] ?></td>
                            <td><?= (int) $row['wins'] ?></td>
                            <td><?= (int) $row['losses'] ?></td>
                            <td><?= (int) $row['scored'] ?>:<?= (int) $row['conceded'] ?></td>
                            <td><b><?= (int) $row['points'] ?></b></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php if ($rounds): ?>
    <section class="sec bracket-section">
        <div class="section-heading">
            <div>
                <h2><?= $t['bracket_type'] === 'round_robin' ? 'Расписание матчей' : 'Турнирная сетка' ?></h2>
                <p class="muted"><?= e($_format) ?>. Результаты обновляются организатором клуба.</p>
            </div>
        </div>
        <?php foreach ($rounds as $side => $sideRounds): ?>
            <?php if ($side === 'winners'): ?>
                <h3 class="bracket-side-title">Верхняя сетка</h3>
            <?php elseif ($side === 'losers'): ?>
                <h3 class="bracket-side-title">Нижняя сетка</h3>
            <?php elseif ($side === 'grand_final'): ?>
                <h3 class="bracket-side-title">Гранд-финал</h3>
            <?php endif; ?>
            <div class="bracket-rounds">
                <?php foreach ($sideRounds as $round): ?>
                    <div class="bracket-round">
                        <h3><?= e($round['label']) ?></h3>
                        <?php foreach ($round['matches'] as $match): ?>
                            <?php $_bye = $match['winner_team_id'] && (!$match['team1_id'] || !$match['team2_id']); ?>
                            <article class="match-card<?= $match['status'] === 'completed' ? ' is-complete' : '' ?>">
                                <div class="match-number">Матч <?= (int) $match['match_no'] ?></div>
                                <div class="match-team<?= $match['winner_team_id'] == $match['team1_id'] && $match['winner_team_id'] ? ' winner' : '' ?>">
                                    <span><?= e($match['team1_name'] ?: 'Ожидает команду') ?></span><?php if ($match['score1'] !== null): ?><b><?= (int) $match['score1'] ?></b><?php endif; ?>
                                </div>
                                <div class="match-team<?= $match['winner_team_id'] == $match['team2_id'] && $match['winner_team_id'] ? ' winner' : '' ?>">
                                    <span><?= e($match['team2_name'] ?: ($_bye ? 'Свободный проход' : 'Ожидает команду')) ?></span><?php if ($match['score2'] !== null): ?><b><?= (int) $match['score2'] ?></b><?php endif; ?>
                                </div>
                                <?php if ($_bye): ?><small class="match-status">Команда проходит дальше автоматически</small><?php elseif ($match['status'] === 'completed'): ?><small class="match-status">Матч завершён</small><?php else: ?><small class="match-status">Матч ожидает проведения</small><?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php elseif ($teams && !$_past): ?>
    <section class="sec bracket-empty">
        <h2>Турнирная сетка</h2>
        <p class="muted">Организатор сформирует сетку после окончания регистрации команд.</p>
    </section>
<?php endif; ?>
