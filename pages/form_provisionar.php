<?php
require_once __DIR__ . '/../conexao.php';
session_name('job_sessao');
session_start();

$mac = $_GET['mac'] ?? '';
if (!$mac) {
    echo "MAC não informado.";
    exit;
}

// Buscar clientes
$clientes = $mysqli->query("SELECT id, nome FROM clientes WHERE ativo = 1");

// Buscar salas
$salas = $mysqli->query("SELECT id, nome FROM salas");

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Provisionar G-box</title>
</head>
<body>
    <h2>Provisionar G-box com MAC: <?= htmlspecialchars($mac) ?></h2>
    <form method="POST" action="salvar_provisionamento.php">
        <input type="hidden" name="mac" value="<?= htmlspecialchars($mac) ?>">
        <label>Cliente:</label>
        <select name="cliente_id" required>
            <?php while($c = $clientes->fetch_assoc()): ?>
                <option value="<?= $c['id'] ?>"><?= $c['nome'] ?></option>
            <?php endwhile; ?>
        </select><br><br>

        <label>Sala:</label>
        <select name="sala_id" required>
            <?php while($s = $salas->fetch_assoc()): ?>
                <option value="<?= $s['id'] ?>"><?= $s['nome'] ?></option>
            <?php endwhile; ?>
        </select><br><br>

        <button type="submit">Salvar Provisionamento</button>
    </form>
</body>
</html>
