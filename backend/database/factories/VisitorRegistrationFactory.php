<?php

namespace Database\Factories;

use App\Models\VisitorRegistration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitorRegistration>
 */
class VisitorRegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fullname' => fake()->name(),
            'contact' => fake()->regexify('09[0-9]{9}'),
            'age' => fake()->numberBetween(18, 70),
            'gender' => fake()->randomElement(['Male', 'Female']),
            'purpose' => fake()->randomElement([
                'Meeting with faculty/staff',
                'Parent / guardian visit',
                'Delivery',
                'Event attendance',
                'Other',
            ]),
            'purpose_other' => null,
            'person_office_to_visit' => fake()->randomElement([
                'Registrar\'s Office',
                'Guidance Office',
                'Dean\'s Office',
                'Library',
            ]),
            'id_type' => fake()->randomElement([
                "Driver's License",
                'Passport',
                'National ID',
                'UMID (SSS)',
                'PRC License',
                'Postal ID',
                'TIN ID',
                'School ID',
            ]),
            'id_number' => fake()->numerify('####-####-####'),
            'visit_date' => now()->toDateString(),
            'type' => fake()->randomElement(['student', 'visitor']),
            'status' => fake()->randomElement(['pending', 'checked_in', 'checked_out']),
            'with_vehicle' => false,
            'plate_number' => null,
            'driver_name' => null,
            'driver_age' => null,
            'driver_gender' => null,
            'passenger_count' => null,
        ];
    }

    public function withSingleVehicle(): static
    {
        return $this->state(fn (array $attributes): array => [
            'with_vehicle' => true,
            'plate_number' => strtoupper(fake()->bothify('??? ####')),
            'driver_name' => null,
            'driver_age' => null,
            'driver_gender' => null,
            'passenger_count' => 0,
        ]);
    }

    public function withPassengers(): static
    {
        return $this->state(fn (array $attributes): array => [
            'with_vehicle' => true,
            'plate_number' => strtoupper(fake()->bothify('??? ####')),
            'driver_name' => fake()->name(),
            'driver_age' => fake()->numberBetween(18, 70),
            'driver_gender' => fake()->randomElement(['Male', 'Female']),
            'passenger_count' => fake()->numberBetween(1, 6),
        ]);
    }
}
