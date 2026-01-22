<?php
session_name('job_sessao');
session_start();

header('Content-Type: application/json');
require_once '../../conexao.php';

$conn = conectar();

// IDs das salas marcadas pelo usuário
$input = json_decode(file_get_contents('php://input'), true);
$salasSelecionadas = array_map('intval', $input['salas'] ?? []);

$cliente_id = $_SESSION['cliente_editado'] ?? null;
if (!$cliente_id) {
    echo json_encode(['erro' => 'Cliente não definido']);
    exit;
}

// Buscar todas as salas do cliente
$stmt = $conn->prepare("SELECT id, nome FROM salas WHERE cliente_id = ?");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$resSalas = $stmt->get_result();

$salas = [];
while ($s = $resSalas->fetch_assoc()) {
    $sala_id = (int) $s['id'];

    // Obter portas associadas via porta_mikrotik
    $stmtPortas = $conn->prepare("SELECT porta_mikrotik AS nome, porta_mikrotik AS `default` FROM salas WHERE id = ? AND porta_mikrotik IS NOT NULL");
    $stmtPortas->bind_param("i", $sala_id);
    $stmtPortas->execute();
    $resPortas = $stmtPortas->get_result();

    $portas = [];
    while ($p = $resPortas->fetch_assoc()) {
        $portas[] = [
            'id' => null, // Não temos ID específico; ajuste se necessário
            'nome' => $p['nome'],
            'default' => $p['default'],
            'selecionada' => in_array($sala_id, $salasSelecionadas)
        ];
    }
    $stmtPortas->close();

    // Obter APs da sala
    $stmtAPs = $conn->prepare("SELECT id, nome FROM aps_wifi WHERE sala_id = ?");
    $stmtAPs->bind_param("i", $sala_id);
    $stmtAPs->execute();
    $resAPs = $stmtAPs->get_result();

    $aps = [];
    while ($a = $resAPs->fetch_assoc()) {
        $aps[] = [
            'id' => (int) $a['id'],
            'nome' => !empty($a['nome']) ? $a['nome'] : 'AP ' . $a['id'],
            'selecionada' => in_array($sala_id, $salasSelecionadas)
        ];
    }
    $stmtAPs->close();

    $salas[] = [
        'id' => $sala_id,
        'nome' => $s['nome'],
        'selecionada' => in_array($sala_id, $salasSelecionadas),
        'portas' => $portas,
        'aps' => $aps
    ];
}

echo json_encode(['salas' => $salas]);
?>