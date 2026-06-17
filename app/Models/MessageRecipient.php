<?php

namespace App\Models;

use App\Enums\NotificationStatusEnum;
use Iksaku\Laravel\MassUpdate\MassUpdatable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Модель связи сообщения и получателя (MessageRecipient).
 *
 * @property int $id
 * @property int $message_id Ссылка на сообщение
 * @property int $recipient_id Ссылка на получателя
 * @property string|null $external_id Внешний идентификатор отправленного сообщения
 * @property NotificationStatusEnum $status Статус доставки уведомления
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @property-read Message $message
 * @property-read Recipient $recipient
 * @property-read Collection<int, MessageRecipientLog> $logs
 *
 * @method static Builder<static>|MessageRecipient inQueue()
 */
class MessageRecipient extends Model
{
    use MassUpdatable;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var list<string>
     */
    protected $fillable = [
        'message_id',
        'recipient_id',
        'external_id',
        'status',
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
     * Связь с сообщением.
     *
     * @return BelongsTo<Message>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * Связь с получателем.
     *
     * @return BelongsTo<Recipient>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class);
    }

    /**
     * Связь с логами отправки.
     *
     * @return HasMany<MessageRecipientLog>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(MessageRecipientLog::class);
    }

    #[Scope]
    protected function inQueue(Builder $query): Builder
    {
        return $query->where('status', NotificationStatusEnum::IN_QUEUE);
    }
}
