<?php

namespace App\DTO\Responses;

use App\DTO\DataTransferObject;
use App\Enums\NotificationChannelEnum;
use Illuminate\Support\Collection;

/**
 * DTO с историей и текущим статусом всех уведомлений подписчика.
 */
class RecipientNotificationHistoryDTO extends DataTransferObject
{
    /** @var int ID подписчика */
    private int $recipientId;

    /** @var NotificationChannelEnum Канал подписчика */
    private NotificationChannelEnum $recipientChannel;

    /** @var string Значение контактной информации подписчика */
    private string $recipientValue;

    /** @var Collection<int, RecipientNotificationItemDTO> Список уведомлений */
    private Collection $notifications;

    public function getRecipientId(): int
    {
        return $this->recipientId;
    }

    public function setRecipientId(int $recipientId): self
    {
        $this->recipientId = $recipientId;
        return $this;
    }

    public function getRecipientChannel(): NotificationChannelEnum
    {
        return $this->recipientChannel;
    }

    public function setRecipientChannel(NotificationChannelEnum $recipientChannel): self
    {
        $this->recipientChannel = $recipientChannel;
        return $this;
    }

    public function getRecipientValue(): string
    {
        return $this->recipientValue;
    }

    public function setRecipientValue(string $recipientValue): self
    {
        $this->recipientValue = $recipientValue;
        return $this;
    }

    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function setNotifications(Collection $notifications): self
    {
        $this->notifications = $notifications;
        return $this;
    }
}
