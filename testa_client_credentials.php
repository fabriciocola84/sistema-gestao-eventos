<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

function getGwnTokenClientCredentials() {
    $client_id = '103551';
    $client_secret = 'mqvFxLLEs5yOxXWT8zQEHNupqCcnwap4';

    if (empty($client_id) || empty($client_secret)) {
        return ['success' => false, 'error' => 'Client ID ou secret não configurado'];
    }

    $params = [
        'grant_type' => 'client_credentials',
        'client_id'  => $client_id
    ];

    $auth = base64_encode("$client_id:$client_secret");
    $headers = [
        "Content-Type: application/x-www-form-urlencoded",
        "Authorization: Basic $auth"
    ];

    file_put_contents('/var/www/teste/tmp/client_credentials_debug.txt', print_r([
        'headers' => $headers,
        'params' => $params,
        'auth' => $auth
    ], true));

    $ch = curl_init("https://api.gwn.cloud/oauth/token");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_VERBOSE, true);
    $verbose = fopen('/var/www/teste/tmp/curl_verbose_client_credentials.txt', 'w');
    curl_setopt($ch, CURLOPT_STDERR, $verbose);

    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    fclose($verbose);

    if ($result === false || $http_code >= 400) {
        return [
            'success' => false,
            'error' => 'Erro ao conectar via cURL',
            'curl_error' => $error,
            'http_code' => $http_code,
            'response_raw' => $result
        ];
    }

    $json = json_decode($result, true);

    if (!isset($json['access_token'])) {
        return [
            'success' => false,
            'error' => 'Token não recebido',
            'response' => $json
        ];
    }

    return ['success' => true, 'token' => $json['access_token']];
}

$response = getGwnTokenClientCredentials();

echo "<pre>";
print_r($response);
echo "</pre>";
?>