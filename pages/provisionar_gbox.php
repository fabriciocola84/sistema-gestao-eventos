<?php
require_once __DIR__ . '/../conexao.php';
session_name('job_sessao');
session_start();

$dataLimite = date('Y-m-d H:i:s', strtotime('-60 seconds'));

$sql = "SELECT * FROM gbox_provisionamento 
        WHERE identificador = 'GBOX_ONE' 
        AND status = 'pendente' 
        AND ultima_comunicacao >= ? 
        ORDER BY ultima_comunicacao DESC";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $dataLimite);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Provisionar G-box ONE</title>
    <style>
        body { font-family: Arial; background: #f2f2f2; padding: 20px; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 10px; border: 1px solid #ccc; text-align: center; }
        th { background-color: #eee; }
        button { padding: 6px 10px; cursor: pointer; }
    </style>
</head>
<body>
<h2>G-box ONE pendentes de provisionamento</h2>
<table>
    <tr>
        <th>IP Atual</th>
        <th>MAC</th>
        <th>Último contato</th>
        <th>Ações</th>
    </tr>
    <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $row['ip_rede'] ?></td>
            <td><?= $row['mac'] ?></td>
            <td><?= date('H:i:s', strtotime($row['ultima_comunicacao'])) ?></td>
            <td>
                <button onclick="fetch('http://<?= $row['ip_rede'] ?>/led/on')">🔦 Localizar</button>
                <button onclick="fetch('http://<?= $row['ip_rede'] ?>/reset')">🔁 Reset</button>
                <button onclick="window.location.href='form_provisionar.php?mac=<?= $row['mac'] ?>'">✅ Provisionar</button>
            </td>
        </tr>
    <?php endwhile; ?>
</table>
</body>
</html>
