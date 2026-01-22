<?php
require_once __DIR__ . '/../conexao.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$mac = $input['mac'] ?? '';

if (!$mac) {
    http_response_code(400);
    echo json_encode(['erro' => 'MAC não informado']);
    exit;
}

// Atualiza o registro para voltar ao estado "pendente" com ID padrão
$stmt = $mysqli->prepare("UPDATE gbox_provisionamento SET identificador = 'GBOX_ONE', status = 'pendente' WHERE mac = ?");
$stmt->bind_param("s", $mac);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(['ok' => true, 'msg' => 'G-box resetado com sucesso']);
} else {
    echo json_encode(['ok' => false, 'msg' => 'MAC não encontrado ou já está em estado padrão']);
}
