<?php

declare(strict_types=1);

namespace Ladybug\Laravel\Inspector;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Ladybug\Dumper;
use Ladybug\Inspector\Inspector;
use Ladybug\Node\ArrayNode;
use Ladybug\Node\CollectionNode;
use Ladybug\Node\Item;
use Ladybug\Node\Node;
use Ladybug\Node\NoteNode;
use Ladybug\Node\SummaryNode;

/**
 * Attributes and loaded relations of a model, without the internal properties of Eloquent.
 *
 * It reads the raw values, so it does not run accessors, casts nor queries.
 */
final readonly class ModelInspector implements Inspector
{
    /**
     * @param Dumper $ladybug To know its options
     */
    public function __construct(private Dumper $ladybug) {}

    #[\Override]
    public function inspect(mixed $value, \Closure $analyze): ?Node
    {
        if (!$value instanceof Model) {
            return null;
        }

        $attributes = $this->read($value, 'attributes');
        $items = [
            // Pivots change themselves when they calculate it
            new Item('table', $analyze((clone $value)->getTable())),
            new Item('attributes', $this->attributes($value, $attributes, $analyze)),
        ];

        if ($value->exists) {
            $changed = $this->changed($attributes, $this->read($value, 'original'));
            if ([] !== $changed) {
                $items[] = new Item('unsaved changes, previous values', $this->attributes($value, $changed, $analyze));
            }
        } else {
            $items[] = new Item('exists', $analyze(false));
        }

        $relations = $this->read($value, 'relations');
        if ([] !== $relations) {
            $items[] = new Item('relations', new CollectionNode('Relations', array_map(
                fn(string $name, mixed $related): Item => new Item($name, $this->relation($related, $analyze)),
                array_map(strval(...), array_keys($relations)),
                $relations,
            )));
        }

        return new SummaryNode(new CollectionNode('Model', $items));
    }

    /**
     * Property without calling any method of the model, which could change it.
     *
     * @return array<mixed>
     */
    private function read(Model $model, string $property): array
    {
        $value = get_mangled_object_vars($model)["\0*\0".$property] ?? [];

        return is_array($value) ? $value : [];
    }

    /**
     * @param array<mixed>          $attributes
     * @param \Closure(mixed): Node $analyze
     */
    private function attributes(Model $model, array $attributes, \Closure $analyze): Node
    {
        $node = $analyze($attributes);
        if (!$node instanceof ArrayNode || true !== $this->ladybug->getOption('hide_secrets')) {
            return $node;
        }

        $hidden = $model->getHidden();

        return new ArrayNode($node->length, array_map(
            static fn(Item $item): Item => in_array($item->key, $hidden, true) && !in_array($attributes[$item->key] ?? '', ['', []], true)
                ? new Item($item->key, new NoteNode('hidden'))
                : $item,
            $node->items,
        ), $node->list, $node->truncated, $node->omitted);
    }

    /**
     * Previous values of the attributes that are different.
     *
     * @param array<mixed> $attributes
     * @param array<mixed> $original
     *
     * @return array<mixed>
     */
    private function changed(array $attributes, array $original): array
    {
        $changed = [];
        foreach ($attributes as $name => $value) {
            $previous = $original[$name] ?? null;
            // The database may return '1' for 1
            $isEqual = $value === $previous || (is_scalar($value) && is_scalar($previous) && (string) $value === (string) $previous);
            if (!$isEqual) {
                $changed[$name] = $previous;
            }
        }

        return $changed;
    }

    /**
     * The models of a collection are analysed one by one, as another nesting level would omit their contents.
     *
     * @param \Closure(mixed): Node $analyze
     */
    private function relation(mixed $related, \Closure $analyze): Node
    {
        return $related instanceof Collection
            ? CollectionInspector::summarize($related, $analyze, $this->ladybug)
            : $analyze($related);
    }
}
