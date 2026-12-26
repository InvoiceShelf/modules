# InvoiceShelf Modules SDK

The MIT-licensed SDK for official [InvoiceShelf](https://invoiceshelf.com) v3 modules. It extends [`nwidart/laravel-modules`](https://github.com/nWidart/laravel-modules) with the contracts used by InvoiceShelf's module host and signed marketplace packages.

SDK **3.7** supports Module API **1.6**. First-party module packages live in their own repositories and are licensed `AGPL-3.0-only`; this SDK remains MIT.

## What a module can add

- Sidebar entries and schema-driven, per-company settings.
- Local, compiled JavaScript and CSS registered with the host.
- Typed frontend contributions through [`frontend/index.d.ts`](frontend/index.d.ts): full-page routes, settings pages, menus, HTTP access, translations, notifications, and lifecycle events. The host supplies the Vue, router, Axios, and i18n instances—modules do not bundle another framework runtime.
- Actions, panels, form sections and save hooks on host records (invoices, estimates, customers, payments and more), plus entries in the global New menu.
- Company abilities contributed to the host's authorization catalogue, so a module can ship its own permissions instead of reusing host ones.
- Whole invoices to read and structured XML to embed in invoice PDFs (Module API 1.5.0), for modules that produce e-invoices; see [Documents and invoice PDFs](#documents-and-invoice-pdfs).
- QR codes drawn by the host (Module API 1.6.0), so a module needs no QR library of its own; see [QR codes](#qr-codes).
- Narrow host contracts under [`src/Contracts/Host`](src/Contracts/Host) for settings, authorization, and read-only company-data queries. `CompanyDataReader` covers the AI assistant's built-in queries plus `companyMembers()` and `existingInvoiceIds()` for modules that assign work to members or stamp their entries against invoices. Module code must not depend on InvoiceShelf Eloquent models.
- AI drivers through [`src/Ai`](src/Ai): extend `AiDriver`, return `AiChatResponse`, and throw `AiException` for safe, localizable provider failures.

The host controls discovery, installation, activation, migrations, and provider registration. It never runs Composer: a module either uses only what the host already ships, or brings the third-party packages it needs pre-built in `bundle/` (see [Dependencies](#dependencies)).

## Compatibility

Declare compatibility in `module.json`, then test it against the host versions you support.

| Concern | Current contract |
| --- | --- |
| SDK | `invoiceshelf/modules` `^3.7` |
| Module API | `^1.3.0`; `^1.4.0` for bundled dependencies and record slots; `^1.5.0` for documents and invoice PDF attachments; `^1.6.0` for QR codes |
| Host application | Your explicit InvoiceShelf 3.x range |
| PHP | The range your module actually supports |

Composer caret constraints do **not** include prereleases. For example, `^3.0.0` starts at the final `3.0.0`, so it excludes `3.0.0-alpha.*`. A module intended for the current v3 preview must explicitly opt in, for example:

```json
"invoiceshelf": ">=3.0.0-alpha.2 <4.0.0"
```

Use `^3.0.0` only when you mean final 3.x releases. The generated stub is a starting point; update its PHP and InvoiceShelf constraints before releasing.

## Module manifest and lifecycle

New official modules use schema version 2. Their identity is permanent after the first marketplace release: keep `slug` and loader `name` unchanged. The manifest also declares an exact SemVer version, license, compatibility, required PHP extensions, module dependencies, local assets, and uninstall behavior.

```json
{
  "schema_version": 2,
  "name": "SalesTaxUs",
  "alias": "salestaxus",
  "slug": "sales-tax-us",
  "version": "1.2.3",
  "license": "AGPL-3.0-only",
  "providers": [
    "Modules\\SalesTaxUs\\Providers\\SalesTaxUsServiceProvider"
  ],
  "compatibility": {
    "invoiceshelf": ">=3.0.0-alpha.2 <4.0.0",
    "module_api": "^1.3.0",
    "php": "^8.4.0",
    "extensions": ["ext-json"]
  },
  "migration_policy": "reversible",
  "dependency_policy": "host-provided-only",
  "uninstall": {
    "data_cleanup": "Modules\\SalesTaxUs\\Lifecycle\\DataCleanup"
  },
  "assets": ["dist/init.js", "dist/style.css"]
}
```

Schema-v2 migrations must be reversible. Each migration has one concrete Laravel `Migration` class with non-empty `up(): void` and `down(): void` methods. The package validator rejects destructive operations in `up()` and runs no dependency resolver at installation time, so commit the local compiled assets declared in `assets`.

When an administrator chooses **Remove module data**, the host calls the module's cleanup hook while its tables still exist, runs every migration's `down()`, and removes host-owned module settings. Point `uninstall.data_cleanup` at a concrete, idempotent module-owned class:

```php
<?php

namespace Modules\SalesTaxUs\Lifecycle;

use InvoiceShelf\Modules\Contracts\DataCleanup as DataCleanupContract;

final class DataCleanup implements DataCleanupContract
{
    public function cleanup(): void
    {
        // Delete module-owned files, external resources, or shared-table rows.
    }
}
```

An intentionally empty method is valid for a module with nothing beyond reversible migrations. Throwing from `cleanup()` stops the uninstall so it can be retried safely.

## Dependencies

`dependency_policy` says where a module's PHP code comes from. Nothing is resolved on the server: the host never runs Composer, and its own `vendor/` is read-only.

| Policy | composer.json may require | Use it when |
| --- | --- | --- |
| `host-provided-only` | `php`, `ext-*`, `invoiceshelf/modules` | The module needs nothing beyond Laravel, the SDK and what the host already ships. |
| `bundled` | the above plus third-party packages | The module needs a library the host does not ship, such as a payment provider's SDK. Requires schema 2 and `module_api` `^1.4.0`. |

### How a bundle is built

A bundled module declares its packages in `composer.json` as usual and runs:

```bash
vendor/bin/invoiceshelf-module bundle . --host-lock=../../composer.lock   # the host's lock; --update to re-resolve
```

The command resolves the module's packages in a throwaway Composer project where every **production** package of that host is a root `replace` at its locked version. Composer therefore reuses what the host ships and installs only what it lacks; a package that needs a version the host does not ship is a resolver error, never a silent second copy. The command then writes:

- `bundle/<vendor>/<package>/…`: the package files, with normalized permissions;
- `bundle/classmap.php`: every class, relative to `bundle/`, which the host reads as data and loads **after** its own autoloader, so a host copy always wins;
- `bundle/bundle.json`: each package's version, reference, license, PHP range and extensions, the host packages the module relies on (constraints kept per requirer), and any Composer `files` entries with the functions they declare;
- `bundle.lock` next to `composer.json`: the pinned resolution.

Commit `bundle.lock` and review its diff like code: signing a release vouches for everything inside it. `bundle/` itself is generated: gitignore it, and keep your own tools out of it (for Pint, `"exclude": ["bundle"]` in `pint.json`). Without `--update` the command installs exactly `bundle.lock` and fails when it no longer fits the host or `composer.json`, or when your own `composer.lock` holds different versions of a bundled package (tests run on `vendor/`, the archive ships `bundle/`). The same tree is written byte for byte on every machine.

The build refuses a bundle the host cannot load safely: a license an AGPL-3.0-only module cannot convey (Composer's license list counts as alternatives), a Composer plugin, a class or function under `App\`, `Composer\`, `Database\`, `Illuminate\`, `InvoiceShelf\`, `Laravel\`, `Modules\`, `Nwidart\` or `Tests\`, an extension that `compatibility.extensions` does not list (core extensions such as `ext-json` and `ext-pcre` excepted), a symbolic link, or more than 9,000 files. It warns when a bundled package is also a development dependency of the host, because a local host then loads its own copy.

### What the host checks

On marketplace install, local `install:module`, enabling a module, and every container start (`modules:reconcile`), the host refuses or disables a bundled module when an installed host package no longer satisfies a recorded constraint, a bundled package's PHP range excludes the running PHP, a bundled package or class is also provided by the host or another module, or a bundled function already exists. Composer `files` entries are loaded only for enabled modules.

### Local development

Build the bundle against the lock of the host you run (for a sibling checkout, `--host-lock=../InvoiceShelf/composer.lock`; for a module placed in the host's `Modules/`, `--host-lock=../../composer.lock`), then `php artisan install:module <Name> <version>`. Rebuild when you change a package or update the host. A local host has its development packages installed, and those win over a bundled copy; the release workflow builds against the production package set.

## Developing a module

Install the SDK in the module project, then use Laravel Modules as usual:

```bash
composer require invoiceshelf/modules:^3.4
php artisan module:make SalesTaxUs
```

Register server-side contributions from the module service provider:

```php
use InvoiceShelf\Modules\Registry;

Registry::registerMenu('sales-tax-us', [
    'title' => 'sales_tax_us::menu.title',
    'link' => '/admin/modules/sales-tax-us/settings',
    'icon' => 'CalculatorIcon',
]);
```

### Sidebar placement

`registerMenu` and `registerUserMenu` accept two placement keys besides `title`, `link` and `icon`:

- `group`: the sidebar group the entry joins. The default is `modules`, rendered last with the
  "Modules" label. A module may join a core group instead: `main` (Dashboard 10, Customers 20,
  Items 30), `documents` (Estimates 10, Invoices 20, Payments 30, Expenses 40) or `admin`
  (Members 20, Reports 30, Settings 40).
- `priority`: an integer; lower sorts first inside the group, default `100`. Entries with equal
  priority keep registration order, so official modules set explicit values (`10`, `20`, ...).
  Groups keep the order the host sends them in: the core groups first, then module groups in
  registration order, so a low priority never lifts a module group above the core ones.

```php
Registry::registerMenu('tasks-projects', [
    'title'    => 'tasksprojects::menu.title',
    'link'     => '/admin/modules/tasks-projects',
    'icon'     => 'ClipboardDocumentListIcon',
    'priority' => 10,
]);
```

### Abilities

`Registry::registerAbility()` adds a module's own permissions to the host's ability catalogue. Every
ability is stored namespaced as `{slug}:{ability}`, so a module can never collide with a host ability
or with another module:

```php
Registry::registerAbility('sales-tax-us', [
    'ability' => 'view-filing',
    'name' => 'View Tax Filings',
    'depends_on' => ['view-invoice', Registry::abilityId('sales-tax-us', 'view-rate')],
    'owner_only' => false,
]);
```

`ability` is plain kebab-case and `name` is the label shown in the role editor. `depends_on` lists
abilities implied by this one: host abilities in plain form (`view-invoice`), the module's own in
namespaced form via `Registry::abilityId()`. Module abilities are never model-scoped.

The host grants a module's abilities to owner roles when the module is enabled and removes them when
it is uninstalled; other roles get them through the role editor. Frontend pages must gate on the same
namespaced id through `meta.ability` (see below), and re-registering an identical entry is a no-op
while a conflicting redefinition throws.

### Full-page routes

`extensions.registerPage()` mounts a module page at `/admin/modules/{slug}/{path}`, where `{slug}` is
the `module.json` slug. Declare `meta.ability` with the namespaced ability id so the host route guard
can check it, and add `children` for sub-routes relative to the page. The `settings` path is reserved
by the host for the schema-rendered settings page.

Point the `Registry::registerMenu` link at `/admin/modules/{slug}` for a module with its own pages,
and at `/admin/modules/{slug}/settings` for a settings-only module.

`registerPage`, `Registry::registerAbility`, and the `CompanyDataReader::companyMembers()` and
`existingInvoiceIds()` queries are Module API **1.3.0** additions. Declare
`"module_api": "^1.3.0"` in `module.json` before using them.

### Extending host records

A module can add to the host's own screens without importing them. Every contribution takes a stable `id`, an optional `priority` (lower first) and `visible` predicate, and returns a teardown; the component receives a `context` prop.

| Entity | List row action | Detail action and panel | Form action, section and save hook |
| --- | --- | --- | --- |
| `invoice` | yes | yes | yes |
| `estimate` | yes | yes | yes |
| `recurring-invoice` | yes | yes | |
| `customer` | yes | yes | yes |
| `payment` | yes | yes | |
| `expense` | yes | | |
| `item` | yes | | |

```ts
extensions.registerEntityPanel('invoice', { id: 'einvoicing.status', component: EInvoiceStatusPanel })
extensions.registerEntityAction('invoice', 'detail', { id: 'einvoicing.download-xml', component: DownloadXmlButton })
extensions.registerEntityAction('customer', 'list', { id: 'crm.open-in-crm', component: OpenInCrm, visible: () => featureOn() })
extensions.registerEntityFormSection('customer', { id: 'einvoicing.peppol-id', component: PeppolIdField })

extensions.registerEntitySaveHook('customer', {
  id: 'einvoicing.save-peppol-id',
  async handle(customer, context) {
    await extensions.client.put(`/api/v1/e-invoicing/customers/${customer.id}`, pendingPeppolId())
    return false // keep the host's navigation
  },
})

extensions.registerCreateAction({ id: 'tasks.new', label: 'tasks.new_task', icon: 'ClipboardDocumentListIcon', to: '/admin/modules/tasks-projects/new', ability: 'tasks-projects:create-task' })
```

- **Contexts.** List and detail actions and panels get an `EntityContext`: `record()` returns a frozen `EntityRecord` (id, number, status, customer, totals in minor units, currency), never a host store object, `can()` checks abilities and `refresh()` reloads the host view after the module changed the record. Form actions and sections get an `EntityFormContext` with `isEdit()`, `record()` while editing and, on document forms, the live total, currency and dates.
- **Save hooks** run after the host saved the record, on create and update. Return `true` only to take over the next navigation. A hook that throws or rejects is logged and shown to the user as a warning; the record stays saved and the host navigates as usual, so a failing module never makes a user save twice.
- A slot that nobody contributes to renders nothing at all.

These slots are Module API **1.4.0** additions; declare `"module_api": "^1.4.0"` to use them.

### Documents and invoice PDFs

A module that turns invoices into other documents, such as an EN 16931 e-invoice, reads them through `InvoiceDocumentReader` and can hand the host an XML to embed in every invoice PDF.

- **Reading.** `InvoiceDocumentReader::invoiceDocument($companyId, $invoiceId)` returns an `InvoiceDocument` ([`src/Documents/Data`](src/Documents/Data)): seller and buyer with addresses and tax identifiers, lines with their unit codes, document and line taxes with their EN 16931 category codes, the related invoice of a credit note, and the totals. Money is in hundredths exactly as stored, credit notes negative, nothing recalculated. An invoice of another company reads as `null`. `seller($companyId)` reads the company alone, for checks made before any invoice exists.
- **Embedding.** Implement `InvoicePdfAttachmentProvider` and register it once: `Registry::registerInvoicePdfAttachmentProvider('e-invoicing', FacturXProvider::class)`. On every invoice PDF the host renders (download, public link, customer portal, mail attachment, archive), while the module is enabled and `PdfCapabilities::embedsFacturX()` is true, it calls `attachmentFor()` and embeds the returned `FacturXAttachment` as `factur-x.xml` in a PDF/A-3b file. `appliesTo()` must stay cheap: the host also calls it to decide whether an archived PDF is still current.
- **Failures never block billing.** A provider that throws is reported and the invoice gets its ordinary PDF, as does a PDF service that rejects the attachment.
- Only Gotenberg can build the container; with dompdf, `embedsFacturX()` is false and providers are not asked. Show that to your users instead of reading the host's configuration.

These are Module API **1.5.0** additions; declare `"module_api": "^1.5.0"` to use them.

### QR codes

Ask the container for `QrCodeGenerator` instead of bundling a QR library:

```php
use InvoiceShelf\Modules\Contracts\Host\QrCodeGenerator;

$src = app(QrCodeGenerator::class)->svgDataUri($payload, size: 160);
// <img src="{{ $src }}" alt="" style="width: 40mm; height: 40mm;">
```

- **`svg()`** returns an SVG document and **`svgDataUri()`** the same as a `data:` URI for an `<img>` in a PDF template or a Blade view. Both PDF drivers draw it without fetching anything, and no image extension is needed on the server.
- **Content** is UTF-8 text. Plain ASCII is encoded as it is; anything else is encoded as UTF-8 with an ECI marker, which is what EPC (SEPA credit transfer) and Swiss QR-bill payloads expect.
- **Options:** `$size` is the edge in pixels with the quiet zone included, `$margin` the quiet zone in modules (4 by default, as the QR standard asks), and `ErrorCorrection` ([`src/Qr`](src/Qr)) runs from `Low` to `High`, `Medium` by default, which the payment specifications above require.
- Content that is empty or too long for a QR code at the chosen level throws `InvalidArgumentException`.

These are Module API **1.6.0** additions; declare `"module_api": "^1.6.0"` to use them.

### Responsive classes

Your stylesheet is a Tailwind build of its own, loaded next to the host's, and the two share class names: both may define `.hidden` or `.w-full`. Between rules of equal weight the later sheet wins, so the host adds its stylesheet again after the module sheets, and a module can never break the app's layout. The cost lands on your markup: the host's plain utilities win over your breakpoint variants. `hidden sm:flex` stays hidden on desktop unless the host's own build happens to contain `sm:flex` too, and that changes from release to release.

Never pair a plain utility with a breakpoint variant for the same property. Split the property into ranges that don't overlap, so only one class matches at any width:

| Instead of | Write |
| --- | --- |
| `hidden sm:flex` | `max-sm:hidden sm:flex` |
| `w-full sm:w-[480px] lg:w-[640px]` | `max-sm:w-full sm:max-lg:w-[480px] lg:w-[640px]` |
| `grid-cols-1 sm:grid-cols-2 lg:grid-cols-4` | `max-sm:grid-cols-1 sm:max-lg:grid-cols-2 lg:grid-cols-4` |
| `flex-col sm:flex-row` | `max-sm:flex-col` (row is the default) |

The same applies to a class you put on a host component. Its root carries the host's own classes, so `<BaseInputGroup class="sm:w-48">` loses to the `w-full` it already has; give the width to a wrapper element of your own.

### Thin clients

The InvoiceShelf mobile clients run the same frontend as the web app, but as a static app package
pointed at whichever server the user signed in to. A module that follows the SDK already works
there; nothing about the SDK, the manifest or the install flow changes for it. Four rules are what
make that true:

- **Call the API only through `extensions.client`.** Never a bare `fetch`, never an axios instance
  of your own. Only the host client carries the server base URL and the bearer token, so in a client
  `fetch('/api/v1/...')` resolves against the app package, where there is no server and no
  credentials to send.
- **Never hardcode `/api` or `/storage` as a root-relative URL** in a template or in code.
  Root-relative is not server-relative in a client: the root is the app package. A path handed to
  `extensions.client` is fine, because the host client resolves it against the server. For anything
  else, such as a stored file, the host exposes no asset-URL helper today, so ask for one rather
  than assembling a URL in the module.
- **Ship self-contained CSS.** The host's release bundle is built in CI with no `Modules/` directory
  present, so the host's Tailwind scan never sees module markup and cannot emit a class for it.
  Everything your markup needs must come out of your own compiled stylesheet. The host's reset and
  its theme custom properties are shared and may be relied on; a host utility class may not.
- **Register scripts and styles as local paths, never as remote http(s) URLs.** An operator cannot
  add CORS headers to an origin they do not control, so the client manifest flags such a script as
  unsupported and clients skip it. The module then keeps working on the web and is silently absent
  on mobile.

A client loads modules from the server it is connected to, at boot. It reads a public manifest
listing each enabled module's script and style as absolute, versioned URLs, adds one
`<link rel="stylesheet">` per style, then imports the scripts one at a time, in manifest order,
before `window.InvoiceShelf.start()`. The order is fixed and the imports are sequential because
modules register through `window.InvoiceShelf.booting()` and must see the same order the web
shell gives them. Each import runs under its own timeout, and a module that fails or times out is
reported and skipped rather than allowed to block boot, so a module broken in a client costs its
own features and not the whole app.

The full contract, including the client manifest, the CORS rules and the version gates on the server
side, is `thin-clients.md` in the private InvoiceShelf specs repository.

### Validating a package

Validate both the manifest and the distributable package before every release:

```bash
vendor/bin/invoiceshelf-module validate-module module.json
vendor/bin/invoiceshelf-module validate-package .
```

`validate-package` checks the manifest, providers, migrations, declared assets, and the dependency policy: for a bundled module, also `bundle/` against `bundle.json` (reading `classmap.php` as data, never running it). The CLI also validates and canonicalizes generated `release-manifest.json` files.

## Releasing an official module

Every release is a deterministic signed ZIP, built in CI from an exact, unprefixed SemVer tag matching `module.json` (for example, `1.2.3`). The reusable workflow validates source and compiled assets, creates the package and signed release manifest, then registers it with the InvoiceShelf marketplace.

See [RELEASING.md](RELEASING.md) for the protected GitHub environment configuration and release workflow details. Never commit a signing key or marketplace token.

## License

This SDK is MIT-licensed; see [LICENSE.md](LICENSE.md). Official packages generated from its stubs default to `AGPL-3.0-only` and must include the source required to reproduce every shipped `dist/` asset.

## New SDK Features

The following generic host contracts and frontend declarations are proposed for
Module API **1.8.0**. They are present in this checkout for review and are not
part of the latest official SDK release, **3.7.0**. See the detailed
[Module API 1.8 proposal](docs/module-api-1.8-proposal.md) before adopting them.

- `AssetUrlResolver` resolves absolute script, style, and API URLs.
- `DocumentReader` provides company-scoped invoice and estimate reads, batch
  reads, and bounded search.
- `DocumentWriter` creates invoices and estimates through host services.
- `DocumentDelivery` sends documents through the configured host mail pipeline.
- `DocumentSnapshot` provides scalar document data, minor-unit amounts, dates,
  and related document IDs without exposing host models.
- `FinancialDataReader` provides currency-grouped invoice, customer balance,
  expense, payable, and supplier balance aggregates.
- `DocumentBalanceChanged` and `PaymentChanged` provide typed lifecycle events.
- `EntityListColumnContribution` and `EntityListFilterContribution` let modules
  declare generic list columns and filters through the frontend extension API.

These contracts keep authorization, company scoping, persistence, mail
delivery, query serialization, and host list rendering in the host application.
Estimate-to-invoice conversion and detailed purchase document reads are not
included in this proposal.
