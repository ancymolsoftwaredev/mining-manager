<?php

namespace Database\Seeders;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data. Written without factories/Faker so it also runs on a production
 * build (composer install --no-dev), e.g. the Render demo.
 *
 * Login: demo@example.com / password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $demo = User::create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
            'password' => 'password',
        ]);

        $rigs = [
            // name, ip, initial pool, worker, added (days ago), later pool or null, changed (days ago)
            ['Antminer S19 Pro', '192.168.1.10', 'stratum+tcp://btc.pool.example.com:3333', 'demo.s19pro', 26, 'stratum+ssl://btc.pool.example.com:443', 5],
            ['Whatsminer M30S', '192.168.1.11', 'stratum+ssl://eu.hashpool.example.org:443', 'demo.m30s', 21, null, null],
            ['Avalon A1246', '192.168.1.12', 'stratum+tcp://nice.example.net:3334', 'demo.a1246', 18, 'stratum+tcp://btc.pool.example.com:3333', 3],
            ['Antminer S21', '192.168.1.13', 'stratum+tcp://btc.pool.example.com:3333', 'demo.s21', 9, 'stratum+ssl://eu.hashpool.example.org:443', 1],
            ['Innosilicon T3+', '192.168.1.14', 'stratum+tcp://nice.example.net:3334', 'demo.t3plus', 2, null, null],
        ];

        foreach ($rigs as [$name, $ip, $pool, $worker, $addedDaysAgo, $newPool, $changedDaysAgo]) {
            $added = now()->subDays($addedDaysAgo)->setTime(9, 30);

            $miner = Miner::forceCreate([
                'user_id' => $demo->id,
                'name' => $name,
                'ip_address' => $ip,
                'pool_url' => $newPool ?? $pool,
                'worker_name' => $worker,
                'created_at' => $added,
                'updated_at' => $changedDaysAgo !== null ? now()->subDays($changedDaysAgo) : $added,
            ]);

            $this->log($miner, $demo, 'pool_url', null, $pool, $added);
            $this->log($miner, $demo, 'worker_name', null, $worker, $added);

            if ($newPool !== null) {
                $this->log($miner, $demo, 'pool_url', $pool, $newPool, now()->subDays($changedDaysAgo)->setTime(14, 5));
            }
        }

        // A second account, so you can check that ownership rules hold.
        $other = User::create([
            'name' => 'Other Operator',
            'email' => 'other@example.com',
            'password' => 'password',
        ]);

        Miner::forceCreate([
            'user_id' => $other->id,
            'name' => 'Not your rig',
            'ip_address' => '10.20.0.5',
            'pool_url' => 'stratum+tcp://other.pool.example.com:3333',
            'worker_name' => 'other.rig1',
        ]);
    }

    private function log(Miner $miner, User $user, string $field, ?string $old, string $new, $at): void
    {
        $miner->auditLogs()->forceCreate([
            'user_id' => $user->id,
            'field' => $field,
            'old_value' => $old,
            'new_value' => $new,
            'ip_address' => '203.0.113.10',
            'user_agent' => 'seeder',
            'created_at' => $at,
        ]);
    }
}
