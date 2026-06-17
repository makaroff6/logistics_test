<?php

namespace Tests\Feature\Services;

use App\DTO\Responses\RecipientNotificationHistoryDTO;
use App\DTO\Responses\RecipientNotificationItemDTO;
use App\Enums\NotificationStatusEnum;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationTypeEnum;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\MessageRecipientLog;
use App\Models\Recipient;
use App\Services\RecipientNotificationHistoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipientNotificationHistoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private RecipientNotificationHistoryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new RecipientNotificationHistoryService;
    }

    /**
     * Возвращает DTO с данными подписчика и списком уведомлений с историей.
     */
    public function test_returns_dto_with_recipient_and_notifications(): void
    {
        $recipient = Recipient::query()->create([
            'channel' => 'sms',
            'value'   => '+79001234567',
        ]);

        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Hello!',
            'hash'    => md5('hello'),
        ]);

        $mr = MessageRecipient::query()->create([
            'message_id'   => $message->id,
            'recipient_id' => $recipient->id,
            'status'       => NotificationStatusEnum::SENT,
            'external_id'  => 'ext-abc-123',
        ]);

        // Добавляем логи истории
        MessageRecipientLog::query()->create([
            'message_recipient_id' => $mr->id,
            'status'               => NotificationStatusEnum::IN_QUEUE,
        ]);
        MessageRecipientLog::query()->create([
            'message_recipient_id' => $mr->id,
            'status'               => NotificationStatusEnum::SENT,
        ]);

        $dto = $this->service->getHistory($recipient->id);

        $this->assertInstanceOf(RecipientNotificationHistoryDTO::class, $dto);
        $this->assertEquals($recipient->id, $dto->recipientId);
        $this->assertEquals(NotificationChannelEnum::SMS, $dto->recipientChannel);
        $this->assertEquals('+79001234567', $dto->recipientValue);

        $notifications = $dto->notifications;
        $this->assertCount(1, $notifications);

        /** @var RecipientNotificationItemDTO $item */
        $item = $notifications->first();
        $this->assertInstanceOf(RecipientNotificationItemDTO::class, $item);
        $this->assertEquals($mr->id, $item->id);
        $this->assertEquals($message->id, $item->messageId);
        $this->assertEquals('ext-abc-123', $item->externalId);
        $this->assertEquals(NotificationStatusEnum::SENT, $item->status);
        $this->assertEquals('Hello!', $item->message->body);
        $this->assertCount(2, $item->history);
    }

    /**
     * Для несуществующего подписчика выбрасывается 404.
     */
    public function test_throws_404_for_nonexistent_recipient(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->service->getHistory(999);
    }

    /**
     * Для подписчика без уведомлений возвращается пустой список.
     */
    public function test_returns_empty_notifications_when_no_notifications_exist(): void
    {
        $recipient = Recipient::query()->create([
            'channel' => 'sms',
            'value'   => '+79001234567',
        ]);

        $dto = $this->service->getHistory($recipient->id);

        $this->assertInstanceOf(RecipientNotificationHistoryDTO::class, $dto);
        $this->assertCount(0, $dto->notifications);
    }

    /**
     * В уведомление включена полная информация о сообщении (body, channel, type).
     */
    public function test_includes_message_info_in_notification(): void
    {
        $recipient = Recipient::query()->create([
            'channel' => 'email',
            'value'   => 'user@example.com',
        ]);

        $message = Message::query()->create([
            'channel' => 'email',
            'type'    => 'marketing',
            'body'    => 'Special offer!',
            'hash'    => md5('offer'),
        ]);

        MessageRecipient::query()->create([
            'message_id'   => $message->id,
            'recipient_id' => $recipient->id,
            'status'       => NotificationStatusEnum::SENT,
        ]);

        $dto = $this->service->getHistory($recipient->id);

        $item = $dto->notifications->first();
        $this->assertEquals('Special offer!', $item->message->body);
        $this->assertEquals(NotificationChannelEnum::EMAIL, $item->message->channel);
        $this->assertEquals(NotificationTypeEnum::MARKETING, $item->message->type);
    }

    /**
     * Уведомления упорядочены по дате создания (новые первыми).
     */
    public function test_orders_notifications_by_created_at_desc(): void
    {
        $recipient = Recipient::query()->create([
            'channel' => 'sms',
            'value'   => '+79001234567',
        ]);

        $message1 = Message::query()->create([
            'channel' => 'sms', 'type' => 'transaction',
            'body'    => 'First', 'hash' => md5('1'),
        ]);
        $message2 = Message::query()->create([
            'channel' => 'sms', 'type' => 'transaction',
            'body'    => 'Second', 'hash' => md5('2'),
        ]);

        // Используем insert для точного контроля created_at
        $mr1Id = MessageRecipient::query()->insertGetId([
            'message_id'   => $message1->id,
            'recipient_id' => $recipient->id,
            'status'       => NotificationStatusEnum::SENT->value,
            'created_at'   => now()->subHour(),
            'updated_at'   => now()->subHour(),
        ]);
        $mr2Id = MessageRecipient::query()->insertGetId([
            'message_id'   => $message2->id,
            'recipient_id' => $recipient->id,
            'status'       => NotificationStatusEnum::SENT->value,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $dto = $this->service->getHistory($recipient->id);

        $notifications = $dto->notifications;
        $this->assertCount(2, $notifications);
        // Более новое должно быть первым
        $this->assertEquals($mr2Id, $notifications->first()->id);
        $this->assertEquals($mr1Id, $notifications->last()->id);
    }
}
