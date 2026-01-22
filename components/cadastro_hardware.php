<div class="section">
    <h3 style="cursor:pointer;" onclick="toggleHardware()">🧰 Cadastro de Hardware <span id="setaHardware">🔽</span></h3>
    <div id="cadastroHardware" style="display: none; margin-top: 10px;">

        <!-- Grupo RB -->
        <div class="form-group" id="grupoRB">
            <label id="labelRb" style="cursor:pointer;" onclick="toggleSubHardware('rbContainer')">
                🔌 RouterBoard (RB) <span id="setaRb">🔽</span>
            </label>
            <div id="rbContainer" style="display:none; padding-left: 10px;">
                <label for="rb_ip">IP da RB:</label>
                <input type="text" id="rb_ip" placeholder="Ex: 192.168.88.1">
                <label for="rb_porta">Porta da API:</label>
                <input type="number" id="rb_porta" placeholder="Ex: 8728" value="8728">
                <label for="rb_usuario">Usuário:</label>
                <input type="text" id="rb_usuario" placeholder="admin">
                <label for="rb_senha">Senha:</label>
                <input type="password" id="rb_senha" placeholder="Senha da RB">
                <button class="btn" style="margin-top:10px;" onclick="salvarRB()">💾 Salvar RB</button>
                <div id="resultadoPortasRB" style="margin-top: 12px;"></div>
            </div>
            <div id="infoRbCadastrada" style="margin-top: 15px; background: #f7f7f7; padding: 10px; border-radius: 6px; display: none; padding-left: 10px;">
                <h4 style="margin-top: 0; color: #2d3436;">🔒 RB Cadastrada:</h4>
                <p><strong>IP:</strong> <span id="info_rb_ip"></span></p>
                <p><strong>Porta:</strong> <span id="info_rb_porta"></span></p>
                <p><strong>Usuário:</strong> <span id="info_rb_usuario"></span></p>
                <div id="locaisPortasContainer"></div>
            </div>
        </div>
<!-- Grupo APs Wi-Fi -->
<div class="form-group" id="grupoApWifi">
    <label style="cursor:pointer;" onclick="toggleSubHardware('apWifiContainer')">
        📡 Access Points Wi-Fi <span id="setaApWifi">🔽</span>
    </label>

<div id="apWifiContainer" style="display:none; padding-left: 10px;">
    <label for="ap_ip">IP do AP:</label>
    <input type="text" id="ap_ip" placeholder="Ex: 192.168.1.10">

    <label for="ap_modelo">Marca e Modelo:</label>
    <select id="ap_modelo">
        <option value="IPCOM|Pro-6-LR">IPCOM - Pro-6-LR</option>
    </select>

    <!-- Novo campo para Nome do AP -->
    <label for="ap_nome">Nome do AP:</label>
    <input type="text" id="ap_nome" placeholder="Ex: AP_Recepcao_01" required>

    <label for="ap_usuario">Usuário:</label>
    <input type="text" id="ap_usuario" placeholder="admin">

    <label for="ap_senha">Senha:</label>
    <input type="text" id="ap_senha" placeholder="senha do AP">

    <label for="ap_porta">Porta:</label>
    <input type="number" id="ap_porta" placeholder="80" value="80">

    <label for="ap_sala">Local Associado:</label>
    <select id="ap_sala">
        <option value="">-- Selecione --</option>
        <?php
        require_once __DIR__ . '/../conexao.php';
        $clienteId = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;
        if ($clienteId) {
            $salas = $conn->query("SELECT id, nome FROM salas WHERE cliente_id = $clienteId ORDER BY nome");
            while ($sala = $salas->fetch_assoc()) {
                echo "<option value='{$sala['id']}'>{$sala['nome']}</option>";
            }
        }
        ?>
    </select>

    <button class="btn" style="margin-top:10px;" onclick="salvarApWifi()">💾 Salvar AP Wi-Fi</button>

    <div id="resultadoApWifi" style="margin-top: 12px;"></div>
    <hr>
    <div id="listaApWifiCadastrados" style="margin-top: 12px;">
        <!-- Aqui serão listados os APs após cadastro -->
    </div>
</div>
</div>

        <!-- Grupo G-box -->
        <div class="form-group" id="grupoGbox">
            <label style="cursor:pointer;" onclick="toggleSubHardware('gboxContainer')">
                🎛️ G-box <span id="setaGbox">🔽</span>
            </label>
            <div id="gboxContainer" style="display:none; padding-left: 10px;">
                <hr>
                <h4 style="margin-top: 10px;">🔍 G-box disponíveis para provisionar:</h4>
                <div id="listaGboxProvisionamento" style="background:#fff; border:1px solid #ccc; padding:10px; margin-top:10px;">
                    <em>Carregando...</em>
                </div>
            </div>
        </div>

        <!-- Grupo Painel -->
        <div class="form-group" id="grupoPainel">
            <label style="cursor:pointer;" onclick="toggleSubHardware('painelContainer')">
                📺 Painel de Sinalização <span id="setaPainel">🔽</span>
            </label>
            <div id="painelContainer" style="display:none; padding-left: 10px;">
                <label for="painel_info">URL do Painel:</label>
                <input type="text" id="painel_info" placeholder="Ex: http://sistema/painel.php?local=1">
            </div>
        </div>

    </div>
</div>
