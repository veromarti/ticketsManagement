<?php

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeviceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:150'],
            'type'          => ['required', Rule::in(['pc', 'laptop', 'mobile', 'tablet', 'other'])],
            'serial_number' => ['required', 'string', 'max:100', 'unique:devices,serial_number'],
            'status'        => ['nullable', Rule::in(['available', 'assigned', 'in_repair', 'retired'])],
        ];
    }
}