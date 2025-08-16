<?php

return [
    'block_http_on_web' => env('REGINTEL_BLOCK_HTTP_ON_WEB', true),
    'http_timeout' => env('REGINTEL_HTTP_TIMEOUT', 5),
    'http_connect_timeout' => env('REGINTEL_HTTP_CONNECT_TIMEOUT', 3),
    'http_retries' => env('REGINTEL_HTTP_RETRIES', 2),
];
