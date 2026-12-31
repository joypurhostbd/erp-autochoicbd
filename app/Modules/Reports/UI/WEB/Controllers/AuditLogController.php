<?php

declare(strict_types=1);

namespace App\Modules\Reports\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Actions\ExportAuditLogsAction;
use App\Modules\Reports\Actions\GetAuditLogsAction;
use App\Modules\Reports\Contracts\AuditLogRepositoryInterface;
use App\Modules\Reports\Dtos\AuditLogFilterDto;
use App\Modules\Reports\Requests\AuditLogFilterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function __construct(
        protected readonly GetAuditLogsAction $getAuditLogsAction,
        protected readonly ExportAuditLogsAction $exportAuditLogsAction,
        protected readonly AuditLogRepositoryInterface $repository
    ) {}

    /**
     * Display a listing of audit logs.
     */
    public function index(AuditLogFilterRequest $request): View|JsonResponse
    {
        $dto = AuditLogFilterDto::fromRequest($request->validated());
        $data = $this->getAuditLogsAction->execute($dto);

        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'table_html' => view('audit-logs.partials.table', [
                    'auditLogs' => $data['auditLogs'],
                    'actions' => $data['actions'],
                ])->render(),
                'pagination_html' => $data['auditLogs']->appends($request->query())->links()->render(),
                'stats' => $data['stats'],
            ]);
        }

        return view('audit-logs.index', [
            'auditLogs' => $data['auditLogs'],
            'actions' => $data['actions'],
            'statuses' => $data['statuses'],
            'modelTypes' => $data['modelTypes'],
            'users' => $data['users'],
            'stats' => $data['stats'],
        ]);
    }

    /**
     * Display the specified audit log.
     */
    public function show(int $id): View
    {
        $auditLog = $this->repository->findLogById($id);

        return view('audit-logs.show', compact('auditLog'));
    }

    /**
     * Export filtered audit logs to CSV.
     */
    public function export(AuditLogFilterRequest $request): StreamedResponse
    {
        $dto = AuditLogFilterDto::fromRequest($request->validated());

        return $this->exportAuditLogsAction->execute($dto);
    }
}
