<?php
session_name('job_sessao');
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'admin') {
    http_response_code(403);
    echo "Acesso negado";
    exit;
}

// Executa o backup manual
$saida = shell_exec('sudo /home/jobbox/scripts/backup_total.sh manual 2>&1');

// Envia o backup ao Google Drive
$saida .= shell_exec('sudo /home/jobbox/scripts/enviar_backups_drive.sh 2>&1');

echo nl2br(htmlspecialchars("✅ Backup manual finalizado com sucesso:\n$saida"));
