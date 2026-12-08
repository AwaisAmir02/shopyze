<?php

namespace App\Services\Domains;

/**
 * Real TXT lookup through PHP's resolver (dns_get_record), as used on the
 * production server.
 */
class DnsTxtRecordResolver implements TxtRecordResolver
{
    public function lookup(string $name): array
    {
        // dns_get_record() emits a warning (and returns false) on NXDOMAIN /
        // resolver errors; for verification that simply means "no record".
        $records = @dns_get_record($name, DNS_TXT);

        if (! is_array($records)) {
            return [];
        }

        $values = [];
        foreach ($records as $record) {
            // Long TXT values arrive split into <=255-byte chunks in 'entries'.
            $value = isset($record['entries']) && is_array($record['entries'])
                ? implode('', $record['entries'])
                : ($record['txt'] ?? '');

            if ($value !== '') {
                $values[] = $value;
            }
        }

        return $values;
    }
}
