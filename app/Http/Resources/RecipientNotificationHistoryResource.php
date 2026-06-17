<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ресурс для истории и текущего статуса всех уведомлений подписчика.
 */
class RecipientNotificationHistoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'recipient' => [
                'id'      => $this->recipientId,
                'channel' => $this->recipientChannel->value,
                'value'   => $this->recipientValue,
            ],
            'notifications' => RecipientNotificationResource::collection($this->notifications),
        ];
    }
}
