<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TrialClass;
use Illuminate\Http\JsonResponse;

class TrialClassController extends Controller
{
    public function roster(TrialClass $trialClass): JsonResponse
    {
        $trialClass->load([
            'bookings' => fn($query) => $query
                ->where('status', 'confirmed')
                ->with('student:id,name'),
        ]);

        return response()->json([
            'data' => [
                'trial_class' => [
                    'id' => $trialClass->id,
                    'title' => $trialClass->title,
                    'starts_at' => $trialClass->starts_at,
                    'capacity' => $trialClass->capacity,
                ],
                'confirmed_count' => $trialClass->bookings->count(),
                'students' => $trialClass->bookings
                    ->map(fn($booking) => [
                        'id' => $booking->student->id,
                        'name' => $booking->student->name,
                    ])
                    ->values(),
            ],
        ]);
    }
}
