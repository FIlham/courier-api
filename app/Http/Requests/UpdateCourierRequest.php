<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourierRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $courier = $this->route('courier');
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'min:2', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('couriers', 'email')->ignore($courier)],
            'phone' => [$required, 'regex:/^\+?[0-9]{8,15}$/', Rule::unique('couriers', 'phone')->ignore($courier)],
            'level' => [$required, 'integer', 'between:1,5'],
            'vehicle_type' => ['nullable', 'string', 'max:30'],
            'vehicle_plate' => ['nullable', 'string', 'max:15', Rule::unique('couriers', 'vehicle_plate')->ignore($courier)],
            'city' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
