# Pace

⏳ Pace long loops so they don't block the [ReactPHP](https://reactphp.org/) event loop

[![Latest Stable Version](https://poser.pugx.org/wyrihaximus/react-pace/v/stable.png)](https://packagist.org/packages/wyrihaximus/react-pace)
[![Total Downloads](https://poser.pugx.org/wyrihaximus/react-pace/downloads.png)](https://packagist.org/packages/wyrihaximus/react-pace/stats)
[![License](https://poser.pugx.org/wyrihaximus/react-pace/license.png)](https://packagist.org/packages/wyrihaximus/react-pace)

A loop over data in memory waits on nothing, so it holds the event loop until it ends. Until then timers run late, connections wait, and health probes time out. `Pace::over()` gives the event loop a turn after each millisecond of work.

## Install

To install via [Composer](https://getcomposer.org/), use the command below, it will automatically detect the latest version and bind it with `^`.

```sh
composer require wyrihaximus/react-pace
```

## Usage

Wrap what you loop over in `Pace::over()`, the rest of the loop stays the same:

```php
use WyriHaximus\React\Pace;

foreach (Pace::over($items) as $key => $item) {
    // Work on the item
}
```

Before each item, `Pace::over()` checks how long ago the event loop last had a turn. Once that is a millisecond or more, it schedules a [future tick](https://github.com/reactphp/event-loop#futuretick), waits for it with [`await()`](https://github.com/reactphp/async#await), and then hands you the item.

This assumes your loop runs inside a [fiber](https://www.php.net/manual/en/language.fibers.php), such as the one [`async()`](https://github.com/reactphp/async#async) starts. Then [`await()`](https://github.com/reactphp/async#await) pauses that fiber, while the event loop and your other fibers carry on until the future tick resumes it. At the top level of a script it works too: there [`await()`](https://github.com/reactphp/async#await) runs the event loop itself until that tick.

The pause has no fixed length. During a turn, the event loop runs the timers that are due and handles the connections that are ready. With nothing to do, that takes microseconds. Otherwise your loop waits for that work to finish: if it takes 50 milliseconds, so does the pause.

It takes any `iterable`, and keeps the keys. For a loop you can run, see [`examples/heartbeat.php`](examples/heartbeat.php).

## What it costs

Looping over an array without doing anything with the items takes:

| Items | Plain `foreach` | With `Pace::over()` | Of which `hrtime()` |
| ---: | ---: | ---: | ---: |
| 10 | 0.000060 ms | 0.00048 ms | 0.00021 ms |
| 100 | 0.00020 ms | 0.0036 ms | 0.0018 ms |
| 1,000 | 0.0014 ms | 0.035 ms | 0.018 ms |
| 10,000 | 0.015 ms | 0.36 ms | 0.18 ms |
| 100,000 | 0.16 ms | 3.7 ms | 1.9 ms |
| 1,000,000 | 1.9 ms | 37 ms | 19 ms |
| 10,000,000 | 19 ms | 370 ms | 190 ms |
| 100,000,000 | 197 ms | 3,715 ms | 1,931 ms |
| 1,000,000,000 | 1,959 ms | 36,958 ms | 19,017 ms |

> [!NOTE]
> A small 10-item loop makes PHP's [JIT](https://www.php.net/manual/en/opcache.configuration.php#ini.opcache.jit) compile the plain `foreach` differently.

`Pace::over()` calls [`hrtime()`](https://www.php.net/hrtime) before each item to check the clock. That takes 0.02 microseconds per item, whatever the size of the loop. The generator around your loop takes about as long, which makes it 0.04 microseconds extra per item.

The more work you do per item, the less you notice `Pace::over()`: with 1 microsecond of work per item the loop takes about 7% longer, and with 10 microseconds about 3%. That includes the turns for an idle event loop, the time it spends on other work comes on top.

> [!NOTE]
> Measured with PHP 8.4 on an Intel Core i7-14700K, in the `8.4-nts-alpine-slim` image from [`wyrihaximusnet/docker-php`](https://github.com/WyriHaximusNet/docker-php), with an idle event loop. The last two rows loop over 10,000,000 items 10 and 100 times, because an array with 1,000,000,000 integers takes 16 GB of memory. Extensions for debugging or code coverage, such as [`Xdebug`](https://xdebug.org/), make it slower.

To measure it on your own machine, run [`examples/benchmark.php`](examples/benchmark.php). It prints this table, and takes about six minutes.

## Good to know

- The event loop gets its turn between items. A single item that takes a second still blocks for a second.
- Other code runs during that turn, so anything it shares with your loop can change between two items.
- Inside an event loop callback, such as a timer or a stream listener, wrap the callback in [`async()`](https://github.com/reactphp/async#async). `Pace::over()` uses [`await()`](https://github.com/reactphp/async#await), which can't wait inside a plain callback.

## Contributing

Please see [`CONTRIBUTING.md`](CONTRIBUTING.md) for details.

## License

Copyright 2026 [Cees-Jan Kiewiet](http://wyrihaximus.net/)

<!-- vale proselint.CurlyQuotes = NO -->
<!-- vale write-good = NO -->
Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

<!-- vale neighbor.AllCapsProse = NO -->
THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
<!-- vale neighbor.AllCapsProse = yes -->
<!-- vale write-good = yes -->
<!-- vale proselint.CurlyQuotes = yes -->
