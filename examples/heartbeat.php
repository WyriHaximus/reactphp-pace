<?php

declare(strict_types=1);

use React\EventLoop\Loop;
use WyriHaximus\React\Pace;

require __DIR__ . '/../vendor/autoload.php';

$heartbeat = Loop::addPeriodicTimer(0.1, static function (): void {
    echo 'Still alive', PHP_EOL;
});

$sum = 0;
foreach (Pace::over(range(1, 5_000_000)) as $number) { // Loop over the range itself and the heartbeat stops
    $sum += $number;
}

echo $sum, PHP_EOL;

Loop::cancelTimer($heartbeat);
