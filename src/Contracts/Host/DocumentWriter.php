<?php

declare(strict_types=1);

namespace InvoiceShelf\Modules\Contracts\Host;

use InvoiceShelf\Modules\Documents\Data\DocumentSnapshot;

/** Creates a host document through its normal validation and numbering services. */
interface DocumentWriter
{
    /**
     * @param  array{company_id:int, attributes:array<string,mixed>, items:list<array<string,mixed>>, taxes?:list<array<string,mixed>>|null, custom_fields?:iterable|null}  $payload
     */
    public function create(string $type, array $payload): DocumentSnapshot;
}
