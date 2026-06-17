<?php

namespace Tests\Feature\Jobs;

use App\DTO\Requests\AddMessageRequestDTO;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationStatusEnum;
use App\Enums\NotificationTypeEnum;
use App\Jobs\AddMessageJob;
use App\Models\Message;
use App\Models\MessageRecipient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class AddMessageJobTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Создать тестовый DTO.
     */
    private function makeDto(
        string $body = 'Job test message',
        string $channel = 'sms',
        string $type = 'transaction',
        array $recipients = ['+79001234567'],
    ): AddMessageRequestDTO {
        $dto = new AddMessageRequestDTO;
        $dto->setBody($body)
            ->setChannel(NotificationChannelEnum::from($channel))
            ->setType(NotificationTypeEnum::from($type))
            ->setRecipients(collect($recipients));

        return $dto;
    }

    /**
     * Job создаёт сообщение и связи с получателями при обработке.
     */
    public function test_creates_message_and_recipients_when_processed(): void
    {
        $dto = $this->makeDto('Integration test message', 'sms', 'transaction', [
            '+79001111111',
            '+79002222222',
        ]);

        AddMessageJob::dispatchSync($dto);

        $message = Message::query()->where('body', 'Integration test message')->first();
        $this->assertNotNull($message);
        $this->assertEquals('sms', $message->channel->value);
        $this->assertEquals('transaction', $message->type->value);

        $mrCount = MessageRecipient::query()
            ->where('message_id', $message->id)
            ->where('status', NotificationStatusEnum::SENT)
            ->count();

        $this->assertEquals(2, $mrCount);
    }

    /**
     * Повторная обработка того же DTO не дублирует записи (идемпотентность).
     */
    public function test_is_idempotent(): void
    {
        $dto = $this->makeDto('Idempotent test', 'email', 'marketing', ['test@example.com']);

        AddMessageJob::dispatchSync($dto);

        $messageCount = Message::query()->count();

        AddMessageJob::dispatchSync($dto);

        $this->assertEquals($messageCount, Message::query()->count());
    }

    /**
     * Разные DTO создают независимые записи.
     */
    public function test_processes_different_messages_independently(): void
    {
        $dto1 = $this->makeDto('First job message', 'sms', 'transaction', ['+79001111111']);
        $dto2 = $this->makeDto('Second job message', 'email', 'marketing', ['test@example.com']);

        AddMessageJob::dispatchSync($dto1);
        AddMessageJob::dispatchSync($dto2);

        $this->assertEquals(2, Message::query()->count());
        $this->assertDatabaseHas('messages', ['body' => 'First job message']);
        $this->assertDatabaseHas('messages', ['body' => 'Second job message']);
    }
}
