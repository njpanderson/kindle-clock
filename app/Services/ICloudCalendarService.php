<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class ICloudCalendarService
{
    public function eventsForMonth(string $month): array
    {
        [$start, $end] = $this->monthRange($month);
        $events = $this->cachedCalendarEvents($month);

        return array_values(array_filter(
            $events,
            fn (array $event) => $this->eventOverlapsDates(
                $event,
                $start->format('Y-m-d'),
                $end->modify('-1 day')->format('Y-m-d')
            )
        ));
    }

    public function eventMarkersForMonth(string $month): array
    {
        [$gridStart, $gridEnd] = $this->calendarGridRange($month);
        $gridStartDate = $gridStart->format('Y-m-d');
        $gridEndDate = $gridEnd->modify('-1 day')->format('Y-m-d');
        $events = $this->cachedCalendarEvents($month);
        $markers = [];

        foreach ($events as $event) {
            [$eventStart, $eventEnd] = $this->eventDateRange($event);
            $firstVisibleDate = max($eventStart, $gridStartDate);
            $lastVisibleDate = min($eventEnd, $gridEndDate);

            if ($firstVisibleDate > $lastVisibleDate) {
                continue;
            }

            $date = new DateTimeImmutable($firstVisibleDate, new DateTimeZone('UTC'));
            $lastDate = new DateTimeImmutable($lastVisibleDate, new DateTimeZone('UTC'));

            while ($date <= $lastDate) {
                $dateKey = $date->format('Y-m-d');
                $markerType = $dateKey === $eventStart ? 'solid' : 'hollow';
                $markers[$dateKey][$markerType] = ($markers[$dateKey][$markerType] ?? 0) + 1;
                $date = $date->modify('+1 day');
            }
        }

        foreach ($markers as $date => $counts) {
            $markers[$date] = array_filter([
                'solid' => $counts['solid'] ?? 0,
                'hollow' => $counts['hollow'] ?? 0,
            ], fn (int $count) => $count > 0);
        }

        ksort($markers);

        return $markers;
    }

    public function eventsForDay(string $day): array
    {
        $date = $this->parseDay($day);
        $dateKey = $date->format('Y-m-d');
        $events = $this->cachedCalendarEvents($date->format('Y-m'));

        return array_values(array_filter(
            $events,
            fn (array $event) => $this->eventOverlapsDates($event, $dateKey, $dateKey)
        ));
    }

    private function cachedCalendarEvents(string $month): array
    {
        [$start, $end] = $this->calendarGridRange($month);
        $username = strtolower(trim((string) config('services.icloud.username')));
        $cacheKey = 'icloud_calendar_events_'.hash('sha256', $username).'_'.$month;

        return Cache::remember(
            $cacheKey,
            1800,
            fn () => $this->fetchEventsForRange($start, $end)
        );
    }

    private function fetchEventsForRange(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $calendars = $this->discoverCalendars();

        if ($calendars === []) {
            throw new RuntimeException('No iCloud calendars were found.');
        }

        $events = [];

        foreach ($calendars as $calendar) {
            $xml = $this->request(
                'REPORT',
                $calendar['url'],
                $this->calendarQuery($start, $end),
                '1'
            );

            $xpath = $this->xpath($xml);
            $calendarDataNodes = $xpath->query('//c:calendar-data');

            if ($calendarDataNodes === false) {
                throw new RuntimeException('Unable to read the iCloud calendar response.');
            }

            foreach ($calendarDataNodes as $calendarDataNode) {
                $events = array_merge(
                    $events,
                    $this->parseEvents($calendarDataNode->textContent, $calendar['name'])
                );
            }
        }

        usort($events, fn (array $a, array $b) => strcmp($a['start'], $b['start']));

        return $events;
    }

    private function discoverCalendars(): array
    {
        $rootUrl = config('services.icloud.caldav_url');
        $excludedCalendars = config('calendar.excluded');

        $principalXml = $this->request(
            'PROPFIND',
            $rootUrl,
            <<<'XML'
                <?xml version="1.0" encoding="utf-8"?>
                <d:propfind xmlns:d="DAV:">
                    <d:prop>
                        <d:current-user-principal/>
                        <d:principal-URL/>
                    </d:prop>
                </d:propfind>
                XML,
            '0'
        );

        $principalXPath = $this->xpath($principalXml);
        $principalHref = $this->firstText(
            $principalXPath,
            '//d:current-user-principal/d:href'
        ) ?? $this->firstText($principalXPath, '//d:principal-URL/d:href');

        if ($principalHref === null) {
            throw new RuntimeException('iCloud did not return a calendar principal.');
        }

        $principalUrl = $this->resolveHref($principalHref, $rootUrl);
        $homeXml = $this->request(
            'PROPFIND',
            $principalUrl,
            <<<'XML'
                <?xml version="1.0" encoding="utf-8"?>
                <d:propfind xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav">
                    <d:prop>
                        <c:calendar-home-set/>
                    </d:prop>
                </d:propfind>
                XML,
            '0'
        );
        $homeXPath = $this->xpath($homeXml);
        $homeHref = $this->firstText($homeXPath, '//c:calendar-home-set/d:href');

        if ($homeHref === null) {
            throw new RuntimeException('iCloud did not return a calendar home.');
        }

        $homeUrl = $this->resolveHref($homeHref, $principalUrl);
        $calendarsXml = $this->request(
            'PROPFIND',
            $homeUrl,
            <<<'XML'
                <?xml version="1.0" encoding="utf-8"?>
                <d:propfind xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav">
                    <d:prop>
                        <d:resourcetype/>
                        <d:displayname/>
                    </d:prop>
                </d:propfind>
                XML,
            '1'
        );

        $calendarsXPath = $this->xpath($calendarsXml);
        $responses = $calendarsXPath->query('//d:response');

        if ($responses === false) {
            throw new RuntimeException('Unable to read the iCloud calendar list.');
        }

        $calendars = [];

        foreach ($responses as $response) {
            $calendarType = $calendarsXPath->query(
                './d:propstat/d:prop/d:resourcetype/c:calendar',
                $response
            );
            $href = $this->firstText($calendarsXPath, './d:href', $response);

            if ($calendarType === false || $calendarType->length === 0 || $href === null) {
                continue;
            }

            $name = $this->firstText(
                $calendarsXPath,
                './d:propstat/d:prop/d:displayname',
                $response
            );

            if (!in_array($name, $excludedCalendars)) {
                $calendars[] = [
                    'name' => $name ?? 'Calendar',
                    'url' => $this->resolveHref($href, $homeUrl),
                ];
            }
        }

        return $calendars;
    }

    private function calendarQuery(DateTimeImmutable $start, DateTimeImmutable $end): string
    {
        $startValue = $start->format('Ymd\THis\Z');
        $endValue = $end->format('Ymd\THis\Z');

        return <<<XML
            <?xml version="1.0" encoding="utf-8"?>
            <c:calendar-query xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav">
                <d:prop>
                    <c:calendar-data>
                        <c:expand start="{$startValue}" end="{$endValue}"/>
                    </c:calendar-data>
                </d:prop>
                <c:filter>
                    <c:comp-filter name="VCALENDAR">
                        <c:comp-filter name="VEVENT">
                            <c:time-range start="{$startValue}" end="{$endValue}"/>
                        </c:comp-filter>
                    </c:comp-filter>
                </c:filter>
            </c:calendar-query>
            XML;
    }

    private function parseEvents(string $calendarData, string $calendarName): array
    {
        $calendarData = preg_replace('/\r?\n[ \t]/', '', $calendarData) ?? $calendarData;
        $events = [];
        $currentEvent = null;

        foreach (preg_split('/\r\n|\r|\n/', $calendarData) ?: [] as $line) {
            $line = trim($line);

            if (strcasecmp($line, 'BEGIN:VEVENT') === 0) {
                $currentEvent = [];

                continue;
            }

            if (strcasecmp($line, 'END:VEVENT') === 0 && $currentEvent !== null) {
                $events[] = $this->formatEvent($currentEvent, $calendarName);
                $currentEvent = null;

                continue;
            }

            if ($currentEvent === null || ! str_contains($line, ':')) {
                continue;
            }

            [$property, $value] = explode(':', $line, 2);
            $propertyParts = explode(';', $property);
            $propertyName = strtoupper(array_shift($propertyParts));
            $parameters = [];

            foreach ($propertyParts as $parameter) {
                if (! str_contains($parameter, '=')) {
                    continue;
                }

                [$name, $parameterValue] = explode('=', $parameter, 2);
                $parameters[strtoupper($name)] = trim($parameterValue, '"');
            }

            if ($propertyName === 'SUMMARY') {
                $currentEvent['summary'] = $this->unescapeText($value);
            } elseif ($propertyName === 'DTSTART' || $propertyName === 'DTEND') {
                $currentEvent[strtolower($propertyName)] = [
                    'value' => $value,
                    'parameters' => $parameters,
                ];
            }
        }

        return $events;
    }

    private function formatEvent(array $event, string $calendarName): array
    {
        if (! isset($event['dtstart'])) {
            throw new RuntimeException('iCloud returned an event without a start time.');
        }

        $start = $this->parseIcsDate(
            $event['dtstart']['value'],
            $event['dtstart']['parameters']
        );
        $end = isset($event['dtend'])
            ? $this->parseIcsDate($event['dtend']['value'], $event['dtend']['parameters'])
            : null;

        return [
            'calendar' => $calendarName,
            'summary' => $event['summary'] ?? '(Untitled event)',
            'start' => $start['value'],
            'end' => $end['value'] ?? null,
            'all_day' => $start['all_day'],
        ];
    }

    private function parseIcsDate(string $value, array $parameters): array
    {
        if (strtoupper($parameters['VALUE'] ?? '') === 'DATE' || preg_match('/^\d{8}$/D', $value)) {
            $date = DateTimeImmutable::createFromFormat(
                '!Ymd',
                $value,
                new DateTimeZone('UTC')
            );

            if ($date === false || $date->format('Ymd') !== $value) {
                throw new RuntimeException('iCloud returned an invalid all-day event date.');
            }

            return ['value' => $date->format('Y-m-d'), 'all_day' => true];
        }

        if (! preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})?(Z)?$/D', $value, $parts)) {
            throw new RuntimeException('iCloud returned an unsupported event date.');
        }

        $timezoneName = ($parts[7] ?? '') === 'Z'
            ? 'UTC'
            : ($parameters['TZID'] ?? config('app.timezone', 'UTC'));

        try {
            $timezone = new DateTimeZone($timezoneName);
        } catch (\Exception $exception) {
            throw new RuntimeException('iCloud returned an unsupported event timezone.', previous: $exception);
        }

        $dateValue = "{$parts[1]}-{$parts[2]}-{$parts[3]} {$parts[4]}:{$parts[5]}:"
            .($parts[6] ?? '00');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $dateValue, $timezone);

        if ($date === false) {
            throw new RuntimeException('iCloud returned an invalid event date.');
        }

        return ['value' => $date->format(DATE_ATOM), 'all_day' => false];
    }

    private function unescapeText(string $value): string
    {
        return preg_replace_callback(
            '/\\\\([nN,;\\\\])/',
            fn (array $match) => match ($match[1]) {
                'n', 'N' => "\n",
                ',' => ',',
                ';' => ';',
                '\\' => '\\',
            },
            $value
        ) ?? $value;
    }

    private function monthRange(string $month): array
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month)) {
            throw new InvalidArgumentException('Month must use YYYY-MM format.');
        }

        $start = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            "{$month}-01",
            new DateTimeZone('UTC')
        );

        if ($start === false) {
            throw new InvalidArgumentException('Month must use YYYY-MM format.');
        }

        return [$start, $start->modify('first day of next month')];
    }

    private function calendarGridRange(string $month): array
    {
        [$monthStart] = $this->monthRange($month);
        $leadingDays = (int) $monthStart->format('N') - 1;
        $start = $monthStart->modify("-{$leadingDays} days");
        $dayCount = (int) ceil(($leadingDays + (int) $monthStart->format('t')) / 7) * 7;

        return [$start, $start->modify("+{$dayCount} days")];
    }

    private function parseDay(string $day): DateTimeImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)) {
            throw new InvalidArgumentException('Day must use YYYY-MM-DD format.');
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $day,
            new DateTimeZone('UTC')
        );

        if ($date === false || $date->format('Y-m-d') !== $day) {
            throw new InvalidArgumentException('Day must use YYYY-MM-DD format.');
        }

        return $date;
    }

    private function eventOverlapsDates(array $event, string $startDate, string $endDate): bool
    {
        [$eventStart, $eventEnd] = $this->eventDateRange($event);

        return $eventStart <= $endDate && $eventEnd >= $startDate;
    }

    private function eventDateRange(array $event): array
    {
        $start = new DateTimeImmutable($event['start']);
        $startDate = $start->format('Y-m-d');

        if (! is_string($event['end'] ?? null) || $event['end'] === '') {
            return [$startDate, $startDate];
        }

        $end = new DateTimeImmutable($event['end']);
        $lastEventMoment = $event['all_day']
            ? $end->modify('-1 day')
            : $end->modify('-1 second');

        if ($lastEventMoment < $start) {
            $lastEventMoment = $start;
        }

        return [$startDate, $lastEventMoment->format('Y-m-d')];
    }

    private function request(string $method, string $url, string $body, string $depth): string
    {
        $username = config('services.icloud.username');
        $password = config('services.icloud.app_password');

        if (! is_string($username) || trim($username) === ''
            || ! is_string($password) || trim($password) === '') {
            throw new RuntimeException('Set ICLOUD_USERNAME and ICLOUD_APP_PASSWORD in the server environment.');
        }

        $this->assertICloudUrl($url);

        for ($redirects = 0; $redirects <= 3; $redirects++) {
            try {
                $response = Http::withBasicAuth($username, $password)
                    ->accept('application/xml')
                    ->withHeaders([
                        'Content-Type' => 'application/xml; charset=utf-8',
                        'Depth' => $depth,
                    ])
                    ->timeout(20)
                    ->withOptions(['allow_redirects' => false])
                    ->send($method, $url, ['body' => $body]);
            } catch (ConnectionException $exception) {
                throw new RuntimeException('Unable to connect to iCloud CalDAV.', previous: $exception);
            }

            if ($response->redirect()) {
                $location = $response->header('Location');

                if (! is_string($location) || $redirects === 3) {
                    break;
                }

                $url = $this->resolveHref($location, $url);

                continue;
            }

            if (! $response->successful()) {
                throw new RuntimeException(
                    "iCloud CalDAV {$method} returned HTTP {$response->status()}."
                );
            }

            return $response->body();
        }

        throw new RuntimeException('iCloud CalDAV returned too many redirects.');
    }

    private function assertICloudUrl(string $url): void
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        if (($parts['scheme'] ?? '') !== 'https'
            || ($host !== 'icloud.com' && ! str_ends_with($host, '.icloud.com'))
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw new RuntimeException('iCloud returned an unexpected calendar URL.');
        }
    }

    private function resolveHref(string $href, string $baseUrl): string
    {
        if (preg_match('/^https?:\/\//i', $href)) {
            $url = $href;
        } else {
            $base = parse_url($baseUrl);
            $origin = ($base['scheme'] ?? 'https').'://'.($base['host'] ?? '');

            if (isset($base['port'])) {
                $origin .= ':'.$base['port'];
            }

            if (str_starts_with($href, '//')) {
                $url = ($base['scheme'] ?? 'https').':'.$href;
            } elseif (str_starts_with($href, '/')) {
                $url = $origin.$href;
            } else {
                $basePath = $base['path'] ?? '/';
                $directory = substr($basePath, 0, strrpos($basePath, '/') + 1);
                $url = $origin.$directory.$href;
            }
        }

        $this->assertICloudUrl($url);

        return $url;
    }

    private function xpath(string $xml): DOMXPath
    {
        $document = new DOMDocument;
        $previousErrorMode = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        if (! $loaded) {
            throw new RuntimeException('iCloud returned an invalid XML response.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('d', 'DAV:');
        $xpath->registerNamespace('c', 'urn:ietf:params:xml:ns:caldav');

        return $xpath;
    }

    private function firstText(DOMXPath $xpath, string $query, ?DOMElement $context = null): ?string
    {
        $nodes = $xpath->query($query, $context);
        $value = $nodes?->item(0)?->textContent;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
