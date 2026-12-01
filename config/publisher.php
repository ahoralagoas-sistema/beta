<?php

return [
    'platform_host' => env('PUBLISHER_PLATFORM_HOST'),
    'public_portal' => env('PUBLISHER_PUBLIC_PORTAL', false),
    'allow_indexing' => env('PUBLISHER_ALLOW_INDEXING', false),
    'count_reads' => env('PUBLISHER_COUNT_READS', false),
    'media_hosts' => env('PUBLISHER_MEDIA_HOSTS', ''),
    'password_reset' => env('PUBLISHER_PASSWORD_RESET', false),
];
