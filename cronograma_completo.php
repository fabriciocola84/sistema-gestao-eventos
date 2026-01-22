<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$mysqli = new mysqli("localhost", "jobbox", "Job@2023", "job_links_teste");
if ($mysqli->connect_errno) {
    die("Erro ao conectar: " . $mysqli->connect_error);
}

$mysqli->query("INSERT IGNORE INTO cronograma_detalhado (id) VALUES (1)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [];
    $values = [];
    for ($i = 1; $i <= 8; $i++) {
        for ($j = 1; $j <= 6; $j++) {
            $key = "etapa{$i}_{$j}";
            $fields[] = "$key = ?";
            $values[] = isset($_POST[$key]) ? 1 : 0;
        }
    }
    $stmt = $mysqli->prepare("UPDATE cronograma_detalhado SET " . implode(",", $fields) . " WHERE id = 1");
    $stmt->bind_param(str_repeat("i", count($values)), ...$values);
    $stmt->execute();
    $stmt->close();
}

$result = $mysqli->query("SELECT * FROM cronograma_detalhado WHERE id = 1");
$status = $result->fetch_assoc();
$mysqli->close();

function checked($key, $status) {
    return isset($status[$key]) && $status[$key] ? "checked" : "";
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cronograma de Desenvolvimento</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            background: #e8ebf0;
        }
        h1 {
            text-align: center;
            color: #ffffff;
            background-color: #1c2a38;
            padding: 20px;
            border-radius: 8px;
        }
        h2 {
            color: #1c2a38;
            margin-top: 30px;
        }
        .etapa, .subetapa {
            background-color: #1c2a38;
            color: #ffffff;
            padding: 10px 15px;
            margin: 10px 0;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }
        .subetapa { margin-left: 20px; border-left: 4px solid #007acc; }
        .subetapa.checked {
            background-color: #2d3e50;
            border-left: 4px solid #ff6600;
        }
        .checkbox { display: inline-block; margin-right: 10px; }
        button.copy-btn {
            float: right;
            padding: 3px 8px;
            font-size: 12px;
            cursor: pointer;
        }
        .progress {
            margin: 20px auto 30px;
            background: #ddd;
            height: 25px;
            border-radius: 5px;
            overflow: hidden;
            max-width: 600px;
        }
        .progress-bar {
            height: 100%;
            background: #ff6600;
            color: #fff;
            text-align: center;
            line-height: 25px;
            transition: width 0.4s ease-in-out;
            font-weight: bold;
        }
    </style>

    <script>
        // Função de cópia compatível com HTTP
        function copiarTexto(texto) {
            const input = document.createElement('textarea');
            input.value = texto;
            document.body.appendChild(input);
            input.select();
            try {
                const sucesso = document.execCommand('copy');
                alert(sucesso ? "Texto copiado!" : "Erro ao copiar.");
            } catch (err) {
                alert("Erro ao copiar: " + err);
            }
            document.body.removeChild(input);
        }

        // Atualiza o estilo de checkboxes marcados
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('input[type=checkbox]').forEach(function (cb) {
                const parent = cb.closest('.subetapa');
                if (cb.checked) {
                    parent.classList.add('checked');
                }
                cb.addEventListener('change', function () {
                    if (cb.checked) {
                        parent.classList.add('checked');
                    } else {
                        parent.classList.remove('checked');
                    }
                });
            });
        });
    </script>
</head>

<body>
<h1>Cronograma de Desenvolvimento</h1>
<?php
$total = 0;
$concluidos = 0;
foreach (range(1, 8) as $i) {
    foreach (range(1, 6) as $j) {
        $key = "etapa{$i}_{$j}";
        if (isset($status[$key])) {
            $total++;
            if ($status[$key]) $concluidos++;
        }
    }
}
$percent = $total > 0 ? intval(($concluidos / $total) * 100) : 0;
echo '<form method="post"><div style="display: flex; justify-content: space-between; align-items: center; max-width: 600px; margin: 20px auto 30px;">
    <div class="progress" style="flex-grow: 1; margin-right: 10px;">
        <div class="progress-bar" style="width:' . $percent . '%">' . $percent . '% concluído</div>
    </div>
    <button type="submit" style="padding: 8px 16px; font-size: 14px; background-color: #ff6600; color: white; border: none; border-radius: 5px; cursor: pointer;">
        Salvar Progresso
    </button>
</div>';
?>
<form method="post">
<?php
$etapas = [
    1 => ["Estrutura Base e Login", [
        "Criar banco e tabelas principais",
        "Implementar tela de login",
        "Autenticar por tipo de usuário",
        "Redirecionar e iniciar sessão",
        "Proteger rotas com sessão"
    ]],
    2 => ["Integração do Calendário por Sala", [
        "Criar tabela de eventos",
        "Instalar/configurar FullCalendar",
        "Carregar eventos por cliente",
        "Menu lateral com salas",
        "Modal de criação/edição",
        "Salvar evento via AJAX"
    ]],
    3 => ["Integração com Mikrotik (RB)", [
        "Instalar biblioteca API PHP",
        "Cadastrar RB e vincular portas",
        "Testar comunicação com RB",
        "Ativar/desativar porta por horário",
        "Agendamento automático"
    ]],
    4 => ["Aprovação de Eventos por E-mail", [
        "Campo de e-mail e descrição",
        "Enviar e-mail com aceitar/recusar",
        "Criar página de aceite com token",
        "Atualizar status do evento",
        "Enviar e-mail final de confirmação"
    ]],
    5 => ["Sinalização Digital (Painel por Sala)", [
        "Gerar URL pública por sala",
        "Criar layout do painel",
        "Exibir evento atual",
        "Configurar modo quiosque"
    ]],
    6 => ["Cadastro de Ativos", [
        "Criar tabelas (RB, G-box, Projetores)",
        "Vincular RB e portas às salas",
        "Cadastrar G-boxOne por sala",
        "Cadastrar projetores (serial/IR)",
        "Interface de gestão de ativos"
    ]],
    7 => ["Integração G-boxOne + Projetores", [
        "Firmware básico Arduino",
        "Ligar/desligar via comando",
        "Selecionar entrada HDMI",
        "Coletar tempo de uso",
        "Monitorar temperatura"
    ]],
    8 => ["Relatórios Gerais", [
        "Página com filtros por período",
        "Relatórios por cliente e sala",
        "Relatórios por recurso",
        "Exportar PDF/CSV",
        "Relatório geral (admin)"
    ]],
];

foreach ($etapas as $etapa_id => [$titulo, $subs]) {
    echo "<div class='etapa'><h2>Etapa $etapa_id: $titulo</h2>";
    foreach ($subs as $index => $sub) {
        $sub_id = $index + 1;
        $key = "etapa{$etapa_id}_{$sub_id}";
        $texto = "Etapa {$etapa_id}.{$sub_id} – $sub";
        $classe = !empty($status[$key]) ? "subetapa checked" : "subetapa";
        echo "<div class='$classe'>
                <label class='checkbox'><input type='checkbox' name='$key' " . checked($key, $status) . "> {$etapa_id}.{$sub_id} – $sub</label>
                <button type='button' class='copy-btn' onclick=\"copiarTexto(this.getAttribute('data-texto'))\" data-texto=\"" . htmlspecialchars($texto, ENT_QUOTES) . "\">📋 Copiar</button>
              </div>";
    }
    echo "</div>";
}
?>
</form>
</body>
</html>
