<?php

/**
 * Compares dd() with Ladybug, with the same model and collection: php examples/compare.php > compare.html.
 */

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Schema\Blueprint;
use Ladybug\Dumper;
use Ladybug\Laravel\Inspector\CarbonInspector;
use Ladybug\Laravel\Inspector\CollectionInspector;
use Ladybug\Laravel\Inspector\ModelInspector;
use Ladybug\Laravel\Tests\Models\User;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;
use Symfony\Component\VarDumper\Dumper\HtmlDumper;

$database = new Manager();
$database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$database->setAsGlobal();
$database->bootEloquent();
$database->schema()->create('users', static function (Blueprint $table): void {
    $table->id();
    $table->string('name');
    $table->string('password');
    $table->date('born_at');
    $table->text('settings');
});
$database->schema()->create('posts', static function (Blueprint $table): void {
    $table->id();
    $table->foreignId('user_id');
    $table->string('title');
});
foreach (['Ana', 'Luis'] as $name) {
    $user = User::query()->create(['name' => $name, 'password' => 'example-password', 'born_at' => '1990-05-04', 'settings' => ['theme' => 'dark']]);
    $user->posts()->create(['title' => 'First post']);
    $user->posts()->create(['title' => 'Second post']);
}
$user = User::with('posts')->firstOrFail();
$user->name = 'Ana Maria';
$values = ['A user with two posts, and a change that is not saved' => $user, 'User::all()' => User::all(), '$user->born_at' => $user->born_at];

$ladybug = new Dumper();
$ladybug->setInspectors(new ModelInspector($ladybug), new CollectionInspector($ladybug), new CarbonInspector());
$cloner = new VarCloner();

if (in_array('--text', $argv, true)) {
    foreach ($values as $title => $value) {
        $text = (string) new CliDumper()->dump($cloner->cloneVar($value), true);
        printf("%s\n%-16s %5d lines %7d bytes\n", $title, 'dd()', substr_count($text, "\n"), strlen($text));
        foreach (['text', 'llm', 'toon'] as $format) {
            $ladybug->setFormat($format);
            $text = $ladybug->dumpAt(null, $value);
            printf("%-16s %5d lines %7d bytes\n", 'Ladybug '.$format, substr_count($text, "\n"), strlen($text));
        }
    }
    $ladybug->setFormat('text');
    echo "\n", $ladybug->dumpAt(null, $user);

    return;
}

$ladybug->setFormat('html');
$ladybug->setOption('expanded', true);
echo '<!DOCTYPE html><meta charset="utf-8"><title>dd() and Ladybug</title><style>body{font-family:sans-serif;margin:2rem}.row{display:grid;grid-template-columns:1fr 1fr;gap:2rem;align-items:start}.row>*{min-width:0}</style>';
$html = new HtmlDumper();
foreach ($values as $title => $value) {
    printf('<h2>%s</h2><div class="row"><div><h3>dd()</h3>%s</div><div><h3>Ladybug</h3>%s</div></div>', $title, $html->dump($cloner->cloneVar($value), true, ['maxDepth' => 9]), $ladybug->dumpAt(null, $value));
}
