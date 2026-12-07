<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_redirect_guests_to_the_login_form(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/categories')->assertRedirect(route('admin.login'));
    }

    public function test_login_page_is_available_without_authentication(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Войти')
            ->assertSee('name="_token"', false);
    }

    public function test_admin_can_log_in_with_a_valid_password(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin-case',
            'role' => User::ROLE_ADMIN,
            'password' => 'correct-password',
        ]);

        $this->post(route('admin.login.store'), [
            'username' => $admin->username,
            'password' => 'correct-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_five_failed_logins_lock_the_same_username_and_ip_for_one_minute(): void
    {
        $payload = ['username' => 'locked-user', 'password' => 'wrong-password'];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->post(route('admin.login.store'), $payload);

            if ($attempt < 5) {
                $response->assertRedirect()->assertSessionHasErrors('username');
            } else {
                $response->assertStatus(429)->assertSessionHasErrors('username');
            }
        }

        $this->post(route('admin.login.store'), $payload)
            ->assertStatus(429)
            ->assertSessionHasErrors('username');

        $this->travel(61)->seconds();
        $admin = User::factory()->create([
            'username' => 'locked-user',
            'role' => User::ROLE_ADMIN,
            'password' => 'correct-password',
        ]);

        $this->post(route('admin.login.store'), [
            'username' => $admin->username,
            'password' => 'correct-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_throttle_isolated_by_ip_address(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
                ->post(route('admin.login.store'), ['username' => 'same', 'password' => 'wrong']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])
            ->post(route('admin.login.store'), ['username' => 'same', 'password' => 'wrong'])
            ->assertRedirect()
            ->assertSessionHasErrors('username');
    }

    public function test_logout_is_post_only_and_invalidates_authentication(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin);

        $this->get('/admin/logout')->assertMethodNotAllowed();
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
}
