<?php
$params = [
    'client_id'  => '103551',
    'grant_type' => 'password',
    'nonce'      => '28be1c75f6674c2c',
    'password'   => '524d8fbb926103872040cf0666c41342eecb68d21b496c0885fc98a8b096d539',
    'timestamp'  => '1748993693',
    'username'   => 'fabricio@jobboxit.com.br'
];

ksort($params);
$parts = [];
foreach ($params as $key => $value) {
    $parts[] = $key . '=' . rawurlencode($value);
}
$query_raw = implode('&', $parts);
echo "Signature base: " . $query_raw . "\n";
