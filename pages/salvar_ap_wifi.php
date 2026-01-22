<?php
require_once __DIR__ . '/../conexao.php';
session_name('job_sessao');
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

if (!function_exists('curl_init')) {
    echo json_encode(['ok' => false, 'mensagem' => 'Erro: PHP cURL não está instalado.']);
    exit;
}

$cliente_id = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;
if (!$cliente_id) {
    echo json_encode(['ok' => false, 'mensagem' => 'Cliente não identificado.']);
    exit;
}

$nome    = trim($_POST['nome'] ?? '');
$ip      = trim($_POST['ip'] ?? '');
$marca   = trim($_POST['marca'] ?? '');
$modelo  = trim($_POST['modelo'] ?? '');
$usuario = trim($_POST['usuario'] ?? '');
$senha   = trim($_POST['senha'] ?? '');
$porta   = (int)($_POST['porta'] ?? 80);
$sala_id = $_POST['sala_id'] ?? null;

// Validação de campos obrigatórios, incluindo nome
if (!$nome || !$ip || !$usuario || !$senha) {
    echo json_encode(['ok' => false, 'mensagem' => 'Campos obrigatórios ausentes (nome, IP, usuário ou senha).']);
    exit;
}

// Verifica se já existe um AP com este IP para o mesmo cliente
$stmtVerifica = $conn->prepare("SELECT COUNT(*) FROM aps_wifi WHERE ip = ? AND cliente_id = ?");
$stmtVerifica->bind_param("si", $ip, $cliente_id);
$stmtVerifica->execute();
$stmtVerifica->bind_result($existe);
$stmtVerifica->fetch();
$stmtVerifica->close();

if ($existe > 0) {
    echo json_encode(['ok' => false, 'mensagem' => '❌ Este IP já está cadastrado para este cliente.']);
    exit;
}

// Testa se IP e porta respondem
$timeout = 3;
$socket = @fsockopen($ip, $porta, $errNo, $errStr, $timeout);
if (!$socket) {
    echo json_encode([
        'ok' => false,
        'mensagem' => "❌ IP ou porta inacessível: $ip:$porta",
        'erro' => $errStr
    ]);
    exit;
}
fclose($socket);

// LOGIN REAL NO AP (padrão IPCOM)
$hora = date("Y;m;d;H;i;s");
$senha_base64 = base64_encode($senha);
$cookieFile = __DIR__ . '/../tmp/cookie_ap_wifi.txt';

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

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || !$response || strpos($response, 'sysLogin') === false) {
    file_put_contents(__DIR__ . '/../tmp/debug_ap_wifi.json', $response);
    echo json_encode([
        'ok' => false,
        'mensagem' => '❌ Falha ao autenticar no AP. Verifique IP, usuário ou senha.',
        'debug' => $response
    ]);
    exit;
}

// Cadastro no banco
$stmt = $conn->prepare("INSERT INTO aps_wifi (cliente_id, sala_id, nome, ip, marca, modelo, usuario, senha, porta, ativo, vlan_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)");
$stmt->bind_param("iissssssi", $cliente_id, $sala_id, $nome, $ip, $marca, $modelo, $usuario, $senha, $porta);

if ($stmt->execute()) {
    echo json_encode([
        'ok' => true,
        'mensagem' => '✅ AP cadastrado com sucesso!',
        'id' => $conn->insert_id // <- Aqui retorna o ID do novo AP
    ]);
} else {
    echo json_encode(['ok' => false, 'mensagem' => 'Erro ao salvar no banco.', 'erro_sql' => $stmt->error]);
}
?>