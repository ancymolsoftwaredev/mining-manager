<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\MinerAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PoolUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Miner $miner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->miner = Miner::factory()->for($this->user)->create([
            'pool_url' => 'stratum+tcp://old.pool.example.com:3333',
            'worker_name' => 'acct.rig1',
        ]);
    }

    public function test_pool_change_is_saved_and_audited(): void
    {
        $this->actingAs($this->user)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->patch(route('miners.pool.update', $this->miner), [
                'pool_url' => 'stratum+ssl://new.pool.example.com:4444',
                'worker_name' => 'acct.rig1',
            ])
            ->assertRedirect(route('miners.show', $this->miner))
            ->assertSessionHasNoErrors();

        $this->assertSame('stratum+ssl://new.pool.example.com:4444', $this->miner->fresh()->pool_url);

        // worker_name didn't change, so only one row.
        $this->assertSame(1, MinerAuditLog::count());

        $log = MinerAuditLog::firstOrFail();
        $this->assertSame($this->miner->id, $log->miner_id);
        $this->assertSame($this->user->id, $log->user_id);
        $this->assertSame('pool_url', $log->field);
        $this->assertSame('stratum+tcp://old.pool.example.com:3333', $log->old_value);
        $this->assertSame('stratum+ssl://new.pool.example.com:4444', $log->new_value);
        $this->assertSame('203.0.113.7', $log->ip_address);
        $this->assertNotNull($log->created_at);
    }

    public function test_saving_the_same_values_does_not_write_a_log(): void
    {
        $this->actingAs($this->user)->patch(route('miners.pool.update', $this->miner), [
            'pool_url' => 'stratum+tcp://old.pool.example.com:3333',
            'worker_name' => 'acct.rig1',
        ]);

        $this->assertSame(0, MinerAuditLog::count());
    }

    public function test_audit_log_rows_cannot_be_edited_through_the_model(): void
    {
        $this->actingAs($this->user)->patch(route('miners.pool.update', $this->miner), [
            'pool_url' => 'stratum+tcp://new.pool.example.com:3333',
            'worker_name' => 'acct.rig1',
        ]);

        $this->expectException(\LogicException::class);
        MinerAuditLog::firstOrFail()->update(['new_value' => 'stratum+tcp://forged.example.com:1']);
    }

    #[DataProvider('invalidPoolUrls')]
    public function test_invalid_pool_urls_are_rejected(string $url): void
    {
        $this->actingAs($this->user)
            ->from(route('miners.show', $this->miner))
            ->patch(route('miners.pool.update', $this->miner), [
                'pool_url' => $url,
                'worker_name' => 'acct.rig1',
            ])
            ->assertSessionHasErrors('pool_url');

        $this->assertSame('stratum+tcp://old.pool.example.com:3333', $this->miner->fresh()->pool_url);
        $this->assertSame(0, MinerAuditLog::count());
    }

    public static function invalidPoolUrls(): array
    {
        return [
            'http' => ['http://pool.example.com:3333'],
            'https' => ['https://pool.example.com:3333'],
            'unknown stratum transport' => ['stratum+udp://pool.example.com:3333'],
            'uppercase scheme' => ['STRATUM+TCP://pool.example.com:3333'],
            'no port' => ['stratum+tcp://pool.example.com'],
            'port zero' => ['stratum+tcp://pool.example.com:0'],
            'port too high' => ['stratum+tcp://pool.example.com:70000'],
            'credentials' => ['stratum+tcp://user:pass@pool.example.com:3333'],
            'query string' => ['stratum+tcp://pool.example.com:3333?x=1'],
            'path' => ['stratum+tcp://pool.example.com:3333/foo'],
            'space inside' => ['stratum+tcp://pool example.com:3333'],
            'javascript' => ['javascript:alert(1)'],
            'single label host' => ['stratum+tcp://pool:3333'],
            'empty' => [''],
        ];
    }

    #[DataProvider('validPoolUrls')]
    public function test_valid_pool_urls_are_accepted(string $url): void
    {
        $this->actingAs($this->user)
            ->patch(route('miners.pool.update', $this->miner), [
                'pool_url' => $url,
                'worker_name' => 'acct.rig1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($url, $this->miner->fresh()->pool_url);
    }

    public static function validPoolUrls(): array
    {
        return [
            'tcp hostname' => ['stratum+tcp://btc.f2pool.example.com:1314'],
            'ssl hostname' => ['stratum+ssl://eu.pool.example.org:443'],
            'ipv4' => ['stratum+tcp://192.0.2.10:3333'],
            'ipv6' => ['stratum+tcp://[2001:db8::1]:3333'],
        ];
    }

    public function test_worker_name_with_odd_characters_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->patch(route('miners.pool.update', $this->miner), [
                'pool_url' => 'stratum+tcp://pool.example.com:3333',
                'worker_name' => 'rig1; rm -rf /',
            ])
            ->assertSessionHasErrors('worker_name');
    }

    public function test_pool_endpoint_is_rate_limited(): void
    {
        $limit = config('mining.rate_limits.pool_update');

        for ($i = 1; $i <= $limit; $i++) {
            $this->actingAs($this->user)
                ->patch(route('miners.pool.update', $this->miner), [
                    'pool_url' => "stratum+tcp://pool{$i}.example.com:3333",
                    'worker_name' => 'acct.rig1',
                ])
                ->assertRedirect();
        }

        $this->actingAs($this->user)
            ->patch(route('miners.pool.update', $this->miner), [
                'pool_url' => 'stratum+tcp://one-too-many.example.com:3333',
                'worker_name' => 'acct.rig1',
            ])
            ->assertTooManyRequests();

        $this->assertSame('stratum+tcp://pool'.$limit.'.example.com:3333', $this->miner->fresh()->pool_url);
    }

    public function test_creating_a_miner_logs_the_initial_pool(): void
    {
        $this->actingAs($this->user)->post(route('miners.store'), [
            'name' => 'New rig',
            'ip_address' => '10.0.0.20',
            'pool_url' => 'stratum+ssl://pool.example.com:443',
            'worker_name' => 'acct.rig9',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('miner_audit_logs', [
            'field' => 'pool_url',
            'old_value' => null,
            'new_value' => 'stratum+ssl://pool.example.com:443',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_miner_ip_must_be_a_valid_ip(): void
    {
        $this->actingAs($this->user)->post(route('miners.store'), [
            'name' => 'Bad ip',
            'ip_address' => '999.1.1.1',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'acct.rig9',
        ])->assertSessionHasErrors('ip_address');
    }
}
