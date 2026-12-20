<?php
$isBooking = $kind === 'booking';
$action = $isBooking ? '/pay/booking/' . (int) $item['id'] : '/pay/' . (int) $item['id'];
?><a class="back" href="<?= url($back) ?>"><?= icon('back') ?> Вернуться назад</a>
<section class="checkout-wrap">
    <div class="checkout-main">
        <h1><?= $isBooking ? 'Оплата бронирования' : 'Оплата участия в турнире' ?></h1>
        <p class="muted">
            Выберите способ оплаты и подтвердите операцию.
        </p>

        <div class="checkout-order">
            <div>
                <span class="checkout-label"><?= $isBooking ? 'Бронирование' : 'Турнир' ?></span> <b><?= $isBooking ? 'Игровые места ' . e($item['nums']) : e($item['title']) ?></b>
                <?php if ($isBooking): ?>
                    <small><?= date('d.m.Y', strtotime($item['starts_at'])) ?> · <?= date('H:i', strtotime($item['starts_at'])) ?>–<?= date('H:i', strtotime($item['ends_at'])) ?></small>
                <?php else: ?>
                    <small>Команда: <?= e($item['team_name']) ?> · взнос за весь состав</small>
                <?php endif; ?>
            </div>
            <strong><?= money($amount) ?></strong>
        </div>

        <form method="post" action="<?= url($action) ?>" class="checkout-form">
            <?= field() ?>
            <h2>Способ оплаты</h2>
            <label class="payment-option"> <input type="radio" name="method" value="demo_card" checked> <span class="payment-label"><b>Банковская карта</b><small>Демонстрационный режим</small></span> </label> <label class="payment-option"> <input type="radio" name="method" value="demo_sbp"> <span class="payment-label"><b>СБП</b><small>Демонстрационный режим</small></span> </label>
            <button class="btn btn-lg checkout-submit" type="submit">Подтвердить оплату · <?= money($amount) ?></button> <a class="checkout-back" href="<?= url($back) ?>">Отмена и возврат назад</a>
        </form>
    </div>
</section>
