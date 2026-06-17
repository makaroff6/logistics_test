<?php

namespace Tests\Feature\Jobs;

use App\Enums\NotificationStatusEnum;
use App\Jobs\SendMessageJob;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Recipient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendMessageJobTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Создать сообщение с получателями в статусе IN_QUEUE.
     */
    private function createMessageWithRecipients(
        string $channel = 'sms',
        array $recipientValues = ['+79001234567'],
        string $body = 'Job test body',
    ): Message {
        $message = Message::query()->create([
            'channel' => $channel,
            'type'    => 'transaction',
            'body'    => $body,
            'hash'    => md5('job-hash-' . uniqid()),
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

        return $message;
    }

    /**
     * Job успешно отправляет сообщение всем получателям и проставляет external_id.
     */
    public function test_sends_message_successfully(): void
    {
        $message = $this->createMessageWithRecipients('sms', ['+79001111111', '+79002222222']);

        $job = new SendMessageJob($message->id);
        $job->handle();

        $sentCount = MessageRecipient::query()
            ->where('message_id', $message->id)
            ->where('status', NotificationStatusEnum::SENT)
            ->count();

        $this->assertEquals(2, $sentCount);

        $withExternalId = MessageRecipient::query()
            ->where('message_id', $message->id)
            ->whereNotNull('external_id')
            ->count();

        $this->assertEquals(2, $withExternalId);
    }

    /**
     * Отправка одному получателю через Email.
     */
    public function test_sends_to_single_recipient(): void
    {
        $message = $this->createMessageWithRecipients('email', ['test@example.com']);

        $job = new SendMessageJob($message->id);
        $job->handle();

        $this->assertDatabaseHas('message_recipients', [
            'message_id' => $message->id,
            'status'     => NotificationStatusEnum::SENT->value,
        ]);
    }

    /**
     * Job корректно отрабатывает, когда нет получателей в статусе IN_QUEUE.
     * Лог создаётся, но статусы не меняются.
     */
    public function test_handles_empty_in_queue_recipients(): void
    {
        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Test',
            'hash'    => md5('empty-test'),
        ]);

        $job = new SendMessageJob($message->id);
        $job->handle();

        // Лог создан
        $this->assertDatabaseHas('send_message_logs', [
            'message_id' => $message->id,
        ]);

        // Получателей не появилось
        $this->assertEquals(0, MessageRecipient::query()
            ->where('message_id', $message->id)
            ->count());
    }
}
