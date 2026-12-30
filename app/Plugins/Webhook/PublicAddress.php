<?php

namespace App\Plugins\Webhook;

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Where a name on the internet leads. The owner of a store chooses the name,
 * but our server makes the request: it must never reach our own machines.
 */
class PublicAddress
{
    /** Ours, or nobody's: https://www.iana.org/assignments/iana-ipv4-special-registry */
    private const NOT_PUBLIC = [
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12', '192.0.0.0/24', '192.0.2.0/24',
        '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
    ];

    /** The address to connect to, or null when there is none or one of them isn't public. */
    public function of(string $host): ?string
    {
        $all = $this->lookUp($host);
        foreach ($all as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || IpUtils::checkIp($ip, self::NOT_PUBLIC)) {
                return null;
            }
        }

        return $all[0] ?? null;
    }

    /** @return list<string> */
    protected function lookUp(string $host): array
    {
        // The dot at the end: this name, and not one inside our own network.
        return gethostbynamel(rtrim($host, '.') . '.') ?: [];
    }
}
