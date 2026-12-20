<div class="auth">
    <div class="panel">
        <h1><?= e($title) ?></h1>
        <p class="muted">
            <?= $reg ? 'Аккаунт нужен, чтобы бронировать места и записываться на турниры.' : 'Войдите, чтобы подтвердить бронь и управлять записями.' ?>
        </p>
        <form method="post" class="form">
            <?= field() ?>
            <?php if ($reg): ?>
                <div>
                    <label for="name">Имя</label><input id="name" name="name" autocomplete="name" placeholder="Как к вам обращаться" required>
                </div>
                <div>
                    <label for="phone">Телефон</label><input id="phone" name="phone" type="tel" autocomplete="tel" placeholder="+7 900 000-00-00" required>
                </div>
            <?php endif; ?>
            <div>
                <label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required>
            </div>
            <div>
                <label for="password">Пароль</label><input id="password" name="password" type="password" autocomplete="<?= $reg ? 'new-password' : 'current-password' ?>" placeholder="<?= $reg ? 'Не короче 8 символов' : 'Ваш пароль' ?>" required>
            </div>
            <?php if ($reg): ?>
                <p class="hint">
                    Пароль — от 8 символов. Email и телефон используются только как данные аккаунта в демонстрационном проекте: сообщения не отправляются.
                </p>
            <?php endif; ?>
            <?php if ($reg): ?><label class="check"><input type="checkbox" name="terms" value="1" required><span>Я прочитал(а) и принимаю <a href="<?= url('/terms') ?>" target="_blank" rel="noopener">пользовательское соглашение</a></span></label><?php endif; ?>
            <button class="btn-lg"><?= $reg ? 'Создать аккаунт' : 'Войти' ?></button>
        </form>
        <?php if (!$reg): ?>
            <p class="hint" style="margin-top:14px">
                В демонстрационной версии восстановление пароля не предусмотрено. После входа пароль можно изменить в профиле.
            </p>
        <?php endif; ?>
        <p class="alt">
            <?= $reg ? 'Уже есть аккаунт?' : 'Впервые у нас?' ?> <a href="<?= url($reg ? '/login' : '/register') ?><?= ($_n = safe_next($_GET['next'] ?? null)) ? '?next=' . $_n : '' ?>"><?= $reg ? 'Войти' : 'Создать аккаунт' ?></a>
        </p>
    </div>
</div>
