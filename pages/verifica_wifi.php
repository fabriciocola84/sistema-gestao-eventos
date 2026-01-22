<?php
require_once(__DIR__ . '/../conexao.php');

date_default_timezone_set('America/Sao_Paulo');
$agora = date('Y-m-d H:i:s');

// 1. Busca eventos com Wi-Fi pendente e ativos neste momento
$sql = "
    SELECT e.id AS evento_id, e.sala_id, e.cliente_id, w.ssid, w.senha
    FROM eventos e
    INNER JOIN wifi_eventos w ON w.evento_id = e.id
    WHERE w.status = 'pendente'
      AND e.inicio <= ?
      AND e.fim >= ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $agora, $agora);
$stmt->execute();
$result = $stmt->get_result();

while ($evento = $result->fetch_assoc()) {
    $evento_id = $evento['evento_id'];
    $sala_id = $evento['sala_id'];
    $cliente_id = $evento['cliente_id'];
    $ssid = $evento['ssid'];
    $senha = $evento['senha'];

    // 2. Busca APs da sala, se existirem
    $apSalaQuery = "
        SELECT * FROM aps_wifi
        WHERE sala_id = ? AND ativo = 1
    ";
    $stmtAp = $conn->prepare($apSalaQuery);
    $stmtAp->bind_param("i", $sala_id);
    $stmtAp->execute();
    $apsSala = $stmtAp->get_result();

    // 3. Se não houver APs na sala, busca os gerais (sala_id IS NULL)
    if ($apsSala->num_rows === 0) {
        $stmtAp = $conn->prepare("
            SELECT * FROM aps_wifi
            WHERE cliente_id = ? AND sala_id IS NULL AND ativo = 1
        ");
        $stmtAp->bind_param("i", $cliente_id);
        $stmtAp->execute();
        $apsSala = $stmtAp->get_result();
    }

    // 4. Executa integração para cada AP
    while ($ap = $apsSala->fetch_assoc()) {
        $ip = $ap['ip'];
        $usuario = $ap['usuario'];
        $senhaLogin = $ap['senha'];
        $porta = $ap['porta'] ?? 80;

        $payload = [
            'acao' => 'criar_ssid',
            'ip' => $ip,
            'usuario' => $usuario,
            'senha' => $senhaLogin,
            'ssid' => $ssid,
            'senha_wifi' => $senha,
        ];

        $ch = curl_init("http://localhost:" . ($_SERVER['SERVER_PORT'] == 8888 ? '8888' : '80') . "/pages/ipcom_api.php");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        ]);
        $resposta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $ok = false;
        if ($httpCode === 200 && strpos($resposta, '"ok":true') !== false) {
            $ok = true;
        }

        // 5. Atualiza status do Wi-Fi
        $novoStatus = $ok ? 'ativado' : 'erro';
        $conn->query("UPDATE wifi_eventos SET status = '$novoStatus' WHERE evento_id = $evento_id");
    }
}

echo "Verificação concluída em " . date('H:i:s') . "\n";
?>
