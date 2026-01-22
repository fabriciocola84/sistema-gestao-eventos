// Função para consultar o status das interfaces
function obterStatusDaPorta($sala) {
    $usuario = 'admin';
    $senha = 'Job@2023';
    $ipLocal = '192.11.0.1';  // IP Local
    $ipFixo = '177.19.224.251'; // IP Fixo
    $porta = ($sala == 'Marumbi') ? 'ether8' : 'ether9';  // Define qual porta da sala consultar

    // Conectar ao Mikrotik
    $ssh = conectarRb($ipLocal, $usuario, $senha);
    if (!$ssh) {
        $ssh = conectarRb($ipFixo, $usuario, $senha);
    }

    // Se conseguir conectar, consulta o status da porta
    if ($ssh) {
        // Executa o comando para pegar o status da porta
        $statusPorta = $ssh->exec("/interface ethernet print from=$porta");

        // Diagnóstico do status da interface
        if (strpos($statusPorta, 'XS') !== false) {
            return "Desativado (XS)";
        } elseif (strpos($statusPorta, 'RS') !== false) {
            return "Comunicando (RS)";
        } elseif (strpos($statusPorta, 'S') !== false) {
            return "Ativo (S)";
        } else {
            return "Status desconhecido";
        }
    } else {
        return "Erro ao conectar ao Mikrotik";
    }
}

