<?php

namespace App\DTO\Internal;

use App\DTO\DataTransferObject;
use App\Enums\NotificationStatusEnum;

class MessageSendResultItemDTO extends DataTransferObject
{
    /**
     * @var int ID отправления
     */
    private int $id;

    /** @var NotificationStatusEnum Статус отправки */
    private NotificationStatusEnum $status;

    /** @var string|null Тест ошибки */
    private ?string $error = null;

    /** @var string|null Внешний идентификатор отправленного сообщения */
    private ?string $externalId = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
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

    public function getError(): ?string
    {
        return $this->error;
    }

    public function setError(?string $error): self
    {
        $this->error = $error;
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
}
