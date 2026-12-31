<?php

declare(strict_types=1);

namespace App\Modules\Identity\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthController extends Controller
{
    /**
     * Show 2FA setup/enable page.
     */
    public function index()
    {
        $user = Auth::user();
        $enabled = $user->hasEnabledTwoFactorAuthentication();

        return view('settings.two-factor', compact('user', 'enabled') + ['hideLayoutAlerts' => true]);
    }

    /**
     * Generate new 2FA secret and show QR code for setup.
     */
    public function setup(Request $request)
    {
        $user = Auth::user();
        $request->validate(['password' => 'required|current_password']);

        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey(32);

        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        $writer = new Writer(
            new ImageRenderer(new RendererStyle(size: 192, margin: 4), new SvgImageBackEnd)
        );
        $qrCodeSvg = $writer->writeString($qrCodeUrl);

        return response()->json([
            'secret' => $secret,
            'qr_code_svg' => $qrCodeSvg,
        ]);
    }

    /**
     * Confirm 2FA setup with verification code.
     */
    public function confirm(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $user = Auth::user();
        $secret = $user->two_factor_secret ? decrypt($user->two_factor_secret) : null;

        if (! $secret) {
            throw ValidationException::withMessages([
                'code' => ['Two-factor setup was not started. Please try again.'],
            ]);
        }

        $google2fa = new Google2FA;
        $valid = $google2fa->verifyKey($secret, $request->code);

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => ['The provided two-factor authentication code was invalid.'],
            ]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
        ])->save();

        return redirect()->route('settings.two-factor')
            ->with('success', 'Two-factor authentication has been enabled.')
            ->with('recovery_codes', $recoveryCodes);
    }

    /**
     * Disable 2FA.
     */
    public function disable(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);

        $user = Auth::user();
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->route('settings.two-factor')
            ->with('success', 'Two-factor authentication has been disabled.');
    }

    /**
     * Regenerate recovery codes.
     */
    public function regenerateRecoveryCodes(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);

        $user = Auth::user();
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('settings.two-factor')
                ->with('error', 'Two-factor authentication is not enabled.');
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
        ])->save();

        return redirect()->route('settings.two-factor')
            ->with('success', 'Recovery codes have been regenerated. Save them in a secure place.')
            ->with('recovery_codes', $recoveryCodes);
    }

    protected function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(4)));
        }

        return $codes;
    }
}
