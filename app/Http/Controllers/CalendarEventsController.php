<?php

namespace App\Http\Controllers;

use App\Services\ICloudCalendarService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class CalendarEventsController extends Controller
{
    public function month(string $month, ICloudCalendarService $calendar): JsonResponse
    {
        try {
            return response()->json([
                'markers' => $calendar->eventMarkersForMonth($month),
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function day(string $day, ICloudCalendarService $calendar): JsonResponse
    {
        try {
            return response()->json([
                'date' => $day,
                'events' => $calendar->eventsForDay($day),
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }
}
