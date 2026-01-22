<?php
session_name('job_sessao');
session_start();

if (!isset($_SESSION['usuario']) || !isset($_SESSION['cliente_id'])) {
    header("Location: /login.php");
    exit;
}
?>

<style>
  html, body {
    margin: 0;
    padding: 0;
  }

  :root {
    --fundo-geral: #e8ecef; /* Fundo geral (azul claro da imagem) */
    --fundo-cartao: #ffffff; /* Fundo do formulário (branco) */
    --texto-escuro: #333; /* Texto principal */
    --borda: #ccc; /* Bordas */
    --azul-botao: #2c3e50; /* Cor do botão */
    --azul-botao-hover: #34495e; /* Hover do botão */
  }

  .relatorios-container {
    padding: 20px; /* Ajustado para corresponder à imagem */
    background-color: var(--fundo-geral);
    min-height: calc(100vh - 40px); /* Ajusta para subtrair o padding total (20px top + 20px bottom) */
  }

  .relatorios-subtitle {
    font-size: 1em;
    color: var(--texto-escuro);
    margin-bottom: 10px;
    font-weight: 500;
    font-family: Arial, sans-serif;
  }

  .relatorio-form {
    background-color: var(--fundo-cartao);
    padding: 15px;
    border-radius: 5px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }

  .relatorio-form .form-field {
    display: flex;
    align-items: center;
    gap: 5px;
  }

  .relatorio-form label {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.9em;
    color: var(--texto-escuro);
    font-weight: 400;
    font-family: Arial, sans-serif;
  }

  .relatorio-form .field-icon {
    width: 16px;
    height: 16px;
    fill: var(--texto-escuro);
  }

  .relatorio-form input,
  .relatorio-form select {
    padding: 5px;
    border-radius: 4px;
    border: 1px solid var(--borda);
    font-size: 0.9em;
    background-color: var(--fundo-cartao);
    color: var(--texto-escuro);
    box-sizing: border-box;
    transition: border-color 0.2s;
  }

  .relatorio-form input:focus,
  .relatorio-form select:focus {
    outline: none;
    border-color: var(--azul-botao);
  }

  .relatorio-form button {
    background-color: var(--azul-botao);
    color: #ffffff;
    padding: 5px 15px;
    border: none;
    border-radius: 4px;
    font-size: 0.9em;
    cursor: pointer;
    transition: background-color 0.2s;
    font-family: Arial, sans-serif;
  }

  .relatorio-form button:hover {
    background-color: var(--azul-botao-hover);
  }

  .relatorio-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    background: var(--fundo-cartao);
    border-radius: 5px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  }

  .relatorio-table th,
  .relatorio-table td {
    padding: 8px;
    border-bottom: 1px solid var(--borda);
    text-align: left;
    font-size: 0.9em;
    color: var(--texto-escuro);
  }

  .relatorio-table thead {
    background-color: #f8f9fa;
  }

  .relatorio-table th {
    font-weight: 500;
  }

  .relatorio-table tbody tr:hover {
    background-color: #f1f3f5;
  }

  #relatorioPrint {
    margin-top: 15px;
  }

  #relatorioPrint .no-print button {
    background-color: var(--azul-botao);
    color: #ffffff;
    padding: 5px 15px;
    border: none;
    border-radius: 4px;
    font-size: 0.9em;
    cursor: pointer;
    transition: background-color 0.2s;
  }

  #relatorioPrint .no-print button:hover {
    background-color: var(--azul-botao-hover);
  }

  #relatorioPrint div[style*="margin-top: 20px; font-weight: bold;"] {
    font-size: 0.9em;
    color: var(--texto-escuro);
    font-weight: 500;
  }

  @media (max-width: 768px) {
    .relatorios-container {
      padding: 10px;
    }

    .relatorios-subtitle {
      font-size: 0.9em;
      margin-bottom: 8px;
    }

    .relatorio-form {
      flex-direction: column;
      align-items: flex-start;
    }

    .relatorio-form .form-field {
      width: 100%;
    }

    .relatorio-form input,
    .relatorio-form select {
      width: 100%;
    }

    .relatorio-form button {
      width: 100%;
      padding: 8px;
    }

    .relatorio-table th,
    .relatorio-table td {
      font-size: 0.85em;
      padding: 6px;
    }

    #relatorioPrint .no-print button {
      width: 100%;
      padding: 8px;
    }
  }
</style>

<div class="relatorios-container">
  <h2 class="relatorios-subtitle">Relatório de Eventos por Período</h2>

  <form id="formRelatorio" class="relatorio-form">
    <?php if ($_SESSION['tipo'] === 'admin'): ?>
    <div class="form-field">
      <label for="cliente_id">
        Cliente
        <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
          <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
        </svg>
      </label>
      <select id="cliente_id" name="cliente_id">
        <option value="">Todos os Clientes</option>
        <?php
        require_once __DIR__ . '/../conexao.php';
        $clientes = $mysqli->query("SELECT id, nome FROM clientes WHERE tipo = 'comum' ORDER BY nome");
        while ($c = $clientes->fetch_assoc()) {
            echo "<option value='{$c['id']}'>{$c['nome']}</option>";
        }
        ?>
      </select>
    </div>
    <?php endif; ?>

    <div class="form-field">
      <label for="data_inicio">
        Data Início
        <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
          <path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/>
        </svg>
      </label>
      <input type="date" id="data_inicio" name="data_inicio" required>
    </div>

    <div class="form-field">
      <label for="data_fim">
        Data Fim
        <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
          <path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/>
        </svg>
      </label>
      <input type="date" id="data_fim" name="data_fim" required>
    </div>

    <div class="form-field">
      <label for="sala_id">
        Sala
        <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
          <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13h2v6h-2zm0 8h2v2h-2z"/>
        </svg>
      </label>
      <select id="sala_id" name="sala_id">
        <option value="">Todas as Salas</option>
        <?php
        require_once __DIR__ . '/../conexao.php';
        $clienteId = $_SESSION['tipo'] === 'admin' ? ($_SESSION['cliente_editado'] ?? null) : $_SESSION['cliente_id'];
        $stmt = $mysqli->prepare("SELECT id, nome FROM salas WHERE cliente_id = ?");
        $stmt->bind_param("i", $clienteId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($sala = $result->fetch_assoc()) {
            echo "<option value='{$sala['id']}'>{$sala['nome']}</option>";
        }
        ?>
      </select>
    </div>

    <div class="form-field">
      <label for="status">
        Status
        <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
          <path d="M7 10l5 5 5-5z"/>
        </svg>
      </label>
      <select id="status" name="status">
        <option value="">Todos os Status</option>
        <option value="agendado">Agendado</option>
        <option value="em andamento">Em andamento</option>
        <option value="concluido">Concluído</option>
      </select>
    </div>
	<div class="form-field">
  <label for="servico">
    Serviço
    <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
      <path d="M7 10l5 5 5-5z"/>
    </svg>
  </label>
  <select id="servico" name="servico">
    <option value="">Todos os Serviços</option>
    <option value="link">Link</option>
    <option value="projecao">Projeção</option>
    <option value="sinalizacao">Sinalização</option>
  </select>
</div>


    <button type="submit">Gerar Relatório</button>
  </form>

  <div id="relatorioPrint" style="margin-top: 20px;"></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	
  const hoje = new Date();
  const primeiroDia = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
  const ultimoDia = new Date(hoje.getFullYear(), hoje.getMonth() + 1, 0);

  function formatDate(date) {
    return date.toISOString().split('T')[0];
  }

  document.getElementById('data_inicio').value = formatDate(primeiroDia);
  document.getElementById('data_fim').value = formatDate(ultimoDia);
});
const tipoUsuario = "<?php echo $_SESSION['tipo']; ?>";
const TIPOS_COBRANCA = ["hora", "dia", "semana", "mês"];   // ajuste às opções reais

document.getElementById('cliente_id')?.addEventListener('change', async function () {
  const clienteId = this.value;
  const salaSelect = document.getElementById('sala_id');
  salaSelect.innerHTML = '<option value="">Todas as Salas</option>';

  if (!clienteId) return;

  try {
    const response = await fetch(`../pages/get_salas_por_cliente.php?cliente_id=${clienteId}`);
    const salas = await response.json();

    salas.forEach(sala => {
      const opt = document.createElement('option');
      opt.value = sala.id;
      opt.textContent = sala.nome;
      salaSelect.appendChild(opt);
    });
  } catch (err) {
    console.error('Erro ao buscar salas:', err);
  }
});


document.getElementById('formRelatorio').addEventListener('submit', function(e) {
  e.preventDefault();

  const data_inicio = document.getElementById('data_inicio').value;
  const data_fim = document.getElementById('data_fim').value;
  const sala_id = document.getElementById('sala_id').value;
  const cliente_id = document.getElementById('cliente_id')?.value ?? '';
  const status = document.getElementById('status')?.value ?? '';
  const servico = document.getElementById('servico')?.value ?? '';

fetch(`../relatorios/eventos_por_periodo.php?data_inicio=${data_inicio}&data_fim=${data_fim}&sala_id=${sala_id}&cliente_id=${cliente_id}&status=${status}&servico=${servico}`)
      .then(response => response.json())
.then(data => {
  let html = `
    <div id="conteudo-relatorio">
      <div class="relatorio-table-container">
        <table class="relatorio-table">
<thead>
  <tr>
    <th>Título</th>
    <th>Sala</th>
    <th>Início</th>
    <th>Fim</th>
    <th>Status</th>
    <th>Velocidade</th>
    ${tipoUsuario === 'admin' ? '<th>Tipo</th><th>Valor Unitário</th>' : ''}
    <th>Valor</th>
  </tr>
</thead>
          <tbody>
  `;

  let totalAtivacoes = 0;
  let totalHoras = 0;
  let totalValor = 0;

  if (!data || data.length === 0) {
    html += '<tr><td colspan="6" style="text-align:center;">Nenhum evento encontrado.</td></tr>';
  } else {
    data.forEach(e => {
      const inicio = new Date(e.inicio);
      const fim = new Date(e.fim);
      const diffHoras = (fim - inicio) / 1000 / 60 / 60;
      const valorFloat = parseFloat(e.valor_total.replace('.', '').replace(',', '.'));

      totalAtivacoes++;
      totalHoras += diffHoras;
      totalValor += valorFloat;

html += `<tr>
  <td>${e.titulo}</td>
  <td>${e.sala} ${e.cliente ? `<span style="color:#c0392b; font-size:12px;">(${e.cliente})</span>` : ''}</td>
  <td>${e.inicio}</td>
  <td>${e.fim}</td>
  <td>${e.status}</td>
  <td>${e.velocidade || '-'}</td>
 ${tipoUsuario === 'admin'
  ? `<td>
        <select class="tipo-select" data-id="${e.id}">
            ${TIPOS_COBRANCA.map(t => `<option value="${t}" ${t===e.tipo_cobranca?'selected':''}>${t}</option>`).join('')}
        </select>
     </td>
     <td>
        <input type="number"
               class="valor-input"
               data-id="${e.id}"
               value="${e.valor_unitario || ''}"
               step="0.01"
               style="width:80px;">
     </td>`
  : ''
}

  <td>R$ ${e.valor_total}</td>
</tr>`;
    });
  }

  html += `</tbody></table>
      </div>
      <div style="margin-top: 20px; font-weight: bold;">
        Total de ativações: ${totalAtivacoes}
| Total de horas: ${totalHoras.toFixed(1)}h
| Valor total: R$ <span id="resumo-valores">${totalValor.toFixed(2).replace('.', ',')}</span>

<div style="margin-top: 20px;" class="no-print">
    <button onclick="imprimirRelatorio()">🖨️ Imprimir</button>
    ${tipoUsuario === 'admin'
        ? '<button id="btnSalvar" onclick="salvarAlteracoes()" style="margin-left:8px;">💾 Salvar</button>'
        : ''}
</div>
      </div>
    </div>`;

  document.getElementById('relatorioPrint').innerHTML = html;
  if (tipoUsuario === 'admin') ligarListenersAdmin();
})
      .catch(error => {
        document.getElementById('relatorioPrint').innerHTML = '<p style="color:red;">Erro ao carregar relatório.</p>';
        console.error(error);
      });
});

function imprimirRelatorio() {
  const dadosTabela = document.querySelector(".relatorio-table");
  if (!dadosTabela) {
    alert("Nenhum relatório encontrado.");
    return;
  }

  const conteudo = document.getElementById('conteudo-relatorio').innerHTML;

  const win = window.open('', '', 'width=900,height=700');
  win.document.write(`
    <html>
      <head>
        <title>Relatório de Eventos</title>
        <style>
          body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background-color: var(--fundo-cartao);
            margin: 0;
            color: var(--texto-escuro);
          }
          .container {
            max-width: 800px;
            margin: 0 auto;
          }
          header {
            text-align: center;
            margin-bottom: 20px;
          }
          header img {
            height: 60px;
            margin-bottom: 10px;
          }
          h2 {
            font-size: 1em;
            color: var(--texto-escuro);
            margin: 0;
            font-weight: 500;
          }
          table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 0.9em;
          }
          th, td {
            border-bottom: 1px solid var(--borda);
            padding: 8px;
            text-align: left;
            color: var(--texto-escuro);
          }
          thead {
            background-color: #f8f9fa;
          }
          th {
            font-weight: 500;
          }
          .resumo {
            margin-top: 20px;
            font-weight: 500;
            font-size: 0.9em;
            text-align: right;
            color: var(--texto-escuro);
          }
          .no-print {
            display: none;
          }
        </style>
      </head>
      <body>
        <div class="container">
          <header>
<img src="assets/img/logo-jobbox.svg" alt="Logo JobBox" style="filter: invert(40%) sepia(100%) saturate(600%) hue-rotate(-10deg) brightness(95%) contrast(85%);">
            <h2>Relatório de Eventos por Período</h2>
          </header>
          ${conteudo}
        </div>
      </body>
    </html>
  `);
  win.document.close();
  win.focus();
  win.print();
}   // ← fecha imprimirRelatorio()


/* ======  ADMIN: editar, recalcular e salvar  ====== */
function ligarListenersAdmin() {
  document.querySelectorAll('.tipo-select, .valor-input')
          .forEach(el => el.addEventListener('change', atualizarTotais));
}

function atualizarTotais() {
  let total = 0;

  document.querySelectorAll('tbody tr').forEach(tr => {
    const idSel = tr.querySelector('.tipo-select');
    if (!idSel) return;                     // linha não-editável

    const tipo   = idSel.value;
    const unit   = parseFloat(tr.querySelector('.valor-input').value || 0);
    const inicio = new Date(tr.children[2].textContent);
    const fim    = new Date(tr.children[3].textContent);
    const horas  = (fim - inicio) / 3600000;

    /* multiplicador conforme o tipo */
    let mult = 1;
    switch (tipo) {
      case 'hora'  :
        mult = Math.ceil(horas);   // cobra sempre hora cheia (mínimo = 1)
        break;
      case 'dia'   : mult = Math.ceil(horas/24);   break;
      case 'semana': mult = Math.ceil(horas/168);  break;
      case 'mês'   : mult = Math.ceil(horas/730);  break;
    }

    const totalLinha = unit * mult;
    tr.querySelector('td:last-child').textContent =
         'R$ ' + totalLinha.toFixed(2).replace('.', ',');

    total += totalLinha;
  });

  document.getElementById('resumo-valores').textContent =
        total.toFixed(2).replace('.', ',');
}

function salvarAlteracoes() {
  const alteracoes = [];

  document.querySelectorAll('.tipo-select').forEach(sel => {
    const id    = sel.dataset.id;
    const tipo  = sel.value;
    const valor = document.querySelector(`.valor-input[data-id="${id}"]`).value;
    alteracoes.push({ id, tipo, valor });
  });

  if (!alteracoes.length) return alert('Nada a salvar.');

  fetch('../relatorios/salvar_valores.php', {
    method : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body   : JSON.stringify(alteracoes)
  })
  .then(r => r.json())
  .then(resp => {
      alert(resp.mensagem || 'Alterações salvas com sucesso!');
      /* recarrega o relatório para refletir o banco */
      document.getElementById('formRelatorio')
              .dispatchEvent(new Event('submit'));
  })
  .catch(err => alert('Erro ao salvar: ' + err));
}
/* ==========  fim do bloco novo  ========== */
</script>
