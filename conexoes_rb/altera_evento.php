<?php
// conexoes_rb/altera_evento.php

require_once __DIR__ . '/../conexao.php';
require '/var/www/html/vendor/autoload.php';

date_default_timezone_set('America/Sao_Paulo');

use RouterOS\Client;
use RouterOS\Query;

$porta = $_SERVER['SERVER_PORT'] ?? null;
$logDir = ($porta == 8888) ? '/var/www/teste/tmp/' : '/var/www/html/tmp/';

function sanitizeName($string) {
    $string = iconv('UTF-8', 'ASCII//TRANSLIT', $string);
    $string = preg_replace('/[^a-zA-Z0-9]+/', '-', trim($string));
    return strtolower(substr($string, 0, 50));
}

$data = json_decode(file_get_contents('php://input'), true);

$idEvento = intval($data['id_evento'] ?? 0);
$velocidadeId = intval($data['velocidade_id'] ?? 0);
$limiteDownload = '';
$limiteUpload = '';

if ($velocidadeId > 0) {
    $stmt = $mysqli->prepare("SELECT download, upload FROM velocidades_link WHERE id = ?");
    $stmt->bind_param("i", $velocidadeId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    if ($res) {
$limiteDownload = strtoupper(trim($res['download']));
$limiteUpload = strtoupper(trim($res['upload']));

// Corrige "10mb", "10MB", etc → para "10M"
$limiteDownload = str_ireplace('MB', 'M', $limiteDownload);
$limiteUpload = str_ireplace('MB', 'M', $limiteUpload);

// Se ainda for número puro, adiciona "M"
if (is_numeric($limiteDownload)) {
    $limiteDownload .= "M";
}
if (is_numeric($limiteUpload)) {
    $limiteUpload .= "M";
}
    }
}

$titulo = $data['titulo_evento'] ?? '';
$salaNome = $data['sala_nome'] ?? '';
$defaultNamePorta = $data['default_name_porta'] ?? '';
$dataInicio = $data['data_inicio'] ?? '';
$horaInicio = $data['hora_inicio'] ?? '';
$dataFim = $data['data_fim'] ?? '';
$horaFim = $data['hora_fim'] ?? '';

$ip = $data['ip_rb'] ?? '';
$usuario = $data['usuario_rb'] ?? '';
$senha = $data['senha_rb'] ?? '';
$portaApi = intval($data['porta_api_rb'] ?? 8728);

file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] Recebido POST para altera_evento: ".json_encode($data)."\n", FILE_APPEND);

try {
    $client = new Client([
        'host' => $ip,
        'user' => $usuario,
        'pass' => $senha,
        'port' => $portaApi,
        'timeout' => 10,
    ]);

    $tituloSanitizado = sanitizeName($titulo);
    $salaSanitizada = sanitizeName($salaNome);
    $nomeBase = "agenda-{$tituloSanitizado}-{$salaSanitizada}-id{$idEvento}";
    $nomeBase = substr($nomeBase, 0, 55);

    $nomeSchedulerOn = $nomeBase . "-on";
    $nomeSchedulerOff = $nomeBase . "-off";

    $agora = time();
    $inicioTimestamp = strtotime("{$dataInicio} {$horaInicio}:00");
    $fimTimestamp = strtotime("{$dataFim} {$horaFim}:00");

    foreach ([$nomeSchedulerOn, $nomeSchedulerOff] as $nome) {
        $queryRemove = (new Query('/system/scheduler/print'))->where('name', $nome);
        $resultado = $client->query($queryRemove)->read();
        if (!empty($resultado)) {
            $id = $resultado[0]['.id'];
            $client->query((new Query('/system/scheduler/remove'))->equal('.id', $id))->read();
            file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] Scheduler {$nome} removido.\n", FILE_APPEND);
        }
    }

    if ($inicioTimestamp > $agora) {
        $disablePortQuery = new Query('/interface/print');
        $disablePortQuery->where('default-name', $defaultNamePorta);
        $portas = $client->query($disablePortQuery)->read();
		$removeQueue = new Query('/queue/simple/print');
		$removeQueue->where('name', "{$nomeBase}-queue");
		$queues = $client->query($removeQueue)->read();

if (!empty($queues)) {
    $queueId = $queues[0]['.id'];
    $client->query((new Query('/queue/simple/remove'))->equal('.id', $queueId))->read();
    file_put_contents($logDir . 'scheduler_debug.log', "[" . date('Y-m-d H:i:s') . "] Queue {$nomeBase}-queue removida junto com desativação da porta.\n", FILE_APPEND);
}

        if (!empty($portas)) {
            $idPorta = $portas[0]['.id'] ?? null;
            $comentarioAtual = $portas[0]['comment'] ?? '';
            if ($idPorta && $comentarioAtual === 'agenda') {
                $disableQuery = (new Query('/interface/set'))
                    ->equal('.id', $idPorta)
                    ->equal('disabled', 'yes')
                    ->equal('comment', '');
                $client->query($disableQuery)->read();
                file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] Porta {$defaultNamePorta} desativada imediatamente.\n", FILE_APPEND);
            } else {
                file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] Porta {$defaultNamePorta} NÃO desativada (comentário diferente de 'agenda').\n", FILE_APPEND);
            }
        }
    }

    if ($inicioTimestamp <= $agora) {
        $inicioTimestamp = $agora + 15;
    } else {
        $inicioTimestamp += 15;
    }

$onEvent = <<<SCRIPT
:local alvo "{$defaultNamePorta}";
:foreach i in=[/interface find where default-name=\$alvo] do={
    :local portaName [/interface get \$i name];
    /interface set \$i disabled=no comment="agenda";
    :if ([:len [/queue simple find name="{$nomeBase}-queue"]] > 0) do={
        /queue simple remove [find name="{$nomeBase}-queue"];
    };
    :if ([:len [/queue simple find name="{$nomeBase}-queue"]] = 0) do={
		/queue simple add name="{$nomeBase}-queue" target=\$portaName max-limit={$limiteDownload}/{$limiteUpload} priority=1/1 comment="agenda";
    };
}
SCRIPT;
$offEvent = ":local alvo \"{$defaultNamePorta}\"; 
:foreach i in=[/interface find where default-name=\$alvo] do={ 
    :if ([/interface get \$i comment] = \"agenda\") do={ 
        /interface set \$i disabled=yes comment=\"\" 
    } 
};
:if ([:len [/queue simple find name=\"{$nomeBase}-queue\"]] > 0) do={
    /queue simple remove [find name=\"{$nomeBase}-queue\"]
};
/system scheduler remove [find name=\"{$nomeSchedulerOn}\"];
/system scheduler remove [find name=\"{$nomeSchedulerOff}\"];";

    $client->query((new Query('/system/scheduler/add'))
        ->equal('name', $nomeSchedulerOn)
        ->equal('start-date', date('Y-m-d', $inicioTimestamp))
        ->equal('start-time', date('H:i:s', $inicioTimestamp))
        ->equal('on-event', $onEvent)
        ->equal('policy', 'read,write,policy,test')
    )->read();

    $client->query((new Query('/system/scheduler/add'))
        ->equal('name', $nomeSchedulerOff)
        ->equal('start-date', date('Y-m-d', $fimTimestamp))
        ->equal('start-time', date('H:i:s', $fimTimestamp))
        ->equal('on-event', $offEvent)
        ->equal('policy', 'read,write,policy,test')
    )->read();

    echo json_encode(['success' => true, 'message' => 'Schedulers atualizados com sucesso.']);

} catch (Exception $e) {
    file_put_contents($logDir . 'scheduler_debug.log', "[".date('Y-m-d H:i:s')."] ERRO altera_evento.php: ".$e->getMessage()."\n", FILE_APPEND);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
