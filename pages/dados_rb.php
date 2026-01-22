<?php
require_once '../conexao.php';
session_name('job_sessao');
session_start();

header('Content-Type: application/json');

$clienteId = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;

if (!$clienteId) {
    echo json_encode(['success' => false, 'message' => 'Cliente não encontrado na sessão.']);
    exit;
}

// Busca RB associada
$stmt = $conn->prepare("SELECT id, ip, porta, usuario FROM routerboards WHERE cliente_id = ? LIMIT 1");
$stmt->bind_param("i", $clienteId);
$stmt->execute();
$res = $stmt->get_result();

if ($rb = $res->fetch_assoc()) {
    echo json_encode(['success' => true, 'rb' => $rb]);
} else {
    echo json_encode(['success' => false, 'message' => 'Nenhuma RB cadastrada.']);
}
