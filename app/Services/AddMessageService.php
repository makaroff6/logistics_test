<?php

namespace App\Services;

use App\DTO\Requests\AddMessageRequestDTO;
use App\Enums\NotificationStatusEnum;
use App\Jobs\SendMessageJob;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\MessageRecipientLog;
use App\Models\Recipient;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class AddMessageService
{
    /**
     * Получить сообщение и положить в очередь
     * @param AddMessageRequestDTO $dto
     * @return void
     * @throws LockTimeoutException
     */
    public function add(AddMessageRequestDTO $dto): void
    {
        $hash = $this->makeHash($dto);
        $lock = Cache::lock($hash, 30);
        $lock->block(30, function () use ($dto, $hash, $lock) {
            if (Message::query()->byHash($hash)->exists()) {
                $lock->release();
                return;
            }
            try {
                DB::beginTransaction();
                $message = $this->store($dto, $hash);
                SendMessageJob::dispatch($message->id)->onQueue($message->type->value);
                DB::commit();
                $lock->release();
            } catch (Throwable $exception) {
                $lock->release();
                throw $exception;
            }
        });
    }

    /**
     * Записать сообщение и его получателей в БД
     * @param AddMessageRequestDTO $dto
     * @param string $hash
     * @return Message
     * @throws Throwable
     */
    private function store(AddMessageRequestDTO $dto, string $hash): Message
    {
        $message = Message::query()->create([
            'hash' => $hash,
            'channel' => $dto->getChannel(),
            'type' => $dto->getType(),
            'body' => $dto->getBody(),
        ]);

        $dto->getRecipients()
            ->map(fn(string $value) => [
                'value' => $value,
                'channel' => $dto->getChannel(),
            ])
            ->chunk(1000)
            ->each(fn(Collection $chunk) => Recipient::query()->upsert($chunk->toArray(), ['channel', 'value']));


        $dto->getRecipients()->chunk(1000)->each(function (Collection $chunk) use ($message) {
            $insertData = Recipient::query()
                ->byChannel($message->channel)
                ->whereIn('value', $chunk)->get()
                ->pluck('id')
                ->map(fn(int $id) => [
                    'message_id' => $message->id,
                    'recipient_id' => $id,
                    'status' => NotificationStatusEnum::IN_QUEUE,
                ]);
            MessageRecipient::query()->insert($insertData->toArray());
        });

        $message->messageRecipients()->chunk(1000, function (Collection $chunk) {
            $addLogsData = $chunk->map(fn (MessageRecipient $recipient) =>
                [
                    'message_recipient_id' => $recipient->id,
                    'status' => NotificationStatusEnum::IN_QUEUE,
                ]
            );
            MessageRecipientLog::query()->insert($addLogsData->toArray());
        });

        return $message;
    }

    /**
     * Сформировать хэш для сверки идемпотентности
     * @param AddMessageRequestDTO $dto
     * @return string
     */
    private function makeHash(AddMessageRequestDTO $dto): string
    {
        $key = $dto->getType()->value
            . $dto->getBody()
            . $dto->getChannel()->value
            . $dto->getRecipients()->toJson()
            . now()->toDateString(); // хэш идемпотентности справедлив в течение суток
        return md5($key);
    }
}
