<?php
// Função para conectar ao Mikrotik via SSH
function conectarRb($ip, $usuario, $senha) {
    require 'vendor/autoload.php'; // Certifique-se de que o PHPSeclib está carregado

    $ssh = new phpseclib3\Net\SSH2($ip);
    if (!$ssh->login($usuario, $senha)) {
        return false; // Falha na conexão
    }
    return $ssh; // Retorna a conexão SSH
}

// Função para obter o status da porta
function obterStatusDaPorta($ssh, $porta) {
    $comando = "/interface ethernet print from=$porta";
    $saida = $ssh->exec($comando);
    if (strpos($saida, "S") !== false) {
        return "Porta ativa (S)"; // Se a porta estiver ativa
    } elseif (strpos($saida, "R") !== false) {
        return "Porta comunicando (RS)";
    } else {
        return "Porta desativada (XS)";
    }
}
?>
