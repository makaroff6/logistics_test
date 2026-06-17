<?php

namespace Tests\Feature\Services;

use App\Models\Message;
use App\Models\SendMessageLog;
use App\Services\SendMessageLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendMessageLogServiceTest extends TestCase
{
    use RefreshDatabase;

    private SendMessageLogService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SendMessageLogService;
    }

    /**
     * Создание записи лога: проверка заполнения полей и сохранения в БД.
     */
    public function test_creates_a_send_message_log_entry(): void
    {
        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Test message',
            'hash'    => md5('test'),
        ]);

        $log = $this->service->create($message->id);

        $this->assertInstanceOf(SendMessageLog::class, $log);
        $this->assertEquals($message->id, $log->message_id);
        $this->assertEquals(0, $log->attempts);
        $this->assertNull($log->last_error);
        $this->assertDatabaseHas('send_message_logs', [
            'message_id' => $message->id,
            'attempts'   => 0,
        ]);
    }

    /**
     * Логирование попытки: увеличивает счётчик и записывает ошибку.
     */
    public function test_increments_attempts_and_sets_error_on_log_attempt(): void
    {
        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Test message',
            'hash'    => md5('test'),
        ]);

        $this->service->create($message->id);
        $this->service->logAttempt($message->id, 'Connection timeout');

        $log = SendMessageLog::query()->where('message_id', $message->id)->first();
        $this->assertEquals(1, $log->attempts);
        $this->assertEquals('Connection timeout', $log->last_error);
    }

    /**
     * Логирование попытки без ошибки: только увеличивает счётчик.
     */
    public function test_increments_attempts_without_error(): void
    {
        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Test message',
            'hash'    => md5('test'),
        ]);

        $this->service->create($message->id);
        $this->service->logAttempt($message->id);

        $log = SendMessageLog::query()->where('message_id', $message->id)->first();
        $this->assertEquals(1, $log->attempts);
        $this->assertNull($log->last_error);
    }

    /**
     * Логирование попытки для несуществующего лога не вызывает ошибок.
     */
    public function test_log_attempt_does_nothing_when_no_log_exists(): void
    {
        $this->service->logAttempt(999, 'Some error');

        $this->assertDatabaseMissing('send_message_logs', ['message_id' => 999]);
    }

    /**
     * Удаление лога по его ID.
     */
    public function test_deletes_log_by_id(): void
    {
        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Test message',
            'hash'    => md5('test'),
        ]);

        $log = $this->service->create($message->id);
        $this->service->delete($log->id);

        $this->assertDatabaseMissing('send_message_logs', ['id' => $log->id]);
    }

    /**
     * Удаление лога по message_id (очистка при успешной отправке).
     */
    public function test_deletes_log_by_message_id(): void
    {
        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Test message',
            'hash'    => md5('test'),
        ]);

        $this->service->create($message->id);
        $this->service->deleteByMessageId($message->id);

        $this->assertDatabaseMissing('send_message_logs', ['message_id' => $message->id]);
    }

    /**
     * Поиск лога по message_id возвращает верную запись.
     */
    public function test_finds_log_by_message_id(): void
    {
        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Test message',
            'hash'    => md5('test'),
        ]);

        $this->service->create($message->id);

        $found = $this->service->findByMessageId($message->id);
        $this->assertInstanceOf(SendMessageLog::class, $found);
        $this->assertEquals($message->id, $found->message_id);
    }

    /**
     * Поиск лога по несуществующему message_id возвращает null.
     */
    public function test_returns_null_when_log_not_found_by_message_id(): void
    {
        $found = $this->service->findByMessageId(999);
        $this->assertNull($found);
    }

    /**
     * Обновление полей лога: произвольные поля через update().
     */
    public function test_updates_log_fields(): void
    {
        $message = Message::query()->create([
            'channel' => 'sms',
            'type'    => 'transaction',
            'body'    => 'Test message',
            'hash'    => md5('test'),
        ]);

        $log = $this->service->create($message->id);
        $updated = $this->service->update($log->id, [
            'attempts'   => 5,
            'last_error' => 'Updated error',
        ]);

        $this->assertEquals(5, $updated->attempts);
        $this->assertEquals('Updated error', $updated->last_error);
        $this->assertDatabaseHas('send_message_logs', [
            'id'         => $log->id,
            'attempts'   => 5,
            'last_error' => 'Updated error',
        ]);
    }
}
