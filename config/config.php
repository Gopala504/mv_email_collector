<?php
return [
    'app_name' => 'MillionVerifier Bad & Junk Collector',
    'base_url' => 'http://localhost/mv_email_collector',

    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'mv_email_collector',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    'millionverifier' => [
        'api_key' => 'PASTE_YOUR_MILLIONVERIFIER_API_KEY_HERE',
        'bulk_base_url' => 'https://bulkapi.millionverifier.com/bulkapi/v2',
        'junk_statuses' => ['catch_all', 'unknown'],
        'bad_statuses' => ['invalid', 'disposable'],
        'custom_download_statuses' => 'catch_all,unknown,invalid,disposable',
    ],

    'paths' => [
        'uploads' => __DIR__ . '/../uploads',
        'downloads' => __DIR__ . '/../downloads',
    ],
];
