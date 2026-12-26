# Module API 1.8 proposal

This document lists the generic host contracts and frontend contributions
proposed for Module API **1.8.0**. The proposal is not part of the published
SDK 3.7.0 release.

## Backend contracts

Contracts are in `InvoiceShelf\\Modules\\Contracts\\Host`.

### Asset URLs

`AssetUrlResolver` resolves absolute URLs for registered module scripts,
styles, and API paths:

```php
interface AssetUrlResolver
{
    public function script(string $registeredName): string;
    public function style(string $registeredName): string;
    public function api(string $path): string;
}
```

### Invoice and estimate documents

`DocumentReader` provides company-scoped lookup, batch lookup, and search for
invoices and estimates:

```php
interface DocumentReader
{
    public function find(int $companyId, string $type, int $documentId): ?DocumentSnapshot;
    public function findMany(int $companyId, string $type, array $documentIds): array;
    public function search(
        int $companyId,
        array $types = [],
        ?string $query = null,
        ?string $status = null,
        ?int $customerId = null,
        int $limit = 50,
    ): array;
}
```

`DocumentSnapshot` is a readonly scalar data object with document and company
IDs, type, number, status, paid status, customer ID, total, due amount, currency
code, document and due dates, and related document ID. Amounts are integer
minor units; dates use `YYYY-MM-DD` strings. Credit notes use the snapshot type
`credit_note`.

`DocumentWriter` creates an invoice or estimate through the host service layer.
Its payload contains `company_id`, document `attributes`, `items`, and optional
`taxes` and `custom_fields`:

```php
interface DocumentWriter
{
    public function create(string $type, array $payload): DocumentSnapshot;
}
```

`DocumentDelivery` sends an existing invoice or estimate through the host mail
pipeline:

```php
interface DocumentDelivery
{
    public function send(int $companyId, string $type, int $documentId, array $message): void;
}
```

### Financial aggregates

`FinancialDataReader` returns company-scoped integer minor-unit totals grouped
by currency. Its methods are:

| Method | Returned fields |
| --- | --- |
| `invoiceSummary()` | `currency_code`, `invoice_count`, `invoiced_total`, `paid_total`, `outstanding_total` |
| `outstandingByCustomer()` | `currency_code`, `customer_id`, `outstanding_total`, `invoice_count` |
| `expenseSummary()` | `currency_code`, `base_currency_code`, `expense_count`, `expense_total`, `base_expense_total` |
| `payableSummary()` | `currency_code`, `base_currency_code`, `bill_count`, `billed_total`, `cleared_total`, `outstanding_total`, `base_outstanding_total` |
| `outstandingBySupplier()` | `currency_code`, `supplier_id`, `outstanding_total`, `bill_count` |

Date range methods accept ISO date strings. Balance methods accept a bounded
result limit. Values in different currencies must be kept separate.

`invoiceSummary()` excludes draft invoices from all totals and invoice counts.
`outstandingByCustomer()` includes only unpaid or partially paid non-draft
invoices with a positive due amount. Draft and zero-balance invoices contribute
neither to its outstanding totals nor to its invoice counts.

## Lifecycle events

The SDK adds these events under `InvoiceShelf\\Modules\\Events`:

- `DocumentBalanceChanged`: `documentId`, `companyId`, `dueAmount`, and
  `paidStatus`; dispatched after a document balance transaction commits.
- `PaymentChanged`: `paymentId`, `companyId`, and `operation` (`created`,
  `updated`, or `deleted`).

## Frontend list contributions

`EntityListColumnContribution` declares a list column with an entity, stable
key, label, optional component or value callback, and optional sortability.
`EntityListFilterContribution` declares a filter component with an entity,
stable key, and label.

An `EntityListViewContribution` may declare `filter: { key, value }` without a
component when selecting the view should keep the host list and apply a
host-supported query filter. The host serializes that value with its normal
list request. Views without `filter` continue to render their module component.

```ts
extensions.registerEntityListColumn({
  id: 'example.invoice.reference',
  entity: 'invoice',
  key: 'reference',
  label: 'example.reference',
  value: (record) => record.related_invoice_id,
})

extensions.registerEntityListFilter({
  id: 'example.invoice.status',
  entity: 'invoice',
  key: 'example_status',
  label: 'example.status',
  component: StatusFilter,
})
```

Registration is provided by the SDK frontend API. Host list rendering and
server-side filter handling must be implemented by the host for a contribution
to appear or affect results.

## Host application files

Paths below are relative to the InvoiceShelf host repository.

### New files

- `app/Platform/Modules/Infrastructure/EloquentDocumentReader.php`
- `app/Platform/Modules/Infrastructure/HostDocumentWriter.php`
- `app/Platform/Modules/Infrastructure/HostDocumentDelivery.php`
- `app/Platform/Modules/Infrastructure/ModuleAssetUrlResolver.php`
- `app/Platform/Modules/Infrastructure/EloquentFinancialDataReader.php`
- `tests/Feature/EloquentFinancialDataReaderTest.php`
- `docs/sdk-generic-contracts.md`

### Existing files changed

- `app/Platform/Modules/ModuleServiceProvider.php` binds the five backend
  contracts to their host adapters.
- `app/Domains/Sales/Application/InvoiceBalanceService.php` dispatches
  `DocumentBalanceChanged`.
- `app/Domains/Receivables/Application/PaymentService.php` dispatches
  `PaymentChanged` for payment creation, update, and deletion.
- `resources/scripts/extensions/runtime.ts` registers list views, row metadata,
  columns, and filters.
- `resources/scripts/extensions/types.ts` defines frontend types not yet
  present in the installed SDK package.
- `resources/scripts/features/company/invoices/views/InvoiceIndexView.vue`
  renders contributed invoice views and row metadata, and applies supported
  contribution filters to the standard invoice list.
- `tests/Feature/Modules/EloquentHostSettingsStoreTest.php` checks the backend
  contract bindings.

The host dependency is still pinned to SDK **3.7.0**. The proposed contracts are
therefore not yet available from the host's installed `vendor/invoiceshelf/modules`
package.
