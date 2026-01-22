<?php
session_name('job_sessao');
session_start();

header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['salas']) || !is_array($input['salas']) || count($input['salas']) === 0) {
    http_response_code(400);
    echo json_encode(['erro' => 'Nenhuma sala fornecida']);
    exit;
}

$conn = conectar();
$salas = array_map('intval', $input['salas']);
$placeholders_salas = implode(',', array_fill(0, count($salas), '?'));

$cliente_id = $_SESSION['cliente_editado'] ?? null;
if (!$cliente_id) {
    echo json_encode(['erro' => 'Cliente não definido na sessão']);
    exit;
}

// 🔹 Buscar todas as portas do cliente
$stmt = $conn->prepare("
    SELECT p.id, p.nome, p.default_port_name, p.rb_id, s.id AS sala_id
    FROM portas_routerboards p
    INNER JOIN routerboards r ON r.id = p.rb_id
    LEFT JOIN salas s ON s.rb_id = r.id AND s.cliente_id = ?
    WHERE r.cliente_id = ?
");
$stmt->bind_param("ii", $cliente_id, $cliente_id);
$stmt->execute();
$result = $stmt->get_result();

$portas = [];
while ($row = $result->fetch_assoc()) {
    $portas[] = [
        'id' => (int)$row['id'],
        'nome' => $row['nome'],
        'default' => $row['default_port_name'],
        'rb_id' => (int)$row['rb_id'],
        'selecionada' => in_array((int)$row['sala_id'], $salas)
    ];
}
$stmt->close();

// 🔹 Buscar todos os APs do cliente
$stmt = $conn->prepare("SELECT id, nome, sala_id FROM aps_wifi WHERE cliente_id = ?");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result = $stmt->get_result();

$aps = [];
while ($row = $result->fetch_assoc()) {
    $aps[] = [
        'id' => (int)$row['id'],
        'nome' => !empty($row['nome']) ? $row['nome'] : 'AP ' . $row['id'],
        'sala_id' => (int)$row['sala_id'],
        'selecionada' => in_array((int)$row['sala_id'], $salas)
    ];
}
$stmt->close();

echo json_encode([
    'portas' => $portas,
    'aps' => $aps
]);
