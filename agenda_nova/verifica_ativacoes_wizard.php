<?php
/**
 * agenda_nova/verifica_ativacoes_wizard.php
 * Scheduler do WIZARD — DRY-RUN com fluxo por VLAN: ativar VLAN_<ID>, mover porta para BRIDGE_<ID> e criar simple queue alvo VLAN_<ID>.
 * NÃO executa na RB ainda — apenas LOGA os comandos que seriam disparados.
 */

declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../conexao.php';
require '/var/www/html/vendor/autoload.php';

// -------------------- CONFIG --------------------
$LOCK_FILE = '/tmp/sgi_verifica_ativacoes_wizard.lock';
$LOG_FILE  = '/tmp/sgi_verifica_ativacoes_wizard_' . date('Ymd') . '.log';
$TOLERANCIA_SEG = 300; // 5 min
$VLAN_MIN = 101;
$VLAN_MAX = 110;

// -------------------- LOG / LOCK / AMBIENTE --------------------
function log_msg(string $msg): void {
    global $LOG_FILE;
    $linha = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $msg);
    file_put_contents($LOG_FILE, $linha, FILE_APPEND);
    if (PHP_SAPI === 'cli') echo $linha;
}
function detectarAmbiente(): string {
    $portaServidor = $_SERVER['SERVER_PORT'] ?? null;
    $env = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? null);
    return ($env === 'teste' || (string)$portaServidor === '8888') ? 'test' : 'prod';
}
function with_lock(callable $fn, string $lockFile): void {
    $h = @fopen($lockFile, 'c');
    if (!$h) { log_msg("ERRO: não abriu lockfile $lockFile"); return; }
    if (!flock($h, LOCK_EX | LOCK_NB)) { log_msg("AVISO: lock em uso, abortando."); return; }
    try { $fn(); } finally { flock($h, LOCK_UN); fclose($h); @unlink($lockFile); }
}

// -------------------- UTIL --------------------
function extrairEther(?string $portaCompleta): ?string {
    if (!$portaCompleta) return null;
    if (trim(strtolower($portaCompleta)) === 'ether2 - isp(claro)') return null; // regra legado
    if (preg_match('/^(ether\d+)/i', $portaCompleta, $m)) return $m[1];
    return null;
}

/** Checa coluna com INFORMATION_SCHEMA (safe p/ prepared) */
function coluna_existe(mysqli $db, string $tabela, string $coluna): bool {
    $sql = "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
    $st = $db->prepare($sql); if (!$st) return false;
    $st->bind_param("ss", $tabela, $coluna);
    $st->execute(); $res = $st->get_result();
    return ($res && $res->num_rows > 0);
}

/** Retorna o primeiro nome de coluna existente dentre as opções */
function pick_col(mysqli $db, string $tabela, array $opcoes): ?string {
    foreach ($opcoes as $c) if (coluna_existe($db, $tabela, $c)) return $c;
    return null;
}

/** Mapeia colunas de eventos (inicio,fim,status,titulo,velocidade,ip_fixo,vlan, email) */
function mapear_eventos_schema(mysqli $db): array {
    $tabela = 'eventos';
    $real = [];
    $select = [];

    // titulo
    $c = pick_col($db, $tabela, ['titulo','nome','titulo_evento']);
    $real['titulo'] = $c; $select[] = $c ? "`$c` AS `titulo`" : "NULL AS `titulo`";

    // inicio/fim (essenciais p/ janela)
    $c = pick_col($db, $tabela, ['inicio','data_inicio','dt_inicio','start']);
    $real['inicio'] = $c; $select[] = $c ? "`$c` AS `inicio`" : "NULL AS `inicio`";

    $c = pick_col($db, $tabela, ['fim','data_fim','dt_fim','end']);
    $real['fim'] = $c; $select[] = $c ? "`$c` AS `fim`" : "NULL AS `fim`";

    // status
    $c = pick_col($db, $tabela, ['status','situacao']);
    $real['status'] = $c; $select[] = $c ? "`$c` AS `status`" : "NULL AS `status`";

// velocidade (no seu schema é velocidade_id e representa Mbps)
$c = pick_col($db, $tabela, ['velocidade_id']);
$real['velocidade_mbps'] = $c;
$select[] = $c ? "`$c` AS `velocidade_mbps`" : "NULL AS `velocidade_mbps`";

    // ip_fixo (opcional)
    $c = pick_col($db, $tabela, ['ip_fixo','ipfixo','usa_ip_fixo']);
    $real['ip_fixo'] = $c; $select[] = $c ? "`$c` AS `ip_fixo`" : "0 AS `ip_fixo`";

    // email (opcional)
    $c = pick_col($db, $tabela, ['email_contato','email','contato_email']);
    $real['email_contato'] = $c; $select[] = $c ? "`$c` AS `email_contato`" : "NULL AS `email_contato`";

    // VLAN (ESSENCIAL p/ novo fluxo)
    $c = pick_col($db, $tabela, ['vlan','vlan_id','id_vlan','vlan_numero']);
    $real['vlan'] = $c; $select[] = $c ? "`$c` AS `vlan`" : "NULL AS `vlan`";

    return ['real' => $real, 'select_sql' => implode(', ', $select)];
}

/** Gera nome de queue a partir do título do evento (sanitizado) */
function gerarNomeQueue(string $titulo, int $vlan): string {
    $t = iconv('UTF-8','ASCII//TRANSLIT',$titulo);
    $t = preg_replace('/[^A-Za-z0-9]+/', '-', $t);
    $t = trim($t, '-');
    if ($t === '') $t = 'Evento';
    // Limita tamanho (RouterOS aceita nomes grandes, mas vamos ser conservadores)
    $t = substr($t, 0, 48);
    return sprintf('%s-VLAN%d', $t, $vlan); // ex.: Congresso-Anual-VLAN101
	// === NOVO: resolve VLAN a partir da tabela eventos_vlan ===
function resolver_vlan_por_evento(mysqli $db, int $eventoId): ?int {
    $sql = "SELECT vlan_id FROM eventos_vlan WHERE evento_id = ? LIMIT 1";
    $st  = $db->prepare($sql);
    if (!$st) { log_msg("⚠️ Falha ao preparar SELECT eventos_vlan: ".$db->error); return null; }
    $st->bind_param("i", $eventoId);
    $st->execute();
    $res = $st->get_result();
    if (!$res || $res->num_rows === 0) return null;
    $row = $res->fetch_assoc();
    if (!isset($row['vlan_id'])) return null;
    $v = (int)$row['vlan_id'];
    return $v > 0 ? $v : null;
}

}

/** Monta os comandos RouterOS (em string) para ATIVAR e DESATIVAR no novo fluxo */
function montarComandosAtivar(array $ctx): array {
    // $ctx: rb_nome, iface_physical (ex.: ether3), iface_label (porta_mikrotik completo), vlan (int), titulo, vel_mbps
    $vlan = (int)$ctx['vlan'];
    $vlanIf = "VLAN_{$vlan}";
    $bridge = "BRIDGE_{$vlan}";
    $ifaceLabel = addslashes($ctx['iface_label']); // nome completo da interface na bridge port
    $queueName = gerarNomeQueue($ctx['titulo'], $vlan);
    $maxLimit = ($ctx['vel_mbps'] && (int)$ctx['vel_mbps'] > 0) ? ((int)$ctx['vel_mbps'])."M/".((int)$ctx['vel_mbps'])."M" : "10M/10M";

    // Ativar VLAN e garantir parâmetros básicos
    $cmdEnableVlan = "/interface vlan set [ find name={$vlanIf} ] disabled=no";
    // Mover porta física para a bridge da VLAN
    $cmdMoveBridge = "/interface bridge port set [ find where interface=\"{$ifaceLabel}\" ] bridge={$bridge} disabled=no";
    // (Opcional) ajustar outros flags padrões do seu exemplo poderiam ser incluídos aqui se necessário
    // Garantir que não exista queue com o mesmo nome; remove se existir e cria
    $cmdDelQueue   = "/queue simple remove [ find where name=\"{$queueName}\" ]";
    $cmdAddQueue   = "/queue simple add name=\"{$queueName}\" target={$vlanIf} max-limit={$maxLimit} queue=default-small/default-small";

    return [$cmdEnableVlan, $cmdMoveBridge, $cmdDelQueue, $cmdAddQueue];
}

function montarComandosDesativar(array $ctx): array {
    $vlan = (int)$ctx['vlan'];
    $vlanIf = "VLAN_{$vlan}";
    $bridge = "BRIDGE_{$vlan}";
    $ifaceLabel = addslashes($ctx['iface_label']);
    $queueName = gerarNomeQueue($ctx['titulo'], $vlan);

    // Remover a queue do evento
    $cmdDelQueue = "/queue simple remove [ find where name=\"{$queueName}\" ]";

    // ⚠️ Retorno de bridge: precisamos combinar com você o destino final.
    // Por segurança, por enquanto apenas LOGAMOS a intenção de mover de volta.
    $cmdMoveBack = "# (planejado) mover interface \"{$ifaceLabel}\" de {$bridge} para BRIDGE_DEFAULT (ajustar no Passo seguinte)";

    // ⚠️ Não desabilitamos a VLAN_<ID> aqui, pois pode haver outro evento usando a mesma VLAN.
    return [$cmdDelQueue, $cmdMoveBack];
}

// -------------------- MAIN --------------------
with_lock(function () use ($TOLERANCIA_SEG, $VLAN_MIN, $VLAN_MAX) {
    global $mysqli;

    $env = detectarAmbiente();
    $agora = new DateTimeImmutable('now');
    log_msg("=== WIZARD scheduler start (env=$env, agora={$agora->format('Y-m-d H:i:s')}) ===");

    // Mapear schema
    $map = mapear_eventos_schema($mysqli);
    $real = $map['real'];
    $SELECT_EVENTOS = $map['select_sql'];

    if (!$real['inicio'] || !$real['fim']) {
        log_msg("❌ eventos: faltam colunas de data 'inicio'/'fim'. Envie o SHOW CREATE TABLE eventos.");
        log_msg("=== WIZARD scheduler end (abortado) ===");
        return;
    }

    // RBs ativas
    $sqlRB = "
        SELECT rb.*
        FROM routerboards rb
        JOIN clientes c ON rb.cliente_id = c.id
        WHERE rb.ativo = 1 AND c.ativo = 1
    ";
    $routerboards = $mysqli->query($sqlRB);
    if (!$routerboards) {
        log_msg("ERRO: falha ao consultar routerboards: " . $mysqli->error);
        return;
    }

    while ($rb = $routerboards->fetch_assoc()) {
        $ipRb = $rb['ip'];

        // Isolamento por ambiente
        if ($env === 'test' && !in_array($ipRb, ['192.1.15.254', '192.168.55.1'])) {
            log_msg("[RB {$rb['nome']}] ⏭️ Ignorado (teste, IP não permitido: $ipRb)");
            continue;
        }
        if ($env === 'prod' && $ipRb === '192.1.15.254') {
            log_msg("[RB {$rb['nome']}] ⏭️ Ignorado (produção, IP de teste)");
            continue;
        }

        // Salas desta RB
        $stmtSalas = $mysqli->prepare("SELECT id, nome, porta_mikrotik FROM salas WHERE cliente_id = ? AND routerboard_id = ?");
        $stmtSalas->bind_param("ii", $rb['cliente_id'], $rb['id']);
        $stmtSalas->execute();
        $resSalas = $stmtSalas->get_result();

        while ($sala = $resSalas->fetch_assoc()) {
            $ifaceShort = extrairEther($sala['porta_mikrotik']);
            if (!$ifaceShort) {
                log_msg("[RB {$rb['nome']}] ⚠️ Sala '{$sala['nome']}' porta inválida: {$sala['porta_mikrotik']}");
                continue;
            }

            $limSup = $agora->modify("+{$TOLERANCIA_SEG} seconds")->format('Y-m-d H:i:s');
            $limInf = $agora->modify("-{$TOLERANCIA_SEG} seconds")->format('Y-m-d H:i:s');

            // Eventos da sala que tocam a janela
            $sqlEventos = "
                SELECT id, $SELECT_EVENTOS
                FROM eventos
                WHERE sala_id = ?
                  AND (
                       (`{$real['inicio']}` <= ? AND `{$real['fim']}` >= ?) OR
                       (`{$real['inicio']}` BETWEEN ? AND ?) OR
                       (`{$real['fim']}` BETWEEN ? AND ?)
                  )
            ";
            $stmtEv = $mysqli->prepare($sqlEventos);
            if (!$stmtEv) { log_msg("ERRO ao preparar SELECT de eventos: " . $mysqli->error); continue; }
            $salaId = (int)$sala['id'];
            $stmtEv->bind_param("issssss", $salaId, $limSup, $limInf, $limInf, $limSup, $limInf, $limSup);
            $stmtEv->execute();
            $evs = $stmtEv->get_result();

            if ($evs->num_rows === 0) {
                log_msg("[RB {$rb['nome']}] [Sala {$sala['nome']} {$ifaceShort}] 📭 Nenhum evento na janela.");
                continue;
            }

            while ($e = $evs->fetch_assoc()) {
                // Datas e status
                $inicio = $e['inicio'] ? new DateTimeImmutable($e['inicio']) : null;
                $fim    = $e['fim']    ? new DateTimeImmutable($e['fim'])    : null;
                $status = strtolower((string)($e['status'] ?? 'agendado'));
				// normaliza seu status do banco
if ($status === 'em andamento') {
    $status = 'ativo';
}

                if (!$inicio || !$fim) {
                    log_msg(sprintf("[RB %s] [Sala %s %s] Ev#%d ⚠️ inicio/fim nulos; verificar schema.", $rb['nome'], $sala['nome'], $ifaceShort, $e['id']));
                    continue;
                }

// VLAN: buscar na tabela eventos_vlan (fonte oficial)
$vlanInt = resolver_vlan_por_evento($mysqli, (int)$e['id']);
if (!$vlanInt || $vlanInt < $VLAN_MIN || $vlanInt > $VLAN_MAX) {
    log_msg(sprintf("[RB %s] [Sala %s %s] Ev#%d '%s' ⚠️ VLAN não encontrada/fora do range em eventos_vlan.",
        $rb['nome'], $sala['nome'], $ifaceShort, $e['id'], $e['titulo'] ?? '(sem titulo)'
    ));
    continue;
}

                $agora = new DateTimeImmutable('now');
                $deveAtivar    = ($inicio <= $agora && $fim > $agora);
                $deveDesativar = ($fim <= $agora);
                $deveAguardar  = ($inicio > $agora);

                // Contexto p/ comandos
                $ctx = [
                    'rb_nome'     => $rb['nome'] ?? '',
                    'iface_short' => $ifaceShort,
                    'iface_label' => $sala['porta_mikrotik'],
                    'vlan'        => $vlanInt,
                    'titulo'      => $e['titulo'] ?? 'Evento',
                    'vel_mbps'    => ($e['velocidade_mbps'] ?? null)
                ];

                if ($deveAtivar) {
                    $cmds = montarComandosAtivar($ctx);
                    log_msg(sprintf(
                        "[WIZARD][ATIVAR][DRY-RUN] RB=%s Sala=%s iface=%s VLAN_%d Ev#%d '%s'",
                        $rb['nome'], $sala['nome'], $ifaceShort, $vlanInt, $e['id'], $ctx['titulo']
                    ));
                    foreach ($cmds as $c) log_msg("  > " . $c);
                    // (No próximo passo, executaremos os comandos na RB em ordem)

                } elseif ($deveDesativar) {
                    $cmds = montarComandosDesativar($ctx);
                    log_msg(sprintf(
                        "[WIZARD][DESATIVAR][DRY-RUN] RB=%s Sala=%s iface=%s VLAN_%d Ev#%d '%s'",
                        $rb['nome'], $sala['nome'], $ifaceShort, $vlanInt, $e['id'], $ctx['titulo']
                    ));
                    foreach ($cmds as $c) log_msg("  > " . $c);

                } else { // Aguardar
                    log_msg(sprintf(
                        "[WIZARD][AGUARDAR] RB=%s Sala=%s iface=%s VLAN_%d Ev#%d '%s' — início futuro",
                        $rb['nome'], $sala['nome'], $ifaceShort, $vlanInt, $e['id'], $ctx['titulo']
                    ));
                }
            }
        }
    }

    log_msg("=== WIZARD scheduler end (dry-run) ===");
}, $LOCK_FILE);

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
    global $LOG_FILE;
    echo "Wizard scheduler disparado (dry-run). Log: {$LOG_FILE}\n";
}
