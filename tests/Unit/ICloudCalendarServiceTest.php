<?php

namespace Tests\Unit;

use App\Services\ICloudCalendarService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ICloudCalendarServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'services.icloud.username' => 'test@example.com',
            'services.icloud.app_password' => 'test-app-password',
        ]);
    }

    public function test_it_fetches_and_caches_events_for_a_month(): void
    {
        Http::fakeSequence()
            ->push($this->principalResponse(), 207)
            ->push($this->calendarHomeResponse(), 207)
            ->push($this->calendarListResponse(), 207)
            ->push($this->eventsResponse(), 207);

        $calendar = app(ICloudCalendarService::class);

        $events = $calendar->eventsForMonth('2026-12');
        $cachedEvents = $calendar->eventsForMonth('2026-12');
        $markers = $calendar->eventMarkersForMonth('2026-12');
        $dayEvents = $calendar->eventsForDay('2026-12-25');

        $this->assertSame($events, $cachedEvents);
        $this->assertSame([
            [
                'calendar' => 'Personal',
                'summary' => 'Family, visiting',
                'start' => '2026-12-08T09:00:00-05:00',
                'end' => '2026-12-08T10:00:00-05:00',
                'all_day' => false,
            ],
            [
                'calendar' => 'Personal',
                'summary' => 'Conference',
                'start' => '2026-12-24',
                'end' => '2026-12-27',
                'all_day' => true,
            ],
            [
                'calendar' => 'Personal',
                'summary' => 'Holiday',
                'start' => '2026-12-25',
                'end' => '2026-12-26',
                'all_day' => true,
            ],
        ], $events);
        $this->assertSame([
            '2026-12-08' => ['solid' => 1],
            '2026-12-24' => ['solid' => 1],
            '2026-12-25' => ['solid' => 1, 'hollow' => 1],
            '2026-12-26' => ['hollow' => 1],
        ], $markers);
        $this->assertSame(['Conference', 'Holiday'], array_column($dayEvents, 'summary'));

        Http::assertSentCount(4);
        Http::assertSent(fn (Request $request) => $request->method() === 'REPORT'
            && str_contains($request->body(), 'start="20261130T000000Z"')
            && str_contains($request->body(), 'end="20270104T000000Z"'));
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization'));
    }

    private function principalResponse(): string
    {
        return <<<'XML'
            <?xml version="1.0"?>
            <d:multistatus xmlns:d="DAV:">
                <d:response>
                    <d:propstat>
                        <d:prop>
                            <d:current-user-principal><d:href>/principal/</d:href></d:current-user-principal>
                        </d:prop>
                    </d:propstat>
                </d:response>
            </d:multistatus>
            XML;
    }

    private function calendarHomeResponse(): string
    {
        return <<<'XML'
            <?xml version="1.0"?>
            <d:multistatus xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav">
                <d:response>
                    <d:propstat>
                        <d:prop>
                            <c:calendar-home-set><d:href>/calendars/home/</d:href></c:calendar-home-set>
                        </d:prop>
                    </d:propstat>
                </d:response>
            </d:multistatus>
            XML;
    }

    private function calendarListResponse(): string
    {
        return <<<'XML'
            <?xml version="1.0"?>
            <d:multistatus xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav">
                <d:response>
                    <d:href>/calendars/home/personal/</d:href>
                    <d:propstat>
                        <d:prop>
                            <d:resourcetype><d:collection/><c:calendar/></d:resourcetype>
                            <d:displayname>Personal</d:displayname>
                        </d:prop>
                    </d:propstat>
                </d:response>
            </d:multistatus>
            XML;
    }

    private function eventsResponse(): string
    {
        return <<<'XML'
            <?xml version="1.0"?>
            <d:multistatus xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav">
                <d:response>
                    <d:propstat>
                        <d:prop>
                            <c:calendar-data><![CDATA[
            BEGIN:VCALENDAR
            BEGIN:VEVENT
            DTSTART;TZID=America/New_York:20261208T090000
            DTEND;TZID=America/New_York:20261208T100000
            SUMMARY:Family\, visiting
            END:VEVENT
            BEGIN:VEVENT
            DTSTART;VALUE=DATE:20261225
            DTEND;VALUE=DATE:20261226
            SUMMARY:Holiday
            END:VEVENT
            BEGIN:VEVENT
            DTSTART;VALUE=DATE:20261224
            DTEND;VALUE=DATE:20261227
            SUMMARY:Conference
            END:VEVENT
            END:VCALENDAR
            ]]></c:calendar-data>
                        </d:prop>
                    </d:propstat>
                </d:response>
            </d:multistatus>
            XML;
    }
}
