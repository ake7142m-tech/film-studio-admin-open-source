<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\Movie;
use App\Models\PaymentMethod;
use App\Models\SubscriptionPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_starts_a_fourteen_day_trial(): void
    {
        $this->post('/member/register', [
            'name' => 'Viewer',
            'username' => 'viewer',
            'email' => 'viewer@example.test',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])->assertRedirect(route('membership.show'));

        $member = Member::where('username', 'viewer')->firstOrFail();
        $this->assertTrue($member->trial_ends_at->between(now()->addDays(13), now()->addDays(15)));
        $this->assertTrue($member->canWatch());
    }

    public function test_member_can_submit_proof_and_admin_approval_grants_one_month(): void
    {
        Storage::fake('local');
        $member = Member::create([
            'name' => 'Viewer',
            'username' => 'viewer',
            'password' => 'strong-password',
            'trial_ends_at' => now()->subDay(),
        ]);
        $method = PaymentMethod::create([
            'driver' => 'bank_transfer',
            'name' => 'โอนธนาคาร',
            'is_active' => true,
        ]);
        $this->actingAs($member, 'member')->post(route('membership.payments.store'), [
            'payment_method_id' => $method->id,
            'proof' => UploadedFile::fake()->createWithContent(
                'receipt.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r8kAAAAASUVORK5CYII='),
            ),
        ])->assertRedirect();

        $payment = SubscriptionPayment::firstOrFail();
        $this->assertSame('pending', $payment->status);
        Storage::disk('local')->assertExists($payment->proof_path);

        $admin = Admin::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'strong-password']);
        $this->actingAs($admin, 'admin')->post(route('subscription-payments.review', $payment->id), [
            'decision' => 'approve',
        ])->assertRedirect();

        $payment->refresh();
        $member->refresh();
        $this->assertSame('approved', $payment->status);
        $this->assertTrue($payment->period_ends_at->between(now()->addDays(29), now()->addDays(32)));
        $this->assertTrue($member->canWatch());

        $this->post(route('subscription-payments.review', $payment->id), ['decision' => 'approve'])
            ->assertStatus(409);
    }

    public function test_payment_proof_is_only_visible_to_its_owner(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('subscription-proofs/private.png', 'proof');
        $owner = Member::create(['name' => 'Owner', 'username' => 'owner', 'password' => 'strong-password']);
        $other = Member::create(['name' => 'Other', 'username' => 'other', 'password' => 'strong-password']);
        $payment = SubscriptionPayment::create([
            'member_id' => $owner->id,
            'reference' => 'SUB-OWNER',
            'amount' => 39,
            'proof_path' => 'subscription-proofs/private.png',
        ]);

        $this->actingAs($other, 'member')->get(route('membership.payments.proof', $payment->id))->assertNotFound();
        $this->actingAs($owner, 'member')->get(route('membership.payments.proof', $payment->id))->assertOk();
    }

    public function test_member_can_request_a_password_reset_link(): void
    {
        Notification::fake();
        $member = Member::create([
            'name' => 'Viewer',
            'username' => 'reset-viewer',
            'email' => 'reset@example.test',
            'password' => 'old-password',
        ]);

        $this->post(route('member.password.email'), ['email' => $member->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($member, ResetPassword::class);
    }

    public function test_refunding_a_payment_cancels_only_its_remaining_coverage(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'username' => 'refund-admin', 'password' => 'strong-password']);
        $member = Member::create([
            'name' => 'Viewer',
            'username' => 'refund-viewer',
            'password' => 'strong-password',
            'subscription_expires_at' => now()->addDays(60),
        ]);
        SubscriptionPayment::create([
            'member_id' => $member->id,
            'reference' => 'SUB-FIRST',
            'amount' => 39,
            'proof_path' => 'subscription-proofs/first.png',
            'status' => 'approved',
            'period_ends_at' => now()->addDays(30),
        ]);
        $payment = SubscriptionPayment::create([
            'member_id' => $member->id,
            'reference' => 'SUB-SECOND',
            'amount' => 39,
            'proof_path' => 'subscription-proofs/second.png',
            'status' => 'approved',
            'period_ends_at' => now()->addDays(60),
        ]);

        $this->actingAs($admin, 'admin')->post(route('subscription-payments.review', $payment->id), [
            'decision' => 'refund',
            'note' => 'คืนเงินแล้ว',
        ])->assertRedirect();

        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertTrue($member->fresh()->subscription_expires_at->between(now()->addDays(29), now()->addDays(31)));
    }

    public function test_episode_playback_api_requires_active_membership(): void
    {
        $movie = Movie::create([
            'title' => 'Paid Film',
            'slug' => 'paid-film',
            'status' => 'published',
            'episodes' => [['id' => 'episode-1', 'video_url' => 'https://cdn.example/episode.mp4']],
        ]);

        $this->postJson('/api/public/episodes/'.$movie->id.'/play', ['episode_id' => 'episode-1'])
            ->assertUnauthorized();

        $member = Member::create([
            'name' => 'Active',
            'username' => 'active-member',
            'password' => 'strong-password',
        ]);
        $member->subscription_expires_at = now()->addMonth();
        $member->save();
        $this->actingAs($member, 'member')
            ->postJson('/api/public/episodes/'.$movie->id.'/play', ['episode_id' => 'episode-1'])
            ->assertOk()
            ->assertJsonPath('data.video_url', 'https://cdn.example/episode.mp4');
    }
}
