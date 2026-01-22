<?php
require_once '../conexao.php';
header('Content-Type: application/json');
session_name('job_sessao');
session_start();

$input = json_decode(file_get_contents('php://input'), true);
$rbId = intval($input['rb_id'] ?? 0);

if ($rbId <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM routerboards WHERE id = ?");
$stmt->bind_param("i", $rbId);
$success = $stmt->execute();

echo json_encode(['success' => $success]);
