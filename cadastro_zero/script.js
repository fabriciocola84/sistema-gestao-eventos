function abrirModal() {
    document.getElementById('modalCliente').style.display = 'block';
}

function fecharModal() {
    document.getElementById('modalCliente').style.display = 'none';
}

function toggleVelocidades() {
    const wrapper = document.getElementById('velocidadeWrapper');
    wrapper.classList.toggle('hidden', !document.getElementById('chkLink').checked);
}

function adicionarVelocidade() {
    const input = document.getElementById('novaVelocidade');
    const valor = input.value.trim();
    if (valor === '') return;

    const lista = document.getElementById('listaVelocidades');
    const item = document.createElement('div');
    item.textContent = valor;
    lista.appendChild(item);
    input.value = '';
}

function proximaEtapa(atual) {
    if (atual === 1) {
        const senha = document.getElementById('senhaCliente').value;
        const confirmar = document.getElementById('confirmarSenha').value;
        if (senha !== confirmar) {
            document.getElementById('mensagemCadastro').textContent = 'As senhas não coincidem.';
            return;
        }
    }
    if (atual === 2) montarResumoServicos();

    document.querySelector(`#etapa${atual}`).classList.remove('active');
    document.querySelector(`#etapa${atual + 1}`).classList.add('active');
}

function voltarEtapa(voltarPara = 1) {
    document.querySelectorAll('.wizard-step').forEach(e => e.classList.remove('active'));
    document.querySelector(`#etapa${voltarPara}`).classList.add('active');
}

function montarResumoServicos() {
    const container = document.getElementById('resumoServicos');
    container.innerHTML = '';

    if (document.getElementById('chkLink').checked) {
        const velocidades = Array.from(document.querySelectorAll('#listaVelocidades div')).map(div => div.textContent);
        velocidades.forEach((v, i) => {
            container.innerHTML += `
            <div class="servico-bloco">
                <strong>Link ${v}</strong>
                <label>Tipo de cobrança:
                    <select name="tipo_cobranca_link_${i}">
                        <option value="hora">Hora</option>
                        <option value="dia">Dia</option>
                        <option value="evento">Evento</option>
                        <option value="mes">Mês</option>
                    </select>
                </label>
                <label>Preço:
                    <input type="number" name="preco_link_${i}" step="0.01">
                </label>
            </div>`;
        });
    }

    if (document.getElementById('chkProjecao').checked) {
        container.innerHTML += `
        <div class="servico-bloco">
            <strong>Projeção</strong>
            <label>Tipo de cobrança:
                <select name="tipo_cobranca_projecao">
                    <option value="hora">Hora</option>
                    <option value="dia">Dia</option>
                    <option value="evento">Evento</option>
                    <option value="mes">Mês</option>
                </select>
            </label>
            <label>Preço:
                <input type="number" name="preco_projecao" step="0.01">
            </label>
        </div>`;
    }

    if (document.getElementById('chkSinalizacao').checked) {
        container.innerHTML += `
        <div class="servico-bloco">
            <strong>Sinalização Digital</strong>
            <label>Tipo de cobrança:
                <select name="tipo_cobranca_sinalizacao">
                    <option value="hora">Hora</option>
                    <option value="dia">Dia</option>
                    <option value="evento">Evento</option>
                    <option value="mes">Mês</option>
                </select>
            </label>
            <label>Preço:
                <input type="number" name="preco_sinalizacao" step="0.01">
            </label>
        </div>`;
    }
}

function enviarCadastro() {
    const velocidades = [];
    const precos = [];

    document.querySelectorAll('#listaVelocidades div').forEach((div, i) => {
        const vel = div.textContent;
        const tipo = document.querySelector(`select[name=tipo_cobranca_link_${i}]`).value;
        const preco = parseFloat(document.querySelector(`input[name=preco_link_${i}]`).value || 0);
        velocidades.push(vel);
        precos.push({ tipo_cobranca: tipo, preco: preco });
    });

    const extras = {};
    if (document.getElementById('chkProjecao').checked) {
        extras.projecao = {
            tipo: document.querySelector('select[name=tipo_cobranca_projecao]').value,
            preco: parseFloat(document.querySelector('input[name=preco_projecao]').value || 0)
        };
    }
    if (document.getElementById('chkSinalizacao').checked) {
        extras.sinalizacao = {
            tipo: document.querySelector('select[name=tipo_cobranca_sinalizacao]').value,
            preco: parseFloat(document.querySelector('input[name=preco_sinalizacao]').value || 0)
        };
    }

const dados = {
    nomeCliente: document.getElementById('nomeCliente').value,
    tipoCliente: document.getElementById('tipoCliente').value,
    senhaCliente: document.getElementById('senhaCliente').value,
    link: document.getElementById('chkLink').checked,
    velocidades: velocidades,
    precos_link: precos,
    projecao: document.getElementById('chkProjecao').checked,
    sinalizacao: document.getElementById('chkSinalizacao').checked,
    extras: extras,
    salas: salas // ✅ ESTA LINHA FALTAVA
};

    console.log("Enviando dados:", JSON.stringify(dados)); // Log para depuração

    fetch('salvar_cliente.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(dados)
    })
    .then(res => {
        if (!res.ok) {
            throw new Error(`Erro HTTP: ${res.status} ${res.statusText}`);
        }
        return res.json();
    })
    .then(res => {
        const msg = document.getElementById('mensagemCadastro');
        msg.textContent = res.message;
        msg.style.color = res.success ? 'green' : 'red';
    })
    .catch(error => {
        console.error("Erro ao enviar dados:", error); // Log detalhado do erro
        document.getElementById('mensagemCadastro').textContent = `Erro ao enviar dados: ${error.message}`;
    });
}
const salas = [];

function adicionarSala() {
    const nome = document.getElementById('nomeSala').value.trim();
    if (!nome) return alert('Informe o nome da sala');

    const sala = {
        nome: nome,
        tem_link: document.getElementById('salaLink').checked,
        tem_projecao: document.getElementById('salaProjecao').checked,
        tem_sinalizacao: document.getElementById('salaSinalizacao').checked
    };

    salas.push(sala);

    document.getElementById('listaSalas').innerHTML += `
        <div><strong>${nome}</strong> – 
        Link: ${sala.tem_link ? 'Sim' : 'Não'}, 
        Projeção: ${sala.tem_projecao ? 'Sim' : 'Não'}, 
        Sinalização: ${sala.tem_sinalizacao ? 'Sim' : 'Não'}
        </div>`;

    document.getElementById('nomeSala').value = '';
    document.getElementById('salaLink').checked = false;
    document.getElementById('salaProjecao').checked = false;
    document.getElementById('salaSinalizacao').checked = false;
}
