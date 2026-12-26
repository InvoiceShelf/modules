<?php

declare(strict_types=1);

namespace InvoiceShelf\Modules\Contracts\Host;

use InvoiceShelf\Modules\Documents\Data\DocumentSnapshot;

/** Company-scoped operational reads for invoices and estimates. */
interface DocumentReader
{
    public function find(int $companyId, string $type, int $documentId): ?DocumentSnapshot;

    /** @param list<int> $documentIds @return list<DocumentSnapshot> */
    public function findMany(int $companyId, string $type, array $documentIds): array;

    /** @param list<string> $types @return list<DocumentSnapshot> */
    public function search(
        int $companyId,
        array $types = [],
        ?string $query = null,
        ?string $status = null,
        ?int $customerId = null,
        int $limit = 50,
    ): array;
}
