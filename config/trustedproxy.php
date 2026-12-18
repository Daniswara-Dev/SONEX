<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Set TRUSTED_PROXIES in .env when running behind a reverse proxy or tunnel
    | (e.g. Cloudflare Tunnel on localhost: TRUSTED_PROXIES=127.0.0.1,::1).
    | Read via config() rather than bootstrap/app.php so .env and config:cache
    | are both respected cleanly.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
