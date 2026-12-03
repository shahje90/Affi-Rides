<?php

namespace App\Enums;

enum VehicleType: string
{
    case Bike = 'bike';
    case Rickshaw = 'rickshaw';
    case Car = 'car';

    public function label(): string
    {
        return match ($this) {
            self::Bike => 'Bike',
            self::Rickshaw => 'Rickshaw',
            self::Car => 'Car',
        };
    }
}
