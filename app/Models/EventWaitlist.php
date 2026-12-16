<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable('user_id', 'event_id')]
class EventWaitlist extends Model {
    public function attendee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
