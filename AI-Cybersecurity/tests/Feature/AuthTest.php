<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_redirects_to_the_admin_dashboard_by_default(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct-password',
        ]);

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'correct-password',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_login_preserves_an_intended_admin_destination(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct-password',
        ]);

        $this->get(route('admin.configs'))
            ->assertRedirect(route('login'));

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('admin.configs'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_non_admin_login_redirects_to_chat(): void
    {
        $user = User::factory()->create([
            'is_admin' => false,
            'password' => 'correct-password',
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('chat'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_login_keeps_the_user_a_guest_and_returns_an_error(): void
    {
        $user = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct-password',
        ]);

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'incorrect-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
