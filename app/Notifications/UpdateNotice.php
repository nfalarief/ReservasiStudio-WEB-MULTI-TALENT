<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class UpdateNotice extends Notification
{
    public function __construct(public string $message) {}

    public function via(object $user): array
    {
        return ['database'];
    }

    public function toArray(object $user): array
    {
        return ['message' => $this->message];
    }
}
