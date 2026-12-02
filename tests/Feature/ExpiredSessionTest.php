<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ExpiredSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // CSRF checks are switched off in tests, so trigger the same 419 directly.
        Route::middleware('web')->post('/_expired-form', fn () => abort(419));
    }

    public function test_expired_form_goes_back_with_a_message_and_keeps_safe_input(): void
    {
        $this->from('/register')
            ->post('/_expired-form', [
                'name' => 'Ancy',
                'email' => 'ancy@example.com',
                'password' => 'secret-123',
                'password_confirmation' => 'secret-123',
            ])
            ->assertRedirect('/register')
            ->assertSessionHas('status', 'Your session expired, so the form was not sent. Please try again.')
            ->assertSessionHasInput('email', 'ancy@example.com')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_message_is_shown_on_the_register_page(): void
    {
        $this->withSession(['status' => 'Your session expired, so the form was not sent. Please try again.'])
            ->get('/register')
            ->assertOk()
            ->assertSee('Your session expired');
    }

    public function test_json_requests_still_get_a_419(): void
    {
        $this->postJson('/_expired-form')->assertStatus(419);
    }
}
