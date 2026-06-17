<?php

namespace App\Services;

interface NotificationServiceInterface
{
    /** Отправить сообщение */
    public function send(string $to, string $message): string;

    /** Проверка статуса */
    public function checkStatus(string $id): bool;
}
