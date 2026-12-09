<?php

namespace Database\Factories;

use App\ApprovalStatus;
use App\Models\TransferApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransferApproval>
 */
class TransferApprovalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'from_bucket' => 'operating',
            'to_bucket' => 'reserve',
            'amount' => '5000',
            'status' => ApprovalStatus::Pending,
        ];
    }
}
