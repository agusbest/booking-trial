<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case PaymentFailed = 'payment_failed';
    case Cancelled = 'cancelled';
}
