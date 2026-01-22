<?php
require_once __DIR__ . '/../conexao.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$mac = $data['mac'] ?? '';
$identificador = $data['gbox_id'] ?? 'GBOX_ONE';
$ip = $_SERVER['REMOTE_ADDR'];
$agora = date('Y-m-d H:i:s');

if (!$mac) {
    echo json_encode(['erro' => 'MAC não informado']);
    exit;
}

// Verifica se já existe
$stmt = $mysqli->prepare("SELECT id FROM gbox_provisionamento WHERE mac = ?");
$stmt->bind_param("s", $mac);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // Atualiza IP, hora e garante que continue 'pendente'
    $stmt = $mysqli->prepare("UPDATE gbox_provisionamento SET ip_rede=?, ultima_comunicacao=?, status='pendente' WHERE mac=?");
    $stmt->bind_param("sss", $ip, $agora, $mac);
    $stmt->execute();
} else {
    // Insere novo registro com status definido
    $stmt = $mysqli->prepare("INSERT INTO gbox_provisionamento (identificador, mac, ip_rede, ultima_comunicacao, status) VALUES (?, ?, ?, ?, 'pendente')");
    $stmt->bind_param("ssss", $identificador, $mac, $ip, $agora);
    $stmt->execute();
}

echo json_encode(['ok' => true]);
