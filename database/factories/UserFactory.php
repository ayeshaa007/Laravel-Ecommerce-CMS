<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * users.role is NOT NULL and intentionally not mass-assignable, so it
     * must be set directly after the model is made.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (User $user) {
            if ($user->role === null) {
                $user->role = 'user';
            }
        });
    }

    public function admin(): static
    {
        return $this->afterMaking(fn (User $user) => $user->role = 'admin');
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
