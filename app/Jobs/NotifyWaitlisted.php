<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Event;
use App\Notifications\SeatAvailable;
use App\Services\EventWaitlistService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyWaitlisted implements ShouldQueue
{
    use Queueable;

    public function __construct(private Event $event) {}

    public function handle(EventWaitlistService $service): void
    {
        $waitlist = $service->getNotifyCandidate($this->event);
        $waitlist->attendee->notify(new SeatAvailable($this->event));
        $service->delete($waitlist);
    }
}
