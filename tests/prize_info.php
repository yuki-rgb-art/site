<?php

declare(strict_types=1);
require __DIR__ . '/../app/helpers.php';

$checks = 0;
$assert = static function (bool $ok, string $message) use (&$checks): void {
    $checks++;
    if (!$ok) {
        throw new RuntimeException($message);
    }
};

$none = tournament_prize_info(['prize_type' => 'none', 'prize_first_amount' => 5000]);
$assert(!$none['has_prizes'] && $none['cash_total'] === 0.0, 'No-prize tournaments must not display awards.');

$money = tournament_prize_info([
    'prize_type' => 'money',
    'prize_first_amount' => 8000,
    'prize_second_amount' => 5000,
    'prize_third_amount' => 2000,
]);
$assert(
    $money['has_prizes'] && $money['cash_total'] === 15000.0 && count($money['awards']) === 3,
    'Cash prize fund should sum place amounts.',
);

$goods = tournament_prize_info([
    'prize_type' => 'goods',
    'prize_first_item' => 'Игровая мышь',
    'prize_second_item' => 'Сертификат',
]);
$assert(
    $goods['has_prizes'] && $goods['cash_total'] === 0.0 && count($goods['awards']) === 2,
    'Material prizes should display without a cash total.',
);

$mixed = tournament_prize_info([
    'prize_type' => 'mixed',
    'prize_first_amount' => 5000,
    'prize_first_item' => 'Гарнитура',
    'prize_second_amount' => 3000,
]);
$assert(
    $mixed['has_prizes'] && $mixed['cash_total'] === 8000.0 && count($mixed['awards']) === 2,
    'Mixed prizes should combine money and physical awards.',
);

$unknown = tournament_prize_info(['prize_type' => 'unexpected', 'prize_first_amount' => 1000]);
$assert(!$unknown['has_prizes'], 'Unknown prize type must safely fall back to none.');

echo "OK: $checks prize display checks passed.\n";
