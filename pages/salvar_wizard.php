<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/../conexao.php';
header('Content-Type: application/json');
ini_set('html_errors', 0); // evita erros HTML no retorno JSON

$logPath = '/var/www/teste/tmp/salvar_wizard_debug.log';
file_put_contents($logPath, "=== INÍCIO DO SCRIPT ===\n", FILE_APPEND);

// DEBUG: salva entrada JSON recebida
$input = file_get_contents('php://input');
file_put_contents($logPath, "JSON recebido: $input\n", FILE_APPEND);
$data = json_decode($input, true);

if (!$data || !isset($data['nomeCliente'], $data['senhaCliente'], $data['tipoCliente'])) {
    file_put_contents($logPath, "Dados incompletos.\n", FILE_APPEND);
    echo json_encode(['success' => false, 'message' => 'Dados incompletos.']);
    exit;
}

function gerarSlug($nome) {
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome);
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ascii));
    return substr($slug, 0, 50);
}

$nomeCliente = trim($data['nomeCliente']);
$usuario = gerarSlug($nomeCliente);
$senha = hash('sha256', $data['senhaCliente']);
$tipo = $data['tipoCliente']; // comum ou admin
$locais = $data['locais'] ?? [];

file_put_contents($logPath, "Nome: $nomeCliente | Usuario: $usuario | Tipo: $tipo\n", FILE_APPEND);

// Verifica duplicidade
$verifica = $mysqli->prepare("SELECT id FROM clientes WHERE usuario = ?");
$verifica->bind_param("s", $usuario);
$verifica->execute();
$verifica->store_result();

if ($verifica->num_rows > 0) {
    file_put_contents($logPath, "Cliente já existente com usuário: $usuario\n", FILE_APPEND);
    echo json_encode(['success' => false, 'message' => 'Já existe um cliente com esse nome.']);
    exit;
}

file_put_contents($logPath, "Usuário único, prosseguindo com inserção...\n", FILE_APPEND);

$insertCliente = $mysqli->prepare("INSERT INTO clientes (nome, usuario, senha, tipo) VALUES (?, ?, ?, ?)");
if (!$insertCliente) {
    file_put_contents($logPath, "Erro preparando insert cliente: " . $mysqli->error . "\n", FILE_APPEND);
    echo json_encode(['success' => false, 'message' => 'Erro na preparação da query: ' . $mysqli->error]);
    exit;
}

$insertCliente->bind_param("ssss", $nomeCliente, $usuario, $senha, $tipo);

if ($insertCliente->execute()) {
    $clienteId = $insertCliente->insert_id;
// === INSERÇÃO DE SERVIÇOS DO CLIENTE ===
$servicos = $data['servicos'] ?? [];

$velocidades = $servicos['link'] ?? [];
$tipoProj = $servicos['projecao']['tipo_cobranca'] ?? '';
$precoProj = floatval(str_replace(',', '.', preg_replace('/[^\d,]/', '', $servicos['projecao']['preco'] ?? '0')));
$tipoSinal = $servicos['sinalizacao']['tipo_cobranca'] ?? '';
$precoSinal = floatval(str_replace(',', '.', preg_replace('/[^\d,]/', '', $servicos['sinalizacao']['preco'] ?? '0')));
file_put_contents($logPath, "Velocidades recebidas: " . json_encode($velocidades) . "\n", FILE_APPEND);

if (!empty($velocidades)) {
    $stmtVel = $mysqli->prepare("
        INSERT INTO velocidades_link (cliente_id, download, upload, tipo_cobranca, preco)
        VALUES (?, ?, ?, ?, ?)
    ");

    if (!$stmtVel) {
        file_put_contents($logPath, "Erro preparando insert velocidades_link: " . $mysqli->error . "\n", FILE_APPEND);
    } else {
        foreach ($velocidades as $vel) {
            $download = $vel['download'] ?? '';
            $upload = $vel['upload'] ?? '';
            $tipoCob = $vel['tipo_cobranca'] ?? '';
            $preco = floatval(str_replace(',', '.', preg_replace('/[^\d,]/', '', $vel['preco'] ?? '0')));

            if ($download && $upload && $tipoCob !== '') {
                $stmtVel->bind_param("isssd", $clienteId, $download, $upload, $tipoCob, $preco);
                if ($stmtVel->execute()) {
                    file_put_contents($logPath, "Velocidade gravada: {$download}/{$upload} - {$tipoCob} - R$ {$preco}\n", FILE_APPEND);
                } else {
                    file_put_contents($logPath, "Erro inserindo velocidade: " . $stmtVel->error . "\n", FILE_APPEND);
                }
            }
        }
        $stmtVel->close();
    }
}

$stmtExtra = $mysqli->prepare("
    INSERT INTO servicos_cliente (cliente_id, tipo_servico, nome_local, preco, tipo_cobranca)
    VALUES (?, ?, 'padrão', ?, ?)
");

if (!$stmtExtra) {
    file_put_contents($logPath, "Erro preparando insert servicos extra: " . $mysqli->error . "\n", FILE_APPEND);
} else {
    if ($tipoProj) {
        $tipo1 = 'projecao';
        $stmtExtra->bind_param("isds", $clienteId, $tipo1, $precoProj, $tipoProj);
        $stmtExtra->execute();
        file_put_contents($logPath, "Serviço gravado: projecao - $tipoProj - R$ $precoProj\n", FILE_APPEND);
    }
    if ($tipoSinal) {
        $tipo2 = 'sinalizacao';
        $stmtExtra->bind_param("isds", $clienteId, $tipo2, $precoSinal, $tipoSinal);
        $stmtExtra->execute();
        file_put_contents($logPath, "Serviço gravado: sinalizacao - $tipoSinal - R$ $precoSinal\n", FILE_APPEND);
    }
    $stmtExtra->close();
}
    if ($tipo === 'comum') {
        $permissoesPadrao = [
            ['agenda_links', true],
            ['projecao_com_token', false]
        ];

        $stmtPermissao = $mysqli->prepare("INSERT INTO permissoes_cliente (cliente_id, acao, requer_confirmacao) VALUES (?, ?, ?)");
        if (!$stmtPermissao) {
            file_put_contents($logPath, "Erro preparando insert permissões: " . $mysqli->error . "\n", FILE_APPEND);
            echo json_encode(['success' => false, 'message' => 'Erro ao inserir permissões.']);
            exit;
        }

        foreach ($permissoesPadrao as [$acao, $requer]) {
            $valor = $requer ? 1 : 0;
            $stmtPermissao->bind_param("isi", $clienteId, $acao, $valor);
            if (!$stmtPermissao->execute()) {
                file_put_contents($logPath, "Erro inserindo permissão [$acao]: " . $stmtPermissao->error . "\n", FILE_APPEND);
            } else {
                file_put_contents($logPath, "Permissão inserida: $acao = $valor\n", FILE_APPEND);
            }
        }
        $stmtPermissao->close();
        file_put_contents($logPath, "Permissões concluídas.\n", FILE_APPEND);
    }

    // Inserir locais
    if (!empty($locais)) {
        $stmtLocal = $mysqli->prepare("INSERT INTO salas (cliente_id, nome, tem_link, tem_projecao, tem_sinalizacao) VALUES (?, ?, ?, ?, ?)");
        if (!$stmtLocal) {
            file_put_contents($logPath, "Erro preparando insert locais: " . $mysqli->error . "\n", FILE_APPEND);
        } else {
            foreach ($locais as $local) {
                $nomeLocal = $local['nome'] ?? '';
                $temLink = !empty($local['link']) ? 1 : 0;
                $temProjecao = !empty($local['projecao']) ? 1 : 0;
                $temSinalizacao = !empty($local['sinalizacao']) ? 1 : 0;

                $stmtLocal->bind_param("isiii", $clienteId, $nomeLocal, $temLink, $temProjecao, $temSinalizacao);
                if ($stmtLocal->execute()) {
                    file_put_contents($logPath, "Local cadastrado: $nomeLocal\n", FILE_APPEND);
                } else {
                    file_put_contents($logPath, "Erro inserindo local [$nomeLocal]: " . $stmtLocal->error . "\n", FILE_APPEND);
                }
            }
            $stmtLocal->close();
        }
    }

    echo json_encode(['success' => true, 'cliente_id' => $clienteId]);
    file_put_contents($logPath, "=== FINAL OK ===\n", FILE_APPEND);
    exit;
} else {
    file_put_contents($logPath, "Erro ao salvar cliente: " . $insertCliente->error . "\n", FILE_APPEND);
    echo json_encode(['success' => false, 'message' => 'Erro ao salvar cliente: ' . $insertCliente->error]);
    exit;
}
?>
