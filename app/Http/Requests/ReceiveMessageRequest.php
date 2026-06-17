<?php

namespace App\Http\Requests;

use App\DTO\Requests\AddMessageRequestDTO;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReceiveMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Правила валидации для запроса.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body'         => 'string|required',
            'channel'      => ['required', Rule::enum(NotificationChannelEnum::class)],
            'type'         => ['required', Rule::enum(NotificationTypeEnum::class)],
            'recipients'   => 'array|required',
            'recipients.*' => 'string|required',
        ];
    }

    /**
     * Возвращает DTO из валидированных данных запроса.
     */
    public function getDTO(): AddMessageRequestDTO
    {
        return AddMessageRequestDTO::fromArray($this->validated());
    }
}
