<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class MaintenanceAccessController extends Controller
{
    public function unlock(Request $request)
    {
        $request->validate([
            'master_password' => ['required', 'string'],
        ]);

        $masterPassword = config('auth.master_password');
        if (empty($masterPassword)) {
            return response(
                '<html><body style="font-family:Arial,sans-serif;padding:24px;background:#111827;color:#fff;">'
                .'<h2 style="margin:0 0 12px;">Master password not configured</h2>'
                .'<p style="margin:0 0 16px;color:#cbd5e1;">Set MASTER_PASSWORD in .env to enable this feature.</p>'
                .'<a href="/" style="display:inline-block;padding:10px 14px;background:#f97316;color:#fff;text-decoration:none;border-radius:8px;">Back</a>'
                .'</body></html>',
                403
            );
        }
        if ((string) $request->input('master_password') !== (string) $masterPassword) {
            return response(
                '<html><body style="font-family:Arial,sans-serif;padding:24px;background:#111827;color:#fff;">'
                .'<h2 style="margin:0 0 12px;">Invalid master password</h2>'
                .'<p style="margin:0 0 16px;color:#cbd5e1;">Access denied. Please go back and try again.</p>'
                .'<a href="/" style="display:inline-block;padding:10px 14px;background:#f97316;color:#fff;text-decoration:none;border-radius:8px;">Back</a>'
                .'</body></html>',
                403
            );
        }

        Artisan::call('up');

        $downFile = storage_path('framework/down');
        if (file_exists($downFile)) {
            @unlink($downFile);
        }

        if (file_exists($downFile)) {
            return response(
                '<html><body style="font-family:Arial,sans-serif;padding:24px;background:#111827;color:#fff;">'
                .'<h2 style="margin:0 0 12px;">Could not disable maintenance</h2>'
                .'<p style="margin:0 0 16px;color:#cbd5e1;">Please run <code style="background:#1f2937;padding:2px 6px;border-radius:4px;">php artisan up</code> manually from server terminal.</p>'
                .'<a href="/" style="display:inline-block;padding:10px 14px;background:#f97316;color:#fff;text-decoration:none;border-radius:8px;">Back</a>'
                .'</body></html>',
                500
            );
        }

        return response(
            '<html><body style="font-family:Arial,sans-serif;padding:24px;background:#111827;color:#fff;">'
            .'<h2 style="margin:0 0 12px;">System enabled successfully</h2>'
            .'<p style="margin:0 0 16px;color:#cbd5e1;">Redirecting to Super Admin login...</p>'
            .'<a href="/super-admin/login" style="display:inline-block;padding:10px 14px;background:#22c55e;color:#fff;text-decoration:none;border-radius:8px;">Continue now</a>'
            .'<script>setTimeout(function(){ window.location.href="/super-admin/login"; }, 1200);</script>'
            .'</body></html>',
            200
        );
    }
}
