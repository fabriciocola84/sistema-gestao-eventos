<?php
require_once '../../conexao.php';
session_start();

if ($_SESSION['tipo'] !== 'admin') {
  echo json_encode([]);
  exit;
}

$conn = conectar();
$result = $conn->query("SELECT id, nome FROM clientes WHERE ativo = 1");

$clientes = [];
while ($row = $result->fetch_assoc()) {
  $clientes[] = ['id' => $row['id'], 'nome' => $row['nome']];
}

echo json_encode($clientes);
