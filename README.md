# Trial Class Booking System

A Laravel-based trial class booking system focused on backend correctness, data integrity, payment state transitions, and safe handling of concurrent last-seat bookings.

The implementation prioritizes business logic and edge-case handling over frontend polish, as requested in the task.

## Features

- Parent and student management
- Trial class management
- Trial booking creation
- Parent/student ownership validation
- Duplicate booking prevention
- Mock payment flow
- Payment success and failure handling
- Trial class capacity enforcement
- Last-seat race-condition handling
- Transactional payment confirmation
- Confirmed-student roster API
- Responsive Blade + Tailwind demo UI
- Automated feature tests
- Synthetic seed data

---

## Tech Stack

- **PHP 8.2**
- **Laravel 12**
- **MySQL**
- **Blade**
- **Tailwind CSS**
- **JavaScript / Fetch API**
- **PHPUnit / Laravel Testing**

---

## What I Built

The system models a simple trial-class booking flow:

```text
Parent
  │
  └── Students
          │
          ▼
      Trial Class
          │
          ▼
        Booking
          │
          ▼
   Pending Payment
          │
      ┌───┴────┐
      ▼        ▼
   Success   Failure
      │        │
      ▼        ▼
 Confirmed  Payment Failed
```

A booking is only considered confirmed after a successful payment operation.

The system also prevents a confirmed booking from exceeding the trial class capacity.

---

# Architecture

The application uses a thin-controller / service-oriented approach.

```text
HTTP Request
     │
     ▼
Controller
     │
     ▼
TrialBookingService
     │
     ├── Business validation
     ├── Duplicate booking check
     ├── Payment state transition
     ├── Capacity check
     └── Database transaction
              │
              ▼
           MySQL
```

The controllers are responsible primarily for HTTP concerns, while booking business rules are centralized in the service layer.

This keeps the critical booking and payment logic easier to test and prevents business rules from being duplicated across controllers.

---

# Data Model

The core entities are:

```text
ParentUser
    │
    └──< Student
             │
             └──< Booking >── TrialClass
```

### ParentUser

Represents the parent who owns one or more students.

### Student

Belongs to a parent and can have bookings for trial classes.

### TrialClass

Represents a trial class with a defined capacity and schedule.

### Booking

Connects a student to a trial class and tracks the booking/payment state.

---

# Booking Status

The booking state is represented using an enum rather than arbitrary strings.

The main lifecycle is:

```text
pending_payment
       │
       ├── payment success ──► confirmed
       │
       └── payment failure ──► payment_failed
```

If payment succeeds but the class is already full because another booking was confirmed first:

```text
pending_payment
       │
       ▼
 payment success
       │
       ▼
 class is full
       │
       ▼
   cancelled
```

This ensures a successful payment attempt cannot violate the class capacity invariant.

---

# Last-Seat Race Handling

The most important concurrency case is when two users attempt to successfully pay for the final available seat at approximately the same time.

For example:

```text
Class capacity: 4
Confirmed bookings: 3

Payment A ──────┐
                ├──► Final seat
Payment B ──────┘
```

A simple application-level check such as:

```php
if ($confirmedCount < $capacity) {
    // confirm booking
}
```

is not sufficient by itself.

Two concurrent requests could both observe the same available seat before either request commits its changes.

## Solution

The payment confirmation is executed inside a database transaction and locks the relevant trial-class row using `lockForUpdate()`.

Conceptually:

```text
BEGIN TRANSACTION
        │
        ▼
Lock TrialClass row
        │
        ▼
Re-check confirmed bookings
        │
   ┌────┴─────┐
   ▼          ▼
Available    Full
   │          │
   ▼          ▼
Confirm    Cancel
   │
   ▼
COMMIT
```

The important point is that the capacity is **re-checked after acquiring the row lock**.

This serializes competing payment confirmations for the same trial class.

Therefore, if only one seat remains:

```text
Request A
    │
    ├── acquires lock
    ├── sees 1 seat
    ├── confirms
    └── commits
             │
             ▼
Request B
    │
    ├── acquires lock
    ├── re-checks capacity
    ├── sees class is full
    └── cancels
```

This preserves the core invariant:

```text
confirmed bookings <= class capacity
```

The locking strategy is implemented at the database transaction boundary rather than relying only on application-level checks.

---

# Duplicate Booking Prevention

A student should not be able to create multiple active bookings for the same trial class.

The booking service checks for an existing booking before creating a new one.

A duplicate booking attempt returns a conflict response instead of creating another booking.

This is handled as a business rule in the service layer and verified by automated tests.

---

# Payment Flow

Payment is intentionally mocked because the task does not require integration with a real payment provider.

The payment endpoint accepts a simple success/failure result.

### Successful payment

```http
POST /api/bookings/{booking}/payment
```

```json
{
    "success": true
}
```

If a seat is available:

```text
pending_payment → confirmed
```

If the class has become full:

```text
pending_payment → cancelled
```

### Failed payment

```http
POST /api/bookings/{booking}/payment
```

```json
{
    "success": false
}
```

Result:

```text
pending_payment → payment_failed
```

---

# API

## Create Booking

```http
POST /api/bookings
```

Example request:

```json
{
    "parent_user_id": 1,
    "student_id": 1,
    "trial_class_id": 1
}
```

Initial successful booking state:

```text
pending_payment
```

---

## Process Payment

```http
POST /api/bookings/{booking}/payment
```

Example:

```json
{
    "success": true
}
```

Possible resulting states:

- `confirmed`
- `payment_failed`
- `cancelled`

---

## Trial Class Roster

```http
GET /api/trial-classes/{trialClass}/roster
```

The roster contains only students with confirmed bookings.

Example response:

```json
{
    "data": {
        "trial_class": {
            "id": 1,
            "title": "Science Trial Class",
            "starts_at": "2026-08-12T10:00:00.000000Z",
            "capacity": 4
        },
        "confirmed_count": 2,
        "students": [
            {
                "id": 1,
                "name": "Dani"
            },
            {
                "id": 2,
                "name": "Budi"
            }
        ]
    }
}
```

Pending, failed, and cancelled bookings are intentionally excluded from the roster.

---

# Demo UI

A simple responsive Blade + Tailwind interface is included to demonstrate the complete booking flow.

The UI allows the reviewer to:

1. Select a parent.
2. Select one of the parent's students.
3. Select a trial class.
4. Create a booking.
5. Simulate successful or failed payment.
6. Observe the resulting booking state.

The frontend is intentionally simple because the task prioritizes backend correctness and edge-case handling.

The application root:

```text
http://127.0.0.1:8000/
```

---

# Installation

## Requirements

- PHP 8.2+
- Composer
- Node.js / npm
- MySQL

## 1. Clone the repository

```bash
git clone <YOUR_GITHUB_REPOSITORY_URL>
cd <PROJECT_DIRECTORY>
```

## 2. Install PHP dependencies

```bash
composer install
```

## 3. Install frontend dependencies

```bash
npm install
```

## 4. Configure environment

```bash
cp .env.example .env
```

Configure the database settings in `.env`.

Example:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ottodot_trial_booking
DB_USERNAME=root
DB_PASSWORD=
```

## 5. Generate application key

```bash
php artisan key:generate
```

## 6. Run migrations and seed synthetic data

```bash
php artisan migrate --seed
```

This creates the required tables and sample parents, students, trial classes, and bookings.

## 7. Build frontend assets

For development:

```bash
npm run dev
```

For a production build:

```bash
npm run build
```

## 8. Start Laravel

```bash
php artisan serve
```

Open:

```text
http://127.0.0.1:8000/
```

---

# Synthetic Data

The project includes seed data specifically for local development and demonstration.

The seeded data includes:

- Parent users
- Students
- Trial classes
- Sample booking states

No real customer, student, or payment data is included.

The seed data allows the complete booking and payment flow to be demonstrated immediately after:

```bash
php artisan migrate --seed
```

---

# Tests

Run the complete test suite with:

```bash
php artisan test
```

The automated tests cover the important business and edge cases, including:

- booking creation
- required-field validation
- parent/student ownership
- duplicate booking prevention
- successful payment
- failed payment
- invalid payment state
- class capacity
- last-seat behavior
- booking state transitions
- roster output
- exclusion of non-confirmed bookings

Current test suite:

```text
22 tests passed
```

The tests use Laravel's testing database infrastructure and refresh the database between tests where required.

---

# Time Spent

Approximately **[INSERT ACTUAL TIME] hours**, within the requested four-hour limit.

The majority of the implementation time was allocated to:

- data modeling
- booking business rules
- payment state transitions
- concurrency handling
- automated tests

Frontend styling was intentionally kept minimal.

---

# Assumptions

The following assumptions were made:

1. Payment is mocked because a real payment gateway was not required.
2. A booking starts in `pending_payment`.
3. A booking becomes `confirmed` only after successful payment and available capacity.
4. A successful payment attempt against a now-full class results in `cancelled`.
5. Failed payment results in `payment_failed`.
6. A student cannot create a duplicate active booking for the same trial class.
7. The roster contains only confirmed bookings.
8. Authentication and authorization were kept outside the core implementation scope.
9. The demo UI is intended to demonstrate the backend flow rather than represent a production-ready customer portal.
10. Database-level transaction locking is used as the concurrency mechanism for the last-seat problem.

---

# What I Deliberately Cut

To stay within the requested time limit and keep the implementation focused, the following were intentionally not implemented:

- Real payment gateway integration
- Payment webhooks
- Refund processing
- Production authentication/authorization
- Admin dashboard
- Teacher dashboard
- Email notifications
- SMS notifications
- Background job processing
- Advanced frontend state management
- Production-grade design system
- Full API authentication
- Complex reporting and analytics

These features could be added in a production implementation but were not necessary to demonstrate the core booking, payment, capacity, and concurrency requirements.

---

# What I Would Monitor After Release

For a production deployment, I would monitor four main areas.

## Booking

- Booking creation success/failure rate
- Duplicate booking attempts
- Validation failures
- Unexpected booking state transitions
- Booking API latency

## Payment

- Payment success rate
- Payment failure rate
- Payment processing latency
- Unexpected payment states
- Payment/provider errors

## Capacity and Concurrency

- Classes reaching capacity
- Cancelled bookings caused by capacity exhaustion
- Database transaction failures
- Database lock wait time
- Transaction/deadlock errors

## Application Health

- HTTP 4xx/5xx rates
- API response time
- Database query performance
- Application exceptions
- Infrastructure resource usage

I would also use structured logging containing identifiers such as booking ID and trial class ID while avoiding sensitive payment information.

---

# What I Would Do Next With More Time

The next priorities would be:

### 1. Real payment integration

Replace the mock payment flow with a real provider using:

- idempotency keys
- payment webhooks
- signature verification
- payment reconciliation
- refund handling

### 2. Authentication and authorization

Add proper authentication and role-based authorization for:

- parents
- teachers
- administrators

### 3. Stronger database guarantees

Review the schema for additional database-level constraints that can enforce business invariants where appropriate.

### 4. Concurrency integration testing

Add stronger integration/concurrency tests against the same database engine used in production to validate locking behavior under competing requests.

### 5. Observability

Add structured logs, metrics, tracing, and alerts around:

- booking failures
- payment failures
- database contention
- unexpected state transitions

### 6. Production frontend

Expand the demo into a proper parent-facing booking experience with authentication, booking history, payment status, and class availability.

---

# Scope and Engineering Priorities

The implementation deliberately prioritizes backend correctness over frontend complexity.

The key invariant is:

```text
confirmed bookings <= trial class capacity
```

The payment confirmation path protects this invariant using a database transaction and row-level locking.

The goal of the implementation is not to build a complete production platform within four hours, but to demonstrate a sound approach to:

- data modeling
- business rules
- payment state management
- duplicate prevention
- concurrency
- testing
- scope control