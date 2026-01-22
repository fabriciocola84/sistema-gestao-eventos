<!-- Modal de troca de senha -->
<div id="modalTrocarSenha" class="modal-wizard">
    <div class="modal-content-wizard">
        <h2>Trocar Senha</h2>
        <div class="form-group">
            <label for="novaSenha">Nova senha:</label>
            <input type="password" id="novaSenha">
        </div>
        <div class="form-group">
            <label for="confirmarSenha">Confirme a senha:</label>
            <input type="password" id="confirmarSenha">
        </div>
        <div class="button-group">
            <button class="btn-secondary" onclick="fecharModalTrocarSenha()">Cancelar</button>
            <button class="btn" onclick="enviarTrocaSenha()">Salvar</button>
        </div>
    </div>
</div>
