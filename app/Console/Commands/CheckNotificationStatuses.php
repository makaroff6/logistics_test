<?php

namespace App\Console\Commands;

use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationStatusEnum;
use App\Models\MessageRecipient;
use App\Models\MessageRecipientLog;
use App\Services\NotificationChannelServiceFactory;
use Illuminate\Console\Command;

class CheckNotificationStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notification:check-statuses';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Проверка статусов ранее отправленных сообщений';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->checkByChannel(NotificationChannelEnum::EMAIL);
        $this->checkByChannel(NotificationChannelEnum::SMS);
    }

    /**
     * Проверить обновление статуса доставки для отправленных сообщений в канале
     * @param NotificationChannelEnum $channel
     * @return void
     */
    private function checkByChannel(NotificationChannelEnum $channel): void
    {
        $service = NotificationChannelServiceFactory::make($channel);
        MessageRecipient::query()
            ->with('message')
            ->where('status', NotificationStatusEnum::SENT)
            ->whereHas('message', fn($query) => $query->where('channel', $channel))
            ->chunk(1000, function ($messageRecipients) use ($service) {
                $updateData = $messageRecipients
                    ->map(function (MessageRecipient $messageRecipient) use ($service) {
                        $result = $service->checkStatus($messageRecipient->external_id);
                        return [
                            'id' => $messageRecipient->id,
                            'status' => $result ? NotificationStatusEnum::DELIVERED : NotificationStatusEnum::SENT
                        ];
                    });
                MessageRecipient::query()->massUpdate($updateData->toArray());

                $addLogsData = $updateData
                    ->map(fn(array $messageRecipientData) => [
                        'message_recipient_id' => $messageRecipientData['id'],
                        'status' => $messageRecipientData['status'],
                        'created_at' => now(),
                    ])
                    ->toArray();
                MessageRecipientLog::query()->insert($addLogsData);
            });
    }
}
