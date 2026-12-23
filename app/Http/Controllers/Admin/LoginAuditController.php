<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginAudit;

class LoginAuditController extends Controller
{
    public function index()
    {
        return view('security.login-audits', [
            'events' => LoginAudit::latest('created_at')->paginate(50),
        ]);
    }
}
