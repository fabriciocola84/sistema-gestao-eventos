<?php
require_once '../vendor/autoload.php';
require_once '../conexao.php';

use RouterOS\Client;
use RouterOS\Query;

header('Content-Type: application/json');
session_name('job_sessao');
session_start();

$clienteId = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;
$input = json_decode(file_get_contents('php://input'), true);

$ip = $input['ip'] ?? '';
$porta = $input['porta'] ?? '';
$usuario = $input['usuario'] ?? '';
$senha = $input['senha'] ?? '';

if (!$clienteId || !$ip || !$porta || !$usuario || !$senha) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos.']);
    exit;
}

$buscaPorIp = $conn->prepare("SELECT id, cliente_id FROM routerboards WHERE ip = ?");
$buscaPorIp->bind_param("s", $ip);
$buscaPorIp->execute();
$resPorIp = $buscaPorIp->get_result();
$rbExistentePorIp = $resPorIp->fetch_assoc();

if ($rbExistentePorIp) {
    if ($rbExistentePorIp['cliente_id'] == $clienteId) {
        $rbId = $rbExistentePorIp['id'];
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Este IP já está cadastrado para outro cliente.'
        ]);
        exit;
    }
}

try {
    $client = new Client([
        'host' => $ip,
        'user' => $usuario,
        'pass' => $senha,
        'port' => (int)$porta,
        'timeout' => 5,
    ]);

    $interfaces = $client->query((new Query('/interface/print')))->read();
	$vlans = $client->query((new Query('/interface/vlan/print')))->read();
    $wanList = $client->query((new Query('/interface/list/member/print'))->where('list', 'WAN'))->read();
    $wanPortas = array_column($wanList, 'interface');
    $dhcp = $client->query((new Query('/ip/dhcp-client/print')))->read();
    $pppoe = $client->query((new Query('/interface/pppoe-client/print')))->read();
    $ipAddresses = $client->query((new Query('/ip/address/print')))->read();

    $portasDHCP = array_column($dhcp, 'interface');
    $portasPPPoE = array_column($pppoe, 'interface');
    $portasComIP = array_column($ipAddresses, 'interface');

// Junta interfaces normais com VLANs
$interfacesCompletas = array_merge($interfaces, $vlans);

$portasValidas = [];
foreach ($interfacesCompletas as $iface) {
    $nome = $iface['name'] ?? '';
    $defaultName = $iface['default-name'] ?? $nome;

    if (!$nome || !$defaultName) continue;

    $portasValidas[] = ['nome' => $nome, 'default_name' => $defaultName];
}
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Falha ao conectar com a RB: ' . $e->getMessage()
    ]);
    exit;
}

$ok = false;

if ($rbExistentePorIp) {
    $atualiza = $conn->prepare("UPDATE routerboards SET porta = ?, usuario = ?, senha = ? WHERE id = ?");
    $atualiza->bind_param("issi", $porta, $usuario, $senha, $rbId);
    $ok = $atualiza->execute();
} else {
    $insere = $conn->prepare("INSERT INTO routerboards (cliente_id, ip, porta, usuario, senha) VALUES (?, ?, ?, ?, ?)");
    $insere->bind_param("isiss", $clienteId, $ip, $porta, $usuario, $senha);
    $ok = $insere->execute();
    $rbId = $ok ? $insere->insert_id : null;
}

if ($ok) {
    $deletePortas = $conn->prepare("DELETE FROM portas_routerboards WHERE rb_id = ?");
    $deletePortas->bind_param("i", $rbId);
    $deletePortas->execute();
    $deletePortas->close();

    foreach ($portasValidas as $porta) {
        $inserePorta = $conn->prepare("INSERT INTO portas_routerboards (rb_id, nome, default_port_name) VALUES (?, ?, ?)");
        $inserePorta->bind_param("iss", $rbId, $porta['nome'], $porta['default_name']);
        $inserePorta->execute();
        $inserePorta->close();
    }
}

echo json_encode([
    'success' => $ok,
    'message' => $ok ? 'RB salva com sucesso.' : 'Erro ao salvar RB.',
    'rb_id' => $rbId ?? null
]);
?>
