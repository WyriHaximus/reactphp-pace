<?php

declare(strict_types=1);

namespace WyriHaximus\React;

use Generator;

use function hrtime;
use function React\Async\await;
use function WyriHaximus\React\futurePromise as futureTick;

/**
 * A loop over data in memory waits on nothing, so it would hold the event loop until it ends. Going through this hands
 * the event loop a turn after each millisecond of work, for health probes, timers and connections.
 *
 * @api
 */
final class Pace
{
    /** One millisecond: long enough to get work done, short enough for timers and connections to not notice */
    private const int NANOSECONDS_BETWEEN_TURNS = 1_000_000;

    /**
     * @param iterable<K, V> $items
     *
     * @return Generator<K, V>
     *
     * @template K
     * @template V
     */
    public static function over(iterable $items): Generator
    {
        $since = hrtime(true);
        foreach ($items as $key => $item) {
            if (hrtime(true) - $since >= self::NANOSECONDS_BETWEEN_TURNS) {
                await(futureTick());
                $since = hrtime(true);
            }

            yield $key => $item;
        }
    }
}
