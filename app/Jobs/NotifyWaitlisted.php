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
        if (! $waitlist) {
            return;
        }
        SendEmail::dispatch(
            new SeatAvailable($this->event),
            $waitlist->attendee)->onQueue('send_mail');
        $service->delete($waitlist);
    }
}
