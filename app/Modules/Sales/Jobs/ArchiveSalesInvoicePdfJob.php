<?php

declare(strict_types=1);

namespace App\Modules\Sales\Jobs;

use App\Ship\Jobs\GenerateArchivedDocumentJob;

/**
 * ArchiveSalesInvoicePdfJob handles asynchronous PDF generation and archiving.
 * Canonical alias for GenerateArchivedDocumentJob adhering to master architecture spec.
 */
class ArchiveSalesInvoicePdfJob extends GenerateArchivedDocumentJob {}
