<?php

namespace App\Http\Requests;

use App\Models\ChatIdentity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreChatIdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ChatIdentity::class);
    }

    public function rules(): array
    {
        return [
            'external_user_id' => ['required', 'string', 'max:255'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'display_name' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->input('user_id') && ! $this->input('client_id')) {
                $validator->errors()->add('user_id', 'Debe vincular un usuario interno o un cliente.');
            }
        }];
    }
}
