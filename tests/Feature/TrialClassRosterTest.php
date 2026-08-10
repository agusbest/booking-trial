<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParentUser;
use App\Models\Student;
use App\Models\TrialClass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrialClassRosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_roster_contains_only_confirmed_students(): void
    {
        $parent = ParentUser::create([
            'name' => 'Test Parent',
            'email' => 'parent@example.com',
        ]);

        $studentConfirmed = Student::create([
            'parent_user_id' => $parent->id,
            'name' => 'Confirmed Student',
        ]);

        $studentPending = Student::create([
            'parent_user_id' => $parent->id,
            'name' => 'Pending Student',
        ]);

        $studentFailed = Student::create([
            'parent_user_id' => $parent->id,
            'name' => 'Failed Student',
        ]);

        $trialClass = TrialClass::create([
            'title' => 'Science Trial Class',
            'starts_at' => now()->addDays(2),
            'capacity' => 4,
        ]);

        Booking::create([
            'student_id' => $studentConfirmed->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        Booking::create([
            'student_id' => $studentPending->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::PendingPayment,
        ]);

        Booking::create([
            'student_id' => $studentFailed->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::PaymentFailed,
        ]);

        $response = $this->getJson(
            "/api/trial-classes/{$trialClass->id}/roster"
        );

        $response
            ->assertOk()
            ->assertJsonPath(
                'data.confirmed_count',
                1
            )
            ->assertJsonPath(
                'data.students.0.id',
                $studentConfirmed->id
            )
            ->assertJsonPath(
                'data.students.0.name',
                'Confirmed Student'
            )
            ->assertJsonMissing([
                'name' => 'Pending Student',
            ])
            ->assertJsonMissing([
                'name' => 'Failed Student',
            ]);
    }

    public function test_roster_returns_empty_when_class_has_no_confirmed_bookings(): void
    {
        $trialClass = TrialClass::create([
            'title' => 'Math Trial Class',
            'starts_at' => now()->addDays(2),
            'capacity' => 4,
        ]);

        $response = $this->getJson(
            "/api/trial-classes/{$trialClass->id}/roster"
        );

        $response
            ->assertOk()
            ->assertJsonPath(
                'data.confirmed_count',
                0
            )
            ->assertJsonPath(
                'data.students',
                []
            );
    }
}
