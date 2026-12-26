<?php

declare(strict_types=1);

namespace InvoiceShelf\Modules\Tests;

use InvoiceShelf\Modules\Contracts\Host\AssetUrlResolver;
use InvoiceShelf\Modules\Contracts\Host\DocumentDelivery;
use InvoiceShelf\Modules\Contracts\Host\DocumentReader;
use InvoiceShelf\Modules\Contracts\Host\DocumentWriter;
use InvoiceShelf\Modules\Contracts\Host\FinancialDataReader;
use InvoiceShelf\Modules\Documents\Data\DocumentSnapshot;
use InvoiceShelf\Modules\Events\DocumentBalanceChanged;
use InvoiceShelf\Modules\Events\PaymentChanged;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class GenericHostContractsTest extends TestCase
{
    public function test_generic_host_contracts_have_no_framework_models_in_the_boundary(): void
    {
        self::assertSame('?'.DocumentSnapshot::class, (string) (new ReflectionMethod(DocumentReader::class, 'find'))->getReturnType());
        self::assertSame('string', (string) (new ReflectionMethod(AssetUrlResolver::class, 'api'))->getReturnType());
        self::assertSame('void', (string) (new ReflectionMethod(DocumentDelivery::class, 'send'))->getReturnType());
        self::assertSame(DocumentSnapshot::class, (string) (new ReflectionMethod(DocumentWriter::class, 'create'))->getReturnType());
        self::assertSame('array', (string) (new ReflectionMethod(FinancialDataReader::class, 'invoiceSummary'))->getReturnType());
        self::assertSame('array', (string) (new ReflectionMethod(FinancialDataReader::class, 'expenseSummary'))->getReturnType());
        self::assertSame('array', (string) (new ReflectionMethod(FinancialDataReader::class, 'payableSummary'))->getReturnType());
        self::assertSame('array', (string) (new ReflectionMethod(FinancialDataReader::class, 'outstandingBySupplier'))->getReturnType());
    }

    public function test_document_snapshot_is_scalar_and_round_trips(): void
    {
        $snapshot = new DocumentSnapshot(
            id: 7,
            companyId: 2,
            type: 'invoice',
            number: 'INV-0007',
            customerId: 4,
            status: 'SENT',
            paidStatus: 'UNPAID',
            total: 12500,
            dueAmount: 12500,
            currencyCode: 'EUR',
            documentDate: '2026-12-20',
            dueDate: '2027-01-19',
        );

        self::assertSame(12500, $snapshot->toArray()['due_amount']);
        self::assertSame('EUR', $snapshot->currencyCode);
    }

    public function test_lifecycle_events_carry_only_re_readable_state(): void
    {
        $balance = new DocumentBalanceChanged(7, 2, 0, 'PAID');
        $payment = new PaymentChanged(9, 2, 'updated');

        self::assertSame([7, 2, 0, 'PAID'], [$balance->documentId, $balance->companyId, $balance->dueAmount, $balance->paidStatus]);
        self::assertSame('updated', $payment->operation);
    }
}
