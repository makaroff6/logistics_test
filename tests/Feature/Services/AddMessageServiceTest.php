<?php

namespace Tests\Feature\Services;

use App\DTO\Requests\AddMessageRequestDTO;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationStatusEnum;
use App\Enums\NotificationTypeEnum;
use App\Jobs\SendMessageJob;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Recipient;
use App\Services\AddMessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AddMessageServiceTest extends TestCase
{
    use RefreshDatabase;

    private AddMessageService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AddMessageService;
    }

    /**
     * Создать тестовый DTO.
     */
    private function makeDto(
        string $body = 'Test notification body',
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
     * Приём сообщения создаёт Message, Recipients, MessageRecipients и диспатчит SendMessageJob.
     */
    public function test_creates_message_and_recipients_and_dispatches_job(): void
    {
        Bus::fake();

        $dto = $this->makeDto('Hello World', 'sms', 'transaction', ['+79001234567', '+79007654321']);

        $this->service->add($dto);

        // Проверяем, что сообщение создано
        $this->assertDatabaseHas('messages', [
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Hello World',
        ]);

        // Проверяем, что получатели созданы
        $this->assertDatabaseHas('recipients', [
            'channel' => 'sms',
            'value'   => '+79001234567',
        ]);
        $this->assertDatabaseHas('recipients', [
            'channel' => 'sms',
            'value'   => '+79007654321',
        ]);

        // Проверяем, что связи MessageRecipient созданы со статусом IN_QUEUE
        $message = Message::query()->where('body', 'Hello World')->first();
        $this->assertNotNull($message);

        $this->assertEquals(2, MessageRecipient::query()
            ->where('message_id', $message->id)
            ->where('status', NotificationStatusEnum::IN_QUEUE)
            ->count());

        // Проверяем, что job отправлен
        Bus::assertDispatched(SendMessageJob::class, function ($job) use ($message) {
            return $job->messageId === $message->id;
        });
    }

    /**
     * Повторный вызов с теми же данными в тот же день не создаёт дубликатов (идемпотентность).
     */
    public function test_is_idempotent_for_same_request_in_same_day(): void
    {
        Bus::fake();

        $dto = $this->makeDto('Same message', 'email', 'marketing', ['test@example.com']);

        $this->service->add($dto);

        $messageCount = Message::query()->count();
        $recipientCount = Recipient::query()->count();

        $this->service->add($dto);

        $this->assertEquals($messageCount, Message::query()->count());
        $this->assertEquals($recipientCount, Recipient::query()->count());

        Bus::assertDispatchedTimes(SendMessageJob::class, 1);
    }

    /**
     * Разное содержимое сообщения создаёт разные записи.
     */
    public function test_creates_new_message_for_different_content(): void
    {
        Bus::fake();

        $dto1 = $this->makeDto('Message One', 'sms', 'transaction', ['+79001234567']);
        $dto2 = $this->makeDto('Message Two', 'sms', 'transaction', ['+79001234567']);

        $this->service->add($dto1);
        $this->service->add($dto2);

        $this->assertEquals(2, Message::query()->count());
    }

    /**
     * Существующий получатель переиспользуется (нет дублирования).
     */
    public function test_uses_existing_recipient_for_same_channel_and_value(): void
    {
        Bus::fake();

        Recipient::query()->create([
            'channel' => 'sms',
            'value'   => '+79001234567',
        ]);

        $dto = $this->makeDto('Test', 'sms', 'transaction', ['+79001234567']);
        $this->service->add($dto);

        $this->assertEquals(1, Recipient::query()
            ->where('channel', 'sms')
            ->where('value', '+79001234567')
            ->count());
    }

    /**
     * Корректная обработка канала Email.
     */
    public function test_handles_email_channel(): void
    {
        Bus::fake();

        $dto = $this->makeDto('Email notification', 'email', 'marketing', ['user@example.com']);

        $this->service->add($dto);

        $this->assertDatabaseHas('messages', [
            'channel' => 'email',
            'type'    => 'marketing',
            'body'    => 'Email notification',
        ]);

        $this->assertDatabaseHas('recipients', [
            'channel' => 'email',
            'value'   => 'user@example.com',
        ]);
    }
}
