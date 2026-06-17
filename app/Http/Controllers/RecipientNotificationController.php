<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecipientNotificationHistoryResource;
use App\Services\RecipientNotificationHistoryService;
use Illuminate\Http\JsonResponse;

/**
 * Контроллер для получения истории и статуса уведомлений подписчика.
 */
class RecipientNotificationController
{
    /**
     * Получить историю и текущий статус всех уведомлений конкретного подписчика.
     *
     * @param int $recipient
     * @param RecipientNotificationHistoryService $service
     * @return JsonResponse
     */
    public function notifications(int $recipient, RecipientNotificationHistoryService $service): JsonResponse
    {
        $dto = $service->getHistory($recipient);

        return (new RecipientNotificationHistoryResource($dto))->response();
    }
}
