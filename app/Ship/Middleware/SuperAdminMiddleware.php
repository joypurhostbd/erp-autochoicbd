<?php

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is authenticated
        if (! Auth::check()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Your session has expired, please log in again.',
                ], 401);
            }

            return redirect()->route('super-admin.login');
        }

        $user = Auth::user();

        // Check if user is super admin
        // First check if the user model has the flag
        $isSuperAdmin = false;
        if (method_exists($user, 'isSuperAdmin')) {
            $isSuperAdmin = $user->isSuperAdmin();
        } elseif (isset($user->is_super_admin)) {
            $isSuperAdmin = (bool) $user->is_super_admin;
        }

        // If not super admin, also check central database
        if (! $isSuperAdmin) {
            $superAdmin = DB::connection('central')
                ->table('users')
                ->where('id', $user->id)
                ->where('is_super_admin', true)
                ->first();

            $isSuperAdmin = $superAdmin !== null;
        }

        if (! $isSuperAdmin) {
            abort(403, 'Unauthorized. Super Admin access required.');
        }

        return $next($request);
    }
}
