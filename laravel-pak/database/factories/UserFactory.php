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
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nik' => fake()->unique()->numerify('##########'),
            'nama' => fake()->name(),
            'jabatan' => 'PELAKSANA',
            'departemen' => fake()->randomElement(['SDM', 'Keuangan', 'Operasional']),
            'iddep' => fake()->numberBetween(1, 10),
            'akses' => 'user',
            'password' => static::$password ??= Hash::make('password'),
            'password_migrated' => true,
            'aktif' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'akses' => 'admin',
        ]);
    }
}
