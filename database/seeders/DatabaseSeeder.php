<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ParentUser;
use App\Models\PaymentAttempt;
use App\Models\Student;
use App\Models\TrialClass;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Parents
        |--------------------------------------------------------------------------
        */

        $dani = ParentUser::create([
            'name' => 'Dani',
            'email' => 'dani@example.com',
        ]);

        $sinta = ParentUser::create([
            'name' => 'Sinta',
            'email' => 'sinta@example.com',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Students
        |--------------------------------------------------------------------------
        */

        $andi = Student::create([
            'parent_user_id' => $dani->id,
            'name' => 'Andi',
        ]);

        $rina = Student::create([
            'parent_user_id' => $dani->id,
            'name' => 'Rina',
        ]);

        $budi = Student::create([
            'parent_user_id' => $sinta->id,
            'name' => 'Budi',
        ]);

        $citra = Student::create([
            'parent_user_id' => $sinta->id,
            'name' => 'Citra',
        ]);

        $doni = Student::create([
            'parent_user_id' => $sinta->id,
            'name' => 'Doni',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Trial Classes
        |--------------------------------------------------------------------------
        */

        $availableClass = TrialClass::create([
            'title' => 'Math - Fractions',
            'starts_at' => now()->addDays(2)->setTime(10, 0),
            'capacity' => 4,
        ]);

        $lastSeatClass = TrialClass::create([
            'title' => 'Science - Plants',
            'starts_at' => now()->addDays(3)->setTime(13, 0),
            'capacity' => 4,
        ]);

        $fullClass = TrialClass::create([
            'title' => 'English - Conversation',
            'starts_at' => now()->addDays(4)->setTime(15, 0),
            'capacity' => 4,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Class B: 3 confirmed students
        |--------------------------------------------------------------------------
        */

        $booking1 = Booking::create([
            'student_id' => $andi->id,
            'trial_class_id' => $lastSeatClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        $booking2 = Booking::create([
            'student_id' => $budi->id,
            'trial_class_id' => $lastSeatClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        $booking3 = Booking::create([
            'student_id' => $citra->id,
            'trial_class_id' => $lastSeatClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Full class
        |--------------------------------------------------------------------------
        */

        Booking::create([
            'student_id' => $andi->id,
            'trial_class_id' => $fullClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        Booking::create([
            'student_id' => $rina->id,
            'trial_class_id' => $fullClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        Booking::create([
            'student_id' => $budi->id,
            'trial_class_id' => $fullClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        Booking::create([
            'student_id' => $citra->id,
            'trial_class_id' => $fullClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Payment failure example
        |--------------------------------------------------------------------------
        */

        $failedBooking = Booking::create([
            'student_id' => $doni->id,
            'trial_class_id' => $availableClass->id,
            'status' => BookingStatus::PaymentFailed,
        ]);

        PaymentAttempt::create([
            'booking_id' => $failedBooking->id,
            'status' => PaymentStatus::Failed,
            'transaction_reference' => 'MOCK-FAILED-001',
        ]);
    }
}
