<?php

namespace App\Jobs;

use App\Exceptions\MessageNotFullySentException;
use App\Services\NotificationSendService;
use App\Services\SendMessageLogService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;


/**
 * Задача отправки сообщения
 */
class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** @var int Количество попыток */
    public int $tries = 30;

    /** @var int Интервал между попытками */
    private const int DELAY = 30;

    public function __construct(public readonly int $messageId)
    {
    }

    public function handle(): void
    {
        $logService = new SendMessageLogService();
        $logService->create($this->messageId);
        try {
            (new NotificationSendService)->send($this->messageId);
            $logService->logAttempt($this->messageId);
        } catch (\Throwable $exception) {
            $this->handleException($exception, $logService);
        }
    }

    /**
     * Обработка ошибки отправки, ставит задачу обратно в очередь
     * @param Throwable $exception
     * @param SendMessageLogService $logService
     * @return void
     */
    private function handleException(Throwable $exception, SendMessageLogService $logService): void
    {
        if (!($exception instanceof MessageNotFullySentException)) {
            Log::error($exception);
        }

        $attempts = $logService->findByMessageId($this->messageId)?->attempts;
        if ($attempts < $this->tries) {
            $this->release(self::DELAY);
        }

        $logService->logAttempt($this->messageId, $exception->getMessage());
    }
}
