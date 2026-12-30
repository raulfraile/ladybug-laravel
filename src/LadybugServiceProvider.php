<?php

declare(strict_types=1);

namespace Ladybug\Laravel;

use Fruitcake\LaravelDebugbar\LaravelDebugbar;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Ladybug\Dumper;
use Ladybug\Inspector\Inspector;
use Ladybug\Laravel\Console\LoggedCommand;
use Ladybug\Laravel\Inspector\CarbonInspector;
use Ladybug\Laravel\Inspector\CollectionInspector;
use Ladybug\Laravel\Inspector\ModelInspector;

final class LadybugServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ladybug.php', 'ladybug');
        // The one of the helpers, such as ld()
        $this->app->singleton(Dumper::class, static fn(): Dumper => getLadybug());
        $this->callAfterResolving('blade.compiler', static function (BladeCompiler $blade): void {
            new BladeDirective($blade)->register();
        });
        $this->registerDebugbar($this->app->make(Repository::class));
    }

    /**
     * Adds the tab before Debugbar starts. To remove it, set it to false in debugbar.custom_collectors.
     */
    private function registerDebugbar(Repository $config): void
    {
        if (!class_exists(LaravelDebugbar::class)) {
            return;
        }

        $this->app->singleton(DebugbarCollector::class);
        $collectors = $config->get('debugbar.custom_collectors');
        $config->set('debugbar.custom_collectors', (is_array($collectors) ? $collectors : []) + [DebugbarCollector::class => true]);
    }

    public function boot(Application $app, Repository $config, Dumper $ladybug): void
    {
        $this->publishes([__DIR__.'/../config/ladybug.php' => $app->configPath('ladybug.php')], 'ladybug-config');

        if ($app->runningInConsole() && class_exists(LaravelDebugbar::class)) {
            $this->commands([LoggedCommand::class]);
        }

        $options = $config->get('ladybug');
        $options = is_array($options) ? $options : [];

        $inspectors = [];
        foreach (is_array($options['inspectors'] ?? null) ? $options['inspectors'] : [] as $class) {
            $inspector = is_string($class) ? $app->make($class) : $class;
            if (!$inspector instanceof Inspector) {
                throw new \InvalidArgumentException(sprintf('"%s" in ladybug.inspectors must implement %s.', get_debug_type($inspector), Inspector::class));
            }
            $inspectors[] = $inspector;
        }
        if (false !== ($options['summaries'] ?? true)) {
            // After the others, which have priority
            array_push($inspectors, new ModelInspector($ladybug), new CollectionInspector($ladybug), new CarbonInspector());
        }
        $ladybug->setInspectors(...$inspectors);

        unset($options['inspectors']);
        /** @var array<string, mixed> $options */
        $ladybug->setOptions($options);

        if (true !== $ladybug->getOption('silenced') && !$app->runningInConsole()) {
            // The dumps go out before the response. Without a buffer, PHP could not send its headers, and Laravel would
            // replace the page with an error. PHP sends the buffer at the end, or Laravel with the response.
            ob_start();
        }
    }
}
