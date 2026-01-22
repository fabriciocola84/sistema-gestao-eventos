<?php
session_name('job_sessao');
session_start();
header('Content-Type: application/json');

if ($_SESSION['tipo'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Acesso negado.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$cliente_id = isset($input['cliente_id']) ? (int)$input['cliente_id'] : 0;
$nome = isset($input['nome']) ? trim($input['nome']) : '';
$link = isset($input['link']) ? (int)$input['link'] : 0;
$projecao = isset($input['projecao']) ? (int)$input['projecao'] : 0;
$sinalizacao = isset($input['sinalizacao']) ? (int)$input['sinalizacao'] : 0;

if ($cliente_id <= 0 || empty($nome)) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos.']);
    exit;
}

// Conexão com o banco
require_once '../config/conexao.php';

try {
    $query = "INSERT INTO salas (cliente_id, nome, tem_link, tem_projecao, tem_sinalizacao) VALUES (?, ?, ?, ?, ?)";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('isiii', $cliente_id, $nome, $link, $projecao, $sinalizacao);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Sala cadastrada com sucesso.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao cadastrar sala.']);
    }
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro ao cadastrar sala: ' . $e->getMessage()]);
}

$mysqli->close();
?>