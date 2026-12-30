<?php

declare(strict_types=1);

namespace Ladybug\Laravel\Inspector;

use Illuminate\Support\Collection;
use Ladybug\Dumper;
use Ladybug\Inspector\Inspector;
use Ladybug\Node\CollectionNode;
use Ladybug\Node\Item;
use Ladybug\Node\Node;
use Ladybug\Node\SummaryNode;

/**
 * Items of the collections of Laravel. Lazy collections are not supported, as reading them may run queries.
 */
final readonly class CollectionInspector implements Inspector
{
    /**
     * @param Dumper $ladybug To know its options
     */
    public function __construct(private Dumper $ladybug) {}

    #[\Override]
    public function inspect(mixed $value, \Closure $analyze): ?Node
    {
        return $value instanceof Collection ? new SummaryNode(self::summarize($value, $analyze, $this->ladybug)) : null;
    }

    /**
     * @internal
     *
     * @param Collection<array-key, mixed> $collection
     * @param \Closure(mixed): Node        $analyze
     */
    public static function summarize(Collection $collection, \Closure $analyze, Dumper $ladybug): CollectionNode
    {
        $all = $collection->all();
        $limit = $ladybug->getOption('max_items');
        $shown = is_int($limit) && $limit > 0 ? array_slice($all, 0, $limit, true) : $all;
        $isList = array_is_list($all);

        $items = [];
        foreach ($shown as $key => $item) {
            $items[] = new Item($isList ? null : $key, $analyze($item));
        }

        return new CollectionNode('Collection ('.count($all).')', $items, count($all) - count($items));
    }
}
