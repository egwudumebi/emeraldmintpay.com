<?php

namespace Database\Factories;

use App\CorporateEntity;
use App\Models\User;
use App\StaffRole;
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
            'email' => fake()->unique()->safeEmail(),
            'entity' => CorporateEntity::Personal,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->acceptCurrentTerms();
        });
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function staff(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->forceFill([
                'staff' => true,
                'staff_role' => StaffRole::Admin,
            ])->save();
        });
    }

    public function reviewer(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->forceFill([
                'staff' => true,
                'staff_role' => StaffRole::Reviewer,
            ])->save();
        });
    }

    public function operator(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->forceFill([
                'staff' => true,
                'staff_role' => StaffRole::Operator,
            ])->save();
        });
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
