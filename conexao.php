<?php
$host = 'localhost';
$user = 'jobbox';
$pass = 'Job@2023';
$charset = 'utf8mb4';

// Detecta ambiente com prioridade para variável de ambiente (mais confiável em cron ou shell)
$env = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? null);
$porta = $_SERVER['SERVER_PORT'] ?? null;

// Define banco de dados com base no ambiente
if ($env === 'teste' || $porta == 8888) {
    $db = 'job_links_teste';
} else {
    $db = 'job_links';
}

$mysqli = new mysqli($host, $user, $pass, $db);

if ($mysqli->connect_error) {
    die('Erro de conexão: (' . $mysqli->connect_errno . ') ' . $mysqli->connect_error);
}

$mysqli->set_charset($charset);

// Compatibilidade com outros arquivos
$conn = $mysqli;

function conectar() {
    global $mysqli;
    return $mysqli;
}
?>
