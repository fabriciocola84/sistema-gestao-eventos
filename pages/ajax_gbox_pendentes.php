<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../conexao.php';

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

while ($row = $result->fetch_assoc()):
echo "<p>Encontrado G-box</p>";

?>
<div style="border: 1px solid #eee; margin-bottom: 10px; padding: 6px;">
    <b>MAC:</b> <?= $row['mac'] ?> &nbsp; | 
    <b>IP:</b> <?= $row['ip_rede'] ?> &nbsp; | 
    <b>Último contato:</b> <?= date('H:i:s', strtotime($row['ultima_comunicacao'])) ?>
    <br>
    <button onclick="window.location.href='pages/form_provisionar.php?mac=<?= $row['mac'] ?>'">✅ Provisionar</button>
<button class="btnLocalizar" data-ip="<?= $row['ip_rede'] ?>">🔦 Localizar</button>
    <button onclick="fetch('http://<?= $row['ip_rede'] ?>/reset')">🔁 Reset</button>
</div>
<?php endwhile; ?>
