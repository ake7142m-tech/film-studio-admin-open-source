<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\Totp;
use App\Services\LoginAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function challenge()
    {
        abort_unless(session()->has('admin.two_factor_user_id'), 404);

        return view('auth.two-factor-challenge');
    }

    public function verifyChallenge(Request $request, Totp $totp, LoginAuditService $audit): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $admin = Admin::find(session('admin.two_factor_user_id'));
        if (!$admin || !$admin->two_factor_secret || !$totp->verify($admin->two_factor_secret, $data['code'])) {
            $audit->record($request, 'admin', $admin?->username ?? 'unknown', false, $admin?->id);
            throw ValidationException::withMessages(['code' => 'รหัสยืนยันไม่ถูกต้อง']);
        }

        $audit->record($request, 'admin', $admin->username, true, $admin->id);
        Auth::guard('admin')->login($admin);
        $request->session()->forget('admin.two_factor_user_id');
        $request->session()->regenerate();

        return redirect()->intended(route_path('dashboard'));
    }

    public function setup(Request $request, Totp $totp)
    {
        $admin = $request->user('admin');
        $secret = $admin->two_factor_confirmed_at
            ? null
            : session()->remember('admin.two_factor_setup_secret', fn () => $totp->generateSecret());

        return view('auth.two-factor-setup', ['admin' => $admin, 'secret' => $secret]);
    }

    public function enable(Request $request, Totp $totp): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $secret = session('admin.two_factor_setup_secret');
        if (!$secret || !$totp->verify($secret, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'รหัสยืนยันไม่ถูกต้อง']);
        }

        $admin = $request->user('admin');
        $admin->two_factor_secret = $secret;
        $admin->two_factor_confirmed_at = now();
        $admin->save();
        $request->session()->forget('admin.two_factor_setup_secret');

        return back()->with('success', 'เปิดการยืนยันตัวตนสองขั้นตอนแล้ว');
    }

    public function disable(Request $request, Totp $totp): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $admin = $request->user('admin');
        if (!$admin->two_factor_secret || !$totp->verify($admin->two_factor_secret, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'รหัสยืนยันไม่ถูกต้อง']);
        }

        $admin->two_factor_secret = null;
        $admin->two_factor_confirmed_at = null;
        $admin->save();

        return back()->with('success', 'ปิดการยืนยันตัวตนสองขั้นตอนแล้ว');
    }
}
