<?php

namespace App\Models;

use App\Enums\NotificationChannelEnum;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Модель получателя.
 *
 * @property int $id
 * @property NotificationChannelEnum $channel Канал уведомления
 * @property string $value Значение контактной информации получателя
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read Collection<int, MessageRecipient> $messageRecipients
 *
 * @method static Builder<static>|Recipient byChannel()
 */
class Recipient extends Model
{
    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var list<string>
     */
    protected $fillable = [
        'channel',
        'value',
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
        ];
    }

    /**
     * Связь с записями MessageRecipient (сообщения, отправленные получателю).
     *
     * @return HasMany<MessageRecipient>
     */
    public function messageRecipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }

    #[Scope]
    protected function byChannel(Builder $query, NotificationChannelEnum $channel): Builder
    {
        return $query->where('channel', $channel);
    }
}
