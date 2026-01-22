<div class="section" id="infoCliente" style="display:none;">
    <h3>Informações do Cliente</h3>
    <p><strong>Nome:</strong> <span id="clienteNome"></span></p>
    <p><strong>Usuário:</strong> <span id="clienteUsuario"></span></p>
    <p><strong>Tipo:</strong> <span id="clienteTipo"></span></p>
    <div class="button-group">
        <?php if ($_SESSION['tipo'] === 'admin'): ?>
<button class="btn" onclick="abrirWizard()">🧙‍♂️ Cadastrar</button>
            <button type="button" class="btn" onclick="abrirServicos(<?php echo (int) $_SESSION['cliente_editado']; ?>)">🛠️ Serviços</button>
            <?php
            $clienteId = (int) $_SESSION['cliente_editado'];
            $status = $mysqli->query("SELECT ativo FROM clientes WHERE id = $clienteId")->fetch_assoc();
            $ativo = (int) ($status['ativo'] ?? 1);
            ?>
            <form method="POST" action="pages/atualizar_status_cliente.php" style="display:inline;">
                <input type="hidden" name="cliente_id" value="<?php echo $clienteId; ?>">
                <input type="hidden" name="acao" value="<?php echo $ativo ? 'desativar' : 'ativar'; ?>">
                <button type="submit" class="btn"><?php echo $ativo ? '🔒 Desativar' : '🔓 Ativar'; ?></button>
            </form>
            <?php if (!$ativo): ?>
            <form method="POST" action="pages/excluir_cliente.php" onsubmit="return confirm('Tem certeza que deseja excluir este cadastro e todos os itens associados a ele?');" style="display:inline;">
                <input type="hidden" name="cliente_id" value="<?php echo $clienteId; ?>">
                <button type="submit" class="btn">🗑️ Excluir</button>
            </form>
            <?php endif; ?>
        <?php endif; ?>
        <button id="btnTrocarSenha" class="btn" style="display: none;">🔑 Trocar Senha</button>
    </div>
</div>
