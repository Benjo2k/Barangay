<?php

if (!defined('BARANGAY_FULL_NAME')) {
    $barangayConfig = __DIR__ . '/barangay_config.php';
    if (file_exists($barangayConfig)) {
        require_once $barangayConfig;
    }
}

return [
    'driver' => 'smtp',
    'from' => [
        'address' => 'maestrangkikay63@gmail.com',
        'name' => defined('BARANGAY_FULL_NAME') ? BARANGAY_FULL_NAME : 'Barangay Information Management System',
    ],
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'username' => 'maestrangkikay63@gmail.com',
        'password' => 'jvqvtsnpcwjnhixk',
        'encryption' => 'tls',
        'auth' => true,
        'timeout' => 30,
    ],
    'log_failures' => true,
];
