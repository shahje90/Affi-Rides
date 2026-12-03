<?php

namespace App\Support;

use App\Enums\ServiceType;
use App\Enums\VehicleType;

class Pricing
{
    public const FIELDS = ['base_fare', 'per_km_rate', 'minimum_fare', 'commission_percentage'];

    private const DEFAULTS = [
        'base_fare' => '60.00',
        'per_km_rate' => '30.00',
        'minimum_fare' => '80.00',
        'commission_percentage' => '15',
    ];

    /**
     * Bike rides keep the original setting keys so existing data keeps working.
     */
    public static function key(ServiceType $service, VehicleType $vehicle, string $field): string
    {
        if ($service === ServiceType::Ride && $vehicle === VehicleType::Bike) {
            return $field;
        }

        return "{$service->value}_{$vehicle->value}_{$field}";
    }

    /**
     * @return array<int, array{service: ServiceType, vehicle: VehicleType}>
     */
    public static function combinations(): array
    {
        $combinations = [];

        foreach (ServiceType::cases() as $service) {
            foreach ($service->vehicles() as $vehicle) {
                $combinations[] = ['service' => $service, 'vehicle' => $vehicle];
            }
        }

        return $combinations;
    }

    /**
     * @return array<int, string>
     */
    public static function allKeys(): array
    {
        $keys = [];

        foreach (self::combinations() as $combination) {
            foreach (self::FIELDS as $field) {
                $keys[] = self::key($combination['service'], $combination['vehicle'], $field);
            }
        }

        return $keys;
    }

    /**
     * Falls back to the bike ride value when a combination has not been configured yet.
     */
    public static function get(ServiceType $service, VehicleType $vehicle, string $field): string
    {
        $value = Setting::get(self::key($service, $vehicle, $field));

        if ($value === null || $value === '') {
            $value = Setting::get($field, self::DEFAULTS[$field]);
        }

        return (string) $value;
    }
}
