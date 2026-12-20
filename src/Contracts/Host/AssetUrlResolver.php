<?php

declare(strict_types=1);

namespace InvoiceShelf\Modules\Contracts\Host;

/** Resolves server URLs for module assets and API paths in web and thin clients. */
interface AssetUrlResolver
{
    public function script(string $registeredName): string;

    public function style(string $registeredName): string;

    public function api(string $path): string;
}
