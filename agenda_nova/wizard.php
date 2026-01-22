<?php
session_name('job_sessao');
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Cadastro de Evento (Wizard)</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
        body {
            margin: 0;
            padding: 0;
            height: 100%;
        }
        .modal-wizard {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content-wizard {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: auto;
        }
    </style>
</head>
<body>

  <!-- Modal Wizard -->
  <div class="modal-wizard" id="modalWizard">
    <div class="modal-content-wizard">
      <!-- Etapa 1 – Dados Básicos -->
      <div class="wizard-step active" id="step1">
        <h2>1. Dados Básicos do Evento</h2>
        <div class="form-group">
          <label for="tituloEvento">Título do Evento</label>
          <input type="text" id="tituloEvento" placeholder="Ex: Evento Corporativo 2025">
        </div>
        <div class="form-group">
          <label for="dataInicio">Data de Início</label>
          <input type="date" id="dataInicio">
        </div>
        <div class="form-group">
          <label for="horaInicio">Hora de Início</label>
          <input type="time" id="horaInicio">
        </div>
        <div class="form-group">
          <label for="dataFim">Data de Fim</label>
          <input type="date" id="dataFim">
        </div>
        <div class="form-group">
          <label for="horaFim">Hora de Fim</label>
          <input type="time" id="horaFim">
        </div>
        <div id="erroHorario" style="color: #e74c3c; font-size: 0.9em; margin-top: 8px;"></div>
        <div class="button-group">
          <button class="btn" onclick="validarEtapa1()">Próximo</button>
<button class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
        </div>
      </div>
      <!-- Etapa 2 – Seleção de Locais -->
      <div class="wizard-step" id="step2">
        <h2>2. Seleção de Locais</h2>
        <div class="form-group">
          <label>Selecione as salas que serão utilizadas:</label>
          <?php
          require_once '../conexao.php';
          $clienteId = $_SESSION['cliente_editado'] ?? $_SESSION['cliente_id'] ?? null;
          if ($clienteId) {
              $stmt = $mysqli->prepare("SELECT id, nome FROM salas WHERE cliente_id = ? ORDER BY nome");
              $stmt->bind_param("i", $clienteId);
              $stmt->execute();
              $result = $stmt->get_result();
              if ($result->num_rows > 0) {
                  while ($sala = $result->fetch_assoc()) {
                      echo '<div class="local-container">';
                      echo '<label><input type="checkbox" name="locais" value="' . htmlspecialchars($sala['id']) . '"> ' . htmlspecialchars($sala['nome']) . '</label>';
                      echo '</div>';
                  }
              } else {
                  echo '<p style="color:#e74c3c;">Nenhuma sala encontrada.</p>';
              }
              $stmt->close();
          } else {
              echo '<p style="color:#e74c3c;">Cliente não identificado.</p>';
          }
          ?>
        </div>
        <div id="erroLocais" style="color: #e74c3c; font-size: 0.9em; margin-top: 8px;"></div>
        <div class="button-group">
          <button class="btn-secondary" onclick="voltarEtapa(1)">Voltar</button>
          <button class="btn" onclick="validarEtapa2()">Próximo</button>
<button class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
        </div>
      </div>
      <!-- Etapa 3 – Velocidade Contratada -->
      <div class="wizard-step" id="step3">
        <h2>3. Velocidade Contratada</h2>
        <div class="form-group">
          <label for="velocidadeEvento">Selecione a velocidade:</label>
          <select id="velocidadeEvento">
            <option value="">Selecione uma opção</option>
            <option value="100">100Mb</option>
            <option value="200">200Mb</option>
          </select>
        </div>
        <div id="erroVelocidade" style="color: #e74c3c; font-size: 0.9em; margin-top: 8px;"></div>
        <div class="button-group">
          <button class="btn-secondary" onclick="voltarEtapa(2)">Voltar</button>
          <button class="btn" onclick="validarEtapa3()">Próximo</button>
<button class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
        </div>
      </div>
      <!-- Etapa 4 – Wi-Fi (opcional) -->
      <div class="wizard-step" id="step4">
        <h2>4. Configuração de Wi-Fi (opcional)</h2>
        <div class="form-group">
          <label for="ssidWifi">Nome da Rede (SSID)</label>
          <input type="text" id="ssidWifi" placeholder="Ex: EventoTech2025">
        </div>
        <div class="form-group">
          <label for="senhaWifi">Senha da Rede</label>
          <input type="text" id="senhaWifi" placeholder="Ex: convidado2025">
        </div>
        <div id="erroWifi" style="color: #e74c3c; font-size: 0.9em; margin-top: 8px;"></div>
        <div class="button-group">
          <button class="btn-secondary" onclick="voltarEtapa(3)">Voltar</button>
          <button class="btn" onclick="validarEtapa4()">Próximo</button>
<button class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
        </div>
      </div>
      <!-- Etapa 5 – Seleção de Portas e APs -->
      <div class="wizard-step" id="step5">
        <h2>5. Seleção de Portas e APs</h2>
        <div class="form-group">
          <!-- Conteúdo dinâmico será carregado por carregarPortasEAPsDasSalas -->
        </div>
        <div id="erroPortas" style="color: #e74c3c; font-size: 0.9em; margin-top: 8px;"></div>
        <div class="button-group">
          <button class="btn-secondary" onclick="voltarEtapa(4)">Voltar</button>
          <button class="btn" onclick="validarEtapa5()">Próximo</button>
<button class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
        </div>
      </div>
      <!-- Etapa 6 – Resumo Final -->
      <div class="wizard-step" id="step6">
        <h2>Resumo Final</h2>
        <div class="form-group">
          <p>Confira abaixo os dados preenchidos antes de concluir:</p>
          <div id="resumoEvento" style="background:#f9f9f9; border:1px solid #ccc; padding:10px; border-radius:5px;"></div>
        </div>
        <div class="button-group">
          <button class="btn-secondary" onclick="voltarEtapa(5)">Voltar</button>
          <button class="btn" onclick="finalizarCadastro()">Finalizar Evento</button>
<button class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
        </div>
      </div>
    </div>
    
  </div>
  <script src="js/wizard.js?v=<?= time() ?>"></script>
  <script>
    function fecharModal() {
        parent.postMessage('fecharModal', '*'); // Envia mensagem ao parent para fechar o iframe
    }
</script>
<script>
    window.onload = function() {
        const modal = document.getElementById('modalWizard');
        if (modal) {
            modal.style.display = 'flex'; // Abre o modal automaticamente
        }
    };
</script>
</body>
</html>