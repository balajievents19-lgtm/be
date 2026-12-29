<?php

$inquiryDefault = env('APP_ENV') === 'production' ? 'true' : 'false';

return [
    /*
    | Provider-ready abuse protection. Customer auth CAPTCHA stays off until
    | CAPTCHA_ENABLED=true and a secret is configured.
    | Public inquiry forms turn the first-party check on in production.
    */
    'enabled' => (bool) env('CAPTCHA_ENABLED', false),
    'inquiry_enabled' => filter_var(env('CAPTCHA_INQUIRY_ENABLED', $inquiryDefault), FILTER_VALIDATE_BOOLEAN),
    'provider' => env('CAPTCHA_PROVIDER', 'turnstile'),
    'secret' => env('CAPTCHA_SECRET'),
    'site_key' => env('CAPTCHA_SITE_KEY'),
];
