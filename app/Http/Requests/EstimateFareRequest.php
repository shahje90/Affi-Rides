<?php

namespace App\Http\Requests;

use App\Enums\ServiceType;
use App\Enums\VehicleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EstimateFareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRole('passenger') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'service_type' => $this->input('service_type') ?: ServiceType::Ride->value,
            'vehicle_type' => $this->input('vehicle_type') ?: VehicleType::Bike->value,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'pickup_lat' => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['required', 'numeric', 'between:-180,180'],
            'dropoff_lat' => ['required', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['required', 'numeric', 'between:-180,180'],
            'service_type' => ['required', Rule::enum(ServiceType::class)],
            'vehicle_type' => ['required', Rule::enum(VehicleType::class)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $service = ServiceType::tryFrom((string) $this->input('service_type'));
                $vehicle = VehicleType::tryFrom((string) $this->input('vehicle_type'));

                if ($service && $vehicle && ! $service->supports($vehicle)) {
                    $validator->errors()->add('vehicle_type', __('This vehicle is not available for the selected service.'));
                }
            },
        ];
    }
}
