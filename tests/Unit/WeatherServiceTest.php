<?php

namespace Tests\Unit;

use App\Services\WeatherService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    public function test_it_requests_five_days_and_labels_them_with_short_weekdays(): void
    {
        Http::fake([
            'https://api.open-meteo.com/v1/forecast*' => Http::response(
                $this->forecastResponse([
                    '2026-12-30',
                    '2026-12-31',
                    '2027-01-01',
                    '2027-01-02',
                    '2027-01-03',
                ]),
                200
            ),
        ]);

        $forecast = app(WeatherService::class)->forecastDays('51.5', '-0.1');

        $this->assertCount(5, $forecast['daily']);
        $this->assertSame(
            ['Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            $forecast['daily']->pluck('short_day_name')->all()
        );
        $this->assertSame(25.0, $forecast['daily'][0]['precipitation_probability']);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'forecast_days=5'));
    }

    public function test_it_uses_only_complete_daily_series_entries(): void
    {
        $response = $this->forecastResponse([
            '2026-12-30',
            '2026-12-31',
            '2027-01-01',
            '2027-01-02',
            '2027-01-03',
        ]);
        $response['daily']['temperature_2m_min'] = array_slice($response['daily']['temperature_2m_min'], 0, 4);

        Http::fake([
            'https://api.open-meteo.com/v1/forecast*' => Http::response($response, 200),
        ]);

        $forecast = app(WeatherService::class)->forecastDays('51.5', '-0.1');

        $this->assertCount(4, $forecast['daily']);
        $this->assertSame('Sat', $forecast['daily'][3]['short_day_name']);
    }

    private function forecastResponse(array $dates): array
    {
        return [
            'daily' => [
                'time' => $dates,
                'weather_code' => array_fill(0, count($dates), 0),
                'temperature_2m_max' => array_fill(0, count($dates), 8),
                'temperature_2m_min' => array_fill(0, count($dates), 2),
                'precipitation_probability_max' => array_fill(0, count($dates), 50),
                'precipitation_hours' => array_fill(0, count($dates), 12),
            ],
        ];
    }
}
