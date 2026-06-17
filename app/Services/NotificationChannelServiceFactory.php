<?php

namespace App\Services;

use App\Enums\NotificationChannelEnum;
use App\Services\Channels\Email\EmailChannelMockService;
use App\Services\Channels\Sms\SmsChannelMockService;
use Illuminate\Support\Facades\App;

class NotificationChannelServiceFactory
{
    public static function make(NotificationChannelEnum $channel): NotificationServiceInterface
    {
        return match ($channel) {
            NotificationChannelEnum::EMAIL => App::make(EmailChannelMockService::class),
            NotificationChannelEnum::SMS => App::make(SmsChannelMockService::class),
        };
    }
}
