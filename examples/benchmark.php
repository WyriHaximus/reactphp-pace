<?php

declare(strict_types=1);

use WyriHaximus\React\Pace;

require __DIR__ . '/../vendor/autoload.php';

ini_set('memory_limit', '-1'); // The largest array needs more than PHP's default of 128 MB

$wrappers = [
    'plain' => static fn (array $items): array => $items,
    // Pace::over() without hrtime(): the difference is what hrtime() takes
    'withoutClock' => static function (array $items): Generator {
        foreach ($items as $key => $item) {
            yield $key => $item;
        }
    },
    'paced' => Pace::over(...),
];

$median = static function (array $times): float {
    sort($times);

    return $times[intdiv(count($times), 2)] / 1e6;
};

$format = static fn (float $milliseconds): string => number_format($milliseconds, max(0, 1 - (int) floor(log10($milliseconds)))) . ' ms';

echo '| Items | Plain `foreach` | With `Pace::over()` | Of which `hrtime()` |', PHP_EOL;
echo '| ---: | ---: | ---: | ---: |', PHP_EOL;

foreach ([10, 100, 1_000, 10_000, 100_000, 1_000_000, 10_000_000, 100_000_000, 1_000_000_000] as $count) {
    $items = range(1, min($count, 10_000_000)); // An array with 1,000,000,000 integers takes 16 GB of memory, so loop over a smaller one more often
    $loops = intdiv($count, count($items));
    $times = [];
    for ($run = 0; $run < max(3, min(1_001, 1_000_000_000 / $count)); $run++) {
        foreach ($wrappers as $name => $wrapper) {
            $iterables = array_map($wrapper, array_fill(0, $loops, $items));
            $start     = hrtime(true);
            foreach ($iterables as $iterable) {
                foreach ($iterable as $item) {
                    continue;
                }
            }

            $times[$name][] = hrtime(true) - $start;
        }
    }

    ['plain' => $plain, 'withoutClock' => $withoutClock, 'paced' => $paced] = array_map($median, $times);

    echo '| ', implode(' | ', [number_format($count), $format($plain), $format($paced), $format($paced - $withoutClock)]), ' |', PHP_EOL;
}
