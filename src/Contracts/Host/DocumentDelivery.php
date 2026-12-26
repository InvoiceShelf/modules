<?php

declare(strict_types=1);

namespace InvoiceShelf\Modules\Contracts\Host;

/** Sends an existing host document through the configured mail pipeline. */
interface DocumentDelivery
{
    /** @param array<string,mixed> $message */
    public function send(int $companyId, string $type, int $documentId, array $message): void;
}
