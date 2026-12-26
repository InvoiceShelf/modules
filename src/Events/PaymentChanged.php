<?php

declare(strict_types=1);

namespace InvoiceShelf\Modules\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Emitted after a payment is created, changed, or removed. */
final class PaymentChanged
{
    use Dispatchable;

    public function __construct(
        public readonly int $paymentId,
        public readonly int $companyId,
        public readonly string $operation,
    ) {}
}
