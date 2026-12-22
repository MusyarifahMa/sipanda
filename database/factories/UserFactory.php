<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Database\FixtureGuard;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        FixtureGuard::environment();

        return [
            'name' => fake()->name(),
            'email' => Str::uuid().'@example.test',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make(Str::random(48)),
            'remember_token' => null,
            'role' => null,
            'is_active' => false,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function administrator(): static
    {
        return $this->state(fn () => ['role' => UserRole::Administrator, 'is_active' => true]);
    }

    public function pengirim(): static
    {
        return $this->state(fn () => ['role' => UserRole::Pengirim, 'is_active' => true]);
    }

    /** Inactive unless explicitly appointed; use one shared head for a scenario. */
    public function kepalaCabang(): static
    {
        return $this->state(fn () => ['role' => UserRole::KepalaCabang, 'is_active' => false]);
    }

    /** Deliberately a singleton create helper, not a bulk-create state. */
    public function createActiveBranchHead(array $attributes = []): User
    {
        FixtureGuard::demoConnection();
        return FixtureGuard::serialized(DB::connection(), function () use ($attributes): User {
            if (User::query()->activeBranchHeads()->exists()) {
                throw new \LogicException('An active branch head already exists.');
            }
            return $this->kepalaCabang()->create(array_merge($attributes, [
                'role' => UserRole::KepalaCabang, 'is_active' => true,
            ]));
        });
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
