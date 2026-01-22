<?php
// agendamento/provisionar_wizard.php
session_name('job_sessao');
session_start();
date_default_timezone_set('America/Sao_Paulo'); // ajuste se usar outro TZ
header('Content-Type: application/json; charset=utf-8');
// === DEBUG TEMPORÁRIO PARA TESTES (porta 8888) ===
if (($_SERVER['SERVER_PORT'] ?? '') == '8888') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);

    // Captura erros fatais (parse/require/SQL) e devolve em JSON
    register_shutdown_function(function () {
        $e = error_get_last();
        if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(500);
            }
            echo json_encode([
                'ok'      => false,
                'msg'     => 'Falha ao registrar dados do wizard.',
                'erro'    => $e['message'],
                'arquivo' => $e['file'],
                'linha'   => $e['line']
            ], JSON_UNESCAPED_UNICODE);
        }
    });
}


require_once __DIR__ . '/../conexao.php';

/* Normaliza a conexão em $pdo.
   O conexao.php atual fornece MySQLi ($mysqli/$conn). Aqui criamos um PDO com as mesmas credenciais. */
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        // usa as variáveis definidas em conexao.php
        if (!isset($host,$user,$pass,$db,$charset)) {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'msg' => 'Falha ao registrar dados do wizard.',
                'erro' => 'Variáveis de conexão não disponíveis em conexao.php (host/user/pass/db/charset).'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        try {
            $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'msg' => 'Falha ao registrar dados do wizard.',
                'erro' => 'Não foi possível instanciar PDO: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif (isset($conn) && $conn instanceof mysqli) {
        // alias de compatibilidade
        $mysqli = $conn;
        // repete a criação do PDO usando as mesmas variáveis
        if (!isset($host,$user,$pass,$db,$charset)) {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'msg' => 'Falha ao registrar dados do wizard.',
                'erro' => 'Variáveis de conexão não disponíveis em conexao.php (host/user/pass/db/charset).'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        try {
            $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'msg' => 'Falha ao registrar dados do wizard.',
                'erro' => 'Não foi possível instanciar PDO: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif (function_exists('conectar')) {
        // fallback: tenta pegar o mysqli pela função conectar()
        $tmp = conectar();
        if ($tmp instanceof mysqli) {
            // mesmo processo de criação do PDO
            if (!isset($host,$user,$pass,$db,$charset)) {
                http_response_code(500);
                echo json_encode([
                    'ok' => false,
                    'msg' => 'Falha ao registrar dados do wizard.',
                    'erro' => 'Variáveis de conexão não disponíveis em conexao.php (host/user/pass/db/charset).'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            try {
                $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
                $pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (Throwable $e) {
                http_response_code(500);
                echo json_encode([
                    'ok' => false,
                    'msg' => 'Falha ao registrar dados do wizard.',
                    'erro' => 'Não foi possível instanciar PDO: ' . $e->getMessage()
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'msg' => 'Falha ao registrar dados do wizard.',
        'erro' => 'Não foi possível obter uma instância PDO a partir de conexao.php'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Resposta JSON padronizada */
function jexit($code, $msg, $extra = []) {
    http_response_code($code);
    echo json_encode(array_merge(['ok' => $code < 300, 'msg' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

/** Verifica se a coluna existe na tabela alvo (evita erro 500 quando o schema varia) */
function hasColumn(PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare("
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = :t
          AND COLUMN_NAME = :c
        LIMIT 1
    ");
    $st->execute([':t' => $table, ':c' => $column]);
    return (bool)$st->fetchColumn();
}

if (!isset($_SESSION['usuario']) || !isset($_SESSION['cliente_id'])) {
    jexit(401, 'Sessão expirada ou inválida.');
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!$data) jexit(400, 'JSON inválido ou vazio.');

/* Payload esperado (campos principais):
{
  "cliente_id": 130,
  "sala_id": 57,
  "titulo": "Evento X",
  "email_contato": "user@exemplo.com",
  "descricao": "Teste",
  "inicio_iso": "2025-10-01T09:00",
  "fim_iso": "2025-10-01T11:00",
  "velocidade_id": 47,
  "portas": [{"porta_id": 281, "rb_id": 37}],
  "aps": [{"ap_id": 29}],
  "wifi": {"ssid": "EventoABC", "senha": "12345678", "banda": "ambas"},
  "vlan_id": null,
  "criado_por_modal_novo": 1
}
*/

$clienteId    = intval($data['cliente_id'] ?? $_SESSION['cliente_id']);
$salaId       = intval($data['sala_id'] ?? 0);
$titulo       = trim($data['titulo'] ?? '');
$email        = isset($data['email_contato']) ? trim($data['email_contato']) : null;
$descricao    = isset($data['descricao']) ? trim($data['descricao']) : null;
$iniIso       = $data['inicio_iso'] ?? null;
$fimIso       = $data['fim_iso'] ?? null;
$velocidadeId = isset($data['velocidade_id']) ? intval($data['velocidade_id']) : null;
$portas       = is_array($data['portas'] ?? null) ? $data['portas'] : [];
$aps          = is_array($data['aps'] ?? null) ? $data['aps'] : [];
$wifi         = is_array($data['wifi'] ?? null) ? $data['wifi'] : null;
$vlanId       = isset($data['vlan_id']) ? intval($data['vlan_id']) : null;
$flagWizard   = intval($data['criado_por_modal_novo'] ?? 1);

if ($salaId <= 0 || $titulo === '' || !$iniIso || !$fimIso) {
    jexit(422, 'Campos obrigatórios ausentes: sala, título, início, fim.');
}

// Converte datas / validações básicas
try {
    $iniDt = new DateTime($iniIso);
    $fimDt = new DateTime($fimIso);
    $agora = new DateTime();
} catch (Throwable $e) {
    jexit(422, 'Data/hora inválidas.');
}

// regras do projeto: fim ≥ início +30min, início ≥ agora −5min
$minFim    = (clone $iniDt)->modify('+30 minutes');
$minInicio = (clone $agora)->modify('-5 minutes');
if ($fimDt < $minFim)   jexit(422, 'Duração mínima de 30 minutos não atendida.');
if ($iniDt < $minInicio) jexit(422, 'Início não pode ser muito no passado (≤5min).');

/** Aloca a menor VLAN livre no período dentro do pool informado */
function alocarVlanParaIntervalo(PDO $pdo, DateTime $iniDt, DateTime $fimDt, array $pool) : int {
    $sql = "
      SELECT ev.vlan_id
      FROM eventos_vlan ev
      JOIN eventos e ON e.id = ev.evento_id
      WHERE ev.em_uso = 1
        AND NOT (e.fim <= :ini OR e.inicio >= :fim)
    ";
    $st = $pdo->prepare($sql);
    $st->execute([
        ':ini' => $iniDt->format('Y-m-d H:i:s'),
        ':fim' => $fimDt->format('Y-m-d H:i:s'),
    ]);
    $ocupadas = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    foreach ($pool as $vid) {
        if (!in_array($vid, $ocupadas, true)) return $vid;
    }
    throw new RuntimeException('Nenhuma VLAN disponível (101–110) no período solicitado.');
}

// Define/valida vlan_id (pool 101..110)
try {
    if ($vlanId === 0) $vlanId = null;
    if ($vlanId === null) {
        $vlanId = alocarVlanParaIntervalo($pdo, $iniDt, $fimDt, range(101, 110));
    } else {
        $st = $pdo->prepare("
          SELECT 1
          FROM eventos_vlan ev
          JOIN eventos e ON e.id = ev.evento_id
          WHERE ev.em_uso = 1
            AND ev.vlan_id = :vid
            AND NOT (e.fim <= :ini OR e.inicio >= :fim)
          LIMIT 1
        ");
        $st->execute([
            ':vid' => $vlanId,
            ':ini' => $iniDt->format('Y-m-d H:i:s'),
            ':fim' => $fimDt->format('Y-m-d H:i:s'),
        ]);
        if ($st->fetch()) {
            throw new RuntimeException("A VLAN $vlanId já está em uso no período.");
        }
    }
} catch (RuntimeException $e) {
    jexit(409, $e->getMessage());
}

// Transação principal
try {
    $pdo->beginTransaction();

    // 1) Cria evento (colunas dinâmicas conforme existirem no schema)
    $cols = ['sala_id','titulo','inicio','fim','status','cliente_id'];
    $params = [
        ':sala_id'    => $salaId,
        ':titulo'     => $titulo,
        ':inicio'     => $iniDt->format('Y-m-d H:i:s'),
        ':fim'        => $fimDt->format('Y-m-d H:i:s'),
        ':status'     => 'agendado',
        ':cliente_id' => $clienteId,
    ];

    if (hasColumn($pdo, 'eventos', 'email_contato')) {
        $cols[] = 'email_contato';
        $params[':email_contato'] = $email;
    }
    if (hasColumn($pdo, 'eventos', 'descricao_evento')) {
        $cols[] = 'descricao_evento';
        $params[':descricao_evento'] = $descricao;
    } elseif (hasColumn($pdo, 'eventos', 'descricao')) {
        $cols[] = 'descricao';
        $params[':descricao'] = $descricao;
    }
    if ($velocidadeId !== null) {
        if (hasColumn($pdo, 'eventos', 'velocidade_id')) {
            $cols[] = 'velocidade_id';
            $params[':velocidade_id'] = $velocidadeId;
        } elseif (hasColumn($pdo, 'eventos', 'velocidade')) {
            $cols[] = 'velocidade';
            $params[':velocidade'] = $velocidadeId; // ajuste se no seu schema for texto
        }
    }
    if (hasColumn($pdo, 'eventos', 'criado_por_modal_novo')) {
        $cols[] = 'criado_por_modal_novo';
        $params[':flag'] = $flagWizard;
    }

    $sql = "INSERT INTO eventos (".implode(',', $cols).") VALUES (".implode(',', array_keys($params)).")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $eventoId = (int)$pdo->lastInsertId();

    // 2) Wi-Fi (opcional)
    if ($wifi && !empty($wifi['ssid']) && !empty($wifi['senha'])) {
        $ssid  = trim($wifi['ssid']);
        $senha = trim($wifi['senha']);
        $banda = in_array(($wifi['banda'] ?? 'ambas'), ['2.4G','5G','ambas']) ? $wifi['banda'] : 'ambas';
        $pdo->prepare("INSERT INTO wifi_eventos (evento_id, ssid, senha, banda, status) VALUES (?,?,?,?, 'pendente')")
            ->execute([$eventoId, $ssid, $senha, $banda]);
    }

    // 3) Portas (opcional)
    if (!empty($portas)) {
        $ins = $pdo->prepare("INSERT INTO eventos_portas (evento_id, porta_id, rb_id) VALUES (?,?,?)");
        foreach ($portas as $p) {
            $portaId = intval($p['porta_id'] ?? 0);
            $rbId    = intval($p['rb_id'] ?? 0);
            if ($portaId > 0 && $rbId > 0) {
                $ins->execute([$eventoId, $portaId, $rbId]);
            }
        }
    }

    // 4) APs (opcional)
    if (!empty($aps)) {
        $ins = $pdo->prepare("INSERT INTO eventos_aps_wifi (evento_id, ap_id, ssid, senha) VALUES (?,?,?,?)");
        $ssidDefault = $wifi['ssid'] ?? null;
        $passDefault = $wifi['senha'] ?? null;
        foreach ($aps as $a) {
            $apId = intval($a['ap_id'] ?? 0);
            $ssid = trim($a['ssid'] ?? ($ssidDefault ?? ''));
            $pass = trim($a['senha'] ?? ($passDefault ?? ''));
            if ($apId > 0) {
                $ins->execute([$eventoId, $apId, $ssid ?: null, $pass ?: null]);
            }
        }
    }

    // 5) VLAN (sempre grava com em_uso=1)
    $pdo->prepare("INSERT INTO eventos_vlan (evento_id, vlan_id, em_uso) VALUES (?,?,1)")
        ->execute([$eventoId, $vlanId]);

    // 6) Log
    $pdo->prepare("INSERT INTO logs_acoes (evento_id, acao, resultado) VALUES (?,?,?)")
        ->execute([$eventoId, 'agendado_pelo_wizard', 'OK']);

    $pdo->commit();

    jexit(201, 'Evento criado com sucesso.', [
        'evento_id' => $eventoId,
        'vlan_id'   => $vlanId
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();

    // log no servidor
    @file_put_contents(
        '/tmp/job_provisionar_wizard_error.log',
        '['.date('c')."] ".$e->getMessage()."\n".$e->getTraceAsString()."\n",
        FILE_APPEND
    );

    // >>> MODO VERBOSO APENAS NA PORTA 8888 (TESTE) <<<
    $porta = $_SERVER['SERVER_PORT'] ?? '';
    if ($porta == '8888') {
        jexit(500, 'Falha ao registrar dados do wizard (teste).', [
            'erro' => $e->getMessage()
        ]);
    }

    // produção: mensagem genérica
    jexit(500, 'Falha ao registrar dados do wizard.');
}
