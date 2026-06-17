<?php

namespace App\Services\Channels\Email;

use App\Services\NotificationServiceInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmailChannelMockService implements NotificationServiceInterface
{
    public function send(string $to, string $message): string
    {
        Log::info("Sending email to $to with message: $message");
        return Str::uuid()->toString();
    }

    public function checkStatus(string $id): bool
    {
        return true;
    }
}
