<?php
require_once '../vendor/autoload.php';
require_once '../conexao.php';

header('Content-Type: application/json');

use RouterOS\Client;
use RouterOS\Query;

$input = json_decode(file_get_contents('php://input'), true);
$ip = $input['ip'] ?? '';
$porta = $input['porta'] ?? 8728;
$usuario = $input['usuario'] ?? '';
$senha = $input['senha'] ?? '';

if (!$ip) {
    echo json_encode(['success' => false, 'message' => 'IP não informado.']);
    exit;
}

try {
    // Verifica se a RB já existe no banco
    $buscaRb = $conn->prepare("SELECT id, ip, porta, usuario FROM routerboards WHERE ip = ?");
    $buscaRb->bind_param("s", $ip);
    $buscaRb->execute();
    $resultRb = $buscaRb->get_result();

    $rbId = null;
    $dadosRb = null;
    $portasValidas = [];

    if ($row = $resultRb->fetch_assoc()) {
        $rbId = $row['id'];
        $dadosRb = $row;

        // Busca as portas salvas no banco
        $buscaPortas = $conn->prepare("SELECT nome FROM portas_routerboards WHERE rb_id = ?");
        $buscaPortas->bind_param("i", $rbId);
        $buscaPortas->execute();
        $resPortas = $buscaPortas->get_result();
        while ($porta = $resPortas->fetch_assoc()) {
            $portasValidas[] = ['name' => $porta['nome']];
        }
        $buscaPortas->close();
    }

    // Se não houver portas salvas ou se for uma consulta inicial (com senha fornecida), conecta ao Mikrotik
    if (empty($portasValidas) && $usuario && $senha) {
        $client = new Client([
            'host' => $ip,
            'user' => $usuario,
            'pass' => $senha,
            'port' => (int)$porta,
            'timeout' => 5,
        ]);

        // Interfaces
        $interfaces = $client->query((new Query('/interface/print')))->read();
        $wanList = $client->query((new Query('/interface/list/member/print'))->where('list', 'WAN'))->read();
        $wanPortas = array_column($wanList, 'interface');
        $dhcp = $client->query((new Query('/ip/dhcp-client/print')))->read();
        $pppoe = $client->query((new Query('/interface/pppoe-client/print')))->read();
        $ipAddresses = $client->query((new Query('/ip/address/print')))->read();

        $portasDHCP = array_column($dhcp, 'interface');
        $portasPPPoE = array_column($pppoe, 'interface');
        $portasComIP = array_column($ipAddresses, 'interface');

        $portasValidas = [];
        foreach ($interfaces as $iface) {
            $nome = $iface['name'] ?? '';
            if (!$nome) continue;

            if (
                in_array($nome, $wanPortas) ||
                in_array($nome, $portasDHCP) ||
                in_array($nome, $portasPPPoE) ||
                in_array($nome, $portasComIP)
            ) {
                continue;
            }

            $portasValidas[] = ['name' => $nome];
        }

        // Se a RB não existe, insere no banco
        if (!$rbId) {
            $insereRb = $conn->prepare("INSERT INTO routerboards (ip, porta, usuario, senha) VALUES (?, ?, ?, ?)");
            $insereRb->bind_param("siss", $ip, $porta, $usuario, $senha);
            if ($insereRb->execute()) {
                $rbId = $insereRb->insert_id;
                $dadosRb = ['ip' => $ip, 'porta' => $porta, 'usuario' => $usuario];
            }
            $insereRb->close();
        }

        // Salva as portas no banco (se a RB existir)
        if ($rbId) {
            $deletePortas = $conn->prepare("DELETE FROM portas_routerboards WHERE rb_id = ?");
            $deletePortas->bind_param("i", $rbId);
            $deletePortas->execute();
            $deletePortas->close();

            foreach ($portasValidas as $porta) {
                $inserePorta = $conn->prepare("INSERT INTO portas_routerboards (rb_id, nome) VALUES (?, ?)");
                $inserePorta->bind_param("is", $rbId, $porta['name']);
                $inserePorta->execute();
                $inserePorta->close();
            }
        }
    } elseif (empty($portasValidas) && !$usuario && !$senha) {
        echo json_encode(['success' => false, 'message' => 'Nenhuma porta encontrada e credenciais não fornecidas.']);
        exit;
    }

    // Busca salas do cliente atual
    session_name('job_sessao');
    session_start();
    $clienteId = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;
    $salas = [];

    if ($clienteId) {
        $query = $conn->prepare("SELECT id, nome, porta_mikrotik FROM salas WHERE cliente_id = ?");
        $query->bind_param("i", $clienteId);
        $query->execute();
        $res = $query->get_result();
        while ($row = $res->fetch_assoc()) {
            $salas[] = $row;
        }
        $query->close();
    }

    echo json_encode([
        'success' => true,
        'portas' => $portasValidas,
        'salas' => $salas,
        'rb_id' => $rbId,
        'rb' => $dadosRb ?? null
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
}
?>