<?php
session_name('job_sessao');
session_start();

require_once '../conexao.php';

$tipo = $_SESSION['tipo'] ?? 'comum';
$clienteId = ($tipo === 'admin') ? ($_SESSION['cliente_editado'] ?? null) : ($_SESSION['cliente_id'] ?? null);

if (!$clienteId) {
    echo json_encode(['success' => false, 'message' => 'Cliente não definido na sessão.']);
    exit;
}

// Consulta cliente
$stmt = $mysqli->prepare("SELECT nome, usuario, tipo FROM clientes WHERE id = ?");
$stmt->bind_param("i", $clienteId);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Consulta salas
$salas = [];
$res = $mysqli->query("
    SELECT 
        s.id, 
        s.nome, 
        s.tem_link, 
        s.tem_projecao, 
        s.tem_sinalizacao, 
        s.porta_mikrotik,
        (SELECT COUNT(*) FROM aps_wifi ap WHERE ap.sala_id = s.id) > 0 AS tem_ap_wifi
    FROM salas s
    WHERE s.cliente_id = $clienteId
");
while ($row = $res->fetch_assoc()) {
    $salas[] = $row;
}

// Consulta APs Wi-Fi
$aps = [];
$resAp = $mysqli->query("SELECT id, nome, ip, sala_id FROM aps_wifi WHERE cliente_id = $clienteId");
while ($ap = $resAp->fetch_assoc()) {
    $aps[] = $ap;
}

// Consulta routerboard (RB)
$rb = null;
$stmt = $mysqli->prepare("SELECT id, ip, porta, usuario FROM routerboards WHERE cliente_id = ?");
$stmt->bind_param("i", $clienteId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $rb = $result->fetch_assoc();
}
$stmt->close();

$cliente['id'] = $clienteId;

echo json_encode([
    'success' => true,
    'cliente' => $cliente,
    'salas' => $salas,
    'aps_wifi' => $aps,
    'rb' => $rb,
    'tipo' => $tipo,
    'usuario_logado_id' => $_SESSION['cliente_id'] ?? null,
    'tipo_usuario_logado' => $_SESSION['tipo'] ?? null
]);
