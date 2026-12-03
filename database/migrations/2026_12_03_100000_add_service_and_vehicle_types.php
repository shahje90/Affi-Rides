<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rider_profiles', function (Blueprint $table) {
            $table->string('vehicle_type', 20)->default('bike')->after('driving_license_number')->index();
        });

        Schema::table('rides', function (Blueprint $table) {
            $table->string('service_type', 20)->default('ride')->after('rider_id');
            $table->string('vehicle_type', 20)->default('bike')->after('service_type');
            $table->index(['status', 'vehicle_type']);
        });
    }

    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            $table->dropIndex(['status', 'vehicle_type']);
            $table->dropColumn(['service_type', 'vehicle_type']);
        });

        Schema::table('rider_profiles', function (Blueprint $table) {
            $table->dropIndex(['vehicle_type']);
            $table->dropColumn('vehicle_type');
        });
    }
};
