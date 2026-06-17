<?php

namespace App\Enums;

/**
 * Каналы уведомлений.
 */
enum NotificationChannelEnum: string
{
    /** СМС */
    case SMS = 'sms';

    /** Почта */
    case EMAIL = 'email';
}
