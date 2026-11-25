<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('visitor_registrations', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('gender')->nullable();
            $table->boolean('with_vehicle')->default(false);
            $table->string('plate_number')->nullable();
            $table->string('driver_name')->nullable();
            $table->unsignedTinyInteger('driver_age')->nullable();
            $table->string('driver_gender')->nullable();
            $table->unsignedSmallInteger('passenger_count')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('visitor_registrations', function (Blueprint $table) {
            $table->dropColumn([
                'age',
                'gender',
                'with_vehicle',
                'plate_number',
                'driver_name',
                'driver_age',
                'driver_gender',
                'passenger_count',
            ]);
        });
    }
};
