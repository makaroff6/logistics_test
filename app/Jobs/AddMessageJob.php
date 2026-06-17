<?php

namespace App\Jobs;

use App\DTO\Requests\AddMessageRequestDTO;
use App\Services\AddMessageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Задача регистрации полученного сообщения
 */
class AddMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private readonly AddMessageRequestDTO $dto)
    {
    }

    /**
     * Выполнить задачу.
     * @throws LockTimeoutException
     */
    public function handle(): void
    {
        (new AddMessageService)->add($this->dto);
    }
}
