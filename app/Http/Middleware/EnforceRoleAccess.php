<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locks each area of the app by URL prefix, so a route can't be left open
 * by accident (many routes in web.php sit outside the 'auth' group):
 *
 *   /admin/*    -> logged in AND role admin
 *   /trainer/*  -> logged in AND role trainer or admin
 *                  (admins open trainer workout pages from client detail)
 *   /client/*   -> logged in (any role; /client/fcm-token is used by everyone)
 *
 * Everything else (login, register, QR page, MoMo webhook) is untouched.
 */
class EnforceRoleAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowedRoles = match ($request->segment(1)) {
            'admin'   => ['admin'],
            'trainer' => ['trainer', 'admin'],
            'client'  => [],      // any authenticated user
            default   => null,    // not a protected area
        };

        if ($allowedRoles === null) {
            return $next($request);
        }

        $user = $request->user();

        if (!$user) {
            return redirect()->guest(route('login'));
        }

        if ($allowedRoles !== [] && !in_array($user->role, $allowedRoles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
