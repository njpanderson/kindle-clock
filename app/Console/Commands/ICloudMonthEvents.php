<?php

namespace App\Console\Commands;

use App\Services\ICloudCalendarService;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;

class ICloudMonthEvents extends Command
{
    protected $signature = 'icloud:events {month? : Month to fetch in YYYY-MM format}';

    protected $description = 'Fetch iCloud calendar events for a month';

    public function handle(ICloudCalendarService $calendar): int
    {
        $month = $this->argument('month') ?? now()->format('Y-m');

        try {
            $events = $calendar->eventsForMonth($month);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Found %d event(s) for %s.', count($events), $month));

        if ($events === []) {
            return self::SUCCESS;
        }

        $this->table(
            ['Start', 'End', 'Calendar', 'Event'],
            array_map(fn (array $event) => [
                $event['start'],
                $event['end'] ?? '',
                $this->terminalText($event['calendar']),
                $this->terminalText($event['summary']),
            ], $events)
        );

        return self::SUCCESS;
    }

    private function terminalText(string $value): string
    {
        return preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value) ?? $value;
    }
}
