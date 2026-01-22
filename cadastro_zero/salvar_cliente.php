<?php
// Habilitar exibição de erros para depuração
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log inicial para verificar se o script está sendo executado
file_put_contents(__DIR__ . '/debug.log', "=== Início do script salvar_cliente.php ===\n", FILE_APPEND);

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../conexao.php';

function normalizarTipoCobranca($tipo) {
    $tipo = strtolower(trim($tipo));
    if ($tipo === 'mês' || $tipo === 'mensal') return 'mes';
    if ($tipo === 'diaria') return 'dia';
    return $tipo; // Mantém hora, dia, evento, mes
}

try {
    $input = file_get_contents('php://input');
    file_put_contents(__DIR__ . '/json_recebido.log', "=== NOVO CADASTRO ===\n$input\n", FILE_APPEND);
    $dados = json_decode($input, true);

    if (!$dados || !is_array($dados)) {
        throw new Exception('JSON inválido');
    }

    $nome = trim($dados['nomeCliente']);
    $tipo = $dados['tipoCliente'] === 'admin' ? 'admin' : 'comum';
    $senha = hash('sha256', $dados['senhaCliente']);
    $usuario = preg_replace('/[^a-zA-Z0-9]/', '', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome)));
    $usuario = substr($usuario, 0, 20);

    $stmt = $mysqli->prepare("INSERT INTO clientes (nome, usuario, senha, tipo, ativo) VALUES (?, ?, ?, ?, 1)");
    $stmt->bind_param('ssss', $nome, $usuario, $senha, $tipo);
    $stmt->execute();
    $cliente_id = $stmt->insert_id;
    $stmt->close();

    file_put_contents(__DIR__ . '/json_recebido.log', "✅ Cliente ID: $cliente_id\n", FILE_APPEND);

    $servicos = [];
    if (!empty($dados['link'])) $servicos[] = 'link';
    if (!empty($dados['projecao'])) $servicos[] = 'projecao';
    if (!empty($dados['sinalizacao'])) $servicos[] = 'sinalizacao';

    foreach ($servicos as $tipo_servico) {
        $nome_local = 'Padrão';
        $preco = 0.00;
        $tipo_cobranca = 'evento';

        if ($tipo_servico === 'projecao' && isset($dados['extras']['projecao'])) {
            $preco = $dados['extras']['projecao']['preco'] ?? 0.00;
            $tipo_cobranca = normalizarTipoCobranca($dados['extras']['projecao']['tipo'] ?? 'evento');
        } elseif ($tipo_servico === 'sinalizacao' && isset($dados['extras']['sinalizacao'])) {
            $preco = $dados['extras']['sinalizacao']['preco'] ?? 0.00;
            $tipo_cobranca = normalizarTipoCobranca($dados['extras']['sinalizacao']['tipo'] ?? 'evento');
        }

        file_put_contents(__DIR__ . '/json_recebido.log', "📝 Inserindo serviço: $tipo_servico, Tipo: $tipo_cobranca, Preço: $preco\n", FILE_APPEND);

        $stmt = $mysqli->prepare("INSERT INTO servicos_cliente (cliente_id, tipo_servico, nome_local, preco, tipo_cobranca) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('issds', $cliente_id, $tipo_servico, $nome_local, $preco, $tipo_cobranca);
        $stmt->execute();
        $stmt->close();
        file_put_contents(__DIR__ . '/json_recebido.log', "✅ Serviço $tipo_servico salvo (R$ $preco - $tipo_cobranca)\n", FILE_APPEND);
    }

    if (!empty($dados['link']) && is_array($dados['velocidades']) && is_array($dados['precos_link'])) {
        $qtd_vel = count($dados['velocidades']);
        $qtd_precos = count($dados['precos_link']);
        file_put_contents(__DIR__ . '/json_recebido.log', "🔁 Velocidades: $qtd_vel | Preços: $qtd_precos\n", FILE_APPEND);

        if ($qtd_vel === $qtd_precos) {
            for ($i = 0; $i < count($dados['velocidades']); $i++) {
                $download = $upload = $dados['velocidades'][$i];
                $tipo_cobranca = normalizarTipoCobranca($dados['precos_link'][$i]['tipo_cobranca'] ?? 'evento');
                $preco = $dados['precos_link'][$i]['preco'] ?? 0.00;

                file_put_contents(__DIR__ . '/json_recebido.log', "📝 Inserindo velocidade: $download Mbps, Tipo: $tipo_cobranca, Preço: $preco\n", FILE_APPEND);

                $stmt = $mysqli->prepare("INSERT INTO velocidades_link (cliente_id, download, upload, tipo_cobranca, preco) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('isssd', $cliente_id, $download, $upload, $tipo_cobranca, $preco);
                $stmt->execute();
                $stmt->close();
                file_put_contents(__DIR__ . '/json_recebido.log', "✅ Velocidade $download Mbps salva (R$ $preco - $tipo_cobranca)\n", FILE_APPEND);
            }
        } else {
            file_put_contents(__DIR__ . '/json_recebido.log', "⚠️ Quantidade de velocidades ≠ preços\n", FILE_APPEND);
        }
    }
// ✅ Salvar salas associadas ao cliente
if (!empty($dados['salas'])) {
    foreach ($dados['salas'] as $sala) {
        $nome = $mysqli->real_escape_string($sala['nome']);
        $tem_link = !empty($sala['tem_link']) ? 1 : 0;
        $tem_projecao = !empty($sala['tem_projecao']) ? 1 : 0;
        $tem_sinalizacao = !empty($sala['tem_sinalizacao']) ? 1 : 0;

        $stmt = $mysqli->prepare("INSERT INTO salas (cliente_id, nome, tem_link, tem_projecao, tem_sinalizacao) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isiii", $cliente_id, $nome, $tem_link, $tem_projecao, $tem_sinalizacao);
        $stmt->execute();
        $stmt->close();
    }
}

    echo json_encode(['success' => true, 'message' => 'Cliente cadastrado com sucesso']);
} catch (Exception $e) {
    file_put_contents(__DIR__ . '/json_recebido.log', "❌ Erro: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500); // Definir código de erro HTTP
    echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
} catch (Error $e) {
    // Capturar erros fatais do PHP
    file_put_contents(__DIR__ . '/debug.log', "❌ Erro Fatal: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine() . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro fatal no servidor: ' . $e->getMessage()]);
}
?>