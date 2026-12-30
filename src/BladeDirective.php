<?php

declare(strict_types=1);

namespace Ladybug\Laravel;

use Illuminate\View\Compilers\BladeCompiler;
use Ladybug\Location;

/**
 * Directive "@ld", which shows the file and line of the template, instead of those of its compiled PHP file.
 *
 * @internal
 */
final class BladeDirective
{
    /** Blade does not process them. The last alternative captures the directive, unless it is escaped with another @ */
    private const string PATTERN = '/@verbatim.*?@endverbatim|\{\{--.*?--\}\}|@php(?!\s*\().*?@endphp|<\?php.*?\?>|(?<!@)(@ld)(?=\s*\()/s';

    /** @var list<int> Lines of the directives of the current template that are not compiled yet */
    private array $lines = [];

    public function __construct(private readonly BladeCompiler $blade) {}

    public function register(): void
    {
        $this->blade->prepareStringsForCompilationUsing(function (string $template): string {
            $this->lines = self::findLines($template);

            return $template;
        });
        $this->blade->directive('ld', $this->compile(...));
    }

    /**
     * Called by the compiled templates.
     */
    public static function dump(?string $file, int $line, mixed ...$variables): string
    {
        $ladybug = clone getLadybug();
        $ladybug->setFormat('html');

        return $ladybug->dumpAt(null !== $file ? new Location($file, $line) : null, ...$variables);
    }

    private function compile(?string $expression): string
    {
        // Blade compiles them in order
        $line = array_shift($this->lines);
        /** @var string|null $path Null if the template does not come from a file */
        $path = $this->blade->getPath();

        return null === $expression || '' === trim($expression) ? '' : sprintf(
            '<?php echo \%s::dump(%s, %d, %s); ?>',
            self::class,
            null === $line ? 'null' : var_export($path, true),
            $line ?? 0,
            $expression,
        );
    }

    /**
     * @return list<int>
     */
    private static function findLines(string $template): array
    {
        preg_match_all(self::PATTERN, $template, $matches, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

        $lines = [];
        foreach ($matches[1] as [$directive, $offset]) {
            if (null !== $directive) {
                $lines[] = substr_count($template, "\n", 0, $offset) + 1;
            }
        }

        return $lines;
    }
}
