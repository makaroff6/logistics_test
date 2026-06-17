<?php

namespace App\Services;

use App\DTO\Internal\MessageSendResultItemDTO;
use App\Enums\NotificationStatusEnum;
use App\Exceptions\MessageNotFullySentException;
use App\Exceptions\NotificationDeclinedException;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\MessageRecipientLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use ReflectionException;

class NotificationSendService
{
    /**
     * Отправить сообщение
     * @param int $messageId
     * @return void
     * @throws ReflectionException|MessageNotFullySentException
     */
    public function send(int $messageId): void
    {
        $message = Message::query()
            ->whereHas('messageRecipients', fn(Builder $query) => $query->withWhereHas('recipient')->inQueue())
            ->find($messageId);
        if (!$message) {
            return;
        }

        $recipientStatuses = $this->sendToRecipients($message);
        $this->saveResults($recipientStatuses);
        if ($recipientStatuses->whereNotNull('error')->count() > 0) {
            throw new MessageNotFullySentException();
        }
    }

    /**
     * Отправить
     * @param Message $message
     * @return Collection<int, MessageSendResultItemDTO>
     * @throws ReflectionException
     */
    private function sendToRecipients(Message $message): Collection
    {
        $channelService = NotificationChannelServiceFactory::make($message->channel);
        $recipientStatuses = collect();
        $message->messageRecipients()
            ->with('recipient')
            ->inQueue()
            ->chunk(1000, function (Collection $messageRecipients) use ($message, $channelService, $recipientStatuses) {
                foreach ($messageRecipients as $messageRecipient) {
                    $sendResult = (new MessageSendResultItemDTO)->setId($messageRecipient->id);
                    try {
                        $externalId = $channelService->send($messageRecipient->recipient->value, $message->body);
                        $sendResult
                            ->setStatus(NotificationStatusEnum::SENT)
                            ->setExternalId($externalId);
                    } catch (NotificationDeclinedException $exception) {
                        $sendResult
                            ->setStatus(NotificationStatusEnum::DECLINED)
                            ->setError($exception->getMessage());
                    } catch (\Throwable $exception) {
                        $sendResult->setError($exception->getMessage());
                    }
                    $recipientStatuses->push($sendResult);
                }
            });
        return $recipientStatuses;
    }

    /**
     * @param Collection<int, MessageSendResultItemDTO> $recipients
     * @return void
     */
    private function saveResults(Collection $recipients): void
    {
        $recipients->chunk(1000)->each(function (Collection $recipientsChunk) {
            $updateRecipientsData = $recipientsChunk
                ->map(fn(MessageSendResultItemDTO $recipient) => [
                    'id' => $recipient->getId(),
                    'external_id' => $recipient->getExternalId(),
                    'status' => $recipient->getStatus()->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
                ->toArray();
            MessageRecipient::query()->massUpdate($updateRecipientsData);
            $addLogsData = $recipientsChunk->map(fn(MessageSendResultItemDTO $recipient) => [
                    'message_recipient_id' => $recipient->getId(),
                    'status' => $recipient->getStatus()->value,
                    'error' => $recipient->getError(),
                    'created_at' => now(),
                ])
                ->toArray();
            MessageRecipientLog::query()->insert($addLogsData);
        });
    }
}
