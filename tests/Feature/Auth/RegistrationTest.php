<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '0912345678',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('citizen.dashboard', absolute: false));

        // FR-01: المسجّل الجديد مواطن وعنده سطر في citizens
        $user = \App\Models\User::where('email', 'test@example.com')->first();
        $this->assertSame('citizen', $user->type);
        $this->assertNotNull($user->citizen);
    }
}
