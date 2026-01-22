<?php
require_once __DIR__ . '/../conexao.php';
session_name('job_sessao');
session_start();

$id = $_POST['id'] ?? null;
if (!$id) exit;

$mysqli->query("UPDATE gbox_one SET ativo = NOT ativo WHERE id = " . intval($id));
header("Location: gbox_ativos.php");
