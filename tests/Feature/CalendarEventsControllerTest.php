<?php

namespace Tests\Feature;

use App\Services\ICloudCalendarService;
use Tests\TestCase;

class CalendarEventsControllerTest extends TestCase
{
    public function test_month_endpoint_returns_only_compact_event_markers(): void
    {
        $this->mock(ICloudCalendarService::class, function ($mock) {
            $mock->shouldReceive('eventMarkersForMonth')
                ->once()
                ->with('2026-12')
                ->andReturn([
                    '2026-12-30' => ['solid' => 1, 'hollow' => 2],
                ]);
        });

        $this->getJson('/ui/calendar-events/month/2026-12')
            ->assertExactJson([
                'markers' => [
                    '2026-12-30' => ['solid' => 1, 'hollow' => 2],
                ],
            ]);
    }

    public function test_day_endpoint_returns_full_event_details_for_that_day(): void
    {
        $event = [
            'calendar' => 'Personal',
            'summary' => 'Test event',
            'start' => '2026-12-30T19:00:00+00:00',
            'end' => '2026-12-30T20:00:00+00:00',
            'all_day' => false,
        ];

        $this->mock(ICloudCalendarService::class, function ($mock) use ($event) {
            $mock->shouldReceive('eventsForDay')
                ->once()
                ->with('2026-12-30')
                ->andReturn([$event]);
        });

        $this->getJson('/ui/calendar-events/day/2026-12-30')
            ->assertExactJson([
                'date' => '2026-12-30',
                'events' => [$event],
            ]);
    }
}
