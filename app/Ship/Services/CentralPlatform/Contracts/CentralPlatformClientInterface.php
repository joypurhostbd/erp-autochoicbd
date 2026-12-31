<?php

declare(strict_types=1);

namespace App\Ship\Services\CentralPlatform\Contracts;

/**
 * @method array removeImageBackground(string $imageBinaryRaw, string $format = 'png', ?string $tenantId = null)
 */
interface CentralPlatformClientInterface
{
    /**
     * Get image wallet balance, active packages, and transaction history.
     *
     * @return array{
     *     wallet: mixed,
     *     balance_credits: int,
     *     cost_per_image: float,
     *     currency_symbol: string,
     *     packages: mixed,
     *     transactions: mixed,
     *     recent_usage_count: int,
     *     activeGateways?: array<int, mixed>
     * }
     */
    public function getImageWalletDetails(?string $tenantId = null, int $perPage = 15): array;

    /**
     * Purchase an image credit package for the tenant by generating a pending invoice.
     *
     * @return array{success: bool, invoice_id?: int, payment_url?: string, is_redirect?: bool, message: string}
     */
    public function rechargeImageWallet(int $packageId, string $paymentMethod = 'bkash', ?string $tenantId = null): array;

    /**
     * Deduct image credit from tenant's wallet.
     */
    public function deductImageCredit(int $credits = 1, ?string $description = null, ?string $referenceId = null, ?string $tenantId = null): bool;

    /**
     * Get SMS wallet balance, active packages, gateways, and transaction history.
     *
     * @return array<string, mixed>
     */
    public function getSmsWalletDetails(?string $tenantId = null, int $perPage = 15): array;

    /**
     * Recharge SMS wallet with fixed package or custom amount.
     *
     * @return array{success: bool, invoice_id?: int, payment_url?: string, message: string}
     */
    public function rechargeSmsWallet(?int $packageId = null, ?float $customAmount = null, ?string $paymentMethod = null, ?string $tenantId = null): array;

    /**
     * Dispatch SMS message(s) through Central Platform gateway with wallet deduction.
     *
     * @param  array<int, string>  $numbers
     * @return array{success: bool, sent: int, failed: int, message?: string}
     */
    public function sendSms(array $numbers, string $message, ?string $tenantId = null): array;

    /**
     * Get tenant subscription status, active plan, quotas, available upgrades, and invoices.
     *
     * @return array<string, mixed>
     */
    public function getSubscriptionDetails(?string $tenantId = null): array;

    /**
     * Change tenant subscription plan (immediate if free, or generates pending invoice).
     *
     * @return array{success: bool, message: string, invoice_id?: int, payment_url?: string, is_redirect?: bool}
     */
    public function changePlan(string $planSlug, string $billingPeriod = 'monthly', ?string $tenantId = null): array;

    /**
     * Get invoice payment URL.
     */
    public function getInvoicePaymentUrl(int $invoiceId, ?string $tenantId = null): string;

    /**
     * Get single invoice details for printing/viewing.
     *
     * @return array<string, mixed>|null
     */
    public function getInvoice(int $invoiceId, ?string $tenantId = null): ?array;

    /**
     * Purchase elastic resource addon (users, warehouses, orders) for tenant.
     *
     * @return array{success: bool, message: string}
     */
    public function purchaseResourceAddon(string $addonType, int $quantity, ?string $tenantId = null): array;

    /**
     * Submit a support ticket or helpdesk inquiry to Central.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, message: string, ticket_id?: int}
     */
    public function submitSupportRequest(array $payload, ?string $tenantId = null): array;

    /**
     * Send heartbeat telemetry metrics to Central and receive updated quotas/status.
     *
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    public function syncHeartbeat(array $metrics, ?string $tenantId = null): array;

    /**
     * Verify Super Admin impersonation access token against Central.
     *
     * @return array{valid: bool, super_admin?: array<string, mixed>, message?: string}
     */
    public function verifySuperAdminAccess(int $superAdminId, string $tenantId): array;

    /**
     * Verify Partner Support session against Central.
     *
     * @return array{valid: bool, session?: array<string, mixed>, message?: string}
     */
    public function verifyPartnerSupportAccess(string $sessionId, int $partnerId, string $tenantId): array;
}
