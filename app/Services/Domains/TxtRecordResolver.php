<?php

namespace App\Services\Domains;

/**
 * Looks up DNS TXT records. An interface so verification can be exercised
 * without real DNS (bind a fake implementation in the container).
 */
interface TxtRecordResolver
{
    /**
     * All TXT strings published at $name (each record's chunks joined), or
     * an empty array when there are none or the lookup fails.
     *
     * @return list<string>
     */
    public function lookup(string $name): array;
}
