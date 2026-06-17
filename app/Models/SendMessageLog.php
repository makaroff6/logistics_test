<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Модель лога попыток отправки сообщения.
 *
 * @property int $id
 * @property int $message_id Ссылка на сообщение
 * @property int $attempts Количество попыток
 * @property string|null $last_error Последняя ошибка
 * @property Carbon $created_at Дата и время создания записи лога
 *
 * @property-read Message $message
 */
class SendMessageLog extends Model
{
    /** @var string */
    protected $table = 'send_message_logs';

    /** @var bool */
    public $timestamps = false;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var list<string>
     */
    protected $fillable = [
        'message_id',
        'attempts',
        'last_error',
    ];

    /**
     * Получить атрибуты, которые должны быть приведены к типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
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
}
