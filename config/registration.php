<?php

return [
    'require_turnstile' => env('SIGNUP_REQUIRE_TURNSTILE', env('APP_ENV') === 'production'),
    'requests_per_hour' => 8,
    'accounts_per_hour' => 5,
    'accounts_per_day' => 15,
    'extra_blocked_domains' => env('SIGNUP_BLOCKED_EMAIL_DOMAINS', ''),
];
