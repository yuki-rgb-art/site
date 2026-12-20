<a class="back" href="<?= url('/admin') ?>#tournaments"><?= icon('back') ?> В админку</a>
<h1>Турнир «<?= e($t['title']) ?>»</h1>
<?php if ($t['status'] === 'cancelled'): ?>
    <p class="muted">Турнир отменён. Он остаётся в архиве, но новые команды зарегистрироваться не могут.</p>
<?php endif; ?>
<form method="post" action="<?= url('/admin') ?>" class="panel form wide tournament-edit-form">
    <?= field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
    <h2>Параметры турнира</h2>
    <div>
        <label for="ttitle">Название</label><input id="ttitle" name="title" value="<?= e($t['title']) ?>" maxlength="120" required>
    </div>
    <div class="game-select-field">
        <label for="tgame">Игра</label>
        <div class="row">
            <select id="tgame" name="game"><?php foreach (array_keys(TOURNAMENT_GAMES) as $game): ?>
                    <option data-logo="<?= e(game_logo($game)['src']) ?>"<?= $t['game'] === $game ? ' selected' : '' ?>>
                        <?= e($game) ?>
                    </option>
                <?php endforeach; ?></select><img class="game-logo admin-game-preview" data-game-logo-preview src="<?= e(game_logo((string) $t['game'])['src']) ?>" alt="Логотип выбранной игры">
        </div>
    </div>
    <div>
        <label for="tdesc">Описание и правила</label><textarea id="tdesc" name="description" rows="5"><?= e($t['description']) ?></textarea>
    </div>
    <div>
        <label for="tdate">Дата и время начала</label><input id="tdate" type="datetime-local" name="date" value="<?= date('Y-m-d\TH:i', strtotime($t['starts_at'])) ?>" required>
    </div>
    <div>
        <label for="tduration">Продолжительность, часов</label><input id="tduration" type="number" name="duration" min="1" max="12" value="<?= (int) $t['duration_hours'] ?>" required>
    </div>
    <div>
        <label for="team-size">Размер команды</label><select id="team-size" name="team_size"><?php foreach ([2, 3, 4, 5, 6, 7, 8, 9, 10] as $n): ?>
                <option value="<?= $n ?>"<?= (int) $t['team_size'] === $n ? ' selected' : '' ?>>
                    <?= $n ?> на <?= $n ?>
                </option>
            <?php endforeach; ?></select>
    </div>
    <div>
        <label for="max-teams">Максимум команд</label><input id="max-teams" type="number" name="max_teams" min="2" max="32" value="<?= (int) $t['max_teams'] ?>" required>
    </div>
    <div>
        <label for="bracket-type">Система проведения</label><select id="bracket-type" name="bracket_type">
            <option value="single_elimination"<?= $t['bracket_type'] === 'single_elimination' ? ' selected' : '' ?>>
                Плей-офф на выбывание
            </option>
            <option value="double_elimination"<?= $t['bracket_type'] === 'double_elimination' ? ' selected' : '' ?>>
                Двойное выбывание (верхняя и нижняя сетки)
            </option>
            <option value="round_robin"<?= $t['bracket_type'] === 'round_robin' ? ' selected' : '' ?>>
                Каждая команда играет с каждой
            </option>
        </select>
    </div>
    <div>
        <label for="tresult">Итоги турнира (необязательно)</label><input id="tresult" name="result_summary" maxlength="500" value="<?= e($t['result_summary'] ?? '') ?>" placeholder="Например: победитель — North Wolves">
    </div>
    <div>
        <label for="tstream">Ссылка на трансляцию или запись</label><input id="tstream" type="url" name="stream_url" maxlength="255" value="<?= e($t['stream_url'] ?? '') ?>" placeholder="https://...">
    </div>
    <div>
        <label for="tfee">Взнос за команду, ₽ (0 — бесплатно)</label><input id="tfee" type="number" name="fee" min="0" max="100000" step="50" value="<?= (float) $t['fee'] ?>">
    </div>
    <?php
    $prizeValues = $t;
    require __DIR__ . '/../partials/prize_fields.php';
    ?>
    <p class="hint">
        Для двойного выбывания нужны 4, 8, 16 или 32 команды. Размер состава нельзя изменить после регистрации команд. Лимит нельзя сделать меньше уже зарегистрированного количества команд. Взнос указан за всю команду, оплата демонстрационная — через администратора клуба.
    </p>
    <button name="action" value="tournament_save">Сохранить параметры</button>
</form>

<section class="sec admin-team-section">
    <div class="section-heading">
        <div>
            <h2>Команды</h2>
            <p class="muted">Зарегистрированные составы: <?= count($teams) ?> из <?= (int) $t['max_teams'] ?>.</p>
        </div>
    </div>
    <form method="post" action="<?= url('/admin') ?>" class="panel form wide team-admin-form">
        <?= field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
        <h3>Добавить команду вручную</h3>
        <div>
            <label for="team-name">Название команды</label><input id="team-name" name="team_name" minlength="2" maxlength="32" pattern="[A-Za-zА-Яа-яЁё0-9][A-Za-zА-Яа-яЁё0-9 _.\-]{1,31}" autocomplete="off" required>
        </div>
        <div>
            <label for="captain-name">Капитан</label><input id="captain-name" name="captain_name" minlength="2" maxlength="60" pattern="[A-Za-zА-Яа-яЁё][A-Za-zА-Яа-яЁё .'-]{1,59}" required>
        </div>
        <fieldset class="roster-fields admin-roster-fields">
            <legend>Игровые ники · <?= (int) $t['team_size'] ?> игроков</legend>
            <?php for ($_player = 0; $_player < (int) $t['team_size']; $_player++): ?>
                <label class="roster-field" for="admin-player-nick-<?= $_player ?>"><span><?= $_player === 0 ? 'Ник капитана' : 'Ник игрока ' . ($_player + 1) ?></span><input id="admin-player-nick-<?= $_player ?>" name="player_names[]" type="text" minlength="2" maxlength="24" pattern="[A-Za-zА-Яа-яЁё0-9][A-Za-zА-Яа-яЁё0-9_. \-]{1,23}" autocomplete="off" required></label>
            <?php endfor; ?>
        </fieldset>
        <p class="field-hint">У каждого игрока должен быть уникальный игровой ник длиной 2–24 символа.</p>
        <button name="action" value="team_add">Добавить команду</button>
    </form>
    <?php if ($teams): ?>
        <div class="team-list-grid admin-team-grid">
            <?php foreach ($teams as $team): ?>
                <article class="team-card">
                    <div class="team-card-top">
                        <h3><?= e($team['name']) ?></h3>
                        <span class="team-number">#<?= (int) $team['id'] ?></span>
                    </div>
                    <p class="muted team-captain">Капитан: <?= e($team['captain_name']) ?></p>
                    <details>
                        <summary>Посмотреть состав</summary>
                        <ol class="team-roster-list">
                            <?php foreach (team_roster_items((string) $team['roster']) as $_playerIndex => $_playerName): ?>
                                <li>
                                    <span class="player-number">Игрок <?= (int) $_playerIndex + 1 ?></span><b class="player-nick"><?= e($_playerName) ?></b>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </details>
                    <form
                        method="post"
                        action="<?= url('/admin') ?>"
                        data-confirm="Снять команду? Текущая сетка будет удалена.">
                        <?= field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="team_id" value="<?= (int) $team['id'] ?>"><button class="btn ghost sm" name="action" value="team_remove">Снять команду</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty">
            Пока нет зарегистрированных команд. Добавьте команды вручную или дождитесь заявок капитанов.
        </div>
    <?php endif; ?>
</section>

<section class="sec admin-bracket-section">
    <div class="section-heading">
        <div>
            <h2>Турнирная сетка и результаты</h2>
            <p class="muted">
                После набора команд сформируйте сетку. Повторная генерация удалит текущие результаты матчей.
            </p>
        </div>
    </div>
    <form
        method="post"
        action="<?= url('/admin') ?>"
        data-confirm="Сформировать сетку заново? Существующие результаты матчей будут удалены.">
        <?= field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button name="action" value="bracket_generate"<?= count($teams) < 2 ? ' disabled' : '' ?>>Сформировать / обновить сетку</button>
    </form>
    <?php if ($matches): ?>
        <div class="admin-matches">
            <?php $lastSide = null; ?>
            <?php foreach ($matchGroups as $group): ?>
                <?php if ($group['side'] !== $lastSide): ?>
                    <?php if ($lastSide !== null): ?>
                    </div>
                <?php endif; ?>
                <?php if ($group['side'] === 'winners'): ?>
                    <h3 class="bracket-side-title">Верхняя сетка</h3>
                <?php elseif ($group['side'] === 'losers'): ?>
                    <h3 class="bracket-side-title">Нижняя сетка</h3>
                <?php elseif ($group['side'] === 'grand_final'): ?>
                    <h3 class="bracket-side-title">Гранд-финал</h3>
                <?php endif; ?>
                <div class="admin-bracket-side">
                    <?php $lastSide = $group['side']; ?>
                <?php endif; ?>
                <div class="admin-match-round">
                    <h3><?= e($group['label']) ?></h3>
                    <?php foreach ($group['matches'] as $match): ?>
                        <article class="admin-match-card">
                            <div class="admin-match-title">
                                <b>Матч <?= (int) $match['match_no'] ?></b><span class="badge <?= $match['status'] === 'completed' ? 'free' : '' ?>"><?= $match['status'] === 'completed' ? 'Завершён' : 'Ожидает' ?></span>
                            </div>
                            <?php if ($match['team1_id'] && $match['team2_id']): ?>
                                <form method="post" action="<?= url('/admin') ?>" class="match-score-form">
                                    <?= field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="match_id" value="<?= (int) $match['id'] ?>"> <label><?= e($match['team1_name']) ?><input type="number" name="score1" min="0" max="99" value="<?= $match['score1'] !== null ? (int) $match['score1'] : '' ?>" required></label> <label><?= e($match['team2_name']) ?><input type="number" name="score2" min="0" max="99" value="<?= $match['score2'] !== null ? (int) $match['score2'] : '' ?>" required></label> <button class="btn sm" name="action" value="match_result">Сохранить счёт</button>
                                </form>
                            <?php elseif ($match['winner_team_id']): ?>
                                <p class="muted">
                                    <?= e($match['winner_name'] ?? 'Команда') ?> проходит дальше автоматически.
                                </p>
                            <?php else: ?>
                                <p class="muted">Ожидает результатов предыдущих матчей.</p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php else: ?>
    <div class="empty">Сетка ещё не сформирована.</div>
<?php endif; ?>
</section>

<?php if ($teams && $t['bracket_type'] !== 'round_robin'): ?>
<section class="sec admin-placements-section">
    <div class="section-heading">
        <div>
            <h2>Итоговые места команд</h2>
            <p class="muted">
                Назначьте места после завершения турнира. Отдельный матч за 3-е место проводить не обязательно — просто укажите, какая команда заняла 3-е и 4-е место.
            </p>
        </div>
    </div>
    <form method="post" action="<?= url('/admin') ?>" class="panel admin-placements-form">
        <?= field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
        <div class="admin-placement-list">
            <?php foreach ($teams as $team): ?>
                <label class="admin-placement-row"><span><b><?= e($team['name']) ?></b><small>Капитан: <?= e($team['captain_name']) ?></small></span><select name="placements[<?= (int) $team['id'] ?>]" aria-label="Итоговое место команды <?= e($team['name']) ?>">
                    <option value="">Место не указано</option>
                    <?php for ($_place = 1; $_place <= count($teams); $_place++): ?>
                        <option value="<?= $_place ?>"<?= (int) ($team['final_place'] ?? 0) === $_place ? ' selected' : '' ?>>
                            <?= $_place ?> место
                        </option>
                    <?php endfor; ?></select></label>
            <?php endforeach; ?>
        </div>
        <p class="field-hint">
            Одно место можно назначить только одной команде. Необязательно заполнять все места сразу.
        </p>
        <button name="action" value="placements_save">Сохранить итоговые места</button>
    </form>
</section>
<?php elseif ($teams && $t['bracket_type'] === 'round_robin'): ?>
<p class="hint">В круговом формате итоговые места рассчитываются автоматически по очкам и разнице счёта.</p>
<?php endif; ?>
