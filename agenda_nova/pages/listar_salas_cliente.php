<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_name('job_sessao');

session_start();

require_once '../../conexao.php';

if (!isset($_SESSION['cliente_editado'])) {
    echo json_encode(['erro' => 'cliente não definido']);
    exit;
}

$cliente_id = intval($_SESSION['cliente_editado']);

$conn = conectar();

$stmt = $conn->prepare("SELECT id, nome FROM salas WHERE cliente_id = ? AND tem_link = 1");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result = $stmt->get_result();

$salas = [];
while ($row = $result->fetch_assoc()) {
    $salas[] = ['id' => $row['id'], 'nome' => $row['nome']];
}

echo json_encode([
    'cliente_id_usado' => $cliente_id,
    'quantidade_encontrada' => count($salas),
    'salas' => $salas
]);
