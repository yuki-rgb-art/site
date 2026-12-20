<rect x="10" y="10" width="280" height="240" fill="#b16cff" opacity=".10" />
<rect x="290" y="10" width="300" height="240" fill="#f0b429" opacity=".08" />
<rect x="590" y="10" width="300" height="240" fill="#35c48d" opacity=".08" />
<rect x="10" y="250" width="880" height="260" fill="#4f8cff" opacity=".06" />
<?php foreach ([['#b16cff', [30, 100, 170]], ['#f0b429', [330, 400, 470]], ['#35c48d', [604, 672, 740, 808]]] as [$_c, $_xs]): ?>
    <rect
        x="<?= $_xs[0] - 8 ?>"
        y="15"
        width="<?= end($_xs) - $_xs[0] + 76 ?>"
        height="10"
        fill="#1b2030"
        stroke="<?= $_c ?>" />
    <?php foreach ($_xs as $_x): ?>
        <rect x="<?= $_x + 10 ?>" y="17" width="40" height="6" rx="1" fill="<?= $_c ?>" opacity=".85" />
    <?php endforeach; ?>
<?php endforeach; ?>
<path
    class="w"
    d="M70 510H10V10H890V510H140M10 250H290M290 10V162M290 220V250M590 10V200M790 445H890M790 445V462M790 500V510" />
<path class="win" d="M10 300V440M330 510H760" />
<path class="dr" d="M290 220H232A58 58 0 0 1 290 162M70 510V440A70 70 0 0 1 140 510M790 500H752A38 38 0 0 1 790 462" />
<g class="fur">
    <rect x="70" y="106" width="150" height="26" rx="8" />
    <rect x="620" y="150" width="240" height="44" rx="14" />
    <rect x="700" y="116" width="80" height="14" rx="4" />
    <rect x="18" y="300" width="30" height="100" rx="10" />
    <circle cx="120" cy="350" r="26" />
    <rect x="62" y="334" width="22" height="32" rx="8" />
    <rect x="156" y="334" width="22" height="32" rx="8" />
    <rect x="170" y="436" width="150" height="34" rx="4" />
    <circle cx="245" cy="488" r="12" />
    <rect x="215" y="441" width="30" height="5" rx="1" fill="#7ee8f7" />
    <rect x="838" y="270" width="44" height="150" rx="6" />
    <circle cx="815" cy="290" r="10" />
    <circle cx="815" cy="330" r="10" />
    <circle cx="815" cy="370" r="10" />
    <circle cx="815" cy="410" r="10" />
</g>
<text class="rn" x="22" y="242">VIP-комната</text>
<text class="rn" x="302" y="242">VIP</text>
<text class="rn" x="602" y="242">Приставки</text>
<text class="rn" x="22" y="290">Зона ожидания</text>
<text class="rn" x="330" y="290">Общий зал</text>
<text class="rn" x="172" y="428">Ресепшен</text>
<text class="rn" x="846" y="262">Бар</text>
<text class="rn" x="80" y="500">Вход</text>
<text class="rn" x="810" y="488">WC</text>
