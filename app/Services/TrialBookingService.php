<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\Student;
use App\Models\TrialClass;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TrialBookingService
{

    // Create booking
    public function createBooking(
        Student $student,
        TrialClass $trialClass
    ): Booking {
        $existingBooking = Booking::query()
            ->where('student_id', $student->id)
            ->where('trial_class_id', $trialClass->id)
            ->whereIn('status', [
                BookingStatus::PendingPayment->value,
                BookingStatus::Confirmed->value,
            ])
            ->exists();

        if ($existingBooking) {
            throw new RuntimeException(
                'Student already has an active booking for this class.'
            );
        }

        return Booking::create([
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::PendingPayment,
        ]);
    }


    // payment
    public function processPayment(
        Booking $booking,
        bool $success
    ): Booking {
        if ($booking->status !== BookingStatus::PendingPayment) {
            throw new RuntimeException(
                'Booking is not awaiting payment.'
            );
        }

        if (! $success) {
            DB::transaction(function () use ($booking) {
                PaymentAttempt::create([
                    'booking_id' => $booking->id,
                    'status' => PaymentStatus::Failed,
                    'transaction_reference' => 'MOCK-FAILED-' . uniqid(),
                ]);

                $booking->update([
                    'status' => BookingStatus::PaymentFailed,
                ]);
            });

            return $booking->fresh();
        }

        return $this->confirmSuccessfulPayment($booking);
    }

    // Successful payment
    private function confirmSuccessfulPayment(
        Booking $booking
    ): Booking {
        return DB::transaction(function () use ($booking) {

            $trialClass = TrialClass::query()
                ->whereKey($booking->trial_class_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Re-check booking state
            $booking->refresh();

            if ($booking->status !== BookingStatus::PendingPayment) {
                throw new RuntimeException(
                    'Booking is no longer awaiting payment.'
                );
            }

            // Re-check duplicate confirmed booking
            $alreadyConfirmed = Booking::query()
                ->where('student_id', $booking->student_id)
                ->where('trial_class_id', $trialClass->id)
                ->where('status', BookingStatus::Confirmed)
                ->where('id', '!=', $booking->id)
                ->exists();

            if ($alreadyConfirmed) {
                throw new RuntimeException(
                    'Student already has a confirmed booking for this class.'
                );
            }

            // Re-check capacity
            $confirmedCount = Booking::query()
                ->where('trial_class_id', $trialClass->id)
                ->where('status', BookingStatus::Confirmed)
                ->count();

            if ($confirmedCount >= $trialClass->capacity) {
                PaymentAttempt::create([
                    'booking_id' => $booking->id,
                    'status' => PaymentStatus::Success,
                    'transaction_reference' => 'MOCK-SUCCESS-' . uniqid(),
                ]);

                $booking->update([
                    'status' => BookingStatus::Cancelled,
                ]);

                return $booking->fresh();
            }

            // Record successful payment
            PaymentAttempt::create([
                'booking_id' => $booking->id,
                'status' => PaymentStatus::Success,
                'transaction_reference' => 'MOCK-SUCCESS-' . uniqid(),
            ]);

            // Confirm booking
            $booking->update([
                'status' => BookingStatus::Confirmed,
            ]);

            return $booking->fresh();
        });
    }
}
