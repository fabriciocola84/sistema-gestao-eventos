<?php
/**
 * teste_exec.php
 * Executa o deploy ou rollback e devolve o log formatado no iframe
 *
 * - /teste_exec.php                 → deploy
 * - /teste_exec.php?op=rollback    → rollback
 */

$op     = $_GET['op'] ?? 'deploy';                       // parâmetro opcional
$script = '/home/jobbox/scripts/deploy_para_producao.sh';

$cmd = ($op === 'rollback')
      ? "$script --rollback"
      : "$script --deploy";

/* -------------------------------------------------
 * Se for deploy, roda também o script de banco
 * -------------------------------------------------*/
$extra = '';
if ($op === 'deploy') {
    $extra = "\n\n===== ATUALIZAÇÃO DO BANCO DE DADOS =====\n"
           . shell_exec('php /home/jobbox/scripts/deploy_banco.php');
}

/* -------------------------------------------------
 * Saída em HTML (não mais text/plain) com tema escuro
 * -------------------------------------------------*/
header('Content-Type: text/html; charset=UTF-8');
ob_implicit_flush(true);    // mostra o log em tempo real

echo '<!DOCTYPE html>
<html lang="pt-BR"><head>
<meta charset="utf-8">
<title>Log de Deploy/Rollback</title>
<style>
    body{
        margin:0;
        background:#111;    /* fundo preto */
        color:#eee;         /* fonte branca */
        font-family:monospace;
        font-size:14px;
        white-space:pre-wrap;     /* mantém quebras de linha */
    }
    pre{margin:0;padding:10px;}
</style>
</head><body><pre>';

passthru("$cmd 2>&1");      // log principal
echo htmlspecialchars($extra, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

echo '</pre></body></html>';
