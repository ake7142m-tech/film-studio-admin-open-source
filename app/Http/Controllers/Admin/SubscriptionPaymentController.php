<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SubscriptionPaymentController extends Controller
{
    public function index()
    {
        return view('subscriptions.admin-index', [
            'payments' => SubscriptionPayment::with(['member', 'paymentMethod', 'reviewer'])
                ->latest()->paginate(25),
        ]);
    }

    public function proof(int $id)
    {
        $payment = SubscriptionPayment::findOrFail($id);
        abort_unless(Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }

    public function review(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject', 'refund'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $data, $id): void {
            $payment = SubscriptionPayment::lockForUpdate()->findOrFail($id);
            $member = \App\Models\Member::whereKey($payment->member_id)->lockForUpdate()->firstOrFail();
            if ($data['decision'] === 'refund') {
                if ($payment->status !== 'approved') {
                    abort(409, 'คืนเงินได้เฉพาะรายการที่อนุมัติแล้ว');
                }
                $payment->status = 'refunded';
                $payment->reviewed_by = $request->user('admin')->id;
                $payment->reviewed_at = now();
                $payment->review_note = $data['note'] ?? null;
                $payment->save();
                $latestActivePeriod = SubscriptionPayment::query()
                    ->where('member_id', $payment->member_id)
                    ->where('status', 'approved')
                    ->whereNotNull('period_ends_at')
                    ->max('period_ends_at');
                $member->subscription_expires_at = $latestActivePeriod;
                $member->save();

                return;
            }
            if ($payment->status !== 'pending') {
                abort(409, 'รายการนี้ได้รับการตรวจสอบแล้ว');
            }

            $payment->status = $data['decision'] === 'approve' ? 'approved' : 'rejected';
            $payment->reviewed_by = $request->user('admin')->id;
            $payment->reviewed_at = now();
            $payment->paid_at = $data['decision'] === 'approve' ? now() : null;
            $periodStartsAt = now();
            foreach ([$member->trial_ends_at, $member->subscription_expires_at] as $date) {
                if ($date && $date->isAfter($periodStartsAt)) {
                    $periodStartsAt = $date->copy();
                }
            }
            $payment->period_ends_at = $data['decision'] === 'approve' ? $periodStartsAt->copy()->addMonth() : null;
            if (!empty($data['note'])) {
                $payment->review_note = $data['note'];
            }
            $payment->save();

            if ($data['decision'] === 'approve') {
                $member->subscription_expires_at = $payment->period_ends_at;
                $member->save();
            }
        });

        $message = match ($data['decision']) {
            'approve' => 'อนุมัติสมาชิกแล้ว',
            'refund' => 'บันทึกคืนเงินและปรับสิทธิ์สมาชิกแล้ว',
            default => 'ปฏิเสธหลักฐานแล้ว',
        };

        return back()->with('success', $message);
    }
}
