<?php

declare(strict_types=1);

namespace Ladybug\Laravel\Console;

use DebugBar\Storage\StorageInterface;
use Fruitcake\LaravelDebugbar\LaravelDebugbar;
use Illuminate\Console\Command;
use Ladybug\Laravel\DebugbarCollector;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Prints the variables that a request logged with ladybug_log(), which Debugbar stores.
 *
 * @internal
 */
final class LoggedCommand extends Command
{
    /** Requests where the last one with variables is searched */
    private const int MAX_REQUESTS = 50;

    protected $signature = 'ladybug:logged
        {id=latest : Id of the request in Debugbar. By default, the last one that logged something}
        {--format=llm : llm (compact, with classes), toon (only the values) or text}
        {--uri= : Only requests to this path, such as /orders/*}';

    protected $description = 'Show the variables that a request logged with ladybug_log()';

    public function handle(LaravelDebugbar $debugbar): int
    {
        $format = $this->option('format');
        if (!in_array($format, DebugbarCollector::FORMATS, true)) {
            $this->error('Unknown format. Available formats: '.implode(', ', DebugbarCollector::FORMATS));

            return self::INVALID;
        }

        $debugbar->boot();
        $storage = $debugbar->getStorage();
        if (null === $storage) {
            $this->error('Debugbar does not store the requests. Enable debugbar.storage.enabled.');

            return self::FAILURE;
        }

        $id = $this->argument('id');
        $request = is_string($id) && 'latest' !== $id ? $storage->get($id) : $this->latest($storage);
        $messages = $this->messages($request);
        if ([] === $messages) {
            $this->error('latest' === $id
                ? 'No request has logged variables. Call ladybug_log($variable) and repeat the request.'
                : 'This request does not exist, or did not log variables.');

            return self::FAILURE;
        }

        $meta = is_array($request['__meta'] ?? null) ? $request['__meta'] : [];
        $this->raw(implode(' ', array_filter(array_map(
            static fn(string $key): string => is_string($meta[$key] ?? null) ? $meta[$key] : '',
            ['method', 'uri', 'datetime', 'id'],
        ))));
        foreach ($messages as $message) {
            $formats = is_array($message['formats'] ?? null) ? $message['formats'] : [];
            $location = is_string($message['location'] ?? null) ? $message['location'] : '';
            $dump = is_string($formats[$format] ?? null) ? $formats[$format] : '';
            $this->raw("\n".str_replace(base_path().DIRECTORY_SEPARATOR, '', $location)."\n".rtrim($dump));
        }

        return self::SUCCESS;
    }

    /**
     * @return array<mixed>
     */
    private function latest(StorageInterface $storage): array
    {
        $uri = $this->option('uri');
        foreach ($storage->find(null !== $uri ? ['uri' => $uri] : [], self::MAX_REQUESTS) as $meta) {
            $id = is_array($meta) ? $meta['id'] ?? null : null;
            $request = is_string($id) ? $storage->get($id) : [];
            if ([] !== $this->messages($request)) {
                return $request;
            }
        }

        return [];
    }

    /**
     * @param array<mixed> $request
     *
     * @return list<array<mixed>>
     */
    private function messages(array $request): array
    {
        $data = $request['ladybug'] ?? null;
        $messages = is_array($data) ? $data['messages'] ?? null : null;

        return is_array($messages) ? array_values(array_filter($messages, is_array(...))) : [];
    }

    /**
     * The values are not styles of the console, such as <error>.
     */
    private function raw(string $text): void
    {
        $this->output->writeln($text, OutputInterface::OUTPUT_RAW);
    }
}
