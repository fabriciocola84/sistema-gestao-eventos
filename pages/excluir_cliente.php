<?php
session_name('job_sessao');
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once '../conexao.php';

$clienteId = (int) ($_POST['cliente_id'] ?? 0);
if ($clienteId <= 0) {
    die('ID do cliente inválido.');
}

// Exclui RBs associadas ao cliente
$stmtRb = $mysqli->prepare("DELETE FROM routerboards WHERE cliente_id = ?");
$stmtRb->bind_param("i", $clienteId);
$stmtRb->execute();
$stmtRb->close();

// Exclui o cliente
$stmtCli = $mysqli->prepare("DELETE FROM clientes WHERE id = ?");
$stmtCli->bind_param("i", $clienteId);
$stmtCli->execute();
$stmtCli->close();

// Limpa sessão de cliente editado, caso o admin estivesse visualizando ele
if (isset($_SESSION['cliente_editado']) && $_SESSION['cliente_editado'] == $clienteId) {
    unset($_SESSION['cliente_editado']);
}

// Redireciona de volta para o cadastro
header("Location: ../index.php?page=cadastro");
exit;
