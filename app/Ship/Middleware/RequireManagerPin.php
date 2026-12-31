<?php

namespace App\Ship\Middleware;

use App\Modules\Settings\Services\ManagerPinService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireManagerPin
{
    protected $managerPinService;

    public function __construct(ManagerPinService $managerPinService)
    {
        $this->managerPinService = $managerPinService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $actionType): Response
    {
        // Check if PIN is required for this action
        if (! $this->managerPinService->requiresPin($actionType)) {
            return $next($request);
        }

        // Check if PIN is provided and valid
        $pin = $request->input('manager_pin');

        if (! $pin) {
            return response()->json([
                'success' => false,
                'message' => 'Manager PIN is required for this action',
                'requires_pin' => true,
            ], 403);
        }

        if (! $this->managerPinService->verifyPin($pin)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid manager PIN',
                'requires_pin' => true,
            ], 403);
        }

        // Store PIN in request for logging
        $request->merge(['_verified_pin' => $pin]);
        $request->merge(['_pin_action' => $actionType]);

        return $next($request);
    }
}
