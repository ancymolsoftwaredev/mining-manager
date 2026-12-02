<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\MinerAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardAndManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_for_a_new_user_with_no_data(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Ancy Mol']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('No miners yet');
    }

    public function test_dashboard_shows_only_own_miners_and_activity(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('miners.store'), [
            'name' => 'My-Rig-01',
            'ip_address' => '10.0.0.5',
            'pool_url' => 'stratum+ssl://mine.pool.example.com:443',
            'worker_name' => 'me.rig1',
        ]);
        Miner::factory()->create(['name' => 'Not-Mine-99', 'pool_url' => 'stratum+tcp://other.example.net:3333']);

        foreach ([7, 30] as $range) {
            $this->actingAs($user)
                ->get(route('dashboard', ['range' => $range]))
                ->assertOk()
                ->assertSee('My-Rig-01')
                ->assertSee('mine.pool.example.com')
                ->assertDontSee('Not-Mine-99')
                ->assertDontSee('other.example.net');
        }
    }

    public function test_miner_search_and_protocol_filter(): void
    {
        $user = User::factory()->create();
        Miner::factory()->for($user)->create(['name' => 'Alpha', 'pool_url' => 'stratum+ssl://a.example.com:443']);
        Miner::factory()->for($user)->create(['name' => 'Bravo', 'pool_url' => 'stratum+tcp://b.example.com:3333']);

        $this->actingAs($user)->get(route('miners.index', ['q' => 'alph']))
            ->assertSee('Alpha')->assertDontSee('Bravo');

        $this->actingAs($user)->get(route('miners.index', ['protocol' => 'tcp']))
            ->assertSee('Bravo')->assertDontSee('Alpha');
    }

    public function test_search_never_returns_other_users_miners(): void
    {
        Miner::factory()->create(['name' => 'Secret-Rig']);

        $this->actingAs(User::factory()->create())
            ->get(route('miners.index', ['q' => 'Secret']))
            ->assertOk()
            ->assertDontSee('Secret-Rig');
    }

    public function test_owner_can_edit_details_and_change_is_audited(): void
    {
        $user = User::factory()->create();
        $miner = Miner::factory()->for($user)->create(['name' => 'Old name', 'ip_address' => '10.0.0.1']);

        $this->actingAs($user)->put(route('miners.update', $miner), [
            'name' => 'New name',
            'ip_address' => '10.0.0.2',
        ])->assertRedirect(route('miners.show', $miner))->assertSessionHasNoErrors();

        $this->assertSame('New name', $miner->fresh()->name);
        $this->assertDatabaseHas('miner_audit_logs', ['field' => 'ip_address', 'old_value' => '10.0.0.1', 'new_value' => '10.0.0.2']);
    }

    public function test_user_cannot_edit_or_delete_another_users_miner(): void
    {
        $miner = Miner::factory()->create(['name' => 'Victim rig']);
        $attacker = User::factory()->create();

        $this->actingAs($attacker)
            ->put(route('miners.update', $miner), ['name' => 'Pwned', 'ip_address' => '1.1.1.1'])
            ->assertNotFound();

        $this->actingAs($attacker)
            ->delete(route('miners.destroy', $miner))
            ->assertNotFound();

        $this->assertSame('Victim rig', $miner->fresh()->name);
    }

    public function test_deleting_a_miner_keeps_its_audit_history(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('miners.store'), [
            'name' => 'Short-lived',
            'ip_address' => '10.0.0.9',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'me.rig9',
        ]);
        $miner = Miner::firstOrFail();

        $this->actingAs($user)->delete(route('miners.destroy', $miner))->assertRedirect(route('miners.index'));

        $this->assertModelMissing($miner);
        $this->assertSame(2, MinerAuditLog::whereNull('miner_id')->where('user_id', $user->id)->count());

        $this->actingAs($user)->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Deleted miner');
    }

    public function test_audit_log_page_only_shows_own_entries(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($other)->post(route('miners.store'), [
            'name' => 'Others-rig',
            'ip_address' => '10.0.0.7',
            'pool_url' => 'stratum+tcp://others-secret-pool.example.com:3333',
            'worker_name' => 'other.rig',
        ]);
        $othersMiner = Miner::firstOrFail();

        $this->actingAs($user)->get(route('audit-logs.index'))
            ->assertOk()
            ->assertDontSee('others-secret-pool.example.com');

        // Filtering by someone else's miner ID just returns nothing.
        $this->actingAs($user)->get(route('audit-logs.index', ['miner' => $othersMiner->id]))
            ->assertOk()
            ->assertDontSee('others-secret-pool.example.com');
    }

    public function test_user_can_change_name_and_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Ancy M'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Ancy M', $user->fresh()->name);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'wrong',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));
    }

    public function test_every_main_page_renders(): void
    {
        $user = User::factory()->create();
        $miner = Miner::factory()->for($user)->create();

        foreach ([
            route('dashboard'),
            route('miners.index'),
            route('miners.create'),
            route('miners.show', $miner),
            route('audit-logs.index'),
            route('profile.edit'),
            route('two-factor.show'),
        ] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        $this->get(route('login'))->assertRedirect(); // signed in -> guest pages redirect
    }
}
