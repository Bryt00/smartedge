<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Trusted Proxies
|--------------------------------------------------------------------------
|
| Only reverse proxies listed here may set X-Forwarded-* headers. The default
| trusts the local Nginx/Apache proxy. Set TRUSTED_PROXIES to your load
| balancer's IPs/CIDRs. Use "*" only when the app is never reachable directly
| from the internet, otherwise clients can spoof their source IP.
|
*/

$trustedProxies = trim((string) env('TRUSTED_PROXIES', '127.0.0.1,::1'));

return [
    'proxies' => $trustedProxies === '*'
        ? '*'
        : array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))),
];
