<?php
require_once __DIR__ . '/../conexao.php';
header('Content-Type: application/json');

$cliente_id = $_GET['cliente_id'] ?? '';

if (empty($cliente_id)) {
    echo json_encode([]);
    exit;
}

$stmt = $mysqli->prepare("SELECT id, nome FROM salas WHERE cliente_id = ?");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result = $stmt->get_result();

$salas = [];
while ($row = $result->fetch_assoc()) {
    $salas[] = $row;
}

echo json_encode($salas);
