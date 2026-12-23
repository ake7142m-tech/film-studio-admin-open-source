<?php

namespace App\Services;

use App\Models\LoginAudit;
use Illuminate\Http\Request;

class LoginAuditService
{
    public function record(Request $request, string $userType, string $username, bool $successful, ?int $userId = null): void
    {
        LoginAudit::create([
            'user_type' => $userType,
            'user_id' => $userId,
            'username_hash' => hash('sha256', mb_strtolower(trim($username))),
            'successful' => $successful,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }
}
