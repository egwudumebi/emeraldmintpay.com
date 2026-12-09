<?php

namespace Database\Factories;

use App\ApplicationStatus;
use App\Models\AccountApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountApplication>
 */
class AccountApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => ApplicationStatus::Pending,
        ];
    }
}
