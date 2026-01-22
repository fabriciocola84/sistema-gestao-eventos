<?php
/**
 *  relatorios/salvar_valores.php
 *  Recebe um array JSON com id, tipo e valor_unitario
 *  Atualiza a tabela `eventos`
 *  ❗ Ajuste o nome da tabela ou dos campos, se forem diferentes
 */
session_name('job_sessao');
session_start();

header('Content-Type: application/json; charset=utf-8');

/* ─────── segurança ─────── */
if (!isset($_SESSION['tipo']) || $_SESSION['tipo'] !== 'admin') {
    echo json_encode(['ok' => false, 'mensagem' => 'Acesso negado']);
    exit;
}

/* ─────── JSON recebido ─────── */
$alteracoes = json_decode(file_get_contents('php://input'), true);
if (!is_array($alteracoes)) {
    echo json_encode(['ok' => false, 'mensagem' => 'JSON inválido']);
    exit;
}

/* ─────── conexão ao DB ─────── */
require_once __DIR__ . '/../conexao.php';   // ajuste se necessário

$stmt = $mysqli->prepare(
    "UPDATE eventos
        SET tipo_cobranca = ?, valor_unitario = ?
      WHERE id = ?"
);

$ok = true;
foreach ($alteracoes as $alt) {
    $id    = (int)($alt['id']    ?? 0);
    $tipo  = trim($alt['tipo']   ?? '');
    $valor = (float)($alt['valor'] ?? 0);

    if (!$id || !$tipo) { $ok = false; continue; }

    $stmt->bind_param('sdi', $tipo, $valor, $id);
    if (!$stmt->execute()) $ok = false;
}
$stmt->close();

echo json_encode([
    'ok'       => $ok,
    'mensagem' => $ok ? 'Alterações salvas com sucesso!' :
                        'Algumas linhas não foram salvas (verifique o log)'
]);
