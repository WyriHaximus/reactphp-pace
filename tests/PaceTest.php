<?php

declare(strict_types=1);

namespace WyriHaximus\Tests\React;

use ArrayIterator;
use ArrayObject;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use React\EventLoop\Loop;
use RuntimeException;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;
use WyriHaximus\React\Pace;

use function array_fill;
use function array_unique;
use function count;
use function hrtime;
use function iterator_to_array;

final class PaceTest extends AsyncTestCase
{
    /** @return iterable<string, array{iterable<string, int>}> */
    public static function iterables(): iterable
    {
        yield 'array' => [['a' => 1, 'b' => 2]];
        yield 'iterator' => [new ArrayIterator(['a' => 1, 'b' => 2])];
        yield 'generator' => [(static fn (): Generator => yield from ['a' => 1, 'b' => 2])()];
    }

    /** @param iterable<string, int> $items */
    #[Test]
    #[DataProvider('iterables')]
    public function keepsKeysAndValues(iterable $items): void
    {
        self::assertSame(['a' => 1, 'b' => 2], iterator_to_array(Pace::over($items), true));
    }

    #[Test]
    public function nothingToLoopOver(): void
    {
        self::assertSame([], iterator_to_array(Pace::over([]), true));
    }

    #[Test]
    public function passesOnWhatTheIterableThrows(): void
    {
        self::expectException(RuntimeException::class);

        iterator_to_array(Pace::over((static function (): Generator {
            yield 1;

            throw new RuntimeException('Out of items');
        })()), true);
    }

    #[Test]
    public function givesTheEventLoopATurnAfterEachMillisecondOfWork(): void
    {
        self::assertSame([0, 1, 2], $this->turns([2_000_000, 2_000_000, 2_000_000]));
    }

    #[Test]
    public function keepsGoingWithinAMillisecond(): void
    {
        self::assertLessThan(1_000, count(array_unique($this->turns(array_fill(0, 10_000, 0)))));
    }

    #[Test]
    public function letsTimersFire(): void
    {
        $fired = new ArrayObject();
        Loop::addTimer(0.001, static fn () => $fired->append(true));
        foreach (Pace::over(array_fill(0, 5, 2_000_000)) as $nanoseconds) {
            $this->work($nanoseconds);
        }

        self::assertCount(1, $fired);
    }

    /**
     * @param list<int> $work The nanoseconds to work on each item
     *
     * @return list<int> For each item, the earlier items after which the event loop got a turn
     */
    private function turns(array $work): array
    {
        $handled = new ArrayObject();
        $turns   = [];
        foreach (Pace::over($work) as $nanoseconds) {
            $turns[] = count($handled);
            Loop::futureTick(static fn () => $handled->append(true));
            $this->work($nanoseconds);
        }

        return $turns;
    }

    /** Busy, like a loop over data in memory */
    private function work(int $nanoseconds): void
    {
        $end = hrtime(true) + $nanoseconds;
        do {
            $now = hrtime(true);
        } while ($now < $end);
    }
}
