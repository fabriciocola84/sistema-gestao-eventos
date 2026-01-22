<?php
ini_set('session.name', 'job_sessao');
ini_set('session.cookie_path', '/');
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$porta = $_SERVER['SERVER_PORT'] ?? null;
$logDir = ($porta == 8888) ? '/var/www/teste/tmp/' : '/var/www/html/tmp/';
// Logs para depuração
file_put_contents($logDir . 'sessao_teste.txt', print_r($_SESSION, true));
file_put_contents($logDir . 'debug_post.txt', print_r($_POST, true));
// Carrega conexão
require_once '../conexao.php';

// Determina cliente com base na sessão
$clienteId = $_SESSION['tipo'] === 'admin'
    ? ($_SESSION['cliente_editado'] ?? null)
    : ($_SESSION['cliente_id'] ?? null);

// Log para analisar sessões e query
file_put_contents($logDir . 'debug_eventos.php', print_r([
    'SESSION' => $_SESSION,
    'clienteId' => $clienteId,
    'GET' => $_GET,
    'POST' => $_POST,
], true));
// Se cliente não identificado, retorna erro
if (!$clienteId) {
    echo json_encode(['success' => false, 'error' => 'Cliente não selecionado.']);
    exit;
}

// INSERÇÃO / ATUALIZAÇÃO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['acao'])) {
    header('Content-Type: application/json');

    $id = intval($_POST['id'] ?? 0);
    $titulo = $_POST['titulo'] ?? '';
    $sala_id = intval($_POST['sala_id'] ?? 0);
    $data_inicio_bruta = $_POST['data_inicio'] ?? '';
    $data_fim_bruta = $_POST['data_fim'] ?? '';
    $hora_inicio = $_POST['inicio'] ?? '';
    $hora_fim = $_POST['fim'] ?? '';
    $email = $_POST['email_contato'] ?? '';
    $descricao = $_POST['descricao_evento'] ?? '';
    $velocidadeId = isset($_POST['velocidade_id']) ? (int) $_POST['velocidade_id'] : null;

    $inicio = "$data_inicio_bruta $hora_inicio:00";
    $fim = "$data_fim_bruta $hora_fim:00";

    // Validação
    $usuarioEhAdmin = $_SESSION['tipo'] === 'admin';

    if (
        empty($titulo) ||
        !$sala_id ||
        empty($inicio) ||
        empty($fim) ||
        !$velocidadeId ||
        ($usuarioEhAdmin && !filter_var($email, FILTER_VALIDATE_EMAIL))
    ) {
        file_put_contents($logDir . 'debug_dados.txt', print_r(compact('titulo', 'sala_id', 'inicio', 'fim', 'email', 'velocidadeId'), true));
        echo json_encode(['success' => false, 'error' => 'Campos obrigatórios ausentes ou inválidos.']);
        exit;
    }

    // Verifica se a sala pertence ao cliente
    $verificaSala = $mysqli->prepare("SELECT id FROM salas WHERE id = ? AND cliente_id = ?");
    $verificaSala->bind_param("ii", $sala_id, $clienteId);
    $verificaSala->execute();
    $verificaSala->store_result();

    if ($verificaSala->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Sala inválida.']);
        exit;
    }
// Verifica se já existe conflito de horário para a mesma sala
$verificaConflito = $mysqli->prepare("
    SELECT id FROM eventos 
    WHERE sala_id = ?
    AND id != ?
    AND NOT (
        (? >= fim OR ? <= inicio)
    )
");
$verificaConflito->bind_param("iiss", $sala_id, $id, $inicio, $fim);
$verificaConflito->execute();
$verificaConflito->store_result();

if ($verificaConflito->num_rows > 0) {
    echo json_encode(['success' => false, 'error' => 'Já existe um evento agendado para essa sala neste horário.']);
    exit;
}

    if ($id === 0) {
        // Inserir novo
        $stmt = $mysqli->prepare("INSERT INTO eventos (titulo, sala_id, inicio, fim, email_contato, descricao_evento, cliente_id, velocidade_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sissssii", $titulo, $sala_id, $inicio, $fim, $email, $descricao, $clienteId, $velocidadeId);
        $stmt->execute();
        // Depois do insert:
        $novoId = $mysqli->insert_id;
		
		// Cria entrada na tabela wifi_eventos com status pendente
$ssidWifi = 'evento_' . $novoId;
$senhaWifi = substr(md5(uniqid()), 0, 10);

$stmtWifi = $mysqli->prepare("INSERT INTO wifi_eventos (evento_id, ssid, senha, status) VALUES (?, ?, ?, 'pendente')");
$stmtWifi->bind_param("iss", $novoId, $ssidWifi, $senhaWifi);
$stmtWifi->execute();


        // Consulta dados da sala e da RB
        $consulta = $mysqli->prepare("
            SELECT 
                s.nome AS sala_nome,
                pr.default_port_name,
                rb.ip,
                rb.usuario,
                rb.senha,
                rb.porta AS porta_api
            FROM salas s
            JOIN routerboards rb ON s.routerboard_id = rb.id
            JOIN portas_routerboards pr ON pr.rb_id = rb.id
              AND s.porta_mikrotik LIKE CONCAT(pr.default_port_name, '%')
            WHERE s.id = ?
            LIMIT 1
        ");
        $consulta->bind_param("i", $sala_id);
        $consulta->execute();
        $dadosSala = $consulta->get_result()->fetch_assoc();
        file_put_contents($logDir . 'debug_dadosSala.log', print_r($dadosSala, true));

        if ($dadosSala) {
            // Monta dados para o cria_evento
            $dadosEvento = [
                'id_evento' => $novoId,
                'titulo_evento' => $titulo,
                'sala_nome' => $dadosSala['sala_nome'],
                'default_name_porta' => $dadosSala['default_port_name'],
                'data_inicio' => $data_inicio_bruta,
                'hora_inicio' => $hora_inicio,
                'data_fim' => $data_fim_bruta,
                'hora_fim' => $hora_fim,
                'ip_rb' => $dadosSala['ip'],
                'usuario_rb' => $dadosSala['usuario'],
                'senha_rb' => $dadosSala['senha'],
                'porta_api_rb' => $dadosSala['porta_api'],
                'velocidade_id' => $velocidadeId,
            ];

            // Faz a chamada local para cria_evento.php
            file_put_contents($logDir . 'debug_chamada_cria_evento.log', print_r($dadosEvento, true));
            $porta = $_SERVER['SERVER_PORT'] ?? null;
            $baseUrl = ($porta == 8888) ? 'http://localhost:8888' : 'http://localhost';

            $ch = curl_init($baseUrl . '/conexoes_rb/cria_evento.php');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dadosEvento));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            $resposta = curl_exec($ch);
            if ($resposta === false) {
                $erroCurl = curl_error($ch);
                file_put_contents($logDir . 'debug_erro_curl.log', "[" . date('Y-m-d H:i:s') . "] " . $erroCurl . "\n", FILE_APPEND);
            }
            curl_close($ch);

            // Opcional: Logar a resposta do cria_evento.php
            file_put_contents($logDir . 'debug_cria_evento.log', "[" . date('Y-m-d H:i:s') . "] " . $resposta . "\n", FILE_APPEND);
        }

        // Continua retornando o sucesso para o calendário
        echo json_encode(['success' => true, 'id' => $novoId]);

    } else {
        // Atualizar existente
        $stmt = $mysqli->prepare("UPDATE eventos SET titulo = ?, sala_id = ?, inicio = ?, fim = ?, email_contato = ?, descricao_evento = ?, velocidade_id = ? WHERE id = ?");
        $stmt->bind_param("sissssii", $titulo, $sala_id, $inicio, $fim, $email, $descricao, $velocidadeId, $id);
        $stmt->execute();

        // Depois do update no banco:
        $consulta = $mysqli->prepare("
            SELECT 
                s.nome AS sala_nome,
                pr.default_port_name,
                rb.ip,
                rb.usuario,
                rb.senha,
                rb.porta AS porta_api
            FROM salas s
            JOIN routerboards rb ON s.routerboard_id = rb.id
            JOIN portas_routerboards pr ON pr.rb_id = rb.id
              AND s.porta_mikrotik LIKE CONCAT(pr.default_port_name, '%')
            WHERE s.id = ?
            LIMIT 1
        ");
        $consulta->bind_param("i", $sala_id);
        $consulta->execute();
        $dadosSala = $consulta->get_result()->fetch_assoc();

        if ($dadosSala) {
            $dadosEvento = [
                'id_evento' => $id,
                'titulo_evento' => $titulo,
                'sala_nome' => $dadosSala['sala_nome'],
                'default_name_porta' => $dadosSala['default_port_name'],
                'data_inicio' => $data_inicio_bruta,
                'hora_inicio' => $hora_inicio,
                'data_fim' => $data_fim_bruta,
                'hora_fim' => $hora_fim,
                'ip_rb' => $dadosSala['ip'],
                'usuario_rb' => $dadosSala['usuario'],
                'senha_rb' => $dadosSala['senha'],
                'porta_api_rb' => $dadosSala['porta_api'],
                'velocidade_id' => $velocidadeId,
            ];

            $porta = $_SERVER['SERVER_PORT'] ?? null;
            $baseUrl = ($porta == 8888) ? 'http://localhost:8888' : 'http://localhost';

            $ch = curl_init($baseUrl . '/conexoes_rb/altera_evento.php');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dadosEvento));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            $resposta = curl_exec($ch);
            curl_close($ch);

            file_put_contents($logDir . 'debug_altera_evento.log', "[" . date('Y-m-d H:i:s') . "] " . $resposta . "\n", FILE_APPEND);
        }

        echo json_encode(['success' => true, 'id' => $id]);
    }

    exit;
}

// EXCLUSÃO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    header('Content-Type: application/json');

    $id = intval($_POST['id'] ?? 0);

    $verifica = $mysqli->prepare("SELECT eventos.id FROM eventos JOIN salas ON eventos.sala_id = salas.id WHERE eventos.id = ? AND salas.cliente_id = ?");
    $verifica->bind_param("ii", $id, $clienteId);
    $verifica->execute();
    $verifica->store_result();

    if ($verifica->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Evento inválido.']);
        exit;
    }

    // Primeiro consulta dados
    $consulta = $mysqli->prepare("
        SELECT 
            eventos.titulo AS titulo_evento,
            salas.nome AS sala_nome,
            pr.default_port_name,
            rb.ip,
            rb.usuario,
            rb.senha,
            rb.porta AS porta_api
        FROM eventos
        JOIN salas ON eventos.sala_id = salas.id
        JOIN routerboards rb ON salas.routerboard_id = rb.id
        JOIN portas_routerboards pr ON pr.rb_id = rb.id
          AND salas.porta_mikrotik LIKE CONCAT(pr.default_port_name, '%')
        WHERE eventos.id = ?
        LIMIT 1
    ");
    $consulta->bind_param("i", $id);
    $consulta->execute();
    $dadosSala = $consulta->get_result()->fetch_assoc();

    // Agora faz o DELETE
    $stmt = $mysqli->prepare("DELETE FROM eventos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    if ($dadosSala) {
        $dadosExclusao = [
            'id_evento' => $id,
            'titulo_evento' => $dadosSala['titulo_evento'],
            'sala_nome' => $dadosSala['sala_nome'],
            'default_name_porta' => $dadosSala['default_port_name'],
            'ip_rb' => $dadosSala['ip'],
            'usuario_rb' => $dadosSala['usuario'],
            'senha_rb' => $dadosSala['senha'],
            'porta_api_rb' => $dadosSala['porta_api'],
        ];

        $porta = $_SERVER['SERVER_PORT'] ?? null;
        $baseUrl = ($porta == 8888) ? 'http://localhost:8888' : 'http://localhost';

        $ch = curl_init($baseUrl . '/conexoes_rb/exclui_evento.php');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dadosExclusao));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $resposta = curl_exec($ch);
        curl_close($ch);

        // Opcional: Logar resposta
        file_put_contents($logDir . 'debug_exclui_evento.log', "[" . date('Y-m-d H:i:s') . "] " . $resposta . "\n", FILE_APPEND);
    }

    echo json_encode(['success' => true]);
    exit;
}

// LISTAGEM PARA FULLCALENDAR
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json');

    $start = $_GET['start'] ?? null;
    $end = $_GET['end'] ?? null;

    if (!$start || !$end) {
        echo json_encode([]);
        exit;
    }

    $eventos = [];
$stmt = $mysqli->prepare("
    SELECT eventos.id, titulo, sala_id, inicio AS data_inicio, fim AS data_fim, email_contato, descricao_evento, velocidade_id,
           wifi_eventos.ssid, wifi_eventos.senha
    FROM eventos
    JOIN salas ON eventos.sala_id = salas.id
    LEFT JOIN wifi_eventos ON wifi_eventos.evento_id = eventos.id
    WHERE salas.cliente_id = ?
    AND (eventos.inicio <= ? AND eventos.fim >= ?)
");
    $stmt->bind_param("iss", $clienteId, $end, $start);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($evento = $resultado->fetch_assoc()) {
        $eventos[] = $evento;
    }

    echo json_encode($eventos);
    exit;
}
?>