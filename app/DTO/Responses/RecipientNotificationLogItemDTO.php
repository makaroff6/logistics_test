<?php

namespace App\DTO\Responses;

use App\DTO\DataTransferObject;
use App\Enums\NotificationStatusEnum;

/**
 * DTO записи в истории изменения статуса уведомления.
 */
class RecipientNotificationLogItemDTO extends DataTransferObject
{
    /** @var NotificationStatusEnum Статус доставки уведомления */
    private NotificationStatusEnum $status;

    /** @var string|null Сообщение об ошибке при отправке */
    private ?string $error = null;

    /** @var string Дата и время изменения статуса */
    private string $createdAt;

    public function getStatus(): NotificationStatusEnum
    {
        return $this->status;
    }

    public function setStatus(NotificationStatusEnum $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function setError(?string $error): self
    {
        $this->error = $error;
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
