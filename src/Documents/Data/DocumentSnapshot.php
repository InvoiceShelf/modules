<?php

declare(strict_types=1);

namespace InvoiceShelf\Modules\Documents\Data;

/**
 * A small, company-scoped document snapshot for operational module workflows.
 * Amounts are integer minor units and dates are ISO-8601 calendar dates.
 */
final readonly class DocumentSnapshot
{
    public function __construct(
        public int $id,
        public int $companyId,
        public string $type,
        public ?string $number,
        public ?int $customerId,
        public ?string $status,
        public ?string $paidStatus,
        public int $total,
        public int $dueAmount,
        public ?string $currencyCode,
        public ?string $documentDate,
        public ?string $dueDate,
        public ?int $relatedDocumentId = null,
    ) {}

    /** @return array<string, int|string|null> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->companyId,
            'type' => $this->type,
            'number' => $this->number,
            'customer_id' => $this->customerId,
            'status' => $this->status,
            'paid_status' => $this->paidStatus,
            'total' => $this->total,
            'due_amount' => $this->dueAmount,
            'currency_code' => $this->currencyCode,
            'document_date' => $this->documentDate,
            'due_date' => $this->dueDate,
            'related_document_id' => $this->relatedDocumentId,
        ];
    }
}
