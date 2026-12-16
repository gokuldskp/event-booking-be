<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Event;
use App\Notifications\SeatAvailable;
use App\Services\EventWaitlistService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotifyWaitlisted implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;
    public array $backoff = [10, 30, 60];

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

    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to generate report');
    }
}
