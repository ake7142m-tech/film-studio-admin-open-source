<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Payments\Drivers\PromptPayDriver;
use App\Services\CoinLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoinsAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private function loginAdmin(): Admin
    {
        $admin = Admin::create(['name' => 'T', 'username' => 'tester', 'password' => 'secret-pass-1']);
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    private function member(int $coins = 0): Member
    {
        $m = Member::create(['name' => 'Som', 'username' => 'som' . uniqid(), 'password' => 'password-123']);
        if ($coins) {
            app(CoinLedger::class)->adjust($m, $coins, 'seed', 'initial');
        }

        return $m->refresh();
    }

    public function test_crc16_matches_standard_test_vector(): void
    {
        $this->assertSame('29B1', PromptPayDriver::crc16('123456789'));
    }

    public function test_promptpay_payload_layout(): void
    {
        $p = PromptPayDriver::payload('0812345678', 20);

        $this->assertStringStartsWith('00020101021229370016A000000677010111011300668123456785303764540520.005802TH6304', $p);
        $this->assertSame(PromptPayDriver::crc16(substr($p, 0, -4)), substr($p, -4));
    }

    public function test_admin_can_add_and_remove_coins_and_history_is_kept(): void
    {
        $this->loginAdmin();
        $m = $this->member(100);

        $this->post("/members/{$m->id}/coins", ['mode' => 'add', 'amount' => 50, 'note' => 'bonus'])->assertRedirect();
        $this->post("/members/{$m->id}/coins", ['mode' => 'sub', 'amount' => 30])->assertRedirect();

        $this->assertSame(120, $m->refresh()->coins);
        $this->assertDatabaseHas('coin_transactions', ['member_id' => $m->id, 'amount' => 50, 'balance_after' => 150, 'description' => 'bonus']);
        $this->assertDatabaseHas('coin_transactions', ['member_id' => $m->id, 'amount' => -30, 'balance_after' => 120]);
    }

    public function test_balance_cannot_go_negative(): void
    {
        $this->loginAdmin();
        $m = $this->member(10);

        $this->post("/members/{$m->id}/coins", ['mode' => 'sub', 'amount' => 11])->assertSessionHas('error');

        $this->assertSame(10, $m->refresh()->coins);
    }

    public function test_ban_toggle(): void
    {
        $this->loginAdmin();
        $m = $this->member();

        $this->post("/members/{$m->id}/ban");
        $this->assertTrue($m->refresh()->is_banned);
        $this->post("/members/{$m->id}/ban");
        $this->assertFalse($m->refresh()->is_banned);
    }

    public function test_new_payment_method_appears_on_public_api_immediately_without_secrets(): void
    {
        $this->loginAdmin();
        $this->getJson('/api/payment-methods')->assertOk()->assertJsonCount(0, 'data');

        $this->post('/payment-methods', [
            'driver' => 'promptpay', 'name' => 'PromptPay', 'sort_order' => 1, 'is_active' => 1,
            'config' => ['promptpay' => ['promptpay_id' => '0812345678', 'account_name' => 'Shop Co']],
        ])->assertRedirect('/payment-methods');

        $res = $this->getJson('/api/payment-methods')->assertOk()->assertJsonCount(1, 'data');
        $this->assertStringNotContainsString('0812345678', $res->getContent());

        $id = PaymentMethod::first()->id;
        $this->getJson("/api/payment-methods/{$id}/instructions?amount=99")
            ->assertOk()
            ->assertJsonPath('data.payment.type', 'qr')
            ->assertJsonStructure(['data' => ['payment' => ['qr_payload', 'account_name', 'amount']]]);
    }

    public function test_disabled_method_is_hidden_from_public_api(): void
    {
        $pm = PaymentMethod::create([
            'driver' => 'bank_transfer', 'name' => 'Bank', 'is_active' => false, 'sort_order' => 0,
            'config' => ['bank_name' => 'X', 'account_no' => '1', 'account_name' => 'Y'],
        ]);

        $this->getJson('/api/payment-methods')->assertJsonCount(0, 'data');
        $this->getJson("/api/payment-methods/{$pm->id}/instructions?amount=10")->assertNotFound();
    }

    public function test_config_is_stored_encrypted(): void
    {
        $pm = PaymentMethod::create([
            'driver' => 'bank_transfer', 'name' => 'Bank', 'is_active' => true,
            'config' => ['bank_name' => 'X', 'account_no' => '9998887776', 'account_name' => 'Y'],
        ]);

        $raw = \Illuminate\Support\Facades\DB::table('payment_methods')->where('id', $pm->id)->value('config');
        $this->assertStringNotContainsString('9998887776', $raw);
    }
}
