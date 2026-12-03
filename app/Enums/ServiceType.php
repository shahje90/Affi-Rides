<?php

namespace App\Enums;

enum ServiceType: string
{
    case Ride = 'ride';
    case Parcel = 'parcel';

    public function label(): string
    {
        return match ($this) {
            self::Ride => 'Ride',
            self::Parcel => 'Parcel',
        };
    }

    /**
     * @return array<int, VehicleType>
     */
    public function vehicles(): array
    {
        return match ($this) {
            self::Ride => [VehicleType::Bike, VehicleType::Rickshaw, VehicleType::Car],
            self::Parcel => [VehicleType::Bike, VehicleType::Rickshaw],
        };
    }

    public function supports(VehicleType $vehicle): bool
    {
        return in_array($vehicle, $this->vehicles(), true);
    }
}
