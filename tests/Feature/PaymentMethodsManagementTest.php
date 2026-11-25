<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentMethodsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_payment_methods_list_and_create_form(): void
    {
        $admin = Admin::create(['name' => 'Payment Admin', 'username' => 'payment-admin', 'password' => 'strong-password-123']);
        $this->actingAs($admin, 'admin');

        $this->get('/payment-methods')->assertOk()->assertSee('เพิ่มวิธีชำระเงิน');
        $this->get('/payment-methods/create')->assertOk()->assertSee('PromptPay (QR)')->assertSee('โอนผ่านบัญชีธนาคาร');
    }

    public function test_payment_methods_admin_route_requires_authentication(): void
    {
        $this->get('/payment-methods')->assertRedirect('/login');
        $this->get('/payment-methods/create')->assertRedirect('/login');
    }
}
