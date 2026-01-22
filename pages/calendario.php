<?php
session_name('job_sessao');
session_start();

if (!isset($_SESSION['usuario']) || !isset($_SESSION['cliente_id'])) {
    header("Location: /login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendamento de Salas</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css" rel="stylesheet">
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

        #modalBackdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 90;
            display: none;
        }

        #modalEvento {
            display: none;
            position: fixed;
            top: 50%;
            left: calc(50% + 125px);
            transform: translate(-50%, -50%);
            width: 90%;
            max-width: 1000px;
            max-height: 90vh;
            padding: 20px;
            background-color: #ffffff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            z-index: 91;
        }

        #modalEvento h3 {
            color: #2d3436;
            font-size: 1.3em;
            margin: 0 0 15px;
            font-weight: 500;
        }

        .form-row {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .form-row .form-group {
            flex: 1;
            min-width: 280px;
        }

        .form-group {
            margin-bottom: 10px;
        }

        label {
            display: block;
            margin-bottom: 3px;
            font-size: 0.9em;
            color: #2d3436;
            font-weight: 400;
        }

        input[type="text"],
        input[type="email"],
        input[type="date"],
        input[type="time"],
        select,
        textarea {
            width: 100%;
            padding: 6px;
            border-radius: 4px;
            border: 1px solid #e2e8f0;
            font-size: 0.9em;
            background-color: #fff;
            color: #2d3436;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }

        input[type="date"],
        input[type="time"] {
            width: auto;
            height: 30px;
            padding: 3px 6px;
        }

        input[type="date"]::-webkit-calendar-picker-indicator,
        input[type="time"]::-webkit-calendar-picker-indicator {
            opacity: 1;
            cursor: pointer;
        }

        textarea {
            resize: vertical;
            height: 80px;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="date"]:focus,
        input[type="time"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #2c3e50;
            box-shadow: 0 0 0 1px rgba(44, 62, 80, 0.1);
        }

        .btn {
            padding: 5px 10px;
            font-size: 0.85em;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s;
            color: #ffffff;
            background-color: #2c3e50;
        }

        .btn:hover {
            background-color: #34495e;
        }

        .btn-secondary {
            background-color: #636e72;
        }

        .btn-secondary:hover {
            background-color: #7f8c8d;
        }

        .button-group {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }

        #calendar {
            max-width: 1000px;
            margin: 0 auto;
            background: #ffffff;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .fc-day-disabled {
            background-color: #e0e0e0 !important;
            cursor: not-allowed;
            pointer-events: none;
            opacity: 0.6;
        }

        .linha-horario {
            display: flex;
            gap: 6px;
            align-items: center;
            margin-top: 4px;
        }

        .linha-data {
            margin-top: 4px;
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .ajuste-data-wrapper {
            flex-direction: column;
            align-items: flex-start;
            margin-top: 4px;
        }

        .data-com-botoes {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .fc .fc-event {
            font-size: 10px;
            padding: 1px 3px;
            line-height: 1.1;
            border-radius: 4px;
            margin: 1px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .fc-daygrid-day-frame {
            padding: 2px !important;
        }

        .fc .fc-event:focus {
            outline: none;
            box-shadow: none;
        }

        @media (max-width: 600px) {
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

            #modalEvento {
                padding: 15px;
                max-height: 85vh;
                left: 50%;
            }

            #modalEvento h3 {
                font-size: 1.2em;
                margin-bottom: 12px;
            }

            label, input, select, textarea, button {
                font-size: 0.85em;
            }

            input[type="text"],
            input[type="email"],
            input[type="date"],
            input[type="time"],
            select,
            textarea {
                padding: 5px;
            }

            input[type="date"],
            input[type="time"] {
                height: 26px;
                padding: 2px 5px;
            }

            .btn {
                padding: 5px 8px;
                font-size: 0.8em;
            }
        }

        @media (max-width: 480px) {
            #calendar {
                padding: 10px;
                font-size: 14px;
                min-width: 100%;
            }

            .fc-toolbar-title {
                font-size: 16px !important;
            }

            .fc .fc-button {
                padding: 6px 8px;
                font-size: 14px;
            }

            .fc-daygrid-day-frame {
                padding: 4px !important;
            }

            .fc .fc-event {
                font-size: 12px;
                padding: 2px 4px;
                line-height: 1.2;
            }

            .fc-timegrid-slot {
                height: 2em !important; /* Aumenta a altura das slots de tempo */
            }

            .fc-timegrid-slot-label {
                font-size: 12px;
            }

            #modalEvento {
                width: 85vw;
                padding: 12px;
                max-height: 75vh;
                overflow-y: auto;
                font-size: 14px;
                top: 50%;
                transform: translate(-50%, -50%);
            }

            .form-row {
                flex-direction: column;
            }

            .form-row .form-group {
                min-width: 100%;
            }

            .linha-horario,
            .data-com-botoes {
                gap: 5px;
            }

            input[type="date"],
            input[type="time"] {
                width: 100px;
                height: 24px;
                font-size: 13px;
            }

            .btn {
                width: 100%;
                padding: 6px;
                font-size: 0.8em;
            }

            .button-group {
                flex-direction: column;
                gap: 6px;
            }
        }
    </style>
</head>
<body>
<div class="section">
    <h3>Agendamento de Salas</h3>
    <h2 id="mesReferencia" style="margin: 0 0 10px 2px; font-size: 1.2em; color: #2d3436;"></h2>
    <div id="calendar"></div>
</div>

    <div id="modalBackdrop"></div>
    <div id="modalEvento">
        <h3 id="modalTitulo">Novo Evento</h3>
        <form id="formEvento">
		<div id="etapa1">
    <h3>Etapa 1 – Título, Data e Hora</h3>
            <input type="hidden" name="id" id="eventoId">

            <div class="form-row">
                <div class="form-group">
                    <label for="titulo">Título:</label>
                    <input type="text" name="titulo" id="titulo" required>
                </div>

                <div class="form-group">
                    <label for="sala_id">Sala:</label>
                    <select name="sala_id" id="sala_id" required>
                        <option value="" disabled selected>Selecionar sala</option>
                        <?php
                        require_once __DIR__ . '/../conexao.php';
                        $clienteId = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;

                        if ($clienteId) {
                            $salas = $mysqli->query("SELECT id, nome FROM salas WHERE cliente_id = $clienteId ORDER BY nome");
                            while ($sala = $salas->fetch_assoc()) {
                                echo "<option value='{$sala['id']}'>{$sala['nome']}</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Início:</label>
                    <div class="linha-data">
                        <label for="data_inicio">Data Início:</label>
                        <input type="date" id="data_inicio" name="data_inicio" readonly>
                    </div>
                    <div class="linha-horario">
                        <button type="button" class="btn ajusteHora" data-target="inicio" data-valor="-10">−</button>
                        <input type="time" name="inicio" id="inicio" required>
                        <button type="button" class="btn ajusteHora" data-target="inicio" data-valor="10">+</button>
                        <button type="button" id="btnAgora" class="btn btn-agora">Agora</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Fim:</label>
                    <div class="linha-horario">
                        <button type="button" class="btn ajusteHora" data-target="fim" data-valor="-10">−</button>
                        <input type="time" name="fim" id="fim" required>
                        <button type="button" class="btn ajusteHora" data-target="fim" data-valor="10">+</button>
                    </div>
                    <div class="linha-horario ajuste-data-wrapper">
                        <label for="data_fim">Data Fim:</label>
                        <div class="data-com-botoes">
                            <button type="button" class="btn ajusteData" data-valor="-1">−</button>
                            <input type="date" name="data_fim" id="data_fim" required>
                            <button type="button" class="btn ajusteData" data-valor="1">+</button>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="velocidade_id">Velocidade do Link:</label>
                    <select name="velocidade_id" id="velocidade_id" required>
                        <option value="" disabled selected>-- Selecionar Velocidade --</option>
                        <?php
                        require_once __DIR__ . '/../conexao.php';
                        $clienteId = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;

                        if ($clienteId) {
                            $stmt = $mysqli->prepare("SELECT id, download, upload FROM velocidades_link WHERE cliente_id = ?");
                            $stmt->bind_param("i", $clienteId);
                            $stmt->execute();
                            $res = $stmt->get_result();
                            while ($vel = $res->fetch_assoc()) {
                                echo "<option value='{$vel['id']}'>{$vel['download']} / {$vel['upload']}</option>";
                            }
                            $stmt->close();
                        }
                        ?>
                    </select>
                </div>
            </div>

            <?php
            $exibirCamposEmail = $_SESSION['tipo'] === 'admin';
            ?>

            <div class="form-group" style="<?= $exibirCamposEmail ? '' : 'display:none;' ?>">
                <label for="email_contato">E-mail de Contato:</label>
                <input type="email" name="email_contato" id="email_contato">
            </div>

            <div class="form-group" style="<?= $exibirCamposEmail ? '' : 'display:none;' ?>">
                <label for="descricao_evento">Descrição do Evento:</label>
                <textarea name="descricao_evento" id="descricao_evento" maxlength="500" placeholder="Descreva o evento (opcional)"></textarea>
            </div>
			
<div id="bloco_wifi" class="mt-3">
    <h4 style="margin-top:15px;">Configuração de Wi-Fi (opcional)</h4>
    <div class="form-group">
        <label>
            <input type="checkbox" id="wifi_ativo" name="wifi_ativo">
            Ativar Wi-Fi para este evento
        </label>
    </div>

    <div id="campos_wifi" style="display: none;">
        <div class="form-group">
            <label for="ssid">Nome da Rede (SSID):</label>
            <input type="text" id="ssid" name="ssid" class="form-control">
        </div>

        <div class="form-group">
            <label for="senha_wifi">Senha do Wi-Fi:</label>
            <input type="text" id="senha_wifi" name="senha_wifi" class="form-control">
        </div>
    </div>
</div>

            <div class="button-group">
                <button type="submit" id="btnSalvar" class="btn">Salvar</button>
                <button type="button" id="btnExcluir" class="btn-secondary" style="display:none">Excluir</button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
    <script>
        const usuarioAdmin = <?= ($_SESSION['tipo'] === 'admin') ? 'true' : 'false' ?>;
    </script>
    <script defer src="js/calendario.js"></script>
</body>
</html>