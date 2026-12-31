<?php

declare(strict_types=1);

namespace App\Ship\Storage\Http\Controllers;

use App\Ship\Http\Controllers\BaseController;
use App\Ship\Storage\Exceptions\DocumentTamperedException;
use App\Ship\Storage\Models\ArchivedDocument;
use App\Ship\Storage\Services\DocumentAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class SecureDocumentAccessController extends BaseController
{
    public function __invoke(
        Request $request,
        int|string $document,
        DocumentAccessService $accessService
    ): Response {
        /** @var ArchivedDocument $archivedDoc */
        $archivedDoc = ArchivedDocument::findOrFail($document);

        // 1. Check if request comes with a valid cryptographic signed URL signature
        $hasValidSignature = $request->hasValidSignature();

        // 2. If signature is absent or invalid, require user authentication & RBAC check
        if (! $hasValidSignature) {
            $user = Auth::user();
            if (! $user || ! $accessService->canAccess($archivedDoc, $user)) {
                abort(403, 'Unauthorized access to archived financial document.');
            }
        }

        // 3. Stream document with cryptographic integrity verification
        try {
            $asDownload = $request->boolean('download', false);

            return $accessService->streamDocument($archivedDoc, $asDownload);
        } catch (DocumentTamperedException $e) {
            Log::critical("SECURITY ALERT: Cryptographic verification failed for document #{$archivedDoc->document_number}: ".$e->getMessage());
            abort(500, 'Security verification failed: document signature is corrupt or has been tampered with.');
        }
    }
}
