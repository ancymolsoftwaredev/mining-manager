<?php

namespace Database\Factories;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Miner>
 */
class MinerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'S19-'.fake()->unique()->numberBetween(100, 999),
            'ip_address' => fake()->localIpv4(),
            'pool_url' => 'stratum+tcp://btc.pool.example.com:3333',
            'worker_name' => 'acct'.fake()->numberBetween(1, 99).'.rig'.fake()->numberBetween(1, 50),
        ];
    }
}
