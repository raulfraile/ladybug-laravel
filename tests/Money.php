<?php

declare(strict_types=1);

namespace Ladybug\Laravel\Tests;

final readonly class Money
{
    public function __construct(public int $amount) {}
}
