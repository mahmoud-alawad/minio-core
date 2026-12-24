<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_admin_login_not_the_site_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_the_login_screen_renders_the_admin_shell_for_guests(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('minio-admin-bootstrap', false)
            ->assertSee('"guest":true', false);
    }

    public function test_valid_credentials_sign_in_and_return_to_the_intended_page(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->get(route('admin.dashboard'));

        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_credentials_are_rejected_with_a_message(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'nope'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_repeated_failures_are_throttled(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'nope']);
        }

        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_signed_in_users_skip_the_login_and_can_log_out_to_it(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }
}
