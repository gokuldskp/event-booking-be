<?php

declare(strict_types=1);

namespace App\Enums;

enum ReservationStatus: string
{
    case PaymentPending = 'payment_pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
}
