<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private Google2FA $google2fa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->google2fa = new Google2FA;
    }

    public function test_password_alone_does_not_log_in_a_2fa_user(): void
    {
        $user = User::factory()->withTwoFactor($this->google2fa->generateSecretKey(32))->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
        $this->get(route('miners.index'))->assertRedirect(route('login'));
    }

    public function test_valid_code_completes_login(): void
    {
        $secret = $this->google2fa->generateSecretKey(32);
        $user = User::factory()->withTwoFactor($secret)->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->post(route('two-factor.challenge'), ['code' => $this->google2fa->getCurrentOtp($secret)])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_code_is_rejected(): void
    {
        $secret = $this->google2fa->generateSecretKey(32);
        $user = User::factory()->withTwoFactor($secret)->create();
        $wrong = $this->google2fa->getCurrentOtp($secret) === '000000' ? '111111' : '000000';

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->post(route('two-factor.challenge'), ['code' => $wrong])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $secret = $this->google2fa->generateSecretKey(32);
        $user = User::factory()->withTwoFactor($secret)->create();
        $code = $this->google2fa->getCurrentOtp($secret);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['code' => $code]);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_challenge_page_needs_a_password_step_first(): void
    {
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }

    public function test_user_can_enable_2fa_after_confirming_a_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('two-factor.enable'))->assertRedirect(route('two-factor.show'));
        $secret = session('two_factor.pending_secret');
        $this->assertNotEmpty($secret);

        // Not on yet - only pending.
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());

        $this->actingAs($user)
            ->post(route('two-factor.confirm'), ['code' => $this->google2fa->getCurrentOtp($secret)])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertSame($secret, $user->two_factor_secret);

        // Stored encrypted, not as plain text.
        $raw = DB::table('users')->where('id', $user->id)->value('two_factor_secret');
        $this->assertNotSame($secret, $raw);
    }

    public function test_disabling_2fa_requires_the_password(): void
    {
        $user = User::factory()->withTwoFactor($this->google2fa->generateSecretKey(32))->create();

        $this->actingAs($user)
            ->delete(route('two-factor.disable'), ['password' => 'wrong'])
            ->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $this->actingAs($user)
            ->delete(route('two-factor.disable'), ['password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }
}
