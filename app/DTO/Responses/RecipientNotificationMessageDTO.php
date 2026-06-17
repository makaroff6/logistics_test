<?php

namespace App\DTO\Responses;

use App\DTO\DataTransferObject;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationTypeEnum;

/**
 * DTO с информацией о сообщении в уведомлении.
 */
class RecipientNotificationMessageDTO extends DataTransferObject
{
    /** @var string Текст сообщения */
    private string $body;

    /** @var NotificationChannelEnum Канал уведомления */
    private NotificationChannelEnum $channel;

    /** @var NotificationTypeEnum Тип уведомления */
    private NotificationTypeEnum $type;

    /** @var string Дата и время создания сообщения */
    private string $createdAt;

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): self
    {
        $this->body = $body;
        return $this;
    }

    public function getChannel(): NotificationChannelEnum
    {
        return $this->channel;
    }

    public function setChannel(NotificationChannelEnum $channel): self
    {
        $this->channel = $channel;
        return $this;
    }

    public function getType(): NotificationTypeEnum
    {
        return $this->type;
    }

    public function setType(NotificationTypeEnum $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(string $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }
}
