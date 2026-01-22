<div class="modal-wizard" id="modalWizard">
    <div class="modal-content-wizard">
        <span class="close" onclick="fecharWizard()" style="float:right; cursor:pointer;">&times;</span>

        <!-- ETAPA 1 -->
        <div class="wizard-step active" id="step-1">
            <h3>1. Cadastro do Cliente</h3>
            <div class="form-group">
                <label for="nomeCliente">Nome:</label>
                <input type="text" id="nomeCliente" placeholder="Nome do cliente">
            </div>
            <div class="form-group">
                <label for="tipoUsuario">Tipo de usuário:</label>
                <select id="tipoUsuario">
                    <option value="comum">Cliente</option>
                    <option value="admin">Administrador</option>
                </select>
            </div>
            <div class="form-group">
                <label for="senhaCliente">Senha:</label>
                <input type="password" id="senhaCliente" placeholder="Senha">
            </div>
            <div class="form-group">
                <label for="senhaConfirmacao">Confirmar senha:</label>
                <input type="password" id="senhaConfirmacao" placeholder="Confirmar senha">
            </div>
            <button class="btn" onclick="proximoPasso(2)">Próximo</button>
        </div>

        <!-- ETAPA 2 -->
        <div class="wizard-step" id="step-2">
            <h3>2. Seleção de Serviços</h3>
            <div class="form-group">
                <label><input type="checkbox" id="servico_link" onchange="toggleVelocidades()"> Link</label>
                <div id="velocidades_container" style="display:none;">
                    <div id="blocoVelocidades"></div>
                    <button class="btn" type="button" onclick="adicionarVelocidade()">➕ Velocidade</button>
                </div>
            </div>
            <div class="form-group">
                <label><input type="checkbox" id="servico_projecao"> Projeção</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" id="servico_sinalizacao"> Sinalização Digital</label>
            </div>
            <button class="btn-secondary" onclick="voltarPasso(1)">Voltar</button>
            <button class="btn" onclick="proximoPasso(3)">Próximo</button>
        </div>

        <!-- ETAPA 3 -->
        <div class="wizard-step" id="step-3">
            <h3>3. Valores e Tipos de Cobrança</h3>
            <div id="config_valores"></div>
            <button class="btn-secondary" onclick="voltarPasso(2)">Voltar</button>
            <button class="btn" onclick="proximoPasso(4)">Próximo</button>
        </div>

        <!-- ETAPA 4 -->
        <div class="wizard-step" id="step-4">
            <h3>4. Cadastro de Locais</h3>
            <div id="containerLocais"></div>
            <button class="btn" type="button" onclick="adicionarLocal()">➕ Adicionar Local</button>
            <button class="btn-secondary" onclick="voltarPasso(3)">Voltar</button>
            <button class="btn" onclick="proximoPasso(5)">Próximo</button>
        </div>

        <!-- ETAPA 5 -->
        <div class="wizard-step" id="step-5">
            <!-- Conteúdo será inserido dinamicamente via JS -->
        </div>
    </div>
</div>
