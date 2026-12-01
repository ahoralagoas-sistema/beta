<?php

namespace App\Modules\Tenancy;

final class Hostname
{
    public static function normalize(string $host): ?string
    {
        $host = strtolower(trim($host));
        if (str_ends_with($host, '.')) {
            $host = substr($host, 0, -1);
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false ||
            filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            return null;
        }

        return $host;
    }
}
