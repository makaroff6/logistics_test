<?php

namespace App\Services;

use App\Models\SendMessageLog;

/**
 * Сервис для работы с логами попыток отправки сообщений.
 */
class SendMessageLogService
{
    /**
     * Создать запись лога для сообщения.
     *
     * @param int $messageId
     * @return SendMessageLog
     */
    public function create(int $messageId): SendMessageLog
    {
        if ($message = SendMessageLog::query()->where('message_id', $messageId)->first()) {
            return $message;
        }

        return SendMessageLog::query()->create([
            'message_id' => $messageId,
            'attempts' => 0,
        ]);
    }

    /**
     * Обновить запись лога: увеличить количество попыток и записать ошибку.
     *
     * @param int $messageId
     * @param string|null $error Текст ошибки
     * @return void
     */
    public function logAttempt(int $messageId, ?string $error = null): void
    {
        $log = SendMessageLog::query()->where('message_id', $messageId)->first();

        if ($log) {
            $log->increment('attempts');
            if ($error !== null) {
                $log->update(['last_error' => $error]);
            }
        }
    }

    /**
     * Удалить запись лога для сообщения (при успешной отправке).
     *
     * @param int $messageId
     * @return void
     */
    public function deleteByMessageId(int $messageId): void
    {
        SendMessageLog::query()->where('message_id', $messageId)->delete();
    }

    /**
     * Найти запись лога по идентификатору сообщения.
     *
     * @param int $messageId
     * @return SendMessageLog|null
     */
    public function findByMessageId(int $messageId): ?SendMessageLog
    {
        return SendMessageLog::query()->where('message_id', $messageId)->first();
    }

    /**
     * Удалить запись лога по идентификатору.
     *
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        SendMessageLog::query()->where('id', $id)->delete();
    }

    /**
     * Обновить запись лога.
     *
     * @param int $id
     * @param array<string, mixed> $data
     * @return SendMessageLog
     */
    public function update(int $id, array $data): SendMessageLog
    {
        $log = SendMessageLog::query()->findOrFail($id);
        $log->update($data);

        return $log->refresh();
    }
}
