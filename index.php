<?php
session_name('job_sessao');
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}

$usuario = $_SESSION['usuario'];
$tipo = $_SESSION['tipo'] ?? 'comum';
$pagina = $_GET['page'] ?? 'dashboard';

$permitidas = ['dashboard', 'calendario', 'relatorios', 'cadastro', 'admin', 'usuarios', 'clientes', 'salas', 'rbs', 'configuracoes', 'permissoes'];
if (!in_array($pagina, $permitidas)) {
    $pagina = 'dashboard';
}

$titulos = [
    'dashboard' => 'Dashboard',
    'calendario' => 'Agenda de Links',
    'relatorios' => 'Relatórios',
    'admin' => 'Administração',
    'usuarios' => 'Usuários',
    'clientes' => 'Clientes',
    'salas' => 'Salas',
    'rbs' => 'Roteadores (RBs)',
    'configuracoes' => 'Configurações',
    'permissoes' => 'Permissões'
];

if ($tipo === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['cliente_editado'])) {
        $_SESSION['cliente_editado'] = $_POST['cliente_editado'];

        // Salva também o nome do cliente na sessão
        require_once 'conexao.php';
        $id = intval($_POST['cliente_editado']);
        $stmt = $mysqli->prepare("SELECT nome FROM clientes WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($nomeCliente);
        if ($stmt->fetch()) {
            $_SESSION['cliente_editado_nome'] = $nomeCliente;
        }
        $stmt->close();
    }
}


$clienteSelecionado = $_SESSION['cliente_editado'] ?? ($_SESSION['cliente_id'] ?? null);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Principal</title>
    <link href="css/style.css" rel="stylesheet">
    <style>
        :root {
            --laranja: #f58220;
            --fundo-escuro: #2e3a45;
            --cinza-hover: #3b4955;
            --texto-claro: #ecf0f1;
        }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            display: flex;
            min-height: 100vh;
            background-color: #f4f4f4;
        }
        .sidebar {
            width: 240px;
            background-color: var(--fundo-escuro);
            color: var(--texto-claro);
            position: fixed;
            height: 100vh;
            overflow: auto;
            transition: width 0.3s ease;
        }
        .sidebar.collapsed {
            width: 60px;
        }
        .content {
            margin-left: 240px;
            padding: 40px;
            flex: 1;
            transition: margin-left 0.3s ease;
        }
        .content.collapsed {
            margin-left: 60px;
        }
        .section-title {
            font-size: 1.8em;
            color: var(--fundo-escuro);
            border-bottom: 2px solid var(--laranja);
            padding-bottom: 5px;
            margin-bottom: 20px;
        }
        .card {
            background: #fff;
            border-left: 4px solid var(--laranja);
            border-radius: 6px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .menu {
            list-style: none;
            padding-left: 0;
            position: relative;
        }
        .menu li {
            padding: 10px 20px;
            display: flex;
            align-items: center;
        }
        .menu li a {
            color: var(--texto-claro);
            text-decoration: none;
            display: flex;
            align-items: center;
            font-size: 16px;
            width: 100%;
            padding: 8px;
            line-height: 1;
        }
        .menu li a:hover {
            background-color: var(--cinza-hover);
            border-radius: 4px;
        }
        .menu .icon {
            margin-right: 10px;
            display: inline-block;
            width: 24px;
            text-align: center;
            line-height: 1;
        }
        .menu .text {
            display: inline-block;
        }
        .sidebar.collapsed .menu .text {
            display: none;
        }
        .sidebar.collapsed .menu li {
            padding: 10px 0;
            display: flex;
            justify-content: center;
        }
        .sidebar.collapsed .menu li a {
            justify-content: center;
            padding: 8px 0;
            width: 35px;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.8);
        }
        .modal-content {
            background-color: #1a1a1a;
            color: #eee;
            margin: 5vh auto;
            padding: 20px;
            border: 2px solid #0f0;
            border-radius: 10px;
            width: 95%;
            max-width: 1000px;
            font-family: monospace;
            white-space: pre-wrap;
            max-height: 90vh;
            overflow-y: auto;
        }
        .close {
            color: red;
            float: right;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
        }
        iframe {
            background: #111;
            color: #eee;
        }

        /* Logo */
        #logo {
            transition: width 0.3s ease, height 0.3s ease; /* Adiciona transição para altura */
            height: 50px; /* Nova altura base */
        }

        body:not(.collapsed) #logo {
            width: 200px; /* Aumenta o width no estado expandido */
        }

        body.collapsed #logo {
            width: 35px; /* Mantém o width no estado colapsado */
        }

        /* Contêiner do cabeçalho da sidebar */
        .sidebar-header {
            padding: 10px 0;
            text-align: center;
        }

        .sidebar-header .toggle-btn-container {
            position: relative;
            height: 28px;
            margin-bottom: 24px;
        }

        .sidebar.collapsed .sidebar-header .toggle-btn-container {
            height: 28px;
            margin-top: 20px;
            margin-bottom: 20px;
        }

        .sidebar-header .toggle-btn-container button {
            position: absolute;
            top: 0;
            left: 20px;
            padding: 6px 12px;
            font-size: 16px;
            line-height: 1;
            background-color: var(--laranja);
            border: none;
            color: white;
            border-radius: 4px;
            cursor: pointer;
        }

        .sidebar.collapsed .sidebar-header .toggle-btn-container button {
            position: static;
            width: 35px;
            padding: 6px 0;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto;
        }

        /* Media Query para telas menores (≤ 768px) */
        @media (max-width: 768px) {
            body:not(.force-expanded) .sidebar {
                width: 60px;
            }

            body:not(.force-expanded) .content {
                margin-left: 60px;
            }

            body:not(.force-expanded) .menu .text {
                display: none;
            }

            body:not(.force-expanded) .menu li {
                padding: 10px 0;
                display: flex;
                justify-content: center;
            }

            body:not(.force-expanded) .menu li a {
                justify-content: center;
                padding: 8px 0;
                width: 35px;
            }

            body:not(.force-expanded) .sidebar-header .toggle-btn-container {
                height: 28px;
                margin-top: 20px;
                margin-bottom: 20px;
            }

            body:not(.force-expanded) .sidebar-header .toggle-btn-container button {
                position: static;
                width: 35px;
                padding: 6px 0;
                display: flex;
                justify-content: center;
                align-items: center;
                margin: 0 auto;
            }

            body:not(.force-expanded) #logo {
                width: 35px;
            }
        }
		.wizard-modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    justify-content: center;
    align-items: center;
}
.wizard-modal-content {
    background-color: #fff;
    padding: 20px;
    border-radius: 8px;
    width: 90%;
    max-width: 600px;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.wizard-modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: #fff; /* Fundo branco */
    justify-content: center;
    align-items: center;
}
#wizardIframe {
    width: 100%;
    height: 100%;
    border: none;
    background-color: #fff; /* Fundo branco para o iframe */
}
    </style>
</head>
<body>

<?php if ($_SERVER['SERVER_PORT'] == 8888): ?>
<div style="position: fixed; bottom: 0; left: 0; width: 100%; background-color: #ff9800; color: black; padding: 8px 20px; font-weight: bold; font-size: 14px; z-index: 9999; display: flex; justify-content: flex-start; align-items: center; gap: 20px;">
    <div>⚠️ AMBIENTE DE TESTES</div>
<div style="display: flex; gap: 10px;">
    <button type="button" onclick="abrirLogDeploy()" style="background-color: #4CAF50; color: white; padding: 6px 14px; font-size: 13px; border: none; border-radius: 5px; cursor: pointer;">📤 Publicar</button>
	<button type="button" onclick="abrirLogRollback()" style="background-color:#e53935; color:white; padding:6px 14px; font-size:13px; border:none; border-radius:5px; cursor:pointer;">⏪ Rollback</button>
<a href="cronograma_completo.php" target="_blank" style="background-color: #2e3a45; color: white; padding: 6px 14px; font-size: 13px; border: none; border-radius: 5px; text-decoration: none; display: inline-block;">📋 Cronograma</a>
<a href="chamados.php" target="_blank" style="background-color: #1e88e5; color: white; padding: 6px 14px; font-size: 13px; border: none; border-radius: 5px; text-decoration: none; display: inline-block;">📥 Chamados</a>
	<button id="btnBackupTotal" style="margin-left: 10px;" onclick="executarBackupTotal()">Backup total</button>

</div>
	
</div>
<div style="height: 40px;"></div>
<?php endif; ?>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <!-- Logo que vai ser alterada no colapso -->
        <img src="assets/img/logo-jobbox.svg" alt="Logo" id="logo">
        <div class="toggle-btn-container">
            <!-- Botão para colapsar -->
            <button onclick="toggleSidebar()">
                ☰
            </button>
        </div>
        <?php if ($tipo === 'admin'): ?>
            <form method="POST" id="clienteForm" style="margin-top: 10px;">
                <select name="cliente_editado" onchange="document.getElementById('clienteForm').submit()" style="width: 90%; font-size: 12px;">
                    <option value="">-- Cliente --</option>
                    <?php
                    require_once 'conexao.php';
                    $clientes = $mysqli->query("SELECT id, nome FROM clientes WHERE tipo = 'comum' ORDER BY nome");
                    $clienteSelecionado = $_SESSION['cliente_editado'] ?? '';
                    while ($cli = $clientes->fetch_assoc()) {
                        $selected = ($cli['id'] == $clienteSelecionado) ? 'selected' : '';
                        echo "<option value='{$cli['id']}' $selected>{$cli['nome']}</option>";
                    }
                    ?>
                </select>
            </form>
        <?php endif; ?>
    </div>
    <ul class="menu">
        <?php if ($tipo !== 'admin' || ($tipo === 'admin' && $clienteSelecionado)): ?>
            <li><a href="index.php?page=dashboard"><span class="icon">🏠</span><span class="text">Dashboard</span></a></li>
<li><a href="#" onclick="abrirWizardModal(event)"><span class="icon">➕</span><span class="text">Novo Evento</span></a></li>
<li><a href="index.php?page=calendario"><span class="icon">📅</span><span class="text">Agenda de Links</span></a></li>
			<li><a href="index.php?page=relatorios"><span class="icon">📊</span><span class="text">Relatórios</span></a></li>
        <?php endif; ?>
        <?php if ($tipo === 'admin'): ?>
            <li><a href="index.php?page=usuarios"><span class="icon">🧾</span><span class="text">Usuários</span></a></li>
            <li><a href="index.php?page=configuracoes"><span class="icon">🔧</span><span class="text">Configurações</span></a></li>
        <?php endif; ?>
		<?php if ($tipo === 'admin'): ?>
		<li><a href="index.php?page=cadastro"><span class="icon">📝</span><span class="text">Cadastro</span></a></li>
		<?php endif; ?>

        <li><a href="logout.php"><span class="icon">📤</span><span class="text">Sair</span></a></li>
    </ul>
</div>

<div class="content">
    <p style="color: #2c3e50;">Logado como: <strong><?= htmlspecialchars($usuario) ?></strong></p>
    <?php
    if ($tipo === 'admin' && !$clienteSelecionado && in_array($pagina, ['dashboard', 'calendario'])) {
        echo '<p style="color: #c0392b;">Selecione um cliente para acessar esta página.</p>';
    } else {
        echo '<h1 class="section-title">' . ($titulos[$pagina] ?? ucfirst($pagina)) . '</h1>';
        $caminhoPagina = __DIR__ . "/pages/{$pagina}.php";
        if (file_exists($caminhoPagina)) {
            include $caminhoPagina;
        } else {
            echo "<div class='card'>Página não encontrada.</div>";
        }
    }
    ?>
</div>

<!-- Modal de Log de Deploy com botão -->
<div id="logModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="fecharModal()">×</span>
        <strong style="color: #0f0;">Deploy do ambiente de testes</strong><br><br>
        <button onclick="executarDeploy()" style="background:#4CAF50; color:white; border:none; padding:8px 16px; margin-bottom:15px; border-radius:5px; cursor:pointer;">✅ Executar Deploy</button>
        <iframe id="deployFrame" style="width:100%; height:70vh; border:none; background:#111;"></iframe>
    </div>
</div>
<!-- Modal de Log de Rollback -->
<div id="rollbackModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="fecharRollback()">×</span>
    <strong style="color:#f00;">Rollback para última versão</strong><br><br>
    <button onclick="executarRollback()"
            style="background:#e53935;color:white;border:none;padding:8px 16px;margin-bottom:15px;border-radius:5px;cursor:pointer;">
        ⏪ Executar Rollback
    </button>
    <iframe id="rollbackFrame"
            style="width:100%;height:70vh;border:none;background:#111;"></iframe>
  </div>
</div>
<div id="wizardModal" class="wizard-modal">
    <iframe id="wizardIframe" src="" style="width: 100%; height: 100%; border: none;"></iframe>
</div>
<script>
    function abrirLogDeploy() {
        document.getElementById('logModal').style.display = 'block';
        document.getElementById('deployFrame').src = '';
    }

    function executarDeploy() {
        document.getElementById('deployFrame').src = 'teste_exec.php';
    }

    function fecharModal() {
        document.getElementById('logModal').style.display = 'none';
        document.getElementById('deployFrame').src = '';
    }

    window.onclick = function(e) {
        const modal = document.getElementById('logModal');
        if (e.target === modal) fecharModal();
    }

    function isSmallScreen() {
        return window.innerWidth <= 768;
    }

    function collapseSidebar() {
        document.body.classList.add('collapsed');
        document.querySelector('.sidebar').classList.add('collapsed');
        document.querySelector('.content').classList.add('collapsed');
        document.getElementById('logo').src = 'assets/img/logo-jobbox-collapsed.svg';
    }

    function expandSidebar() {
        document.body.classList.remove('collapsed');
        document.querySelector('.sidebar').classList.remove('collapsed');
        document.querySelector('.content').classList.remove('collapsed');
        document.getElementById('logo').src = 'assets/img/logo-jobbox.svg';
    }

    function toggleSidebar() {
        const isCollapsed = document.body.classList.contains('collapsed');
        if (isCollapsed) {
            expandSidebar();
            document.body.classList.add('force-expanded');
        } else {
            collapseSidebar();
            document.body.classList.remove('force-expanded');
        }

        localStorage.setItem('menuCollapsed', document.body.classList.contains('collapsed'));
    }

    function adjustSidebarForScreenSize() {
        const isSmall = isSmallScreen();
        const savedState = localStorage.getItem('menuCollapsed') === 'true';

        if (isSmall && !document.body.classList.contains('force-expanded')) {
            collapseSidebar();
        } else if (!isSmall) {
            if (savedState) {
                collapseSidebar();
            } else {
                expandSidebar();
            }
        }
    }
	
	/* --------- ROLLBACK --------- */
function abrirLogRollback() {
    document.getElementById('rollbackModal').style.display = 'block';
    document.getElementById('rollbackFrame').src = '';
}
function executarRollback() {
    document.getElementById('rollbackFrame').src = 'teste_exec.php?op=rollback';
}
function fecharRollback() {
    document.getElementById('rollbackModal').style.display = 'none';
    document.getElementById('rollbackFrame').src = '';
}


    window.onload = () => {
        adjustSidebarForScreenSize();
    };

    window.addEventListener('resize', () => {
        adjustSidebarForScreenSize();
    });
function abrirWizardModal(event) {
    event.preventDefault(); // Impede o comportamento padrão do link
    console.log('Botão Novo Evento clicado - abrindo modal'); // Depuração
    const modal = document.getElementById('wizardModal');
    const iframe = document.getElementById('wizardIframe');
    iframe.src = 'agenda_nova/wizard.php';
    modal.style.display = 'flex';
}
// Ajustar o evento onclick para incluir o fechamento do wizardModal
window.onclick = function(e) {
    const logModal = document.getElementById('logModal');
    const rollbackModal = document.getElementById('rollbackModal');
    const wizardModal = document.getElementById('wizardModal');
    if (e.target === logModal) fecharModal();
    if (e.target === rollbackModal) fecharRollback();
    if (e.target === wizardModal) fecharWizardModal();
}
function resizeIframe(iframe) {
    iframe.style.height = iframe.contentWindow.document.documentElement.scrollHeight + 'px';
    iframe.style.width = '100%';
}
// Listener para mensagens do iframe (para fechar o modal do wizard)
window.addEventListener('message', function(event) {
    if (event.data === 'fecharModal') {
        document.getElementById('wizardModal').style.display = 'none';
        document.getElementById('wizardIframe').src = ''; // Limpa o src para resetar o iframe
    }
});
</script>

<script>
function executarBackupTotal() {
    if (!confirm("Deseja realmente gerar um backup total?")) return;

    fetch('executar_backup.php')
        .then(res => res.text())
        .then(txt => {
            alert("✅ Backup manual finalizado com sucesso:\n" + txt);
        })
        .catch(err => {
            alert("❌ Erro ao executar o backup: " + err);
        });
}
</script>

</body>
</html>