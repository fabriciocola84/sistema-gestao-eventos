<?php
require '/var/www/html/vendor/autoload.php';

use RouterOS\Client;

try {
    $client = new Client([
        'host' => '192.1.15.254',
        'user' => 'admin',
        'pass' => 'Job@2023',
        'port' => 8772,
        'timeout' => 5,
    ]);

    echo "✅ Conexão bem-sucedida com a API Mikrotik!";
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage();
}
