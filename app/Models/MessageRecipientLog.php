<?php

namespace App\Models;

use App\Enums\NotificationStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Модель лога отправки сообщения получателю.
 *
 * @property int $id
 * @property int $message_recipient_id Ссылка на запись MessageRecipient
 * @property NotificationStatusEnum $status Статус доставки уведомления
 * @property string|null $error Сообщение об ошибке при отправке уведомления
 * @property Carbon $created_at Дата и время создания записи лога
 *
 * @property-read MessageRecipient $messageRecipient
 */
class MessageRecipientLog extends Model
{
    /** @var string */
    protected $table = 'message_recipient_logs';

    /** @var bool */
    public $timestamps = false;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var list<string>
     */
    protected $fillable = [
        'message_recipient_id',
        'status',
        'error',
    ];

    /**
     * Получить атрибуты, которые должны быть приведены к типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => NotificationStatusEnum::class,
        ];
    }

    /**
     * Связь с записью MessageRecipient.
     *
     * @return BelongsTo<MessageRecipient>
     */
    public function messageRecipient(): BelongsTo
    {
        return $this->belongsTo(MessageRecipient::class);
    }
}
