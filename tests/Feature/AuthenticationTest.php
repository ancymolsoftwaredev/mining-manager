<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $this->post('/register', [
            'name' => 'Ancy',
            'email' => 'ancy@example.com',
            'password' => 'correct-horse-9',
            'password_confirmation' => 'correct-horse-9',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();

        $user = User::where('email', 'ancy@example.com')->firstOrFail();
        $this->assertNotSame('correct-horse-9', $user->password);
    }

    public function test_mismatched_passwords_show_a_clear_message(): void
    {
        $this->post('/register', [
            'name' => 'Ancy',
            'email' => 'ancy@example.com',
            'password' => 'correct-horse-9',
            'password_confirmation' => 'correct-horse-8',
        ])->assertSessionHasErrors(['password' => 'The two passwords don’t match. Type the same password in both boxes.']);

        $this->assertGuest();
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'nope'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();
        $limit = config('mining.rate_limits.login');

        for ($i = 0; $i < $limit; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertTooManyRequests();

        $this->assertGuest();
    }
}
