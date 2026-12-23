<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_manager_is_limited_to_content_management_routes(): void
    {
        $admin = Admin::create([
            'name' => 'Editor',
            'username' => 'editor',
            'password' => 'strong-password',
            'role' => 'content_manager',
        ]);

        $this->actingAs($admin, 'admin')->get('/movies')->assertOk();
        $this->get('/admins')->assertForbidden();
        $this->get('/admin/subscription-payments')->assertForbidden();
    }

    public function test_billing_manager_can_review_payments_but_cannot_manage_admins(): void
    {
        $admin = Admin::create([
            'name' => 'Finance',
            'username' => 'finance',
            'password' => 'strong-password',
            'role' => 'billing_manager',
        ]);

        $this->actingAs($admin, 'admin')->get('/admin/subscription-payments')->assertOk();
        $this->get('/admins')->assertForbidden();
    }
}
