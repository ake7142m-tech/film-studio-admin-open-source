<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use App\Services\LoginAuditService;

class MemberAuthController extends Controller
{
    public function showLogin()
    {
        return view('members.auth', ['mode' => 'login']);
    }

    public function showRegister()
    {
        return view('members.auth', ['mode' => 'register']);
    }

    public function login(Request $request, LoginAuditService $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::guard('member')->attempt($credentials, $request->boolean('remember'))) {
            $audit->record($request, 'member', $credentials['username'], false);
            return back()->withInput($request->only('username'))->withErrors([
                'username' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง',
            ]);
        }

        if (Auth::guard('member')->user()->is_banned) {
            $audit->record($request, 'member', $credentials['username'], false, Auth::guard('member')->id());
            Auth::guard('member')->logout();
            return back()->withErrors(['username' => 'บัญชีนี้ถูกระงับ กรุณาติดต่อผู้ดูแล']);
        }

        $audit->record($request, 'member', $credentials['username'], true, Auth::guard('member')->id());
        $request->session()->regenerate();

        return redirect()->intended(route('membership.show'));
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'max:100', 'unique:members,username'],
            'email' => ['nullable', 'email', 'max:160', 'unique:members,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $member = Member::create([
            ...$data,
            'trial_ends_at' => now()->addDays(14),
        ]);
        Auth::guard('member')->login($member);
        $request->session()->regenerate();

        return redirect()->route('membership.show')->with('success', 'บัญชีพร้อมใช้งาน ทดลองรับชมฟรี 14 วัน');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('member')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('member.login');
    }
}
