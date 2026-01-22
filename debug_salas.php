<?php
session_name('job_sessao');
session_start();

require_once __DIR__ . '/conexao.php';

echo "<h2>🧪 Debug de Sessão e Salas</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

$clienteId = $_SESSION['tipo'] === 'admin'
    ? ($_SESSION['cliente_editado'] ?? null)
    : ($_SESSION['cliente_id'] ?? null);

if (!$clienteId) {
    echo "<p style='color:red'>❌ Cliente não selecionado na sessão.</p>";
    exit;
}

echo "<p><strong>Cliente ID:</strong> {$clienteId}</p>";

$res = $mysqli->query("SELECT id, nome, porta_mikrotik, routerboard_id FROM salas WHERE cliente_id = $clienteId");

if (!$res || $res->num_rows === 0) {
    echo "<p style='color:orange'>⚠️ Nenhuma sala encontrada para o cliente $clienteId.</p>";
} else {
    echo "<table border='1' cellpadding='8'><tr><th>ID</th><th>Nome</th><th>Porta</th><th>RouterBoard ID</th></tr>";
    while ($row = $res->fetch_assoc()) {
        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['nome']}</td>
                <td>{$row['porta_mikrotik']}</td>
                <td>{$row['routerboard_id']}</td>
              </tr>";
    }
    echo "</table>";
}
?>
