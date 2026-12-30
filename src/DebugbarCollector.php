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

    /** Those of the command ladybug:logged. The others take much more space */
    public const array FORMATS = ['llm', 'toon', 'text'];

    /** @var list<array{html: string, location: string|null, formats: array<string, string>}> */
    private array $dumps = [];

    public function log(mixed ...$variables): void
    {
        $this->logAt(Location::detect([strtolower(self::class.'::log'), 'ladybug_log']), ...$variables);
    }

    /**
     * Like log(), but shows the given location instead of detecting it.
     */
    public function logAt(?Location $location, mixed ...$variables): void
    {
        $ladybug = clone getLadybug();
        foreach (['log', 'logAt'] as $method) {
            $ladybug->registerHelper(self::class.'::'.$method);
        }
        $ladybug->registerHelper('ladybug_log');

        $ladybug->setFormat('html');
        $html = $ladybug->dumpAt($location, ...$variables);
        // Empty if Ladybug is silenced
        if ('' === $html) {
            return;
        }

        $formats = [];
        foreach (self::FORMATS as $format) {
            $ladybug->setFormat($format);
            $formats[$format] = $ladybug->dumpAt(null, ...$variables);
        }
        $this->dumps[] = ['html' => $html, 'location' => null !== $location ? (string) $location : null, 'formats' => $formats];
    }

    /**
     * @return array{count: int, messages: list<array{message: null, message_html: string, is_string: false, location: string|null, formats: array<string, string>}>}
     */
    #[\Override]
    public function collect(): array
    {
        return [
            'count' => count($this->dumps),
            'messages' => array_map(
                static fn(array $dump): array => [
                    'message' => null,
                    'message_html' => $dump['html'],
                    'is_string' => false,
                    'location' => $dump['location'],
                    'formats' => $dump['formats'],
                ],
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
