<?php

declare(strict_types=1);

namespace Ladybug\Laravel\Inspector;

use Carbon\CarbonInterface;
use Carbon\CarbonInterval;
use Carbon\CarbonPeriod;
use Ladybug\Inspector\Inspector;
use Ladybug\Node\CollectionNode;
use Ladybug\Node\Item;
use Ladybug\Node\Node;
use Ladybug\Node\SummaryNode;

/**
 * Dates, intervals and periods of Carbon, without its internal properties and hundreds of methods.
 */
final class CarbonInspector implements Inspector
{
    private const string FORMAT = 'Y-m-d\TH:i:s.uP';

    #[\Override]
    public function inspect(mixed $value, \Closure $analyze): ?Node
    {
        [$title, $data] = match (true) {
            $value instanceof CarbonInterface => ['Date', [
                'date' => $this->date($value),
                'timezone' => \DateTimeImmutable::createFromInterface($value)->getTimezone()->getName(),
            ]],
            $value instanceof CarbonInterval => ['Interval', ['interval' => $this->interval($value)]],
            $value instanceof CarbonPeriod => ['Period', $this->period($value)],
            default => [null, []],
        };
        if (null === $title) {
            return null;
        }

        return new SummaryNode(new CollectionNode($title, array_map(
            static fn(string $key, string|int $item): Item => new Item($key, $analyze($item)),
            array_keys($data),
            $data,
        )));
    }

    private function date(\DateTimeInterface $date): string
    {
        // Carbon can change the result of format()
        return \DateTimeImmutable::createFromInterface($date)->format(self::FORMAT);
    }

    /**
     * For example, "1 day 2 hours". Always in English, unlike forHumans().
     */
    private function interval(\DateInterval $interval): string
    {
        $parts = [];
        foreach ([
            'year' => $interval->y,
            'month' => $interval->m,
            'day' => $interval->d,
            'hour' => $interval->h,
            'minute' => $interval->i,
            'second' => round($interval->s + $interval->f, 6),
        ] as $unit => $number) {
            if (0.0 !== (float) $number) {
                $parts[] = $number.' '.$unit.(1.0 === abs((float) $number) ? '' : 's');
            }
        }

        return [] === $parts ? '0 seconds' : (1 === $interval->invert ? '- ' : '').implode(' ', $parts);
    }

    /**
     * @return array<string, string|int>
     */
    private function period(CarbonPeriod $period): array
    {
        $end = $period->getEndDate();
        $recurrences = $period->getRecurrences();

        return [
            'start' => $this->date($period->getStartDate()),
            ...(null !== $end ? ['end' => $this->date($end)] : []),
            ...(is_int($recurrences) ? ['recurrences' => $recurrences] : []),
            'interval' => $this->interval($period->getDateInterval()),
        ];
    }
}
