<?php

declare(strict_types=1);

namespace InvoiceShelf\Modules\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Emitted after a document's outstanding balance changes and the transaction commits. */
final class DocumentBalanceChanged
{
    use Dispatchable;

    public function __construct(
        public readonly int $documentId,
        public readonly int $companyId,
        public readonly int $dueAmount,
        public readonly string $paidStatus,
    ) {}
}
