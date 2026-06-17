<?php

namespace App\Enums;

/**
 * Типы уведомлений.
 */
enum NotificationTypeEnum: string
{
    /** Транзакционные уведомления */
    case TRANSACTION = 'transaction';

    /** Маркетинговые рассылки */
    case MARKETING = 'marketing';
}
