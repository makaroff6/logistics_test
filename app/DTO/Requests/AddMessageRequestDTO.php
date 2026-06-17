<?php

namespace App\DTO\Requests;

use App\DTO\DataTransferObject;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationTypeEnum;
use Illuminate\Support\Collection;

class AddMessageRequestDTO extends DataTransferObject
{
    /**
     * @var string Тело сообщения
     */
    private string $body;

    /**
     * @var NotificationChannelEnum Канал
     */
    private NotificationChannelEnum $channel;

    /**
     * @var NotificationTypeEnum Тип(срочность)
     */
    private NotificationTypeEnum $type;

    /**
     * @var Collection<int, string> Массив контектных данных получателей
     */
    private Collection $recipients;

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

    public function getRecipients(): Collection
    {
        return $this->recipients;
    }

    public function setRecipients(Collection $recipients): self
    {
        $this->recipients = $recipients;
        return $this;
    }


}
