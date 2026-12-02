<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\MinerAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MinerOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_change_pool_of_another_users_miner(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create([
            'pool_url' => 'stratum+tcp://legit.pool.example.com:3333',
            'worker_name' => 'owner.rig1',
        ]);

        $response = $this->actingAs($attacker)->patch(route('miners.pool.update', $miner), [
            'pool_url' => 'stratum+tcp://attacker.example.net:3333',
            'worker_name' => 'attacker.rig1',
        ]);

        // 404 rather than 403 so the attacker can't tell the miner exists.
        $response->assertNotFound();

        $miner->refresh();
        $this->assertSame('stratum+tcp://legit.pool.example.com:3333', $miner->pool_url);
        $this->assertSame('owner.rig1', $miner->worker_name);
        $this->assertSame(0, MinerAuditLog::count());
    }

    public function test_ownership_is_checked_before_validation(): void
    {
        $miner = Miner::factory()->create();

        $this->actingAs(User::factory()->create())
            ->patch(route('miners.pool.update', $miner), ['pool_url' => 'not a url'])
            ->assertNotFound()
            ->assertSessionHasNoErrors();
    }

    public function test_user_cannot_view_another_users_miner(): void
    {
        $miner = Miner::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('miners.show', $miner))
            ->assertNotFound();
    }

    public function test_index_only_lists_own_miners(): void
    {
        $user = User::factory()->create();
        Miner::factory()->for($user)->create(['name' => 'Mine-001']);
        Miner::factory()->create(['name' => 'Someone-Elses-002']);

        $this->actingAs($user)
            ->get(route('miners.index'))
            ->assertOk()
            ->assertSee('Mine-001')
            ->assertDontSee('Someone-Elses-002');
    }

    public function test_user_id_in_request_is_ignored_on_create(): void
    {
        $user = User::factory()->create();
        $victim = User::factory()->create();

        $this->actingAs($user)->post(route('miners.store'), [
            'user_id' => $victim->id,
            'name' => 'Rig 1',
            'ip_address' => '10.0.0.5',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'me.rig1',
        ])->assertRedirect();

        $this->assertSame($user->id, Miner::firstOrFail()->user_id);
        $this->assertSame(0, $victim->miners()->count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $miner = Miner::factory()->create();

        $this->get(route('miners.index'))->assertRedirect(route('login'));
        $this->get(route('miners.show', $miner))->assertRedirect(route('login'));
        $this->patch(route('miners.pool.update', $miner), [
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'x.rig',
        ])->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }
}
