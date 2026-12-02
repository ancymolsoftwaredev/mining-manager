<?php

namespace Database\Seeders;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Local demo data only. Login: demo@example.com / password
     */
    public function run(): void
    {
        $demo = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
        ]);

        Miner::factory()->count(3)->for($demo)->create();

        // A second account, useful for checking that ownership rules hold.
        Miner::factory()->count(2)->for(User::factory()->create([
            'email' => 'other@example.com',
        ]))->create();
    }
}
