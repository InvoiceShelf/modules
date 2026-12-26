<?php

declare(strict_types=1);

namespace InvoiceShelf\Modules\Contracts\Host;

/** Generic, company-scoped financial aggregates in minor units. */
interface FinancialDataReader
{
    /**
     * Non-draft invoices within the date range, grouped by document currency.
     * Draft invoices are excluded from all totals and invoice counts.
     *
     * @return list<array{currency_code: string|null, invoice_count: int, invoiced_total: int, paid_total: int, outstanding_total: int}>
     */
    public function invoiceSummary(int $companyId, string $startDate, string $endDate): array;

    /**
     * Unpaid and partially paid non-draft invoices with a positive due amount,
     * grouped by customer and document currency. Draft and zero-balance
     * invoices are excluded from both outstanding totals and invoice counts.
     *
     * @return list<array{currency_code: string|null, customer_id: int|null, outstanding_total: int, invoice_count: int}>
     */
    public function outstandingByCustomer(int $companyId, int $limit = 50): array;

    /**
     * Expenses recorded within the date range, grouped by document currency.
     * Base totals use the company's reporting currency, named in each row.
     *
     * @return list<array{currency_code: string|null, base_currency_code: string|null, expense_count: int, expense_total: int, base_expense_total: int}>
     */
    public function expenseSummary(int $companyId, string $startDate, string $endDate): array;

    /**
     * Open bills within the date range, grouped by document currency. Cleared
     * value includes bill settlements by supplier payments and supplier credits.
     *
     * @return list<array{currency_code: string|null, base_currency_code: string|null, bill_count: int, billed_total: int, cleared_total: int, outstanding_total: int, base_outstanding_total: int}>
     */
    public function payableSummary(int $companyId, string $startDate, string $endDate): array;

    /** @return list<array{currency_code: string|null, supplier_id: int|null, outstanding_total: int, bill_count: int}> */
    public function outstandingBySupplier(int $companyId, int $limit = 50): array;
}
