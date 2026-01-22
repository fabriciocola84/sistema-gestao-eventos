<?php
putenv('APP_ENV=teste'); // <- Força uso do banco job_links_teste

require_once '/var/www/teste/conexao.php';
date_default_timezone_set('America/Sao_Paulo');

$agora = date('Y-m-d H:i:s');
echo "Agora: $agora\n";

// Confirma o banco conectado
$result = $mysqli->query("SELECT DATABASE() AS db");
$db = $result->fetch_assoc()['db'];
echo "🔍 Conectado ao banco: $db\n";

// Em andamento
$sql1 = "
    UPDATE eventos 
    SET status = 'em andamento' 
    WHERE inicio <= '$agora' 
      AND fim >= '$agora' 
      AND TRIM(status) != 'em andamento'
";
echo "[SQL1] $sql1\n";
$mysqli->query($sql1);
echo "Atualizados para 'em andamento': " . $mysqli->affected_rows . "\n";

// Concluído
$sql2 = "
    UPDATE eventos 
    SET status = 'concluido' 
    WHERE fim < '$agora' 
      AND TRIM(status) != 'concluido'
";
echo "[SQL2] $sql2\n";
$mysqli->query($sql2);
echo "Atualizados para 'concluido': " . $mysqli->affected_rows . "\n";

// Agendado
$sql3 = "
    UPDATE eventos 
    SET status = 'agendado' 
    WHERE inicio > '$agora' 
      AND TRIM(status) != 'agendado'
";
echo "[SQL3] $sql3\n";
$mysqli->query($sql3);
echo "Atualizados para 'agendado': " . $mysqli->affected_rows . "\n";
