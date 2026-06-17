<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ресурс для элемента уведомления (история + текущий статус).
 */
class RecipientNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'message_id'  => $this->messageId,
            'external_id' => $this->externalId,
            'status'      => $this->status->value,
            'message'     => [
                'body'       => $this->message->body,
                'channel'    => $this->message->channel->value,
                'type'       => $this->message->type->value,
                'created_at' => $this->message->createdAt,
            ],
            'history' => $this->history->map(fn ($log) => [
                'status'     => $log->status->value,
                'error'      => $log->error,
                'created_at' => $log->createdAt,
            ])->values(),
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
