<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ParentUser;
use App\Models\PaymentAttempt;
use App\Models\Student;
use App\Models\TrialClass;
use App\Services\TrialBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TrialBookingTest extends TestCase
{
    use RefreshDatabase;

    private TrialBookingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(TrialBookingService::class);
    }

    private function createParent(
        string $name = 'Test Parent',
        string $email = 'parent@example.com'
    ): ParentUser {
        return ParentUser::create([
            'name' => $name,
            'email' => $email,
        ]);
    }

    private function createStudent(
        ParentUser $parent,
        string $name = 'Test Student'
    ): Student {
        return Student::create([
            'parent_user_id' => $parent->id,
            'name' => $name,
        ]);
    }

    private function createClass(
        int $capacity = 4,
        string $title = 'Test Trial Class'
    ): TrialClass {
        return TrialClass::create([
            'title' => $title,
            'starts_at' => now()->addDays(2),
            'capacity' => $capacity,
        ]);
    }

    public function test_it_creates_a_pending_payment_booking(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $booking = $this->service->createBooking(
            $student,
            $trialClass
        );

        $this->assertSame(
            BookingStatus::PendingPayment,
            $booking->status
        );

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::PendingPayment->value,
        ]);
    }

    public function test_successful_payment_confirms_booking(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $booking = $this->service->createBooking(
            $student,
            $trialClass
        );

        $booking = $this->service->processPayment(
            $booking,
            true
        );

        $this->assertSame(
            BookingStatus::Confirmed,
            $booking->status
        );

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => BookingStatus::Confirmed->value,
        ]);

        $this->assertDatabaseHas('payment_attempts', [
            'booking_id' => $booking->id,
            'status' => PaymentStatus::Success->value,
        ]);
    }

    public function test_failed_payment_marks_booking_as_failed(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $booking = $this->service->createBooking(
            $student,
            $trialClass
        );

        $booking = $this->service->processPayment(
            $booking,
            false
        );

        $this->assertSame(
            BookingStatus::PaymentFailed,
            $booking->status
        );

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => BookingStatus::PaymentFailed->value,
        ]);

        $this->assertDatabaseHas('payment_attempts', [
            'booking_id' => $booking->id,
            'status' => PaymentStatus::Failed->value,
        ]);
    }

    public function test_student_cannot_create_duplicate_active_booking(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $this->service->createBooking(
            $student,
            $trialClass
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Student already has an active booking for this class.'
        );

        $this->service->createBooking(
            $student,
            $trialClass
        );
    }

    public function test_student_cannot_confirm_duplicate_booking(): void
    {
        $parent = $this->createParent();
        $student = $this->createStudent($parent);
        $trialClass = $this->createClass();

        $confirmedBooking = Booking::create([
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::Confirmed,
        ]);

        $pendingBooking = Booking::create([
            'student_id' => $student->id,
            'trial_class_id' => $trialClass->id,
            'status' => BookingStatus::PendingPayment,
        ]);

        $this->expectException(RuntimeException::class);

        $this->service->processPayment(
            $pendingBooking,
            true
        );

        $this->assertDatabaseHas('bookings', [
            'id' => $confirmedBooking->id,
            'status' => BookingStatus::Confirmed->value,
        ]);
    }

    public function test_fourth_student_can_take_the_last_seat(): void
    {
        $parent = $this->createParent();

        $students = [
            $this->createStudent($parent, 'Student 1'),
            $this->createStudent($parent, 'Student 2'),
            $this->createStudent($parent, 'Student 3'),
            $this->createStudent($parent, 'Student 4'),
        ];

        $trialClass = $this->createClass();

        foreach (array_slice($students, 0, 3) as $student) {
            $booking = $this->service->createBooking(
                $student,
                $trialClass
            );

            $this->service->processPayment(
                $booking,
                true
            );
        }

        $lastBooking = $this->service->createBooking(
            $students[3],
            $trialClass
        );

        $lastBooking = $this->service->processPayment(
            $lastBooking,
            true
        );

        $this->assertSame(
            BookingStatus::Confirmed,
            $lastBooking->status
        );

        $this->assertSame(
            4,
            Booking::query()
                ->where('trial_class_id', $trialClass->id)
                ->where('status', BookingStatus::Confirmed)
                ->count()
        );
    }

    public function test_booking_is_cancelled_when_payment_succeeds_but_class_is_full(): void
    {
        $parent = $this->createParent();

        $students = [
            $this->createStudent($parent, 'Student 1'),
            $this->createStudent($parent, 'Student 2'),
            $this->createStudent($parent, 'Student 3'),
            $this->createStudent($parent, 'Student 4'),
            $this->createStudent($parent, 'Student 5'),
        ];

        $trialClass = $this->createClass();

        foreach (array_slice($students, 0, 4) as $student) {
            $booking = $this->service->createBooking(
                $student,
                $trialClass
            );

            $this->service->processPayment(
                $booking,
                true
            );
        }

        $fifthBooking = $this->service->createBooking(
            $students[4],
            $trialClass
        );

        $fifthBooking = $this->service->processPayment(
            $fifthBooking,
            true
        );

        $this->assertSame(
            BookingStatus::Cancelled,
            $fifthBooking->status
        );

        $this->assertSame(
            4,
            Booking::query()
                ->where('trial_class_id', $trialClass->id)
                ->where('status', BookingStatus::Confirmed)
                ->count()
        );

        $this->assertDatabaseHas('payment_attempts', [
            'booking_id' => $fifthBooking->id,
            'status' => PaymentStatus::Success->value,
        ]);
    }

    public function test_payment_failure_does_not_consume_a_seat(): void
    {
        $parent = $this->createParent();

        $students = [
            $this->createStudent($parent, 'Student 1'),
            $this->createStudent($parent, 'Student 2'),
        ];

        $trialClass = $this->createClass();

        $booking = $this->service->createBooking(
            $students[0],
            $trialClass
        );

        $this->service->processPayment(
            $booking,
            false
        );

        $confirmedCount = Booking::query()
            ->where('trial_class_id', $trialClass->id)
            ->where('status', BookingStatus::Confirmed)
            ->count();

        $this->assertSame(0, $confirmedCount);

        $secondBooking = $this->service->createBooking(
            $students[1],
            $trialClass
        );

        $secondBooking = $this->service->processPayment(
            $secondBooking,
            true
        );

        $this->assertSame(
            BookingStatus::Confirmed,
            $secondBooking->status
        );
    }

    public function test_confirmed_bookings_never_exceed_class_capacity(): void
    {
        $parent = $this->createParent();

        $students = [];

        for ($i = 1; $i <= 6; $i++) {
            $students[] = $this->createStudent(
                $parent,
                "Student {$i}"
            );
        }

        $trialClass = $this->createClass(capacity: 4);

        foreach ($students as $student) {
            $booking = $this->service->createBooking(
                $student,
                $trialClass
            );

            $this->service->processPayment(
                $booking,
                true
            );
        }

        $confirmedCount = Booking::query()
            ->where('trial_class_id', $trialClass->id)
            ->where('status', BookingStatus::Confirmed)
            ->count();

        $this->assertLessThanOrEqual(
            $trialClass->capacity,
            $confirmedCount
        );

        $this->assertSame(4, $confirmedCount);
    }

    public function test_only_confirmed_bookings_count_toward_capacity(): void
    {
        $parent = $this->createParent();

        $students = [
            $this->createStudent($parent, 'Student 1'),
            $this->createStudent($parent, 'Student 2'),
            $this->createStudent($parent, 'Student 3'),
            $this->createStudent($parent, 'Student 4'),
            $this->createStudent($parent, 'Student 5'),
        ];

        $trialClass = $this->createClass();

        foreach (array_slice($students, 0, 3) as $student) {
            $booking = $this->service->createBooking(
                $student,
                $trialClass
            );

            $this->service->processPayment(
                $booking,
                true
            );
        }

        $failedBooking = $this->service->createBooking(
            $students[3],
            $trialClass
        );

        $this->service->processPayment(
            $failedBooking,
            false
        );

        $cancelledBooking = $this->service->createBooking(
            $students[4],
            $trialClass
        );

        $cancelledBooking->update([
            'status' => BookingStatus::Cancelled,
        ]);

        $confirmedCount = Booking::query()
            ->where('trial_class_id', $trialClass->id)
            ->where('status', BookingStatus::Confirmed)
            ->count();

        $this->assertSame(3, $confirmedCount);
    }
}
