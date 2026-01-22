<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ini_set('session.name', 'job_sessao');
ini_set('session.cookie_path', '/');
session_start();
require_once 'conexao.php';

$erro = '';
$clientesOptions = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $clienteEditado = $_POST['cliente_editado'] ?? null;

    if (empty($usuario) || empty($senha)) {
        $erro = 'Preencha todos os campos.';
    } else {
        $stmt = $mysqli->prepare("SELECT id, senha, tipo FROM clientes WHERE LOWER(usuario) = LOWER(?)");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            $stmt->bind_result($id, $hash, $tipo);
            $stmt->fetch();

            if (hash('sha256', $senha) === $hash) {
                $_SESSION['cliente_id'] = $id;
                $_SESSION['usuario'] = $usuario;
                $_SESSION['tipo'] = $tipo;
                $_SESSION['permissoes'] = ['ver_dashboard', 'ver_agenda', 'ver_relatorios', 'admin'];

                // Se for admin e tiver selecionado cliente
                if ($tipo === 'admin' && !empty($clienteEditado)) {
                    $_SESSION['cliente_editado'] = $clienteEditado;
                } else {
                    $_SESSION['cliente_editado'] = $id;
                }

                header("Location: index.php");
                exit;
            } else {
                $erro = 'Usuário ou senha inválidos.';
            }
        } else {
            $erro = 'Usuário ou senha inválidos.';
        }

        $stmt->close();
    }
}

// Gera opções do select com base na coluna correta: nome
$result = $mysqli->query("SELECT id, nome FROM clientes ORDER BY nome");
while ($row = $result->fetch_assoc()) {
    $clientesOptions .= "<option value='{$row['id']}'>{$row['nome']}</option>";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Login - joBBox IT</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color: #f5f6fa;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 40px;
        }

        .login-container {
            background-color: #2c3e50;
            padding: 40px 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.08);
            width: 100%;
            max-width: 400px;
            text-align: center;
            margin: 20px;
        }

        .login-container img {
            height: 60px;
            margin-bottom: 25px;
        }

        h2 {
            margin-bottom: 20px;
            color: #ffffff;
            font-weight: 600;
        }

        input[type="text"],
        input[type="password"],
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dcdfe6;
            border-radius: 6px;
            background-color: #f9f9f9;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .password-container {
            position: relative;
        }

        .password-container input {
            padding-right: 40px;
        }

        .password-container .toggle-password {
            position: absolute;
            top: 11px;
            right: 12px;
            cursor: pointer;
            font-size: 16px;
            color: #888;
        }

        #cliente-select { display: none; }

        button {
            background-color: #f47c1f;
            color: white;
            border: none;
            border-radius: 25px;
            padding: 12px;
            width: 100%;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button:hover { background-color: #d96816; }

        .erro {
            color: #ff7f7f;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .powered-by-chatgpt {
            position: fixed;
            bottom: 10px;
            right: 15px;
            font-size: 11px;
            color: #999;
            font-style: italic;
            z-index: 100;
        }

        @media (max-width: 480px) {
            .login-container { padding: 30px 20px; }
            h2 { font-size: 18px; }
            button { font-size: 14px; }
        }
    </style>
</head>
<body>

<?php if ($_SERVER['SERVER_PORT'] == 8888): ?>
    <div style="position: fixed; top: 0; left: 0; width: 100%; background-color: #ff9800; color: black; padding: 8px 20px; text-align: center; font-weight: bold; font-size: 14px; z-index: 9999;">
        ⚠️ AMBIENTE DE TESTES - Nenhuma alteração aqui afeta o sistema oficial ⚠️
    </div>
    <div style="height: 40px;"></div>
<?php endif; ?>

<div class="login-container">
    <img src="assets/img/logo-jobbox.svg" alt="JobBox IT">
    <h2>Acesse sua conta</h2>

    <?php if (!empty($erro)): ?>
        <div class="erro"><?= $erro ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="text" name="usuario" id="usuario" placeholder="Usuário" required>

        <div class="password-container">
            <input type="password" name="senha" id="senha" placeholder="Senha" required>
            <span class="toggle-password" onclick="togglePassword()">👁️</span>
        </div>

        <div id="cliente-select">
            <select name="cliente_editado">
                <option value="">Selecione o cliente</option>
                <?= $clientesOptions ?>
            </select>
        </div>

        <button type="submit">Entrar</button>
    </form>

    <hr style="margin: 30px 0; border: none; border-top: 1px solid #444;">

    <div style="font-size: 13px; color: #ccc;">
        <div style="margin-bottom: 10px;">
            <a href="https://linktr.ee/jobboxit" target="_blank" style="color: #ccc; margin: 0 10px; text-decoration: none;">Contato</a>
        </div>
        <div>
            <a href="https://jobboxit.com.br" target="_blank" style="color: #70e000; text-decoration: none;">jobboxit.com.br</a>
        </div>
    </div>
</div>

<div class="powered-by-chatgpt">joBBox IT Soluções Tecnológicas LTDA.</div>

<script>
    function togglePassword() {
        const senhaInput = document.getElementById("senha");
        const type = senhaInput.getAttribute("type") === "password" ? "text" : "password";
        senhaInput.setAttribute("type", type);
    }

    document.getElementById("usuario").addEventListener("blur", function () {
        const campoCliente = document.getElementById("cliente-select");
        if (this.value.toLowerCase() === "jobbox") {
            campoCliente.style.display = "block";
        } else {
            campoCliente.style.display = "none";
        }
    });
</script>
</body>
</html>
