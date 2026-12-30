<?php

declare(strict_types=1);

namespace Ladybug\Laravel\Tests;

use Ladybug\Inspector\Inspector;
use Ladybug\Node\Node;
use Ladybug\Node\SummaryNode;

final class MoneyInspector implements Inspector
{
    #[\Override]
    public function inspect(mixed $value, \Closure $analyze): ?Node
    {
        return $value instanceof Money ? new SummaryNode($analyze($value->amount.' EUR')) : null;
    }
}
