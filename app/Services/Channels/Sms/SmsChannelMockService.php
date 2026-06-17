<?php

namespace App\Services\Channels\Sms;

use App\Services\NotificationServiceInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SmsChannelMockService implements NotificationServiceInterface
{
    public function send(string $to, string $message): string
    {
        Log::info("Sending SMS to $to with message: $message");
        return Str::uuid()->toString();
    }

    public function checkStatus(string $id): bool
    {
        return true;
    }
}
