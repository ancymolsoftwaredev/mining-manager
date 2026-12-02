<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SharedDemoAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mining.demo_email' => 'demo@example.com']);
    }

    public function test_demo_account_cannot_change_password_or_enable_2fa(): void
    {
        $demo = User::factory()->create(['email' => 'demo@example.com']);

        $this->actingAs($demo)->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'hijacked-123',
            'password_confirmation' => 'hijacked-123',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('password', $demo->fresh()->password));

        $this->actingAs($demo)->post(route('two-factor.enable'));
        $this->assertNull(session('two_factor.pending_secret'));
        $this->assertFalse($demo->fresh()->hasTwoFactorEnabled());
    }

    public function test_normal_accounts_are_not_affected(): void
    {
        $user = User::factory()->create(['email' => 'someone@example.com']);

        $this->actingAs($user)->post(route('two-factor.enable'));
        $this->assertNotNull(session('two_factor.pending_secret'));
    }

    public function test_login_page_shows_demo_credentials_only_in_demo_mode(): void
    {
        $this->get(route('login'))->assertSee('demo@example.com');

        config(['mining.demo_email' => null]);
        $this->get(route('login'))->assertDontSee('Live demo');
    }
}
