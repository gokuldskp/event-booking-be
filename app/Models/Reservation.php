<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable('user_id', 'event_id', 'status', 'payment_ref')]
class Reservation extends Model
{
    public function casts()
    {
        return [
            'status' => ReservationStatus::class
        ];
    }   
}
