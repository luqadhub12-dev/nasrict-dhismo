<?php

return [
    // In local testing set this to http://127.0.0.1:8000.
    // In production set this to the public HTTPS Render URL.
    'password_reset_url' => env('NASRICT_PASSWORD_RESET_URL', env('APP_URL', 'http://localhost')),
];
