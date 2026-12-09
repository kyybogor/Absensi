<?php

namespace Database\Factories;

use App\Enums\Role;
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
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Karyawan,
            'gaji_pokok' => 3000000,
            'uang_harian' => 50000,
            'bonus_produksi' => 200000,
            'kerajinan' => 150000,
            'tunjangan_kesehatan_keluarga' => 250000,
            'tunjangan_bpjs' => 150000,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Set role sebagai superadmin.
     */
    public function superadmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Superadmin,
        ]);
    }

    /**
     * Set role sebagai admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Admin,
        ]);
    }

    /**
     * Set role sebagai karyawan.
     */
    public function karyawan(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Karyawan,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
