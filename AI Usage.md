# AI Usage

## AI Tools Used

I used **ChatGPT** as a development assistant during this take-home task.

AI was used as a supporting tool for reasoning, code review, debugging, test design, and documentation. The final implementation decisions, code integration, testing, and verification were performed by me.

---

## What I Used AI For

I used AI mainly for:

- Reviewing the initial technical approach and architecture.
- Thinking through the booking lifecycle and edge cases.
- Reviewing the database relationships and migration structure.
- Helping identify potential race conditions around the last available seat.
- Reviewing Laravel implementation details.
- Generating initial test cases for booking and payment scenarios.
- Debugging failing tests and HTTP/API errors.
- Reviewing the implementation against the task requirements.
- Structuring the README and technical documentation.

AI was not used as a replacement for understanding the implementation. I reviewed and integrated the generated suggestions into the actual project.

---

## One Place Where AI Helped Me Move Faster

The biggest productivity improvement was around the **last-seat race condition**.

Instead of only checking the number of confirmed bookings before confirming a payment, I used AI to reason through the concurrent scenario:

```text
Class capacity: 4
Confirmed bookings: 3

Payment A ──► final seat
Payment B ──► final seat
```

The important insight was that both requests could observe the same available seat if the check was performed without database-level synchronization.

The final implementation uses:

```php
DB::transaction(function () {
    $trialClass = TrialClass::query()
        ->whereKey($booking->trial_class_id)
        ->lockForUpdate()
        ->firstOrFail();

    // Re-check capacity
    // Confirm or cancel
});
```

AI helped me reason through the concurrency sequence and identify where the capacity check needed to occur.

I then implemented the approach in the service layer and verified the resulting behavior with the test suite.

---

## One Place Where I Corrected or Rejected AI Output

During the implementation, AI initially suggested adding or documenting functionality that was not actually implemented in the project.

For example, a roster API was discussed separately from the existing implementation. Rather than leaving the README claiming that the endpoint existed, I checked the actual code and added the required roster endpoint and tests.

I also avoided claiming that the automated tests performed a true concurrent race simulation when they did not.

The documentation therefore distinguishes between:

- the actual automated test coverage, and
- the database locking strategy used to protect the last-seat concurrency case.

This was important to keep the README technically accurate instead of simply accepting generated documentation.

---

## How I Verified the Final Implementation

I verified the implementation through several layers.

### Automated Tests

I ran:

```bash
php artisan test
```

The final test suite covers:

- booking creation
- request validation
- parent/student ownership
- duplicate bookings
- successful payment
- failed payment
- invalid payment states
- class capacity
- last-seat behavior
- booking state transitions
- roster output
- exclusion of non-confirmed bookings

The final suite contains **22 tests**.

### API Verification

I also verified the registered API routes and manually exercised the main API flow:

```text
POST /api/bookings
        ↓
pending_payment
        ↓
POST /api/bookings/{booking}/payment
        ↓
confirmed / payment_failed / cancelled
```

The roster endpoint was also verified:

```text
GET /api/trial-classes/{trialClass}/roster
```

and confirmed that only students with confirmed bookings are included.

### UI Verification

The responsive Blade/Tailwind demo was manually tested through the complete booking flow:

```text
Parent
  ↓
Student
  ↓
Trial Class
  ↓
Booking
  ↓
Payment
  ↓
Result
```

I also verified the application in a mobile-sized viewport.

---

## What I Would Change About My AI Workflow

If I repeated this task, I would use AI even more deliberately as a **reviewer rather than a code generator**.

My preferred workflow would be:

```text
1. Define requirements
        ↓
2. Design data model
        ↓
3. Implement core business logic
        ↓
4. Ask AI to challenge edge cases
        ↓
5. Write tests
        ↓
6. Implement API/UI
        ↓
7. Ask AI to review against requirements
        ↓
8. Run the complete test suite
        ↓
9. Manually verify the application
        ↓
10. Document only what actually exists
```

In particular, I would ask AI to focus on questions such as:

- What race conditions could still exist?
- Which business invariants are not protected?
- What happens if payment succeeds after capacity is reached?
- Can duplicate requests create duplicate bookings?
- Are the tests verifying behavior rather than implementation details?
- Does the documentation accurately describe the current code?

This makes AI more useful as a second engineering perspective while keeping the final technical decisions and verification under my control.

---

## Summary

AI was used as a development and reasoning assistant, primarily to accelerate analysis, debugging, test design, and documentation.

The final architecture, implementation, trade-offs, and verification were reviewed against the actual project requirements and validated through automated tests and manual application testing.