<?php
// integracoes/ipcom_api.php

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Apenas POST permitido']);
    exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!$data || !isset($data['acao'])) {
    http_response_code(400);
    echo json_encode(['erro' => 'Formato inválido']);
    exit;
}

switch ($data['acao']) {
    case 'login':
        $ip = $data['ip'] ?? '192.168.55.15';
        $usuario = $data['usuario'] ?? 'admin';
        $senha = $data['senha'] ?? 'jobbox2023';

        $cookieFile = '/tmp/ipcom_cookie.txt';

        $postData = http_build_query([
            'username' => $usuario,
            'password' => $senha
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "http://$ip/login/Auth");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (strpos($response, 'login.html') !== false || $httpCode != 200) {
            $resposta = ['ok' => false, 'erro' => 'Falha ao logar no AP', 'debug' => $response];
        } else {
            $resposta = ['ok' => true, 'mensagem' => 'Login realizado com sucesso!'];
        }
        break;

    case 'criar_ssid':
        $ip = $data['ip'] ?? '192.168.55.15';
        $usuario = $data['usuario'] ?? 'admin';
        $senha_base64 = base64_encode($data['senha'] ?? 'jobbox2023');
        $ssid = $data['ssid'] ?? 'RedeTeste';
        $senha_wifi = $data['senha_wifi'] ?? 'teste12345';
        $hora = date("Y;m;d;H;i;s");
        $cookieFile = '/tmp/ipcom_cookie.txt';

        // LOGIN
        $loginPayload = json_encode([
            "sysLogin" => [
                "username" => $usuario,
                "password" => $senha_base64,
                "logoff" => false,
                "timeZone" => 12,
                "time" => $hora
            ]
        ]);

        $ch = curl_init("http://$ip/goform/modules");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $loginPayload,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Requested-With: XMLHttpRequest'
            ],
            CURLOPT_COOKIEJAR => $cookieFile,
            CURLOPT_COOKIEFILE => $cookieFile
        ]);
        curl_exec($ch);
        curl_close($ch);

        // SSID 2.4G
        $payload = json_encode([
            "wifiBasicSetIndoor" => [
                "radio" => "2.4G",
                "ssidIndex" => "1",
                "ssid" => $ssid,
                "ssidEn" => true,
                "broadcastSsid" => true,
                "guestEn" => false,
                "maxClientNum" => "128",
                "ssidEncode" => "utf-8"
            ],
            "apSecuritySet" => [
                "radio" => "2.4G",
                "ssidIndex" => "1",
                "secType" => "wpa3saewpa2psk",
                "wpapskAuth" => "aes",
                "wpapskPwd" => $senha_wifi
            ]
        ]);

        $ch = curl_init("http://$ip/goform/modules");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Requested-With: XMLHttpRequest'
            ],
            CURLOPT_COOKIEFILE => $cookieFile
        ]);
        $resposta24 = curl_exec($ch);
        curl_close($ch);

        // SSID 5G
        $payload_5g = json_encode([
            "wifiBasicSetIndoor" => [
                "radio" => "5G",
                "ssidIndex" => "1",
                "ssid" => $ssid,
                "ssidEn" => true,
                "broadcastSsid" => true,
                "guestEn" => false,
                "maxClientNum" => "128",
                "ssidEncode" => "utf-8"
            ],
            "apSecuritySet" => [
                "radio" => "5G",
                "ssidIndex" => "1",
                "secType" => "wpa3saewpa2psk",
                "wpapskAuth" => "aes",
                "wpapskPwd" => $senha_wifi
            ]
        ]);

        $ch = curl_init("http://$ip/goform/modules");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload_5g,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Requested-With: XMLHttpRequest'
            ],
            CURLOPT_COOKIEFILE => $cookieFile
        ]);
        $resposta5 = curl_exec($ch);
        curl_close($ch);
// Atribuição de VLAN ao SSID (índice 1) nas bandas 2.4G e 5G
$vlan_id = intval($data['vlan_id'] ?? 10);  // Usa a VLAN informada ou 10 por padrão

$qvlanPayload = json_encode([
    "qvlanSet" => [
        "qvlanEn" => true,
        "pvid" => "1",
        "manageVlan" => "1",
        "lan0" => 1,
        "lan1" => 1,
        "wiredLanPort" => [
            [
                "vlanId" => "1",
                "portIndex" => "0",
                "portName" => "LAN0",
                "trunkFlag" => "1"
            ],
            [
                "vlanId" => "1",
                "portIndex" => "1",
                "portName" => "LAN1",
                "trunkFlag" => "0"
            ]
        ],
        "ssidQvlan24G" => [
            ["ssidIndex" => "0", "vlanId" => "1"],
            ["ssidIndex" => "1", "vlanId" => (string)$vlan_id]
        ],
        "ssidQvlan5G" => [
            ["ssidIndex" => "1", "vlanId" => (string)$vlan_id]
        ]
    ]
]);

$ch = curl_init("http://$ip/goform/modules");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $qvlanPayload,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-Requested-With: XMLHttpRequest'
    ],
    CURLOPT_COOKIEFILE => $cookieFile
]);
$respostaVlan = curl_exec($ch);
curl_close($ch);

        $resposta = [
            'ok' => true,
            'mensagem' => "SSID '$ssid' criado com sucesso nas bandas 2.4G e 5G.",
            'debug_2g' => $resposta24,
            'debug_5g' => $resposta5
        ];
        break;

    case 'limpar_wifi':
        $ip = $data['ip'] ?? '192.168.55.15';
        $usuario = $data['usuario'] ?? 'admin';
        $senha_base64 = base64_encode($data['senha'] ?? 'jobbox2023');
        $hora = date("Y;m;d;H;i;s");
        $cookieFile = '/tmp/ipcom_cookie.txt';

        // LOGIN
        $loginPayload = json_encode([
            "sysLogin" => [
                "username" => $usuario,
                "password" => $senha_base64,
                "logoff" => false,
                "timeZone" => 12,
                "time" => $hora
            ]
        ]);

        $ch = curl_init("http://$ip/goform/modules");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $loginPayload,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Requested-With: XMLHttpRequest'
            ],
            CURLOPT_COOKIEJAR => $cookieFile,
            CURLOPT_COOKIEFILE => $cookieFile
        ]);
        curl_exec($ch);
        curl_close($ch);

        // 2.4G
        $payload24 = json_encode([
            "wifiBasicSetIndoor" => [
                "radio" => "2.4G",
                "ssidIndex" => "1",
                "ssid" => "Desativado-2G",
                "ssidEn" => false,
                "broadcastSsid" => false,
                "guestEn" => false,
                "maxClientNum" => "0",
                "ssidEncode" => "utf-8"
            ],
            "apSecuritySet" => [
                "radio" => "2.4G",
                "ssidIndex" => "1",
                "secType" => "wpa3saewpa2psk",
                "wpapskAuth" => "aes",
                "wpapskPwd" => ""
            ]
        ]);

        $ch = curl_init("http://$ip/goform/modules");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload24,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Requested-With: XMLHttpRequest'
            ],
            CURLOPT_COOKIEFILE => $cookieFile
        ]);
        $resposta24 = curl_exec($ch);
        curl_close($ch);

        // 5G
        $payload5 = json_encode([
            "wifiBasicSetIndoor" => [
                "radio" => "5G",
                "ssidIndex" => "1",
                "ssid" => "Desativado-5G",
                "ssidEn" => false,
                "broadcastSsid" => false,
                "guestEn" => false,
                "maxClientNum" => "0",
                "ssidEncode" => "utf-8"
            ],
            "apSecuritySet" => [
                "radio" => "5G",
                "ssidIndex" => "1",
                "secType" => "wpa3saewpa2psk",
                "wpapskAuth" => "aes",
                "wpapskPwd" => ""
            ]
        ]);

        $ch = curl_init("http://$ip/goform/modules");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload5,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Requested-With: XMLHttpRequest'
            ],
            CURLOPT_COOKIEFILE => $cookieFile
        ]);
        $resposta5 = curl_exec($ch);
        curl_close($ch);

        $resposta = [
            'ok' => true,
            'mensagem' => "Wi-Fi desativado com sucesso nas bandas 2.4G e 5G.",
            'debug_2g' => $resposta24,
            'debug_5g' => $resposta5
        ];
        break;

    default:
        $resposta = ['erro' => 'Ação não reconhecida'];
}

echo json_encode($resposta);
