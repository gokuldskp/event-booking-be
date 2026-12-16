<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Notifications\Notification;

class SendEmail implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private Notification $notification,
        private User $user) {}

    public function handle()
    {
        $this->user->notify($this->notification);
    }
}
