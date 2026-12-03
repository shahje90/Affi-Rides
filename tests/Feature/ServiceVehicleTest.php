<?php

namespace Tests\Feature;

use App\Enums\KycStatus;
use App\Enums\RideStatus;
use App\Enums\ServiceType;
use App\Enums\VehicleType;
use App\Models\Ride;
use App\Models\RiderProfile;
use App\Models\Setting;
use App\Models\User;
use App\Services\FareCalculator;
use App\Services\RideEngineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ServiceVehicleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $pdo = DB::connection()->getPdo();

        if (method_exists($pdo, 'sqliteCreateFunction')) {
            foreach (['acos', 'cos', 'sin', 'radians' => 'deg2rad'] as $name => $callback) {
                $name = is_int($name) ? $callback : $name;
                $pdo->sqliteCreateFunction($name, $callback, 1);
            }
        }
    }

    public function test_fare_uses_settings_of_the_selected_service_and_vehicle(): void
    {
        foreach ([
            'base_fare' => '60', 'per_km_rate' => '30', 'minimum_fare' => '80',
            'parcel_rickshaw_base_fare' => '100', 'parcel_rickshaw_per_km_rate' => '50', 'parcel_rickshaw_minimum_fare' => '500',
        ] as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $calculator = app(FareCalculator::class);
        $args = [33.7667, 72.3592, 33.7550, 72.4330];

        $bike = $calculator->estimate(...$args);
        $parcel = $calculator->estimate(...$args, ...[ServiceType::Parcel, VehicleType::Rickshaw]);

        $this->assertSame('330.00', $bike['estimated_fare']);
        $this->assertSame('550.00', $parcel['estimated_fare']);
    }

    public function test_passenger_can_book_valid_combinations_and_parcel_car_is_rejected(): void
    {
        $passenger = User::factory()->create();
        $payload = [
            'pickup_lat' => '33.7667', 'pickup_lng' => '72.3592', 'pickup_address' => 'A',
            'dropoff_lat' => '33.7550', 'dropoff_lng' => '72.4330', 'dropoff_address' => 'B',
        ];

        $this->actingAs($passenger)
            ->post(route('passenger.rides.store'), [...$payload, 'service_type' => 'parcel', 'vehicle_type' => 'car'])
            ->assertSessionHasErrors('vehicle_type');

        $this->actingAs($passenger)
            ->post(route('passenger.rides.store'), [...$payload, 'service_type' => 'parcel', 'vehicle_type' => 'rickshaw'])
            ->assertRedirect();

        $this->assertDatabaseHas('rides', ['service_type' => 'parcel', 'vehicle_type' => 'rickshaw']);
    }

    public function test_booking_without_types_defaults_to_bike_ride(): void
    {
        $this->actingAs(User::factory()->create())->post(route('passenger.rides.store'), [
            'pickup_lat' => '33.7667', 'pickup_lng' => '72.3592', 'pickup_address' => 'A',
            'dropoff_lat' => '33.7550', 'dropoff_lng' => '72.4330', 'dropoff_address' => 'B',
        ])->assertRedirect();

        $this->assertDatabaseHas('rides', ['service_type' => 'ride', 'vehicle_type' => 'bike']);
    }

    public function test_riders_only_receive_and_accept_matching_vehicle_requests(): void
    {
        $bike = $this->onlineRider(VehicleType::Bike);
        $car = $this->onlineRider(VehicleType::Car);
        $bikeParcel = Ride::factory()->create(['service_type' => 'parcel', 'vehicle_type' => 'bike']);
        $carRide = Ride::factory()->create(['service_type' => 'ride', 'vehicle_type' => 'car', 'passenger_id' => User::factory()]);
        $engine = app(RideEngineService::class);

        $this->assertSame([$bikeParcel->id], array_column($engine->requestsForRider($bike->user), 'id'));
        $this->assertSame([$carRide->id], array_column($engine->requestsForRider($car->user), 'id'));
        $this->assertSame([$car->id], $engine->nearbyEligibleRiders($carRide)->modelKeys());

        $this->expectException(ValidationException::class);
        $engine->accept($carRide->id, $bike->user);
    }

    private function onlineRider(VehicleType $vehicle): RiderProfile
    {
        return RiderProfile::factory()->create([
            'user_id' => User::factory()->rider(),
            'vehicle_type' => $vehicle,
            'is_online' => true,
            'kyc_status' => KycStatus::Approved,
            'wallet_balance' => '500.00',
            'current_lat' => '33.76670000',
            'current_lng' => '72.35920000',
            'last_location_updated_at' => now(),
        ]);
    }
}
