<?php

namespace App\Http\Requests;

use App\Services\Chat\GoogleChatService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Payload de interacción de Google Chat (evento MESSAGE / ADDED_TO_SPACE / ...).
 * La autenticación (D088) se ejecuta en authorize(), ANTES de validar el payload:
 * una credencial inválida responde 401 aunque el cuerpo sea inválido.
 */
class ChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        app(GoogleChatService::class)->verify($this);

        return true;
    }

    public function rules(): array
    {
        $isMessage = fn () => strtoupper((string) $this->input('type', 'MESSAGE')) === 'MESSAGE';

        return [
            'type' => ['nullable', 'string', Rule::in(['MESSAGE', 'ADDED_TO_SPACE', 'REMOVED_FROM_SPACE', 'CARD_CLICKED'])],
            // Idempotencia (D085): todo mensaje debe traer su identificador de Google.
            'message.name' => [Rule::requiredIf(fn () => $isMessage() && ! $this->filled('messageId')), 'nullable', 'string', 'max:255'],
            'messageId' => ['nullable', 'string', 'max:255'],
            'message.text' => ['nullable', 'string', 'max:4096'],
            'message.argumentText' => ['nullable', 'string', 'max:4096'],
            'message.sender.name' => ['nullable', 'string', 'max:255'],
            'user.name' => ['nullable', 'string', 'max:255'],
            'text' => ['nullable', 'string', 'max:4096'],
            'sender.name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.name.required' => 'El mensaje no tiene identificador.',
        ];
    }
}
