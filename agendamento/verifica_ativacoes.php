<?php
require_once __DIR__ . '/../conexao.php';
require '/var/www/html/vendor/autoload.php';

use RouterOS\Client;
use RouterOS\Query;

function obterStatusDaPorta($salaNome) {
    global $mysqli;

    $portaServidor = $_SERVER['SERVER_PORT'] ?? null;
    $env = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? null);
    $ambienteTeste = ($env === 'teste' || $portaServidor == 8888);

    $query = $mysqli->prepare("
        SELECT s.porta_mikrotik, rb.ip, rb.usuario, rb.senha, rb.porta AS porta_api
        FROM salas s 
        JOIN routerboards rb ON s.routerboard_id = rb.id 
        WHERE s.nome = ?
        LIMIT 1
    ");
    $query->bind_param("s", $salaNome);
    $query->execute();
    $res = $query->get_result();
    $dados = $res->fetch_assoc();

    if (!$dados) return "Sala não encontrada";

    if ($ambienteTeste && $dados['ip'] !== '192.1.15.254') return "Ignorado (teste)";
    if (!$ambienteTeste && $dados['ip'] === '192.1.15.254') return "Ignorado (produção)";

    preg_match('/^(ether\d+)/i', $dados['porta_mikrotik'], $match);
    $porta = $match[1] ?? null;
    if (!$porta) return "Porta inválida";

    try {
        $client = new Client([
            'host' => $dados['ip'],
            'user' => $dados['usuario'],
            'pass' => $dados['senha'],
            'port' => (int) $dados['porta_api'],
            'timeout' => 5,
        ]);

        $query = new Query('/interface/ethernet/print');
        $query->where('name', $porta);
        $resposta = $client->query($query)->read();

        if (!empty($resposta[0]['running']) && $resposta[0]['running'] === 'true') {
            return "Ativa (running)";
        } else {
            return "Inativa";
        }

    } catch (Exception $e) {
        return "Erro: " . $e->getMessage();
    }
}

date_default_timezone_set('America/Sao_Paulo');
$agora = date('Y-m-d H:i:s');
$logFile = __DIR__ . '/logs/log_verificacao_eventos.txt';
file_put_contents($logFile, "===== Verificação em $agora =====\n", FILE_APPEND);

// Detecta ambiente
$portaServidor = $_SERVER['SERVER_PORT'] ?? null;
$env = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? null);
$ambienteTeste = ($env === 'teste' || $portaServidor == 8888);

// Consulta RBs
$routerboards = $mysqli->query("
    SELECT rb.* 
    FROM routerboards rb
    JOIN clientes c ON rb.cliente_id = c.id
    WHERE rb.ativo = 1 AND c.ativo = 1
");

while ($rb = $routerboards->fetch_assoc()) {
    $clienteId = $rb['cliente_id'];
    $ipRb = $rb['ip'];

    if ($ambienteTeste && !in_array($ipRb, ['192.1.15.254', '192.168.55.1'])) {
        file_put_contents($logFile, "[{$rb['nome']}] ⏭️ Ignorado (ambiente de teste, IP não permitido)\n", FILE_APPEND);
        continue;
    }

    if (!$ambienteTeste && $ipRb === '192.1.15.254') {
        file_put_contents($logFile, "[{$rb['nome']}] ⏭️ Ignorado (produção, IP de teste)\n", FILE_APPEND);
        continue;
    }

    try {
        $client = new Client([
            'host' => $ipRb,
            'user' => $rb['usuario'],
            'pass' => $rb['senha'],
            'port' => (int) $rb['porta'],
            'timeout' => 5,
        ]);
    } catch (Exception $e) {
        file_put_contents($logFile, "[{$rb['nome']}] ❌ Erro de conexão: " . $e->getMessage() . "\n", FILE_APPEND);
        continue;
    }

    $salas = $mysqli->prepare("SELECT id, nome, porta_mikrotik FROM salas WHERE cliente_id = ? AND routerboard_id = ?");
    $salas->bind_param("ii", $clienteId, $rb['id']);
    $salas->execute();
    $resSalas = $salas->get_result();

    while ($sala = $resSalas->fetch_assoc()) {
        $salaId = $sala['id'];
        $portaCompleta = $sala['porta_mikrotik'];

        if (trim(strtolower($portaCompleta)) === 'ether2 - isp(claro)') {
            file_put_contents($logFile, "[{$rb['nome']}] ⏭️ Porta $portaCompleta ignorada\n", FILE_APPEND);
            continue;
        }

        preg_match('/^(ether\d+)/i', $portaCompleta, $match);
        $porta = $match[1] ?? null;

        if (!$porta) {
            file_put_contents($logFile, "[{$rb['nome']}] ⚠️ Porta inválida: $portaCompleta\n", FILE_APPEND);
            continue;
        }

        // Apenas consulta se existe evento ativo — NÃO altera a porta
        $stmt = $mysqli->prepare("SELECT id FROM eventos WHERE sala_id = ? AND inicio <= ? AND fim > ?");
        $stmt->bind_param("iss", $salaId, $agora, $agora);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            file_put_contents($logFile, "[{$rb['nome']}] 📅 Evento ativo para sala {$sala['nome']} (porta $porta)\n", FILE_APPEND);
        } else {
            file_put_contents($logFile, "[{$rb['nome']}] 📅 Nenhum evento ativo para sala {$sala['nome']} (porta $porta)\n", FILE_APPEND);
        }
    }
}

file_put_contents($logFile, "✅ Verificação finalizada.\n\n", FILE_APPEND);
?>
