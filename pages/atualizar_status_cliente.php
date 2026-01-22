<?php
session_name('job_sessao');
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once '../conexao.php';

$clienteId = (int) ($_POST['cliente_id'] ?? 0);
$acao = $_POST['acao'] ?? '';

if ($clienteId <= 0 || !in_array($acao, ['ativar', 'desativar'])) {
    die('Requisição inválida.');
}

$novoStatus = ($acao === 'ativar') ? 1 : 0;

$stmt = $mysqli->prepare("UPDATE clientes SET ativo = ? WHERE id = ?");
$stmt->bind_param("ii", $novoStatus, $clienteId);
$stmt->execute();
$stmt->close();

// Opcional: também desativar ou reativar as RBs associadas, se quiser
$mysqli->query("UPDATE routerboards SET ativo = $novoStatus WHERE cliente_id = $clienteId");

// Redireciona de volta
header("Location: ../index.php?page=cadastro");
exit;
