<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Services\LoginAuditService;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request, LoginAuditService $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $audit->record($request, 'admin', $credentials['username'], false);
            throw ValidationException::withMessages(['username' => 'Username หรือรหัสผ่านไม่ถูกต้อง']);
        }

        $admin = Auth::guard('admin')->user();
        if ($admin->two_factor_confirmed_at) {
            $request->session()->regenerate();
            $request->session()->put('admin.two_factor_user_id', $admin->id);
            Auth::guard('admin')->logout();

            return redirect()->route('admin.two-factor.challenge');
        }

        $audit->record($request, 'admin', $credentials['username'], true, $admin->id);
        $request->session()->regenerate();

        return redirect()->intended(route_path('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(route_path('login'));
    }
}
