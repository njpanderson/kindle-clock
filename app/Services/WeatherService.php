<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

use App\Helpers\DateTime;

// https://open-meteo.com/en/docs
class WeatherService
{
    public function forecastDays(
        $lat,
        $lng,
        int $days = 5
    ) {
        $forecast = $this->fetchForecast($lat, $lng, $days);

        $daily = $forecast['daily'] ?? [];
        $requiredFields = [
            'weather_code',
            'temperature_2m_max',
            'temperature_2m_min',
            'precipitation_probability_max',
            'precipitation_hours',
        ];

        if (! is_array($daily['time'] ?? null)) {
            throw new \UnexpectedValueException('Weather forecast response is missing daily dates.');
        }

        $transposed = [];
        $numEntries = count($daily['time']);

        foreach ($requiredFields as $field) {
            if (! is_array($daily[$field] ?? null)) {
                throw new \UnexpectedValueException("Weather forecast response is missing daily field: {$field}");
            }

            $numEntries = min($numEntries, count($daily[$field]));
        }

        for ($i = 0; $i < $numEntries; $i++) {
            $date = new Carbon($daily['time'][$i]);
            $weatherCode = $daily['weather_code'][$i];
            $weather = config('weathercodes.' . $weatherCode);

            if (
                ! is_numeric($daily['temperature_2m_max'][$i])
                || ! is_numeric($daily['temperature_2m_min'][$i])
                || ! is_numeric($daily['precipitation_probability_max'][$i])
                || ! is_numeric($daily['precipitation_hours'][$i])
            ) {
                continue;
            }

            if (! is_array($weather) || ! isset($weather['day']['icon'], $weather['night']['icon'])) {
                throw new \UnexpectedValueException("Weather forecast response contains an unsupported weather code: {$weatherCode}");
            }

            $entry = [
                'time' => $date,
                'dayName' => DateTime::relativeDayName($date),
                'short_day_name' => $date->format('D'),
                'weather_code' => $weatherCode,
                'temperature_2m_max' => $daily['temperature_2m_max'][$i],
                'temperature_2m_min' => $daily['temperature_2m_min'][$i],
                'precipitation_probability_max' => $daily['precipitation_probability_max'][$i],
                'precipitation_hours' => $daily['precipitation_hours'][$i],
                'image' => $weather,
                'day_icon' => svg($weather['day']['icon'], 'w-full')->toHtml(),
                'night_icon' => svg($weather['night']['icon'], 'w-full')->toHtml(),
            ];

            // Formulate precipitation probability based on ((hours / 24) * max)
            $entry['precipitation_probability'] = (
                round(
                    ($entry['precipitation_hours'] / 24) * $entry['precipitation_probability_max']
                )
            );

            $transposed[] = $entry; // Add the entry to the transposed array
        }

        // If you want the transposed array to be indexed numerically
        $transposed = array_values($transposed);

        $forecast['daily'] = collect($transposed);

        return $forecast;
    }

    public function fetchForecast($lat, $lng, int $days)
    {
        $options = [
            'latitude' => $lat,
            'longitude' => $lng,
            'daily' => implode(',', [
                'weather_code',
                'temperature_2m_max',
                'temperature_2m_min',
                'precipitation_probability_max',
                'precipitation_hours'
            ]),
            'wind_speed_unit' => 'mph',
            'timezone' => 'auto',
            'forecast_days' => $days,
            // 'models' => 'ukmo_seamless'
        ];

        // Define a cache key based on the city name
        $cacheKey = crc32(
            'weather_forecast_' . $lat . $lng . $days . json_encode($options)
        );

        // Attempt to retrieve the forecast from the cache
        return Cache::remember($cacheKey, 3600, function () use ($options) {
            // https://api.open-meteo.com/v1/forecast?latitude=51.5085&longitude=-0.1257&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max&wind_speed_unit=mph&timezone=auto&forecast_days=5&models=ukmo_seamless
            $response = Http::acceptJson()
                ->timeout(3)
                ->get('https://api.open-meteo.com/v1/forecast', $options);

            if ($response->successful()) {
                return $response->json();
            } else {
                throw new \Exception('Unable to fetch weather data - status: ' .  $response->status());
            }
        });
    }
}
