<?php

namespace App\DTO\Responses;

use App\DTO\DataTransferObject;
use App\Enums\NotificationStatusEnum;
use Illuminate\Support\Collection;

/**
 * DTO элемента уведомления (связь сообщения и получателя).
 */
class RecipientNotificationItemDTO extends DataTransferObject
{
    /** @var int ID записи MessageRecipient */
    private int $id;

    /** @var int ID сообщения */
    private int $messageId;

    /** @var string|null Внешний идентификатор отправленного сообщения */
    private ?string $externalId = null;

    /** @var NotificationStatusEnum Текущий статус доставки */
    private NotificationStatusEnum $status;

    /** @var RecipientNotificationMessageDTO Информация о сообщении */
    private RecipientNotificationMessageDTO $message;

    /** @var Collection<int, RecipientNotificationLogItemDTO> История изменения статусов */
    private Collection $history;

    /** @var string Дата и время создания */
    private string $createdAt;

    /** @var string Дата и время обновления */
    private string $updatedAt;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getMessageId(): int
    {
        return $this->messageId;
    }

    public function setMessageId(int $messageId): self
    {
        $this->messageId = $messageId;
        return $this;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function setExternalId(?string $externalId): self
    {
        $this->externalId = $externalId;
        return $this;
    }

    public function getStatus(): NotificationStatusEnum
    {
        return $this->status;
    }

    public function setStatus(NotificationStatusEnum $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getMessage(): RecipientNotificationMessageDTO
    {
        return $this->message;
    }

    public function setMessage(RecipientNotificationMessageDTO $message): self
    {
        $this->message = $message;
        return $this;
    }

    public function getHistory(): Collection
    {
        return $this->history;
    }

    public function setHistory(Collection $history): self
    {
        $this->history = $history;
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

    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(string $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }
}
