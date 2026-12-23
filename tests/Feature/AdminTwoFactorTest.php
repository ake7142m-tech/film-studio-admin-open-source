<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_requires_totp_when_two_factor_is_enabled(): void
    {
        $admin = Admin::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'strong-password',
        ]);
        $secret = app(Totp::class)->generateSecret();
        $admin->two_factor_secret = $secret;
        $admin->two_factor_confirmed_at = now();
        $admin->save();

        $this->post('/login', ['username' => 'admin', 'password' => 'strong-password'])
            ->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest('admin');

        $this->post(route('admin.two-factor.challenge'), [
            'code' => app(Totp::class)->codeForTesting($secret, now()->timestamp),
        ])->assertRedirect(route_path('dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
    }
}
