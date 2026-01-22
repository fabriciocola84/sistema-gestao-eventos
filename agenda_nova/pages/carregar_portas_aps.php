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
$placeholders = implode(',', array_fill(0, count($salas), '?'));

// Buscar nome da sala e rb_id
$stmt = $conn->prepare("SELECT id, nome, rb_id FROM salas WHERE id IN ($placeholders)");
$stmt->bind_param(str_repeat('i', count($salas)), ...$salas);
$stmt->execute();
$result = $stmt->get_result();

$salas_info = [];
$rb_ids = [];
while ($row = $result->fetch_assoc()) {
    $salas_info[$row['id']] = [
        'nome' => $row['nome'],
        'rb_id' => $row['rb_id']
    ];
    if (!empty($row['rb_id'])) {
        $rb_ids[] = (int) $row['rb_id'];
    }
}
$stmt->close();

$rb_ids = array_unique($rb_ids);
$portas_por_sala = [];

if (!empty($rb_ids)) {
    $placeholders_rb = implode(',', array_fill(0, count($rb_ids), '?'));
    $stmt = $conn->prepare("SELECT id, nome, default_port_name, rb_id FROM portas_routerboards WHERE rb_id IN ($placeholders_rb)");
    $stmt->bind_param(str_repeat('i', count($rb_ids)), ...$rb_ids);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $portas_por_sala['Outros'][] = [
            'id' => (int) $row['id'],
            'nome' => $row['nome'],
            'default' => $row['default_port_name'],
            'selecionada' => false
        ];
    }
    $stmt->close();

    // Reorganizar por sala (match parcial nome sala)
    foreach ($salas_info as $sala_id => $sala_data) {
        $nomeSala = $sala_data['nome'];
        $portas_por_sala[$nomeSala] = [];
        foreach ($portas_por_sala['Outros'] as $porta) {
            if (stripos($porta['nome'], $nomeSala) !== false) {
                $porta['selecionada'] = true;
                $portas_por_sala[$nomeSala][] = $porta;
            }
        }
    }
    unset($portas_por_sala['Outros']);
}

// Buscar APs por sala
$aps_por_sala = [];
$stmt = $conn->prepare("SELECT id, nome, sala_id FROM aps_wifi WHERE sala_id IN ($placeholders)");
$stmt->bind_param(str_repeat('i', count($salas)), ...$salas);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $sala_id = $row['sala_id'];
    $nome_sala = $salas_info[$sala_id]['nome'] ?? 'Sala Desconhecida';
    $aps_por_sala[$nome_sala][] = [
        'id' => (int) $row['id'],
        'nome' => !empty($row['nome']) ? $row['nome'] : 'AP ' . $row['id'],
        'selecionada' => true
    ];
}
$stmt->close();

// Também trazer APs de outras salas do mesmo cliente (não selecionadas)
$cliente_id = $_SESSION['cliente_editado'] ?? null;
if ($cliente_id) {
    $stmt = $conn->prepare("SELECT id, nome, sala_id FROM aps_wifi WHERE cliente_id = ?");
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $sala_id = $row['sala_id'];
        $nome_sala = $salas_info[$sala_id]['nome'] ?? 'Outros';
        $id = (int) $row['id'];

        $jaAdicionado = false;
        foreach ($aps_por_sala[$nome_sala] ?? [] as $ap) {
            if ($ap['id'] === $id) {
                $jaAdicionado = true;
                break;
            }
        }

        if (!$jaAdicionado) {
            $aps_por_sala[$nome_sala][] = [
                'id' => $id,
                'nome' => !empty($row['nome']) ? $row['nome'] : 'AP ' . $id,
                'selecionada' => false
            ];
        }
    }
    $stmt->close();
}

echo json_encode([
    'portas' => $portas_por_sala,
    'aps' => $aps_por_sala
]);
