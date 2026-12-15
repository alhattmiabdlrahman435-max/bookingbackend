<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '9677' . fake()->numerify('########'),
            'role' => 'guest',
            'status' => 'active',
            'loyalty_tier' => 'bronze',
            'loyalty_points' => 0,
            'total_bookings_count' => 0,
            'preferred_language' => 'ar',
            'preferred_currency' => 'SAR',
            'is_profile_completed' => false,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user profile is incomplete.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_profile_completed' => false,
        ]);
    }
}
