<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Models\SubscriptionPayment;
use App\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MembershipController extends Controller
{
    public function show(Request $request, PaymentManager $payments)
    {
        $member = $request->user('member');
        $methods = PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->map(function (PaymentMethod $method) use ($payments): array {
                $driver = $payments->driver($method->driver);
                return [
                    'id' => $method->id,
                    'name' => $method->name,
                    'description' => $method->description,
                    'instructions' => $driver?->instructions($method->config ?? [], 39.00),
                ];
            })->filter(fn (array $method): bool => $method['instructions'] !== null)->values();

        return view('members.membership', [
            'member' => $member,
            'methods' => $methods,
            'payments' => $member->subscriptionPayments()->latest()->limit(10)->get(),
        ]);
    }

    public function submitPayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if (!PaymentMethod::where('is_active', true)->whereKey($data['payment_method_id'])->exists()) {
            return back()->withErrors(['payment_method_id' => 'ช่องทางชำระเงินนี้ไม่พร้อมใช้งาน']);
        }

        $path = $request->file('proof')->store('subscription-proofs', 'local');
        if (!$path) {
            throw new \RuntimeException('ไม่สามารถจัดเก็บหลักฐานการชำระเงินได้');
        }

        $request->user('member')->subscriptionPayments()->create([
            'payment_method_id' => $data['payment_method_id'],
            'reference' => 'SUB-' . Str::upper(Str::random(24)),
            'amount' => 39.00,
            'proof_path' => $path,
            'status' => 'pending',
        ]);

        return back()->with('success', 'ส่งหลักฐานแล้ว รอผู้ดูแลตรวจสอบก่อนเปิดสิทธิ์');
    }

    public function proof(Request $request, int $id)
    {
        $payment = SubscriptionPayment::findOrFail($id);
        abort_unless($payment->member_id === $request->user('member')->id, 404);
        abort_unless(Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }
}
