<?php

declare(strict_types=1);
require __DIR__ . '/../app/services/TournamentBracketService.php';

$cases = 0;
$assert = static function (bool $condition, string $message) use (&$cases): void {
    $cases++;
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$throws = static function (callable $fn, string $message) use ($assert): void {
    try {
        $fn();
    } catch (RuntimeException) {
        $assert(true, $message);
        return;
    }
    $assert(false, $message);
};

$valid = TournamentBracketService::validatePlacements([11, 12, 13, 14], [11 => '1', 12 => '2', 13 => '3', 14 => '4']);
$assert($valid === [11 => 1, 12 => 2, 13 => 3, 14 => 4], 'Four places should be accepted.');
$partial = TournamentBracketService::validatePlacements([11, 12, 13, 14], [11 => '1', 13 => '3', 14 => '4']);
$assert($partial === [11 => 1, 13 => 3, 14 => 4], 'Partial places should be accepted.');
$throws(
    fn() => TournamentBracketService::validatePlacements([1, 2, 3, 4], [1 => '1', 2 => '1']),
    'Duplicate place must be rejected.',
);
$throws(
    fn() => TournamentBracketService::validatePlacements([1, 2, 3, 4], [1 => '5']),
    'Out-of-range place must be rejected.',
);
$throws(fn() => TournamentBracketService::validatePlacements([1, 2], [1 => ['1']]), 'Array value must be rejected.');
$throws(fn() => TournamentBracketService::validatePlacements([1, 2], [999 => '1']), 'Unknown team must be rejected.');
$throws(fn() => TournamentBracketService::validatePlacements([], []), 'Empty team list must be rejected.');

echo "OK: $cases placement checks passed.\n";
