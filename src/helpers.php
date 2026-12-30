<?php

declare(strict_types=1);

use Ladybug\Laravel\Log;

if (!function_exists('ladybug_log')) {
    /**
     * Logs one or more variables to show them in Laravel Debugbar. It does nothing if Debugbar is not installed or enabled.
     */
    function ladybug_log(mixed ...$variables): void
    {
        Log::collector()?->log(...$variables);
    }
}
