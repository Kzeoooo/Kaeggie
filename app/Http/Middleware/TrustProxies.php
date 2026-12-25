<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;

class TrustProxies extends Middleware
{
    /**
     * Read trusted proxies from config at request time so it works after config:cache.
     *
     * @return array<int, string>|string
     */
    protected function proxies(): array|string
    {
        $configured = config('app.trusted_proxies');

        if ($configured === null) {
            return [];
        }

        if (is_array($configured)) {
            return array_values(array_filter(array_map('trim', $configured)));
        }

        $trimmed = trim((string) $configured);
        if ($trimmed === '') {
            return [];
        }

        if ($trimmed === '*' || $trimmed === '**') {
            return '*';
        }

        return array_values(array_filter(array_map('trim', explode(',', $trimmed))));
    }
}
