<?php

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeviceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $deviceId = $this->route('device')?->id;

        return [
            'name'          => ['sometimes', 'string', 'max:150'],
            'type'          => ['sometimes', Rule::in(['pc', 'laptop', 'mobile', 'tablet', 'other'])],
            'serial_number' => ['sometimes', 'string', 'max:100', Rule::unique('devices', 'serial_number')->ignore($deviceId)],
            'status'        => ['sometimes', Rule::in(['available', 'assigned', 'in_repair', 'retired'])],
            
        ];
    }
}