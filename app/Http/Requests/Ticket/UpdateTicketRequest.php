<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'device_id'   => ['sometimes', 'nullable', 'integer', 'exists:devices,id'],
            'title'       => ['sometimes', 'string', 'max:200'],
            'description' => ['sometimes', 'string'],
            'status'      => ['sometimes', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'priority'    => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
        ];
    }
}