<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'device_id'   => ['nullable', 'integer', 'exists:devices,id'],
            'title'       => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'status'      => ['nullable', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'priority'    => ['nullable', Rule::in(['low', 'medium', 'high', 'critical'])],
        ];
    }
}