<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Event;
use App\Models\EventWaitlist;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyWaitlisted implements ShouldQueue
{
    use Queueable;

    public function __construct(private Event $event) {}

    public function handle(): void
    {
        $waitlist = EventWaitlist::where('event_id', $this->event->id)
            ->first();
        // Send email
        $waitlist->delete();
    }
}
