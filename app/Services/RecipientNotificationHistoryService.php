<?php

namespace App\Services;

use App\DTO\Responses\RecipientNotificationHistoryDTO;
use App\DTO\Responses\RecipientNotificationItemDTO;
use App\DTO\Responses\RecipientNotificationLogItemDTO;
use App\DTO\Responses\RecipientNotificationMessageDTO;
use App\Models\MessageRecipient;
use App\Models\MessageRecipientLog;
use App\Models\Recipient;
use Illuminate\Support\Carbon;

/**
 * Сервис для получения истории и текущего статуса уведомлений подписчика.
 */
class RecipientNotificationHistoryService
{
    /**
     * Получить историю и текущий статус всех уведомлений конкретного подписчика.
     *
     * @param int $recipientId
     * @return RecipientNotificationHistoryDTO
     */
    public function getHistory(int $recipientId): RecipientNotificationHistoryDTO
    {
        $recipient = Recipient::query()->findOrFail($recipientId);

        $messageRecipients = $recipient->messageRecipients()
            ->with([
                'message',
                'logs' => fn ($query) => $query->orderBy('created_at', 'asc'),
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        $notifications = $messageRecipients->map(function (MessageRecipient $messageRecipient) {
            $messageDto = (new RecipientNotificationMessageDTO)
                ->setBody($messageRecipient->message->body)
                ->setChannel($messageRecipient->message->channel)
                ->setType($messageRecipient->message->type)
                ->setCreatedAt(Carbon::parse($messageRecipient->message->created_at)->toIso8601String());

            $history = $messageRecipient->logs->map(fn (MessageRecipientLog $log) =>
                (new RecipientNotificationLogItemDTO)
                    ->setStatus($log->status)
                    ->setError($log->error)
                    ->setCreatedAt(Carbon::parse($log->created_at)->toIso8601String())
            );

            return (new RecipientNotificationItemDTO)
                ->setId($messageRecipient->id)
                ->setMessageId($messageRecipient->message_id)
                ->setExternalId($messageRecipient->external_id)
                ->setStatus($messageRecipient->status)
                ->setMessage($messageDto)
                ->setHistory($history)
                ->setCreatedAt(Carbon::parse($messageRecipient->created_at)->toIso8601String())
                ->setUpdatedAt(Carbon::parse($messageRecipient->updated_at)->toIso8601String());
        });

        return (new RecipientNotificationHistoryDTO)
            ->setRecipientId($recipient->id)
            ->setRecipientChannel($recipient->channel)
            ->setRecipientValue($recipient->value)
            ->setNotifications($notifications);
    }
}
