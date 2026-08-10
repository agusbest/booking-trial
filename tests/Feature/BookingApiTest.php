<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParentUser;
use App\Models\Student;
use App\Models\TrialClass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    private function createParent(): ParentUser
    {
        return ParentUser::create([
            'name' => 'Test Parent',
            'email' => 'parent@example.com',
        ]);
    }

    private function createStudent(ParentUser $parent): Student
    {
        return Student::create([
            'parent_user_id' => $parent->id,
            'name' => 'Test Student',
        ]);
    }

    private function createClass(int $capacity = 4): TrialClass
    {
        return TrialClass::create([
            'title' => 'Math Trial Class',
            'starts_at' => now()->addDays(2),
            'capacity' => $capacity,
        ]);
    }

    public function test_parent_can_create_booking_for_owned_student(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $response = $this->postJson('/api/bookings', [
            'parent_user_id' => $parent->id,
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath(
                'data.status',
                BookingStatus::PendingPayment->value
            );

        $this->assertDatabaseHas('bookings', [
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::PendingPayment->value,
        ]);
    }

    public function test_parent_cannot_book_for_another_parents_student(): void
    {
        $parentA = $this->createParent();

        $parentB = ParentUser::create([
            'name' => 'Another Parent',
            'email' => 'another@example.com',
        ]);

        $student = $this->createStudent($parentB);
        $trialClass = $this->createClass();

        $response = $this->postJson('/api/bookings', [
            'parent_user_id' => $parentA->id,
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
        ]);

        $response
            ->assertForbidden()
            ->assertJson([
                'message' => 'Student does not belong to this parent.',
            ]);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_request_validates_required_fields(): void
    {
        $response = $this->postJson('/api/bookings', []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'parent_user_id',
                'student_id',
                'trial_class_id',
            ]);
    }

    public function test_parent_can_complete_successful_payment(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $bookingResponse = $this->postJson('/api/bookings', [
            'parent_user_id' => $parent->id,
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
        ]);

        $bookingId = $bookingResponse->json('data.id');

        $response = $this->postJson(
            "/api/bookings/{$bookingId}/payment",
            [
                'success' => true,
            ]
        );

        $response
            ->assertOk()
            ->assertJsonPath(
                'data.status',
                BookingStatus::Confirmed->value
            );

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => BookingStatus::Confirmed->value,
        ]);
    }

    public function test_failed_payment_returns_payment_failed_status(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $bookingResponse = $this->postJson('/api/bookings', [
            'parent_user_id' => $parent->id,
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
        ]);

        $bookingId = $bookingResponse->json('data.id');

        $response = $this->postJson(
            "/api/bookings/{$bookingId}/payment",
            [
                'success' => false,
            ]
        );

        $response
            ->assertOk()
            ->assertJsonPath(
                'data.status',
                BookingStatus::PaymentFailed->value
            );
    }

    public function test_duplicate_booking_returns_conflict(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $payload = [
            'parent_user_id' => $parent->id,
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
        ];

        $this->postJson('/api/bookings', $payload)
            ->assertCreated();

        $this->postJson('/api/bookings', $payload)
            ->assertStatus(409)
            ->assertJson([
                'message' => 'Student already has an active booking for this class.',
            ]);
    }

    public function test_payment_endpoint_rejects_invalid_booking_state(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $booking = Booking::create([
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        $response = $this->postJson(
            "/api/bookings/{$booking->id}/payment",
            [
                'success' => true,
            ]
        );

        $response
            ->assertStatus(409)
            ->assertJson([
                'message' => 'Booking is not awaiting payment.',
            ]);
    }

    public function test_payment_endpoint_validates_success_field(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $booking = Booking::create([
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::PendingPayment,
        ]);

        $response = $this->postJson(
            "/api/bookings/{$booking->id}/payment",
            []
        );

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'success',
            ]);
    }
}
