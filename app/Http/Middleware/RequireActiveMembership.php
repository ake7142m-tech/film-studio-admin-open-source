<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireActiveMembership
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = $request->user('member');
        if (!$member || !$member->canWatch()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'An active membership is required.'], 403);
            }

            return redirect()->guest(route('membership.show'));
        }

        return $next($request);
    }
}
