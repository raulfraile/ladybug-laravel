<?php

declare(strict_types=1);

namespace Ladybug\Laravel;

use DebugBar\DataCollector\AssetProvider;
use DebugBar\DataCollector\DataCollector;
use DebugBar\DataCollector\Renderable;
use DebugBar\DataCollector\Resettable;
use Ladybug\Location;

/**
 * Tab of Laravel Debugbar with the variables of ladybug_log(). Only used if Debugbar is installed.
 *
 * @internal
 */
final class DebugbarCollector extends DataCollector implements Renderable, AssetProvider, Resettable
{
    /** Debugbar resets the style of all its elements */
    private const string CSS = 'div.phpdebugbar .ladybug{flex:1;min-width:0;margin:5px}'
        .'div.phpdebugbar .ladybug span:not(.lb-note),div.phpdebugbar .ladybug a{font-weight:inherit}';

    /** @var list<string> HTML of each call */
    private array $dumps = [];

    public function log(mixed ...$variables): void
    {
        $ladybug = clone getLadybug();
        $ladybug->setFormat('html');
        $ladybug->registerHelper(self::class.'::log');
        $ladybug->registerHelper('ladybug_log');
        $this->add($ladybug->dump(...$variables));
    }

    /**
     * Like log(), but shows the given location instead of detecting it.
     */
    public function logAt(?Location $location, mixed ...$variables): void
    {
        $ladybug = clone getLadybug();
        $ladybug->setFormat('html');
        $this->add($ladybug->dumpAt($location, ...$variables));
    }

    private function add(string $dump): void
    {
        // Empty if Ladybug is silenced
        if ('' !== $dump) {
            $this->dumps[] = $dump;
        }
    }

    /**
     * @return array{count: int, messages: list<array{message: null, message_html: string, is_string: false}>}
     */
    #[\Override]
    public function collect(): array
    {
        return [
            'count' => count($this->dumps),
            'messages' => array_map(
                static fn(string $dump): array => ['message' => null, 'message_html' => $dump, 'is_string' => false],
                $this->dumps,
            ),
        ];
    }

    #[\Override]
    public function reset(): void
    {
        $this->dumps = [];
    }

    #[\Override]
    public function getName(): string
    {
        return 'ladybug';
    }

    /**
     * @return array<string, array<string, string>>
     */
    #[\Override]
    public function getWidgets(): array
    {
        return [
            'ladybug' => [
                'title' => 'Ladybug',
                'icon' => 'bug',
                'widget' => 'PhpDebugBar.Widgets.MessagesWidget',
                'map' => 'ladybug.messages',
                'default' => '[]',
            ],
            'ladybug:badge' => ['map' => 'ladybug.count', 'default' => 'null'],
        ];
    }

    /**
     * @return array{inline_css: array<string, string>}
     */
    #[\Override]
    public function getAssets(): array
    {
        return ['inline_css' => ['ladybug' => self::CSS]];
    }
}
