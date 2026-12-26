<?php

return [
    // Empty means no real login is permitted. No presumed corporate domain.
    'allowed_email_domains' => array_values(array_filter(array_map(
        static fn (string $domain): string => strtolower(trim($domain)),
        explode(',', (string) env('SIPANDA_AUTH_EMAIL_DOMAINS', ''))
    ))),

    'idle_seconds' => 1800,
    'max_failures' => 3,
    'lockout_seconds' => 900,

    // Additional technical guard; not the account lockout rule.
    'ip_max_requests' => 60,
    'ip_window_seconds' => 60,
];
