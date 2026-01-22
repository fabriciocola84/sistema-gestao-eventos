<?php
require_once __DIR__ . '/../conexao.php';
session_name('job_sessao');
session_start();

// Buscar G-box ativos ou inativos
$sql = "
    SELECT 
        g.id, g.identificador, g.mac, g.ip_rede, g.ativo,
        c.nome AS cliente, s.nome AS sala
    FROM gbox_one g
    JOIN clientes c ON g.cliente_id = c.id
    JOIN salas s ON g.sala_id = s.id
    ORDER BY g.identificador ASC
";

$result = $mysqli->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>G-box ONE Ativos</title>
    <style>
        body { font-family: Arial; background: #f5f5f5; padding: 20px; }
        table { width: 100%; background: #fff; border-collapse: collapse; }
        th, td { padding: 10px; border: 1px solid #ccc; text-align: center; }
        th { background: #eee; }
        button { padding: 5px 10px; cursor: pointer; }
        .ativo { color: green; }
        .inativo { color: red; }
    </style>
</head>
<body>
    <h2>G-box ONE Provisionados</h2>
    <table>
        <tr>
            <th>Identificador</th>
            <th>MAC</th>
            <th>IP Atual</th>
            <th>Cliente</th>
            <th>Sala</th>
            <th>Status</th>
            <th>Ações</th>
        </tr>
        <?php while($g = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $g['identificador'] ?></td>
                <td><?= $g['mac'] ?></td>
                <td><?= $g['ip_rede'] ?></td>
                <td><?= $g['cliente'] ?></td>
                <td><?= $g['sala'] ?></td>
                <td class="<?= $g['ativo'] ? 'ativo' : 'inativo' ?>">
                    <?= $g['ativo'] ? 'Ativo' : 'Inativo' ?>
                </td>
                <td>
                    <form method="POST" action="toggle_gbox_status.php" style="display:inline;">
                        <input type="hidden" name="id" value="<?= $g['id'] ?>">
                        <button type="submit">
                            <?= $g['ativo'] ? 'Desativar' : 'Ativar' ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>
