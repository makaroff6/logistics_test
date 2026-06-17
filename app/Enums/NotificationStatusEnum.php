<?php

namespace App\Enums;

/**
 * Статусы доставки уведомлений.
 */
enum NotificationStatusEnum: string
{
    /** В очереди */
    case IN_QUEUE = 'in_queue';

    /** Отправлено */
    case SENT = 'sent';

    /** Доставлено */
    case DELIVERED = 'delivered';

    /** Отклонено */
    case DECLINED = 'declined';
}
