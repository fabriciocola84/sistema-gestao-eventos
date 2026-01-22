<?php
// conexoes_rb/exclui_evento.php

require_once __DIR__ . '/../conexao.php';
require '/var/www/html/vendor/autoload.php';

date_default_timezone_set('America/Sao_Paulo');

use RouterOS\Client;
use RouterOS\Query;

// Detecta ambiente para definir o diretório de logs
$porta = $_SERVER['SERVER_PORT'] ?? null;
$logDir = ($porta == 8888) ? '/var/www/teste/tmp/' : '/var/www/html/tmp/';

$data = json_decode(file_get_contents('php://input'), true);

$idEvento = intval($data['id_evento'] ?? 0);
$titulo = $data['titulo_evento'] ?? '';
$salaNome = $data['sala_nome'] ?? '';
$defaultNamePorta = $data['default_name_porta'] ?? '';
$ip = $data['ip_rb'] ?? '';
$usuario = $data['usuario_rb'] ?? '';
$senha = $data['senha_rb'] ?? '';
$portaApi = intval($data['porta_api_rb'] ?? 8728);

file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] Recebido POST para exclui_evento: ".json_encode($data)."\n", FILE_APPEND);

try {
    $client = new Client([
        'host' => $ip,
        'user' => $usuario,
        'pass' => $senha,
        'port' => $portaApi,
        'timeout' => 10,
    ]);

    $tituloSanitizado = iconv('UTF-8', 'ASCII//TRANSLIT', $titulo);
    $tituloSanitizado = preg_replace('/[^a-zA-Z0-9]+/', '-', trim($tituloSanitizado));
    $tituloSanitizado = strtolower(substr($tituloSanitizado, 0, 50));

    $salaSanitizada = iconv('UTF-8', 'ASCII//TRANSLIT', $salaNome);
    $salaSanitizada = preg_replace('/[^a-zA-Z0-9]+/', '-', trim($salaSanitizada));
    $salaSanitizada = strtolower(substr($salaSanitizada, 0, 50));

    $nomeBase = "agenda-{$tituloSanitizado}-{$salaSanitizada}-id{$idEvento}";
    $nomeBase = substr($nomeBase, 0, 55);

    $nomeSchedulerOn = $nomeBase . "-on";
    $nomeSchedulerOff = $nomeBase . "-off";

    foreach ([$nomeSchedulerOn, $nomeSchedulerOff] as $nome) {
        $queryRemove = (new Query('/system/scheduler/print'))->where('name', $nome);
        $resultado = $client->query($queryRemove)->read();
        if (!empty($resultado)) {
            $id = $resultado[0]['.id'];
            $client->query((new Query('/system/scheduler/remove'))->equal('.id', $id))->read();
            file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] Scheduler {$nome} removido no exclui_evento.php.\n", FILE_APPEND);
        }
    }

    // Opcional: desativar a porta se ainda estiver ativa
    $disablePortQuery = new Query('/interface/print');
    $disablePortQuery->where('default-name', $defaultNamePorta);
    $portas = $client->query($disablePortQuery)->read();

    if (!empty($portas)) {
        $idPorta = $portas[0]['.id'] ?? null;
        $comentarioAtual = $portas[0]['comment'] ?? '';
        if ($idPorta && $comentarioAtual === 'agenda') {
            $disableQuery = (new Query('/interface/set'))
                ->equal('.id', $idPorta)
                ->equal('disabled', 'yes')
                ->equal('comment', '');
            $client->query($disableQuery)->read();
            file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] Porta {$defaultNamePorta} desativada no exclui_evento.php.\n", FILE_APPEND);
        }
    }
// Tenta remover o queue associado
$removeQueueQuery = (new Query('/queue/simple/print'))->where('name', "{$nomeBase}-queue");
$queue = $client->query($removeQueueQuery)->read();

if (!empty($queue)) {
    $idQueue = $queue[0]['.id'];
    $client->query((new Query('/queue/simple/remove'))->equal('.id', $idQueue))->read();
    file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] Queue {$nomeBase}-queue removida no exclui_evento.php.\n", FILE_APPEND);
}

    echo json_encode(['success' => true, 'message' => 'Schedulers removidos e porta desativada se aplicável.']);

} catch (Exception $e) {
    file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] ERRO exclui_evento.php: ".$e->getMessage()."\n", FILE_APPEND);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
