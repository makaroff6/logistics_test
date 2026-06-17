<?php

namespace Tests\Feature\Services;

use App\Enums\NotificationChannelEnum;
use App\Services\Channels\Email\EmailChannelMockService;
use App\Services\Channels\Sms\SmsChannelMockService;
use App\Services\NotificationChannelServiceFactory;
use App\Services\NotificationServiceInterface;
use Tests\TestCase;

class NotificationChannelServiceFactoryTest extends TestCase
{
    /**
     * Фабрика создаёт SmsChannelMockService для канала SMS.
     */
    public function test_creates_sms_channel_service(): void
    {
        $service = NotificationChannelServiceFactory::make(NotificationChannelEnum::SMS);

        $this->assertInstanceOf(SmsChannelMockService::class, $service);
        $this->assertInstanceOf(NotificationServiceInterface::class, $service);
    }

    /**
     * Фабрика создаёт EmailChannelMockService для канала EMAIL.
     */
    public function test_creates_email_channel_service(): void
    {
        $service = NotificationChannelServiceFactory::make(NotificationChannelEnum::EMAIL);

        $this->assertInstanceOf(EmailChannelMockService::class, $service);
        $this->assertInstanceOf(NotificationServiceInterface::class, $service);
    }

    /**
     * SMS-сервис возвращает непустую строку (UUID) при отправке.
     */
    public function test_sms_channel_service_send_returns_uuid(): void
    {
        $service = NotificationChannelServiceFactory::make(NotificationChannelEnum::SMS);
        $result = $service->send('+79001234567', 'Test SMS');

        $this->assertIsString($result);
        $this->assertNotEmpty($result);
    }

    /**
     * Email-сервис возвращает непустую строку (UUID) при отправке.
     */
    public function test_email_channel_service_send_returns_uuid(): void
    {
        $service = NotificationChannelServiceFactory::make(NotificationChannelEnum::EMAIL);
        $result = $service->send('test@example.com', 'Test Email');

        $this->assertIsString($result);
        $this->assertNotEmpty($result);
    }

    /**
     * SMS-сервис всегда возвращает true для checkStatus.
     */
    public function test_sms_channel_service_check_status_returns_true(): void
    {
        $service = NotificationChannelServiceFactory::make(NotificationChannelEnum::SMS);

        $this->assertTrue($service->checkStatus('any-uuid'));
    }

    /**
     * Email-сервис всегда возвращает true для checkStatus.
     */
    public function test_email_channel_service_check_status_returns_true(): void
    {
        $service = NotificationChannelServiceFactory::make(NotificationChannelEnum::EMAIL);

        $this->assertTrue($service->checkStatus('any-uuid'));
    }
}
