<?php

declare(strict_types=1);

namespace Ladybug\Laravel\Tests;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Carbon\CarbonPeriod;
use Fruitcake\LaravelDebugbar\LaravelDebugbar;
use Fruitcake\LaravelDebugbar\ServiceProvider as DebugbarServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Ladybug\Dumper;
use Ladybug\Laravel\DebugbarCollector;
use Ladybug\Laravel\LadybugServiceProvider;
use Ladybug\Laravel\Tests\Models\Post;
use Ladybug\Laravel\Tests\Models\User;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Console\Output\BufferedOutput;

final class PackageTest extends TestCase
{
    #[\Override]
    protected function getPackageProviders($app): array
    {
        return class_exists(DebugbarServiceProvider::class)
            ? [LadybugServiceProvider::class, DebugbarServiceProvider::class]
            : [LadybugServiceProvider::class];
    }

    #[\Override]
    protected function defineEnvironment($app): void
    {
        $config = $app->make(Repository::class);
        $config->set('database.default', 'testing');
        $config->set('ladybug.silenced', false);
        $config->set('ladybug.format', 'text');
        $config->set('ladybug.inspectors', [MoneyInspector::class]);
    }

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('password');
            $table->string('recovery_codes')->nullable();
            $table->date('born_at')->nullable();
            $table->text('settings')->nullable();
        });
        Schema::create('posts', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('title');
        });
        $user = User::query()->create(['name' => 'Ana', 'password' => 's3cret', 'recovery_codes' => 'c0des', 'born_at' => '1990-05-04', 'settings' => ['theme' => 'dark']]);
        $user->posts()->create(['title' => 'First']);
        $user->posts()->create(['title' => 'Second']);
    }

    public function testModel(): void
    {
        $user = User::with('posts')->firstOrFail();
        $before = serialize($user);
        DB::enableQueryLog();
        $dump = $this->dump($user);

        self::assertStringContainsString('object('.User::class.")\n  >> Model\n  [table]: string(5) \"users\"\n  [attributes]: array(6)\n    [id]: int 1\n    [name]: string(3) \"Ana\"", $dump);
        self::assertStringContainsString('[posts]: >> Collection (2)', $dump);
        self::assertStringContainsString('"Second"', $dump);
        self::assertStringNotContainsString('Properties', $dump);
        self::assertStringNotContainsString('Methods', $dump);
        self::assertStringNotContainsString('unsaved', $dump);
        self::assertLessThan(40, substr_count($dump, "\n"));

        // It only looks
        self::assertSame([], DB::getQueryLog());
        self::assertSame($before, serialize($user));
    }

    public function testSecrets(): void
    {
        $user = User::query()->firstOrFail();
        $user->password = 'n3w';
        foreach (['text', 'html', 'json', 'xml', 'toon', 'llm', 'console'] as $format) {
            getLadybug()->setFormat($format);
            $dump = $this->dump($user, collect(['api_key' => 'k3y', 'users' => [$user]]));
            foreach (['s3cret', 'n3w', 'c0des', 'k3y'] as $secret) {
                self::assertStringNotContainsString($secret, $dump, $format);
            }
            self::assertStringContainsString('Ana', $dump, $format);
        }

        getLadybug()->setOptions(['format' => 'text', 'hide_secrets' => false]);
        self::assertStringContainsString('"c0des"', $this->dump($user));
    }

    public function testChanges(): void
    {
        $user = User::query()->firstOrFail();
        $user->name = 'Eva';
        self::assertStringContainsString("[unsaved changes, previous values]: array(1)\n    [name]: string(3) \"Ana\"", $this->dump($user));

        $dump = $this->dump(new Post(['title' => 'New']));
        self::assertStringContainsString('[exists]: bool false', $dump);
        self::assertStringNotContainsString('unsaved', $dump);
    }

    public function testCollections(): void
    {
        self::assertStringContainsString(">> Collection (2)\n  [a]: int 1\n  [b]: int 2", $this->dump(collect(['a' => 1, 'b' => 2])));
        self::assertStringContainsString('[title]: string(5) "First"', $this->dump(Post::all()));

        getLadybug()->setOption('max_items', 2);
        $dump = $this->dump(collect([10, 11, 12, 13]));
        self::assertStringContainsString('int 11', $dump);
        self::assertStringNotContainsString('int 12', $dump);
        self::assertStringContainsString('2 more items', $dump);
    }

    public function testCarbon(): void
    {
        $date = Carbon::parse('2026-01-02 10:00', 'Europe/Madrid');
        $summary = "\n  >> Date\n  [date]: string(32) \"2026-01-02T10:00:00.000000+01:00\"\n  [timezone]: string(13) \"Europe/Madrid\"\n";
        $values = [
            'object('.Carbon::class.')'.$summary => $date,
            'object('.CarbonImmutable::class.')'.$summary => $date->toImmutable(),
            ">> Interval\n  [interval]: string(14) \"1 day 12 hours\"\n" => CarbonInterval::create(days: 1, hours: 12),
            '"- 3 days"' => CarbonInterval::days(3)->invert(),
            '"0 seconds"' => CarbonInterval::create(0),
            "[start]: string(32) \"2026-01-01T00:00:00.000000+00:00\"\n  [end]: string(32) \"2026-01-05T00:00:00.000000+00:00\"\n  [interval]: string(5) \"1 day\"" => CarbonPeriod::create('2026-01-01', '2026-01-05'),
            "[recurrences]: int 3\n  [interval]: string(7) \"14 days\"" => CarbonPeriod::create('2026-01-01', '2 weeks', 3),
        ];
        foreach ($values as $expected => $value) {
            $before = serialize($value);
            $dump = $this->dump($value);
            self::assertStringContainsString($expected, $dump);
            self::assertStringNotContainsString('Properties', $dump);
            self::assertStringNotContainsString('Methods', $dump);
            self::assertSame($before, serialize($value));
        }

        // Neither changed by the language nor by the format of the application
        Carbon::setLocale('es');
        self::assertStringContainsString('"3 days"', $this->dump(CarbonInterval::days(3)));
        self::assertStringContainsString('2026-01-02T10:00', $this->dump(collect([$date])));
        Carbon::setLocale('en');
    }

    public function testRecursion(): void
    {
        $user = User::with('posts')->firstOrFail();
        $user->posts->each(static fn(Post $post): Post => $post->setRelation('user', $user));
        self::assertStringContainsString('recursion', $this->dump($user));
    }

    public function testBlade(): void
    {
        View::addLocation(__DIR__.'/views');
        for ($i = 0; $i < 2; $i++) {
            // Not compiled the second time
            $html = view('page', ['user' => User::query()->firstOrFail()])->render();
            self::assertStringContainsString('page.blade.php:11', $html);
            self::assertStringContainsString('page.blade.php:13', $html);
            self::assertStringContainsString('@ld($verbatim)', $html);
            self::assertStringContainsString('@ld($escaped)', $html);
            self::assertStringNotContainsString('s3cret', $html);
        }

        $html = Blade::render('@ld($value)', ['value' => '<script>']);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertSame('', Blade::render('@ld()'));
        self::assertSame('text', getLadybug()->getFormat()?->value);

        getLadybug()->setOption('silenced', true);
        self::assertSame('', Blade::render('@ld($value)', ['value' => 1]));
    }

    #[Group('debugbar')]
    public function testDebugbar(): void
    {
        $debugbar = $this->app?->make(LaravelDebugbar::class);
        self::assertInstanceOf(LaravelDebugbar::class, $debugbar);
        // It is disabled in the console
        ladybug_log('ignored');
        $debugbar->enable();
        $collector = $debugbar->getCollector('ladybug');
        self::assertInstanceOf(DebugbarCollector::class, $collector);
        self::assertSame(0, $collector->collect()['count']);

        ladybug_log(User::query()->firstOrFail(), '<script>');
        $line = __LINE__ - 1;
        self::assertSame('', Blade::render('@ladybug_log($value)', ['value' => 'blade']));
        View::addLocation(__DIR__.'/views');
        self::assertSame("<p></p>\n", view('log')->render());

        ['count' => $count, 'messages' => $messages] = $collector->collect();
        self::assertSame(3, $count);
        $html = $messages[0]['message_html'];
        self::assertStringContainsString('PackageTest.php:'.$line, $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('s3cret', $html);
        self::assertStringContainsString('blade', $messages[1]['message_html']);
        self::assertStringContainsString('log.blade.php:1', $messages[2]['message_html']);
        // The format of the helpers does not change
        self::assertSame('text', getLadybug()->getFormat()?->value);

        getLadybug()->setOption('silenced', true);
        ladybug_log(1);
        self::assertSame(3, $collector->collect()['count']);

        $debugbar->reset();
        self::assertSame(0, $collector->collect()['count']);
    }

    #[Group('debugbar')]
    public function testLoggedCommand(): void
    {
        $storage = new MemoryStorage();
        $debugbar = $this->app?->make(LaravelDebugbar::class);
        self::assertInstanceOf(LaravelDebugbar::class, $debugbar);
        $debugbar->enable();
        $debugbar->setStorage($storage);
        $run = function (array $options = []): array {
            $output = new BufferedOutput();

            return [Artisan::call('ladybug:logged', $options, $output), $output->fetch()];
        };
        self::assertSame(1, $run()[0]);

        ladybug_log(User::query()->firstOrFail(), '<error>x</error>');
        $line = __LINE__ - 1;
        $collector = $debugbar->getCollector('ladybug');
        self::assertInstanceOf(DebugbarCollector::class, $collector);
        $meta = ['method' => 'GET', 'datetime' => '2026-01-02 10:00:00'];
        $storage->save('old', ['__meta' => ['id' => 'old', 'uri' => '/old'] + $meta, 'ladybug' => $collector->collect()]);
        $storage->save('new', ['__meta' => ['id' => 'new', 'uri' => '/new'] + $meta, 'ladybug' => ['count' => 0, 'messages' => []]]);

        // The last one did not log anything
        [$code, $llm] = $run();
        self::assertSame(0, $code);
        self::assertStringStartsWith("GET /old 2026-01-02 10:00:00 old\n\n", $llm);
        self::assertStringContainsString('PackageTest.php:'.$line."\n".User::class.'{table:"users",attributes:{id:1,name:"Ana",password:(hidden)', $llm);
        self::assertStringContainsString('"<error>x</error>"', $llm);
        self::assertStringNotContainsString('s3cret', $llm);
        self::assertStringNotContainsString('<div', $llm);

        self::assertSame($llm, $run(['id' => 'old', '--format' => 'llm'])[1]);
        self::assertStringContainsString('>> Model', $run(['--format' => 'text'])[1]);
        self::assertStringNotContainsString(User::class, $run(['--format' => 'toon'])[1]);
        self::assertSame(0, $run(['--uri' => '/old'])[0]);
        self::assertSame(1, $run(['--uri' => '/other'])[0]);
        self::assertSame(1, $run(['id' => 'new'])[0]);
        [$code, $error] = $run(['--format' => 'html']);
        self::assertSame(2, $code);
        self::assertStringContainsString('llm, toon, text', $error);
    }

    #[Group('debugbar')]
    public function testDebugbarTabCanBeRemoved(): void
    {
        $config = new Repository(['debugbar' => ['custom_collectors' => ['Other' => true, DebugbarCollector::class => false]]]);
        $this->app?->instance('config', $config);
        $this->app?->instance(Repository::class, $config);
        new LadybugServiceProvider($this->app)->register();

        self::assertSame(['Other' => true, DebugbarCollector::class => false], $config->get('debugbar.custom_collectors'));
    }

    public function testLogWithoutDebugbar(): void
    {
        // Not enabled in the console. CI also runs it without Debugbar installed
        $this->expectOutputString('');
        ladybug_log(1);
        self::assertSame('', Blade::render('@ladybug_log(1)'));
    }

    public function testConfiguration(): void
    {
        self::assertSame(getLadybug(), $this->app?->make(Dumper::class));
        self::assertStringContainsString('"5 EUR"', $this->dump(new Money(5)));
        self::assertStringNotContainsString('Properties', $this->dump(new Money(5)));

        config(['ladybug.summaries' => false]);
        new LadybugServiceProvider($this->app)->boot($this->app, $this->app->make('config'), getLadybug());
        self::assertStringContainsString('Methods', $this->dump(new Post()));
        self::assertStringContainsString('Methods', $this->dump(Carbon::now()));
    }

    public function testSilencedInProduction(): void
    {
        $previous = $_ENV['APP_DEBUG'] ?? null;
        foreach (['false' => true, 'true' => false] as $debug => $silenced) {
            $_ENV['APP_DEBUG'] = $_SERVER['APP_DEBUG'] = $debug;
            self::assertSame($silenced, (require __DIR__.'/../config/ladybug.php')['silenced']);
        }
        unset($_ENV['APP_DEBUG'], $_SERVER['APP_DEBUG']);
        if (null !== $previous) {
            $_ENV['APP_DEBUG'] = $_SERVER['APP_DEBUG'] = $previous;
        }
    }

    private function dump(mixed ...$variables): string
    {
        return getLadybug()->dump(...$variables);
    }
}
