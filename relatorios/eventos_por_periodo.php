<?php
require_once __DIR__ . '/../conexao.php';
header('Content-Type: application/json');

$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';
$sala_id = $_GET['sala_id'] ?? '';
session_name('job_sessao');
session_start();

$tipoUsuario = $_SESSION['tipo'] ?? 'comum';
$clienteSession = $_SESSION['cliente_id'] ?? 0;
$clienteEditado = $_SESSION['cliente_editado'] ?? null;

$cliente_id = ($tipoUsuario === 'admin') ? ($_GET['cliente_id'] ?? $clienteEditado) : $clienteSession;
$status = $_GET['status'] ?? '';
$servico = $_GET['servico'] ?? '';


$where = "WHERE e.inicio >= ? AND e.fim <= ?";
$params = [$data_inicio . ' 00:00:00', $data_fim . ' 23:59:59'];
$types = "ss";

if (!empty($sala_id)) {
    $where .= " AND e.sala_id = ?";
    $params[] = $sala_id;
    $types .= "i";
}

if (!empty($cliente_id)) {
    $where .= " AND e.cliente_id = ?";
    $params[] = $cliente_id;
    $types .= "i";
}

if (!empty($status)) {
    $where .= " AND e.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql = "
    SELECT e.*, s.nome AS nome_sala, s.tem_link, s.tem_projecao, s.tem_sinalizacao, s.cliente_id as sala_cliente_id, c.nome AS nome_cliente
    FROM eventos e
    JOIN salas s ON e.sala_id = s.id
    JOIN clientes c ON e.cliente_id = c.id
    $where
";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$eventos = [];

while ($evento = $result->fetch_assoc()) {
$horas = ceil((strtotime($evento['fim']) - strtotime($evento['inicio'])) / 3600);
$tipo_cobranca      = '';
$valor_unitario     = '';
$valor_unitario_fmt = '';

    $dias = ceil($horas / 24);
    $valor_total = 0.0;
	$tipo_cobranca      = $evento['tipo_cobranca']  ?? '';
$valor_unitario     = $evento['valor_unitario'] ?? '';
$valor_unitario_fmt = '';

if ($valor_unitario !== '' && $valor_unitario !== null) {

    /* quantas unidades multiplicar? */
    $mult = 1;
    switch ($tipo_cobranca) {
        case 'hora'   : $mult = $horas;           break;
        case 'dia'    : $mult = $dias;            break;
        case 'semana' : $mult = ceil($dias/7);    break;
        case 'mes':
        case 'mês'    : $mult = max(1, ceil($dias/30)); break;
    }

    $valor_total        = $valor_unitario * $mult;
    $valor_unitario_fmt = number_format($valor_unitario, 2, ',', '.');
}
/* ---------- FIM DO BLOCO NOVO ---------- */

// BUSCA serviços vinculados à sala (baseado em nome_local e filtro de tipo_servico)
if (!empty($servico)) {
    $queryServ = $mysqli->prepare("SELECT tipo_servico, preco, tipo_cobranca FROM servicos_cliente WHERE cliente_id = ? AND nome_local = ? AND tipo_servico = ?");
    $queryServ->bind_param("iss", $evento['cliente_id'], $evento['nome_sala'], $servico);
} else {
    $queryServ = $mysqli->prepare("SELECT tipo_servico, preco, tipo_cobranca FROM servicos_cliente WHERE cliente_id = ? AND nome_local = ?");
    $queryServ->bind_param("is", $evento['cliente_id'], $evento['nome_sala']);
}

$queryServ->execute();
$resServ = $queryServ->get_result();
    while ($serv = $resServ->fetch_assoc()) {
        switch ($serv['tipo_cobranca']) {
            case 'hora': $valor_total += $serv['preco'] * $horas; break;
            case 'dia': $valor_total += $serv['preco'] * $dias; break;
            case 'mes': $valor_total += $serv['preco']; break; // mensal fixa
            case 'evento': default: $valor_total += $serv['preco']; break;
        }
    }
// Se foi selecionado um serviço específico e nenhum valor foi somado, pula este evento
// Se foi selecionado um serviço específico e não encontrou esse serviço, pula o evento
if (!empty($servico)) {
    $queryCheck = $mysqli->prepare("SELECT 1 FROM servicos_cliente WHERE cliente_id = ? AND nome_local = ? AND tipo_servico = ?");
    $queryCheck->bind_param("iss", $evento['cliente_id'], $evento['nome_sala'], $servico);
    $queryCheck->execute();
    $temServico = $queryCheck->get_result()->num_rows > 0;

    // Se o serviço for "link", também verifica se existe velocidade contratada
    if ($servico === 'link' && !$temServico && empty($evento['velocidade_id'])) {
        continue;
    }

    if ($servico !== 'link' && !$temServico) {
        continue;
    }
}

// BUSCA velocidade se houver e se o filtro estiver vazio ou for "link"
$velocidade_formatada = '';
if ((!$servico || $servico === 'link') && !empty($evento['velocidade_id'])) {
    $queryVel = $mysqli->prepare("SELECT preco, tipo_cobranca, download, upload FROM velocidades_link WHERE id = ?");
    $queryVel->bind_param("i", $evento['velocidade_id']);
    $queryVel->execute();
    $resVel = $queryVel->get_result();
    if ($vel = $resVel->fetch_assoc()) {
        switch ($vel['tipo_cobranca']) {
            case 'hora': $valor_total += $vel['preco'] * $horas; break;
            case 'dia': $valor_total += $vel['preco'] * $dias; break;
            case 'mes': $valor_total += $vel['preco']; break;
            case 'evento': default: $valor_total += $vel['preco']; break;
        }
        $velocidade_formatada = "{$vel['download']}/{$vel['upload']}";
    }
}
/* ====== INÍCIO patch cálculo próprio do evento ===== */
$valor_total        = 0.0;      // zera – vamos (re)calcular aqui
$valor_unitario_fmt = '';       // inicia vazios (evita notice)

/* pega o que já veio salvo no próprio evento */
$tipo_cobranca  = $evento['tipo_cobranca']  ?? '';
$valor_unitario = $evento['valor_unitario'] ?? '';

if ($valor_unitario !== '' && $valor_unitario !== null) {
    // formata p/ exibir
    $valor_unitario_fmt = number_format($valor_unitario, 2, ',', '.');

    // horas / dias já calculados lá em cima:
    // $horas  |  $dias
    $mult = 1;
    switch ($tipo_cobranca) {
        case 'hora'   : $mult = $horas;               break;
        case 'dia'    : $mult = $dias;                break;
        case 'semana' : $mult = ceil($dias / 7);      break;
        case 'mes':
        case 'mês'    : $mult = max(1, ceil($dias/30)); break;
        default       : $mult = 1;                    break; // “evento” ou vazio
    }
    $valor_total = $valor_unitario * $mult;
}
/* ====== FIM patch cálculo próprio do evento ===== */

    /* ---------- BLOCO NOVO: pega tipo/valor ------------- */
    // primeiro tenta pegar o que já veio da tabela eventos
    $tipo_cobranca       = $evento['tipo_cobranca']  ?? '';
    $valor_unitario      = $evento['valor_unitario'] ?? '';  // cru
    $valor_unitario_fmt  = $valor_unitario !== ''
                           ? number_format($valor_unitario, 2, ',', '.')
                           : '';

    // se ainda não tem, tenta pegar da VELOCIDADE (link)
    if ($valor_unitario === '' && !empty($evento['velocidade_id'])) {
        $q = $mysqli->prepare(
            "SELECT preco, tipo_cobranca
               FROM velocidades_link
              WHERE id = ?"
        );
        $q->bind_param("i", $evento['velocidade_id']);
        $q->execute();
        if ($row = $q->get_result()->fetch_assoc()) {
            $tipo_cobranca       = $row['tipo_cobranca'];
            $valor_unitario      = $row['preco'];                         // cru
            $valor_unitario_fmt  = number_format($row['preco'], 2, ',', '.');
        }
    }

    // se ainda não tem, pega do serviço padrão da sala
    if ($valor_unitario === '' && $resServ->num_rows > 0) {
        $resServ->data_seek(0);
        $primeiro             = $resServ->fetch_assoc();
        $tipo_cobranca        = $primeiro['tipo_cobranca'];
        $valor_unitario       = $primeiro['preco'];                      // cru
        $valor_unitario_fmt   = number_format($primeiro['preco'], 2, ',', '.');
    }
    /* -------- FIM do bloco novo -------------------------- */

$eventos[] = [
    'id' => $evento['id'],
    'titulo' => $evento['titulo'],
    'sala' => $evento['nome_sala'],
    'inicio' => $evento['inicio'],
    'fim' => $evento['fim'],
    'status' => $evento['status'],
    'cliente' => $evento['nome_cliente'],
    'valor_total' => number_format($valor_total, 2, ',', '.'),
    'velocidade' => $velocidade_formatada,
    'tipo_cobranca' => $tipo_cobranca,
    'valor_unitario'        => $valor_unitario,       // 10.00
	'valor_unitario_fmt'    => $valor_unitario_fmt,   // 10,00

];
}

echo json_encode($eventos);
