<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../agendamento/verifica_ativacoes.php';

$cliente_id = $_SESSION['tipo'] === 'admin'
    ? ($_SESSION['cliente_editado'] ?? null)
    : ($_SESSION['cliente_id'] ?? null);

if (!$cliente_id) {
    echo "<p>⚠️ Cliente não selecionado.</p>";
    exit;
}

$agora = date('Y-m-d H:i:s');

// Buscar salas
$querySalas = $conn->prepare("SELECT id, nome FROM salas WHERE cliente_id = ?");
$querySalas->bind_param("i", $cliente_id);
$querySalas->execute();
$resultSalas = $querySalas->get_result();

$salas = [];
while ($row = $resultSalas->fetch_assoc()) {
    $salas[] = $row;
}

if (count($salas) === 0) {
    echo "<div class='section'><h3>Status de Links</h3><p>Nenhuma sala encontrada.</p></div>";
    return;
}

$status_salas = [];
$proximas_ativacoes = [];
$eventos_concluidos = [];

foreach ($salas as $sala) {
    $sala_id = $sala['id'];
    $nome = $sala['nome'];

    // Consulta de status da porta via Mikrotik
    $queryAtual = $conn->prepare("SELECT * FROM eventos WHERE sala_id = ? AND inicio <= ? AND fim >= ? LIMIT 1");
    $queryAtual->bind_param("iss", $sala_id, $agora, $agora);
    $queryAtual->execute();
    $resAtual = $queryAtual->get_result();
    $ativo = $resAtual->fetch_assoc();

    $status = $ativo ? 'Ativa' : 'Inativa';
    $cor = $ativo ? '#28a745' : '#6c757d'; // Mantendo cores ajustadas para melhor contraste

    $status_salas[] = "{$nome} — <strong style='color:{$cor};'>{$status}</strong>";

    // Próxima ativação
    $queryProx = $conn->prepare("SELECT * FROM eventos WHERE sala_id = ? AND inicio > ? ORDER BY inicio LIMIT 1");
    $queryProx->bind_param("is", $sala_id, $agora);
    $queryProx->execute();
    $resProx = $queryProx->get_result();
    $prox = $resProx->fetch_assoc();

    if ($prox) {
        $hora = date('H:i', strtotime($prox['inicio']));
        $proximas_ativacoes[] = "{$nome} — $hora";
    }
}

// Eventos concluídos
$queryConcluidos = $conn->prepare("
    SELECT e.*, s.nome AS sala_nome
    FROM eventos e
    JOIN salas s ON s.id = e.sala_id
    WHERE s.cliente_id = ? AND e.status = 'concluido'
    ORDER BY e.fim DESC
    LIMIT 5
");
$queryConcluidos->bind_param("i", $cliente_id);
$queryConcluidos->execute();
$resConcluidos = $queryConcluidos->get_result();

while ($evento = $resConcluidos->fetch_assoc()) {
    $eventos_concluidos[] = $evento;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status de Links</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #f5f6fa;
            color: #2d3436;
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 15px;
            line-height: 1.5;
        }

        .section {
            background-color: #ffffff;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 12px;
            border: 1px solid #dfe6e9;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .section h3 {
            margin: 0 0 8px;
            font-size: 1.1em;
            color: #2d3436;
            font-weight: 500;
        }

        .section p {
            margin: 0 0 4px;
            font-size: 0.9em;
            color: #2d3436;
        }

        ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        ul li {
            padding: 8px 0;
            border-bottom: 1px solid #dfe6e9;
            font-size: 0.9em;
        }

        ul li:last-child {
            border-bottom: none;
        }

        .event-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9em;
            font-family: 'Roboto', sans-serif;
        }

        .event-table thead {
            background-color: #f7f7f7;
        }

        .event-table th {
            padding: 8px 12px;
            border-bottom: 2px solid #dfe6e9;
            text-align: left;
            font-weight: 500;
            color: #2d3436;
        }

        .event-table td {
            padding: 8px 12px;
            border-bottom: 1px solid #dfe6e9;
            color: #2d3436;
        }

        .event-table tr:last-child td {
            border-bottom: none;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .section {
                padding: 10px;
                margin-bottom: 10px;
            }

            .section h3 {
                font-size: 1em;
            }

            .section p {
                font-size: 0.85em;
            }

            ul li {
                font-size: 0.85em;
                padding: 6px 0;
            }

            .event-table {
                display: block;
            }

            .event-table thead {
                display: none;
            }

            .event-table tbody {
                display: block;
            }

            .event-table tr {
                display: block;
                margin: 10px 0;
                padding: 12px;
                background-color: #f9f9f9;
                border-left: 4px solid #FFA500;
                border-radius: 6px;
                width: 100%;
                box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            }

            .event-table td {
                display: block;
                text-align: left;
                padding: 5px 10px;
                font-size: 0.85em;
            }

            .event-table td::before {
                content: attr(data-label);
                font-weight: bold;
                display: block;
                margin-bottom: 3px;
                color: #666;
            }
        }
    </style>
</head>
<body>
    <div class="section">
        <h3>Status de Links</h3>
        <ul>
            <?php foreach ($status_salas as $linha): ?>
                <li><?= $linha ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="section">
        <h3>Próxima Ativação</h3>
        <ul>
            <?php if (count($proximas_ativacoes) === 0): ?>
                <li>Nenhuma ativação agendada</li>
            <?php else: ?>
                <?php foreach ($proximas_ativacoes as $prox): ?>
                    <li><?= $prox ?></li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </div>

    <div class="section">
        <h3>Eventos Concluídos</h3>
        <?php if (count($eventos_concluidos) === 0): ?>
            <p style="padding: 10px;">Nenhum evento finalizado recentemente.</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="event-table">
                    <thead>
                        <tr>
                            <th>Sala</th>
                            <th>Início</th>
                            <th>Fim</th>
                            <th>Evento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eventos_concluidos as $evento): ?>
                            <tr>
                                <td data-label="Sala"><?= htmlspecialchars($evento['sala_nome']) ?></td>
                                <td data-label="Início"><?= date('d/m/Y H:i', strtotime($evento['inicio'])) ?></td>
                                <td data-label="Fim"><?= date('d/m/Y H:i', strtotime($evento['fim'])) ?></td>
                                <td data-label="Evento"><?= htmlspecialchars($evento['titulo']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>