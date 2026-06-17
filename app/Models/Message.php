<?php

namespace App\Models;

use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationTypeEnum;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Модель сообщения.
 *
 * @property int $id
 * @property NotificationChannelEnum $channel Канал уведомления
 * @property NotificationTypeEnum $type Тип уведомления
 * @property string $body Текст сообщения
 * @property string $hash MD5-хэш сообщения для проверки идемпотентности
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @property-read Collection<int, MessageRecipient> $messageRecipients
 * @property-read SendMessageLog|null $sendMessageLog
 *
 * @method static Builder<static>|Message byHash()
 */
class Message extends Model
{
    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var list<string>
     */
    protected $fillable = [
        'channel',
        'type',
        'body',
        'hash',
    ];

    /**
     * Получить атрибуты, которые должны быть приведены к типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => NotificationChannelEnum::class,
            'type' => NotificationTypeEnum::class,
        ];
    }

    /**
     * Связь с записями MessageRecipient (получатели сообщения).
     *
     * @return HasMany<MessageRecipient>
     */
    public function messageRecipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }

    /**
     * Связь с логами попыток отправки сообщения.
     *
     * @return HasOne<SendMessageLog>
     */
    public function sendMessageLog(): HasOne
    {
        return $this->hasOne(SendMessageLog::class);
    }

    #[Scope]
    protected function byHash(Builder $query, string $hash): Builder
    {
        return $query->where('hash', $hash);
    }
}
