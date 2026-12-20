<?php
$_prizeData = is_array($prizeValues ?? null) ? $prizeValues : [];
$_prizeType = (string) ($_prizeData['prize_type'] ?? 'none');
if (!in_array($_prizeType, ['none', 'money', 'goods', 'mixed'], true)) {
    $_prizeType = 'none';
}
$_prizePlaces = [1 => '1 место', 2 => '2 место', 3 => '3 место', 4 => '4 место'];
$_prizeKeys = [1 => 'first', 2 => 'second', 3 => 'third', 4 => 'fourth'];
?>
<fieldset class="admin-prizes-fieldset">
    <legend>Призовой фонд и награды</legend>
    <div>
        <label for="prize-type-<?= isset($t['id']) ? (int) $t['id'] : 'new' ?>">Тип призов</label> <select id="prize-type-<?= isset($t['id']) ? (int) $t['id'] : 'new' ?>" name="prize_type" class="prize-type-select">
            <option value="none"<?= $_prizeType === 'none' ? ' selected' : '' ?>>Без призов</option>
            <option value="money"<?= $_prizeType === 'money' ? ' selected' : '' ?>>Денежные</option>
            <option value="goods"<?= $_prizeType === 'goods' ? ' selected' : '' ?>>Материальные</option>
            <option value="mixed"<?= $_prizeType === 'mixed' ? ' selected' : '' ?>>Смешанные</option>
        </select>
    </div>
    <div class="admin-prize-grid">
        <?php foreach ($_prizePlaces as $_place => $_label): ?>
            <?php $_key = $_prizeKeys[$_place]; ?>
            <div class="admin-prize-place">
                <b><?= e($_label) ?></b>
                <div class="prize-money-field">
                    <label>Денежный приз, ₽<input type="number" name="prize_amounts[<?= $_place ?>]" min="0" max="1000000" step="50" value="<?= e($_prizeData['prize_' . $_key . '_amount'] ?? '0') ?>" inputmode="numeric"></label>
                </div>
                <div class="prize-item-field">
                    <label>Материальный приз / награда<input type="text" name="prize_items[<?= $_place ?>]" maxlength="180" value="<?= e($_prizeData['prize_' . $_key . '_item'] ?? '') ?>" placeholder="Например, игровая мышь"></label>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <small class="field-hint">Для денежных призов заполните суммы, для материальных — описание наград. Для смешанных укажите и суммы, и подарки. Можно заполнить только 1–2 места. Денежный фонд рассчитывается автоматически из сумм по местам.</small>
</fieldset>
<script>
    (() => {
        const fieldset = document.currentScript.previousElementSibling;
        if (!fieldset || !fieldset.classList.contains('admin-prizes-fieldset')) return;
        const select = fieldset.querySelector('.prize-type-select');
        const sync = () => {
            const type = select.value;
            fieldset.querySelectorAll('.prize-money-field').forEach(wrap => {
                const enabled = type === 'money' || type === 'mixed';
                wrap.hidden = !enabled;
                wrap.querySelector('input').disabled = !enabled;
            });
            fieldset.querySelectorAll('.prize-item-field').forEach(wrap => {
                const enabled = type === 'goods' || type === 'mixed';
                wrap.hidden = !enabled;
                wrap.querySelector('input').disabled = !enabled;
            });
            fieldset.querySelector('.admin-prize-grid').hidden = type === 'none';
        };
        select.addEventListener('change', sync);
        sync();
    })();
</script>
