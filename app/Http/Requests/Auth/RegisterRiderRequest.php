<?php

namespace App\Http\Requests\Auth;

use App\Enums\VehicleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRiderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['vehicle_type' => $this->input('vehicle_type') ?: VehicleType::Bike->value]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'vehicle_type' => ['required', Rule::enum(VehicleType::class)],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'cnic_number' => ['required', 'regex:/^[0-9]{13}$/'],
            'driving_license_number' => ['required', 'string', 'min:5', 'max:30', 'regex:/^[A-Za-z0-9\-\/ ]+$/'],
            'bike_number' => ['required', 'string', 'max:30'],
            'bike_model' => ['required', 'string', 'max:100'],
            'cnic_front_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cnic_back_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'bike_document_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
