<?php
session_name('job_sessao');
session_start();
header('Content-Type: application/json');

require_once '../conexao.php';

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

$dados = json_decode(file_get_contents('php://input'), true);
$novaSenha = trim($dados['novaSenha'] ?? '');

if (empty($novaSenha)) {
    echo json_encode(['success' => false, 'message' => 'Senha não informada.']);
    exit;
}

// Criptografa a senha
$hashSenha = hash('sha256', $novaSenha);

// Define ID do cliente a ser atualizado
$idUsuario = $_SESSION['tipo'] === 'admin' && isset($_SESSION['cliente_editado'])
    ? $_SESSION['cliente_editado']
    : $_SESSION['cliente_id'];

// Atualiza a senha no banco
$stmt = $mysqli->prepare("UPDATE clientes SET senha = ? WHERE id = ?");
$stmt->bind_param("si", $hashSenha, $idUsuario);
$sucesso = $stmt->execute();
$stmt->close();

if ($sucesso) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao atualizar senha.']);
}
