<?php
session_name('job_sessao');
session_start();
header('Content-Type: application/json');

if ($_SESSION['tipo'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Acesso negado.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$sala_id = isset($input['sala_id']) ? (int)$input['sala_id'] : 0;

if ($sala_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID da sala inválido.']);
    exit;
}

// Conexão com o banco
require_once '../config/conexao.php';

try {
    $query = "DELETE FROM salas WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('i', $sala_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Sala excluída com sucesso.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Sala não encontrada.']);
    }
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro ao excluir sala: ' . $e->getMessage()]);
}

$mysqli->close();
?>