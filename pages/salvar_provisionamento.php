<?php
require_once __DIR__ . '/../conexao.php';
session_name('job_sessao');
session_start();

$mac = $_POST['mac'] ?? '';
$cliente_id = $_POST['cliente_id'] ?? '';
$sala_id = $_POST['sala_id'] ?? '';

if (!$mac || !$cliente_id || !$sala_id) {
    die("Dados incompletos.");
}

// Verifica duplicidade
$stmt = $mysqli->prepare("SELECT id FROM gbox_one WHERE mac = ?");
$stmt->bind_param("s", $mac);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    die("Este G-box já foi provisionado.");
}

// Buscar dados do provisionamento
$stmt = $mysqli->prepare("SELECT ip_rede FROM gbox_provisionamento WHERE mac = ? AND status = 'pendente'");
$stmt->bind_param("s", $mac);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$ip = $row['ip_rede'] ?? '';

if (!$ip) {
    die("G-box não encontrado ou já provisionado.");
}

// Gerar novo identificador
$res = $mysqli->query("SELECT MAX(CAST(SUBSTRING(identificador, 6) AS UNSIGNED)) as ultimo FROM gbox_one");
$row = $res->fetch_assoc();
$novoId = "GBOX" . str_pad(($row['ultimo'] ?? 0) + 1, 3, '0', STR_PAD_LEFT);

// Inserir na tabela definitiva
$stmt = $mysqli->prepare("INSERT INTO gbox_one (identificador, mac, ip_rede, cliente_id, sala_id, ativo) VALUES (?, ?, ?, ?, ?, 1)");
$stmt->bind_param("sssii", $novoId, $mac, $ip, $cliente_id, $sala_id);
$stmt->execute();

// Atualizar status do provisionamento
$stmt = $mysqli->prepare("UPDATE gbox_provisionamento SET status = 'provisionado' WHERE mac = ?");
$stmt->bind_param("s", $mac);
$stmt->execute();

echo "<script>alert('G-box provisionado com sucesso como $novoId'); window.location.href='provisionar_gbox.php';</script>";
