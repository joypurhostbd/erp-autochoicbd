<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\AuditLogRepositoryInterface;
use App\Modules\Reports\Dtos\AuditLogFilterDto;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportAuditLogsAction
{
    public function __construct(
        protected readonly AuditLogRepositoryInterface $repository
    ) {}

    public function execute(AuditLogFilterDto $dto): StreamedResponse
    {
        $filename = 'audit_logs_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($dto) {
            $handle = fopen('php://output', 'w');

            // Add UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header row
            fputcsv($handle, [
                'ID',
                'Timestamp (UTC/Local)',
                'User ID',
                'User Name',
                'User Email',
                'Action',
                'Model Type',
                'Model ID',
                'Model Name/Identifier',
                'Description',
                'Status',
                'IP Address',
                'Route',
                'Method',
                'Error Message',
            ]);

            $logs = $this->repository->getExportableLogs($dto);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->id,
                    $log->created_at?->format('Y-m-d H:i:s'),
                    $log->user_id,
                    $log->user?->name ?? ($log->user_id === 'system' ? 'System' : 'N/A'),
                    $log->user?->email ?? '',
                    $log->action,
                    $log->model_type ? class_basename($log->model_type) : '',
                    $log->model_id ?? '',
                    $log->model_name ?? '',
                    $log->description ?? '',
                    $log->status,
                    $log->ip_address ?? '',
                    $log->route ?? '',
                    $log->method ?? '',
                    $log->error_message ?? '',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
