<?php
session_name('job_sessao');
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Acesso negado.']);
    exit;
}

require_once '../conexao.php';

// Lê os dados enviados via JSON
$dados = json_decode(file_get_contents('php://input'), true);

if (!isset($dados['id'], $dados['nome'])) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos.']);
    exit;
}

$id = intval($dados['id']);
$nome = trim($dados['nome']);
$tem_link = (int) $dados['link'];
$tem_projecao = (int) $dados['projecao'];
$tem_sinalizacao = (int) $dados['sinalizacao'];

// Atualiza a sala
$stmt = $mysqli->prepare("
    UPDATE salas 
    SET nome = ?, tem_link = ?, tem_projecao = ?, tem_sinalizacao = ?
    WHERE id = ?
");

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Erro ao preparar consulta.']);
    exit;
}

$stmt->bind_param('siiii', $nome, $tem_link, $tem_projecao, $tem_sinalizacao, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao atualizar a sala.']);
}

$stmt->close();
?>
