<?php
require_once '../conexao.php';
session_name('job_sessao');
session_start();

header('Content-Type: application/json');

// Verifica se é admin
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Acesso negado.']);
    exit;
}

// Lê os dados recebidos
$dados = json_decode(file_get_contents("php://input"), true);

if (!isset($dados['rb_id']) || !isset($dados['associacoes']) || !is_array($dados['associacoes'])) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos.']);
    exit;
}

$rb_id = intval($dados['rb_id']);
$erros = [];
$total = 0;

foreach ($dados['associacoes'] as $porta => $sala_id) {
    $sala_id = intval($sala_id);
    $porta = trim($porta);

    if (!$sala_id || !$porta) continue;

$stmt = $mysqli->prepare("UPDATE salas SET porta_mikrotik = ?, routerboard_id = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param('sii', $porta, $rb_id, $sala_id);
        if ($stmt->execute()) {
            $total++;
        } else {
            $erros[] = "Erro ao atualizar sala ID $sala_id.";
        }
        $stmt->close();
    } else {
        $erros[] = "Erro na preparação da query.";
    }
}

if (!empty($erros)) {
    echo json_encode(['success' => false, 'message' => implode(" ", $erros)]);
} else {
    echo json_encode(['success' => true, 'message' => "$total portas associadas com sucesso."]);
}
