<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastro de Cliente</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <button onclick="abrirModal()">Novo Cliente</button>

    <div id="modalCliente" class="modal">
        <div class="modal-content">
            <span class="close" onclick="fecharModal()">&times;</span>

            <!-- ETAPA 1 -->
            <div id="etapa1" class="wizard-step active">
                <h2>Cadastro de Cliente – Etapa 1</h2>
                <div class="form-group"><label for="nomeCliente">Nome:</label><input type="text" id="nomeCliente" required></div>
                <div class="form-group"><label for="tipoCliente">Tipo:</label><select id="tipoCliente"><option value="comum">Cliente</option><option value="admin">Administrador</option></select></div>
                <div class="form-group"><label for="senhaCliente">Senha:</label><input type="password" id="senhaCliente" required></div>
                <div class="form-group"><label for="confirmarSenha">Confirmar Senha:</label><input type="password" id="confirmarSenha" required></div>
                <button type="button" onclick="proximaEtapa(1)">Próximo</button>
            </div>

            <!-- ETAPA 2 -->
            <div id="etapa2" class="wizard-step">
                <h2>Serviços – Etapa 2</h2>
                <div class="checkbox-group"><input type="checkbox" id="chkLink" onchange="toggleVelocidades()"><label for="chkLink">Link</label></div>
                <div id="velocidadeWrapper" class="hidden">
                    <label>Velocidades:</label>
                    <div id="listaVelocidades"></div>
                    <input type="text" id="novaVelocidade" placeholder="Ex: 100 Mbps">
                    <button type="button" onclick="adicionarVelocidade()">Adicionar</button>
                </div>
                <div class="checkbox-group"><input type="checkbox" id="chkProjecao"><label for="chkProjecao">Projeção</label></div>
                <div class="checkbox-group"><input type="checkbox" id="chkSinalizacao"><label for="chkSinalizacao">Sinalização Digital</label></div>
                <button type="button" onclick="voltarEtapa()">Voltar</button>
                <button type="button" onclick="proximaEtapa(2)">Próximo</button>
            </div>

            <!-- ETAPA 3 -->
            <div id="etapa3" class="wizard-step">
                <h2>Valores e Cobrança – Etapa 3</h2>
                <div id="resumoServicos"></div>
                <button type="button" onclick="voltarEtapa(2)">Voltar</button>
<button type="button" onclick="proximaEtapa(3)">Próximo</button>
                <div id="mensagemCadastro"></div>
            </div>
			
			<!-- Etapa 4 - Cadastro de Salas -->
<div class="wizard-step" id="etapa4">
    <h3>Cadastro de Salas</h3>

    <div class="form-group">
        <label for="nomeSala">Nome da Sala</label>
        <input type="text" id="nomeSala" placeholder="Ex: Sala Curitiba">
    </div>

    <div class="checkbox-group">
        <label><input type="checkbox" id="salaLink"> Link</label>
        <label><input type="checkbox" id="salaProjecao"> Projeção</label>
        <label><input type="checkbox" id="salaSinalizacao"> Sinalização</label>
    </div>

    <button onclick="adicionarSala()">Adicionar Sala</button>

    <div id="listaSalas" style="margin-top: 15px;"></div>

    <button onclick="enviarCadastro()">Finalizar Cadastro</button>
</div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
