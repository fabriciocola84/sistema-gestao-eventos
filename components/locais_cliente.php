<div class="section" id="locaisCliente" style="display:none;">
    <h3>Locais Cadastrados</h3>
    <ul id="listaLocais" style="list-style: none; padding: 0; margin: 0;"></ul>
    <div class="button-group">
        <button type="button" class="btn" onclick="toggleAdicionarLocal()">➕ Adicionar Novo Local</button>
    </div>
    <div id="formAdicionarLocal" class="form-group" style="display: none; margin-top: 10px; padding: 10px; background: #f7f7f7; border-radius: 6px;">
        <h4>Novo Local</h4>
        <div class="local-container">
            <input type="text" id="novoNomeLocal" placeholder="Nome do Local">
        </div>
        <div class="opcoes-local" style="display: flex; flex-direction: column; gap: 4px;">
            <label><input type="checkbox" id="novoLink"> Link</label>
            <label><input type="checkbox" id="novoProjecao"> Projeção</label>
            <label><input type="checkbox" id="novoSinalizacao"> Sinalização Digital</label>
        </div>
        <div class="button-group" style="margin-top: 10px;">
            <button class="btn-secondary" onclick="toggleAdicionarLocal()">Cancelar</button>
            <button class="btn" onclick="salvarNovoLocal()">Salvar</button>
        </div>
    </div>
</div>
