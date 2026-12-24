<?php

namespace App\Http\Requests;

use App\Models\InventoryBaseline;
use Illuminate\Foundation\Http\FormRequest;

class StoreBaselineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', InventoryBaseline::class);
    }

    public function rules(): array
    {
        return [
            'month' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
        ];
    }
}
