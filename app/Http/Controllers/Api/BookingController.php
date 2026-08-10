<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Student;
use App\Models\TrialClass;
use App\Services\TrialBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class BookingController extends Controller
{
    public function __construct(
        private readonly TrialBookingService $bookingService
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'parent_user_id' => ['required', 'integer', 'exists:parent_users,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'trial_class_id' => ['required', 'integer', 'exists:trial_classes,id'],
        ]);

        $student = Student::query()->findOrFail(
            $validated['student_id']
        );

        if ($student->parent_user_id !== $validated['parent_user_id']) {
            return response()->json([
                'message' => 'Student does not belong to this parent.',
            ], 403);
        }

        $trialClass = TrialClass::query()->findOrFail(
            $validated['trial_class_id']
        );

        try {
            $booking = $this->bookingService->createBooking(
                $student,
                $trialClass
            );
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        }

        return response()->json([
            'message' => 'Booking created. Payment is required.',
            'data' => [
                'id' => $booking->id,
                'student_id' => $booking->student_id,
                'trial_class_id' => $booking->trial_class_id,
                'status' => $booking->status->value,
            ],
        ], 201);
    }

    public function payment(
        Request $request,
        Booking $booking
    ): JsonResponse {
        $validated = $request->validate([
            'success' => ['required', 'boolean'],
        ]);

        try {
            $booking = $this->bookingService->processPayment(
                $booking,
                $validated['success']
            );
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        }

        return response()->json([
            'message' => match ($booking->status->value) {
                'confirmed' => 'Payment successful. Booking confirmed.',
                'payment_failed' => 'Payment failed.',
                'cancelled' => 'Payment succeeded but no seat was available.',
                default => 'Booking updated.',
            },
            'data' => [
                'id' => $booking->id,
                'status' => $booking->status->value,
            ],
        ]);
    }
}
