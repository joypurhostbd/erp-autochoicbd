<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendTestEmailAction extends Action
{
    /**
     * Send a diagnostic test email to verify SMTP configuration.
     *
     * @return array{success: bool, message: string}
     */
    public function run(string $recipientEmail): array
    {
        $recipientEmail = trim($recipientEmail);

        if (! filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Invalid recipient email address format.',
            ];
        }

        $appName = config('app.name', 'MAccPro ERP');
        $fromAddress = config('mail.from.address', 'noreply@example.com');
        $fromName = config('mail.from.name', $appName);
        $mailer = config('mail.default', 'smtp');
        $host = config('mail.mailers.smtp.host', 'localhost');
        $port = config('mail.mailers.smtp.port', 587);

        // Normalize scheme and purge cached mailer instances to ensure clean SMTP transport
        $normalizedScheme = self::normalizeScheme(config('mail.mailers.smtp.scheme'));
        config(['mail.mailers.smtp.scheme' => $normalizedScheme]);
        Mail::purge('smtp');
        if ($mailer !== 'smtp') {
            Mail::purge($mailer);
        }

        try {
            Mail::raw(
                "Hello,\n\nThis is a test email sent from {$appName} Super Admin panel to verify your outgoing SMTP configuration.\n\n".
                "Diagnostic Details:\n".
                "- Mailer: {$mailer}\n".
                "- Host: {$host}\n".
                "- Port: {$port}\n".
                '- Scheme: '.($normalizedScheme ?: 'default')."\n".
                "- From: {$fromName} <{$fromAddress}>\n".
                '- Timestamp: '.now()->toIso8601String()."\n\n".
                'If you received this message, your mail configuration is operational.',
                function ($message) use ($recipientEmail, $fromAddress, $fromName, $appName) {
                    $message->to($recipientEmail)
                        ->from($fromAddress, $fromName)
                        ->subject("[{$appName}] SMTP Configuration Diagnostic Test");
                }
            );

            return [
                'success' => true,
                'message' => "Test email successfully sent to {$recipientEmail}. Please check your inbox / spam folder.",
            ];
        } catch (\Throwable $e) {
            Log::error("SMTP Diagnostic Test failed for [{$recipientEmail}]: ".$e->getMessage(), [
                'exception' => $e,
            ]);

            return [
                'success' => false,
                'message' => 'SMTP Error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Normalize raw mail scheme values ('tls', 'ssl', 'smtp', 'smtps', etc.) to Symfony Mailer supported schemes.
     */
    public static function normalizeScheme(?string $rawScheme): ?string
    {
        if ($rawScheme === null) {
            return null;
        }

        $scheme = strtolower(trim($rawScheme));
        if ($scheme === '' || $scheme === 'null' || $scheme === 'none') {
            return null;
        }

        return match ($scheme) {
            'ssl', 'smtps' => 'smtps',
            'tls', 'smtp' => 'smtp',
            default => in_array($scheme, ['smtp', 'smtps'], true) ? $scheme : null,
        };
    }
}
