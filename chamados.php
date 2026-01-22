<?php
session_name('job_sessao');
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/conexao.php';

$cliente_id = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;
$tipo = $_SESSION['tipo'] ?? 'comum';

if (!$cliente_id) {
    echo "<div style='padding: 20px;'>Cliente não definido.</div>";
    exit;
}

// Atualização de status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_id'], $_POST['novo_status'])) {
    $idChamado = intval($_POST['atualizar_id']);
    $novoStatus = $_POST['novo_status'];
    if (in_array($novoStatus, ['aberto', 'em andamento', 'resolvido'])) {
        $stmt = $mysqli->prepare("UPDATE chamados SET status = ? WHERE id = ? AND cliente_id = ?");
        $stmt->bind_param('sii', $novoStatus, $idChamado, $cliente_id);
        $stmt->execute();
    }
}

// Exclusão de chamado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir_id'])) {
    $idExcluir = intval($_POST['excluir_id']);
    $stmt = $mysqli->prepare("DELETE FROM chamados WHERE id = ? AND cliente_id = ? AND status = 'aberto'");
    $stmt->bind_param('ii', $idExcluir, $cliente_id);
    $stmt->execute();
}

// Novo chamado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['titulo'], $_POST['descricao']) && !isset($_POST['atualizar_id'])) {
    $titulo = trim($_POST['titulo']);
    $descricao = trim($_POST['descricao']);
    if ($titulo && $descricao) {
        $stmt = $mysqli->prepare("INSERT INTO chamados (cliente_id, titulo, descricao) VALUES (?, ?, ?)");
        $stmt->bind_param('iss', $cliente_id, $titulo, $descricao);
        $stmt->execute();
    }
}

// Listar chamados
$chamados = [];
$stmt = $mysqli->prepare("SELECT id, titulo, descricao, status, criado_em FROM chamados WHERE cliente_id = ? ORDER BY criado_em DESC");
$stmt->bind_param('i', $cliente_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $chamados[] = $row;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>📥 Chamados</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f4f4;
        }
        header {
            background: #2e3a45;
            color: #fff;
            padding: 16px 32px;
            font-size: 20px;
            font-weight: bold;
        }
        main {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 16px;
        }
        input[type="text"], textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-family: inherit;
            font-size: 14px;
        }
        textarea {
            height: 100px;
            resize: vertical;
        }
        button {
            background: #f58220;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        .chamado {
            margin-bottom: 20px;
            border-left: 5px solid #007bff;
            padding-left: 15px;
        }
        .status {
            font-size: 13px;
            font-weight: bold;
            display: inline-block;
            margin-top: 8px;
        }
        .aberto { color: #28a745; }
        .em-andamento { color: #e67e22; }
        .resolvido { color: #7f8c8d; }
    </style>
</head>
<body>
    <header>📥 Chamados</header>
    <main>
        <div class="card">
            <h3>Abrir Novo Chamado</h3>
            <form method="post">
                <div class="form-group">
                    <label for="titulo">Título:</label>
                    <input type="text" id="titulo" name="titulo" required>
                </div>
                <div class="form-group">
                    <label for="descricao">Descrição:</label>
                    <textarea id="descricao" name="descricao" required></textarea>
                </div>
                <button type="submit">Abrir Chamado</button>
            </form>
        </div>

        <div class="card">
            <h3>Meus Chamados</h3>
            <?php if (empty($chamados)): ?>
                <p>Nenhum chamado encontrado.</p>
            <?php else: ?>
                <?php foreach ($chamados as $c): ?>
                    <div class="chamado">
                        <strong><?= htmlspecialchars($c['titulo']) ?></strong><br>
                        <small><?= date('d/m/Y H:i', strtotime($c['criado_em'])) ?></small><br>
                        <div><?= nl2br(htmlspecialchars($c['descricao'])) ?></div>

                        <div class="status <?= str_replace(' ', '-', $c['status']) ?>">
                            <?= ucfirst($c['status']) ?>
                            <?php
                                $fluxo = [
                                    'aberto' => ['proximo' => 'em andamento', 'anterior' => null],
                                    'em andamento' => ['proximo' => 'resolvido', 'anterior' => 'aberto'],
                                    'resolvido' => ['proximo' => null, 'anterior' => 'em andamento']
                                ];
                                $idChamado = $c['id'];
                                $atual = $c['status'];
                                $prox = $fluxo[$atual]['proximo'];
                                $voltar = $fluxo[$atual]['anterior'];
                            ?>
                            <?php if ($tipo === 'admin'): ?>
                                <div style="margin-top: 5px;">
                                    <?php if ($prox): ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="atualizar_id" value="<?= $idChamado ?>">
                                            <input type="hidden" name="novo_status" value="<?= $prox ?>">
                                            <button type="submit" style="font-size: 12px; padding: 4px 10px;">➡ <?= ucfirst($prox) ?></button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($voltar): ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="atualizar_id" value="<?= $idChamado ?>">
                                            <input type="hidden" name="novo_status" value="<?= $voltar ?>">
                                            <button type="submit" style="font-size: 12px; padding: 4px 10px;">⬅ <?= ucfirst($voltar) ?></button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($atual === 'aberto'): ?>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Deseja realmente excluir este chamado?');">
                                            <input type="hidden" name="excluir_id" value="<?= $idChamado ?>">
                                            <button type="submit" style="font-size: 12px; padding: 4px 10px; background-color: #c0392b; color: white; border: none; border-radius: 4px;">🗑 Excluir</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>