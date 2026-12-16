<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;

/**
 * @method static Builder<static> expired()
 */
#[Fillable('user_id', 'event_id', 'status', 'payment_ref')]
class Reservation extends Model
{
    public function casts()
    {
        return [
            'status' => ReservationStatus::class,
        ];
    }

    public function attendee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    #[Scope]
    protected function expired(Builder $query)
    {
        $query->where('status', ReservationStatus::PaymentPending)
            ->where('created_at', '<=', Date::now()->minus(minutes: 10));
    }
}
