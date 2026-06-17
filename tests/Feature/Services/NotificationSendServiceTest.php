<?php

namespace Tests\Feature\Services;

use App\Enums\NotificationStatusEnum;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Recipient;
use App\Services\NotificationSendService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationSendServiceTest extends TestCase
{
    use RefreshDatabase;

    private NotificationSendService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NotificationSendService;
    }

    /**
     * Создать сообщение с получателями в статусе IN_QUEUE.
     *
     * @return array{message: Message}
     */
    private function createMessageWithRecipients(
        string $channel = 'sms',
        array $recipientValues = ['+79001234567'],
    ): array {
        $message = Message::query()->create([
            'channel' => $channel,
            'type'    => 'transaction',
            'body'    => 'Test message body',
            'hash'    => md5('test-hash-' . uniqid()),
        ]);

        foreach ($recipientValues as $value) {
            $recipient = Recipient::query()->firstOrCreate(
                ['channel' => $channel, 'value' => $value],
                ['channel' => $channel, 'value' => $value],
            );

            MessageRecipient::query()->create([
                'message_id'   => $message->id,
                'recipient_id' => $recipient->id,
                'status'       => NotificationStatusEnum::IN_QUEUE,
            ]);
        }

        return ['message' => $message];
    }

    /**
     * Отправка переводит всех получателей IN_QUEUE в статус SENT.
     */
    public function test_sends_to_all_in_queue_recipients(): void
    {
        ['message' => $message] = $this->createMessageWithRecipients('sms', [
            '+79001111111',
            '+79002222222',
        ]);

        $this->service->send($message->id);

        $sentCount = MessageRecipient::query()
            ->where('message_id', $message->id)
            ->where('status', NotificationStatusEnum::SENT)
            ->count();

        $this->assertEquals(2, $sentCount);
    }

    /**
     * После успешной отправки записывается external_id (UUID от канала).
     */
    public function test_records_external_id_after_sending(): void
    {
        ['message' => $message] = $this->createMessageWithRecipients('sms', ['+79001111111']);

        $this->service->send($message->id);

        $messageRecipient = MessageRecipient::query()
            ->where('message_id', $message->id)
            ->first();

        $this->assertNotNull($messageRecipient->external_id);
        $this->assertNotEmpty($messageRecipient->external_id);
    }

    /**
     * Вызов send для несуществующего сообщения не вызывает ошибок.
     */
    public function test_does_nothing_when_no_message_found(): void
    {
        $this->service->send(999);

        $this->assertTrue(true);
    }

    /**
     * Если нет получателей в статусе IN_QUEUE, статусы не меняются.
     */
    public function test_does_nothing_when_no_in_queue_recipients(): void
    {
        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Test',
            'hash'    => md5('test'),
        ]);

        $recipient = Recipient::query()->create([
            'channel' => 'sms',
            'value'   => '+79001111111',
        ]);

        MessageRecipient::query()->create([
            'message_id'   => $message->id,
            'recipient_id' => $recipient->id,
            'status'       => NotificationStatusEnum::SENT,
        ]);

        $this->service->send($message->id);

        $this->assertDatabaseHas('message_recipients', [
            'message_id'   => $message->id,
            'recipient_id' => $recipient->id,
            'status'       => NotificationStatusEnum::SENT->value,
        ]);
    }

    /**
     * Корректная отправка через канал Email.
     */
    public function test_handles_email_channel(): void
    {
        ['message' => $message] = $this->createMessageWithRecipients('email', ['test@example.com']);

        $this->service->send($message->id);

        $status = MessageRecipient::query()
            ->where('message_id', $message->id)
            ->value('status');

        $this->assertEquals(NotificationStatusEnum::SENT, $status);
    }
}
