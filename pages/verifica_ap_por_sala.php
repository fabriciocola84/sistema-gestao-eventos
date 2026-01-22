<?php
require_once __DIR__ . '/../conexao.php';
session_name('job_sessao');
session_start();

header('Content-Type: application/json');

$cliente_id = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;
$sala_id = intval($_GET['sala_id'] ?? 0);

if (!$cliente_id || !$sala_id) {
    echo json_encode(['tem_ap' => false]);
    exit;
}

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM aps_wifi WHERE cliente_id = ? AND sala_id = ? AND ativo = 1");
$stmt->bind_param("ii", $cliente_id, $sala_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

echo json_encode(['tem_ap' => $res['total'] > 0]);
