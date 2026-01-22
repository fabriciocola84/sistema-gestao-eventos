<?php
session_name('job_sessao');
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Requisição inválida.']);
    exit;
}

require_once '../conexao.php';

$input = json_decode(file_get_contents('php://input'), true);
$apId = $input['id'] ?? null;

if (!$apId) {
    echo json_encode(['success' => false, 'message' => 'ID do AP não informado.']);
    exit;
}

$clienteId = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;

if (!$clienteId) {
    echo json_encode(['success' => false, 'message' => 'Cliente não identificado na sessão.']);
    exit;
}

// DEBUG extra: verifique se o AP existe com cliente correto
$stmt = $mysqli->prepare("SELECT id FROM aps_wifi WHERE id = ? AND cliente_id = ?");
$stmt->bind_param("ii", $apId, $clienteId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'AP não encontrado ou pertence a outro cliente.',
        'debug' => [
            'apId' => $apId,
            'clienteId' => $clienteId
        ]
    ]);
    exit;
}

// Excluir agora
$stmtDel = $mysqli->prepare("DELETE FROM aps_wifi WHERE id = ? AND cliente_id = ?");
$stmtDel->bind_param("ii", $apId, $clienteId);
$stmtDel->execute();

if ($stmtDel->affected_rows > 0) {
    echo json_encode(['success' => true, 'message' => 'AP excluído com sucesso.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Falha ao excluir o AP.']);
}
