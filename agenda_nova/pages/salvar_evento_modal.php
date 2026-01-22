<?php
header('Content-Type: application/json');

// Inclui conexão com banco
require_once '../conexao.php';

// Lê o JSON enviado pelo fetch()
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Nenhum dado recebido']);
    exit;
}

// Captura variáveis
$titulo       = $input['titulo'] ?? '';
$dataInicio   = $input['dataInicio'] ?? '';
$horaInicio   = $input['horaInicio'] ?? '';
$dataFim      = $input['dataFim'] ?? '';
$horaFim      = $input['horaFim'] ?? '';
$locais       = $input['locais'] ?? [];
$velocidade   = $input['velocidade'] ?? '';
$ssid         = $input['ssid'] ?? '';
$senha        = $input['senha'] ?? '';
$portas       = $input['portas'] ?? [];
$aps          = $input['aps'] ?? [];

// Validação mínima
if (!$titulo || !$dataInicio || !$horaInicio || !$dataFim || !$horaFim) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Campos obrigatórios não preenchidos']);
    exit;
}

// Converte arrays para JSON para salvar no banco (ajuda na consulta posterior)
$locais_json = json_encode($locais);
$portas_json = json_encode($portas);
$aps_json    = json_encode($aps);

// Marca evento como criado pelo novo modal
$criado_por_modal_novo = 1;

// Monta SQL para inserir
$sql = "INSERT INTO eventos (
            titulo, data_inicio, hora_inicio, data_fim, hora_fim, 
            locais, velocidade, ssid, senha, portas, aps, criado_por_modal_novo
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao preparar query']);
    exit;
}

$stmt->bind_param(
    'sssssssssssi',
    $titulo, $dataInicio, $horaInicio, $dataFim, $horaFim,
    $locais_json, $velocidade, $ssid, $senha, $portas_json, $aps_json, $criado_por_modal_novo
);

if ($stmt->execute()) {
    echo json_encode(['status' => 'ok', 'mensagem' => 'Evento salvo com sucesso']);
} else {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao salvar evento: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
