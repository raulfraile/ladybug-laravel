<?php

declare(strict_types=1);

namespace Ladybug\Laravel;

use Fruitcake\LaravelDebugbar\LaravelDebugbar;

/**
 * Finds where to log variables. It works without Debugbar, unlike the collector, which extends one of its classes.
 *
 * @internal
 */
final class Log
{
    /**
     * Collector of the current application, or null if Debugbar is not installed or enabled.
     */
    public static function collector(): ?DebugbarCollector
    {
        $app = app();

        return class_exists(LaravelDebugbar::class)
            && $app->bound(LaravelDebugbar::class)
            && $app->bound(DebugbarCollector::class)
            && $app->make(LaravelDebugbar::class)->isEnabled()
                ? $app->make(DebugbarCollector::class)
                : null;
    }
}
