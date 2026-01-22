let contadorLocais = 0;

// Variáveis globais de controle de serviços (necessárias antes do step-4)
let servicoLinkSelecionado = false;
let servicoProjecaoSelecionado = false;
let servicoSinalizacaoSelecionado = false;

let rbCadastrada = false;
let portasDisponiveisGlobal = [];
let locaisGlobal = [];
let contadorVelocidades = 0;

function getUrl(caminho) {
    const porta = window.location.port;
    return porta === '8888' ? `http://192.1.15.15:8888/pages/${caminho}` : `pages/${caminho}`;
}

function validarCamposObrigatorios(campos, mensagem = "Preencha todos os campos.") {
    for (const campo of campos) {
        if (!campo || !campo.value.trim()) {
            alert(mensagem);
            return false;
        }
    }
    return true;
}

function abrirWizard() {
    const modal = document.getElementById('modalWizard');
    if (!modal) {
        console.error('Modal Wizard não encontrado.');
        alert('Erro: Modal não encontrado.');
        return;
    }
    modal.classList.add('active');
    modal.style.display = 'flex';
    document.querySelectorAll('.wizard-step').forEach(step => {
        step.classList.remove('active');
        step.style.display = 'none';
    });
    const step1 = document.getElementById('step-1');
    if (step1) {
        step1.classList.add('active');
        step1.style.display = 'block';
    } else {
        console.error('Step 1 não encontrado.');
        alert('Erro: Etapa 1 não encontrada.');
    }
    document.getElementById('containerLocais').innerHTML = '';
    contadorLocais = 0;
}

function abrirServicos(clienteId) {
    const modal = document.getElementById('modalWizard');
    if (!modal) return;

    fetch(getUrl('dados_clientes.php'))
        .then(res => res.json())
        .then(dados => {
            if (dados.success && dados.servicos) {
                const tipoLink = dados.servicos.find(s => s.tipo_servico === 'link');
                const tipoProj = dados.servicos.find(s => s.tipo_servico === 'projecao');
                const tipoSinalizacao = dados.servicos.find(s => s.tipo_servico === 'sinalizacao');

                document.getElementById('tipo_cobranca_link').value = tipoLink ? tipoLink.tipo_cobranca : '';
                document.getElementById('preco_link').value = tipoLink ? `R$ ${parseFloat(tipoLink.preco).toFixed(2).replace('.', ',')}` : 'R$ 0,00';
                document.getElementById('tipo_cobranca_proj').value = tipoProj ? tipoProj.tipo_cobranca : '';
                document.getElementById('preco_proj').value = tipoProj ? `R$ ${parseFloat(tipoProj.preco).toFixed(2).replace('.', ',')}` : 'R$ 0,00';
                document.getElementById('tipo_cobranca_sinalizacao').value = tipoSinalizacao ? tipoSinalizacao.tipo_cobranca : '';
                document.getElementById('preco_sinalizacao').value = tipoSinalizacao ? `R$ ${parseFloat(tipoSinalizacao.preco).toFixed(2).replace('.', ',')}` : 'R$ 0,00';
            }

            modal.classList.add('active');
            modal.style.display = 'flex';
            document.querySelectorAll('.wizard-step').forEach(step => {
                step.classList.remove('active');
                step.style.display = 'none';
            });
            const step2 = document.getElementById('step-2');
            if (step2) {
                step2.style.display = 'block';
                step2.classList.add('active');
            } else {
                console.error('Step 2 não encontrado.');
                alert('Erro: Etapa 2 não encontrada.');
            }
        })
        .catch(err => {
            console.error('Erro ao carregar serviços:', err);
            alert('Erro ao carregar serviços.');
        });
}

function toggleAdicionarLocal() {
    const form = document.getElementById('formAdicionarLocal');
    form.style.display = form.style.display === 'block' ? 'none' : 'block';
    if (form.style.display === 'block') {
        document.getElementById('novoNomeLocal').value = '';
        document.getElementById('novoLink').checked = false;
        document.getElementById('novoProjecao').checked = false;
        document.getElementById('novoSinalizacao').checked = false;

        fetch(getUrl('dados_clientes.php'))
            .then(res => res.json())
            .then(dados => {
                if (dados.success && dados.servicos) {
                    const tipoLink = dados.servicos.find(s => s.tipo_servico === 'link');
                    const tipoProj = dados.servicos.find(s => s.tipo_servico === 'projecao');
                    const tipoSinalizacao = dados.servicos.find(s => s.tipo_servico === 'sinalizacao');
                    document.getElementById('novoLink').parentElement.style.display = tipoLink ? 'block' : 'none';
                    document.getElementById('novoProjecao').parentElement.style.display = tipoProj ? 'block' : 'none';
                    document.getElementById('novoSinalizacao').parentElement.style.display = tipoSinalizacao ? 'block' : 'none';
                }
            })
            .catch(err => console.error('Erro ao carregar serviços:', err));
    }
}

function salvarNovoLocal() {
    const nome = document.getElementById('novoNomeLocal').value.trim();
    const link = document.getElementById('novoLink').checked ? 1 : 0;
    const projecao = document.getElementById('novoProjecao').checked ? 1 : 0;
    const sinalizacao = document.getElementById('novoSinalizacao').checked ? 1 : 0;

    if (!nome) {
        alert('Informe o nome do local.');
        return;
    }

    fetch(getUrl('salvar_novo_local.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            cliente_id: clienteEditado,
            nome: nome,
            link: link,
            projecao: projecao,
            sinalizacao: sinalizacao
        })
    })
    .then(res => res.json())
    .then(resp => {
        if (resp.success) {
            alert('Local cadastrado com sucesso!');
            toggleAdicionarLocal();
            location.reload();
        } else {
            alert('Erro: ' + (resp.message || 'Erro ao salvar local.'));
        }
    })
    .catch(err => {
        console.error('Erro ao salvar local:', err);
        alert('Erro ao salvar local.');
    });
}

function excluirLocal(localId) {
    if (!confirm('Tem certeza que deseja excluir este local?')) return;

    fetch(getUrl('excluir_local.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ local_id: localId })
    })
    .then(res => res.json())
    .then(resp => {
        if (resp.success) {
            alert('Local excluído com sucesso!');
            location.reload();
        } else {
            alert('Erro: ' + (resp.message || 'Erro ao excluir local.'));
        }
    })
    .catch(err => {
        console.error('Erro ao excluir local:', err);
        alert('Erro ao excluir local.');
    });
}

function fecharWizard() {
    const modal = document.getElementById('modalWizard');
    if (modal) {
        modal.classList.remove('active');
        modal.style.display = 'none';
        document.querySelectorAll('.wizard-step').forEach(step => {
            step.classList.remove('active');
            step.style.display = 'none';
        });
        const step1 = document.getElementById('step-1');
        if (step1) {
            step1.classList.add('active');
            step1.style.display = 'block';
        }
    }
}

function proximoPasso(n) {
    const nome = document.getElementById('nomeCliente');
    const senha = document.getElementById('senhaCliente');
    const confirmar = document.getElementById('senhaConfirmacao');
    const tipo = document.getElementById('tipoUsuario')?.value;

    if (n === 2) {
        if (!validarCamposObrigatorios([nome, senha, confirmar], 'Preencha o nome e as senhas.')) return;
        if (senha.value !== confirmar.value) {
            alert('As senhas não coincidem.');
            return;
        }

        document.querySelectorAll('.wizard-step').forEach(step => {
            step.classList.remove('active');
            step.style.display = 'none';
        });
        const nextStep = document.getElementById('step-2');
        if (nextStep) {
            nextStep.style.display = 'block';
            nextStep.classList.add('active');
        } else {
            console.error('Step 2 não encontrado.');
            alert('Erro: Etapa 2 não encontrada.');
        }
        return;
    }

    if (n === 3) {
        if (!validarServicos()) return;

        if (document.getElementById('servico_link')?.checked) {
            const velocidades = document.querySelectorAll('.velocidade-item');
            if (velocidades.length === 0) {
                alert('Adicione pelo menos uma velocidade para o serviço de Link.');
                return;
            }
            for (const item of velocidades) {
                const down = item.querySelector('.velocidade_download')?.value.trim();
                const up = item.querySelector('.velocidade_upload')?.value.trim();
                if (!down || !up) {
                    alert('Preencha as velocidades de download e upload.');
                    return;
                }
            }
        }

        servicoLinkSelecionado = document.getElementById('servico_link')?.checked || false;
        servicoProjecaoSelecionado = document.getElementById('servico_projecao')?.checked || false;
        servicoSinalizacaoSelecionado = document.getElementById('servico_sinalizacao')?.checked || false;

        document.querySelectorAll('.wizard-step').forEach(step => {
            step.classList.remove('active');
            step.style.display = 'none';
        });
        const nextStep = document.getElementById('step-3');
        if (nextStep) {
            carregarConfiguracaoValores();
            nextStep.style.display = 'block';
            nextStep.classList.add('active');
        } else {
            console.error('Step 3 não encontrado.');
            alert('Erro: Etapa 3 não encontrada.');
        }
        return;
    }

    if (n === 4) {
		console.log('👉 Indo para Step 4');
        document.querySelectorAll('.wizard-step').forEach(step => {
            step.classList.remove('active');
            step.style.display = 'none';
        });
        const nextStep = document.getElementById('step-4');
        if (nextStep) {
            // Inicializar o Step 4 com pelo menos um local
// Reaplica os valores dos serviços para garantir consistência

if (document.getElementById('containerLocais').children.length === 0) {
    adicionarLocal();
}
            nextStep.style.display = 'block';
            nextStep.classList.add('active');
        } else {
            console.error('Step 4 não encontrado.');
            alert('Erro: Etapa 4 não encontrada.');
        }
        return;
    }

    if (n === 5) {
        const nome = document.getElementById('nomeCliente')?.value.trim() || '';
        const tipo = document.getElementById('tipoUsuario')?.value || '';

        let resumoHTML = `<p><strong>Nome:</strong> ${nome}</p>`;
        resumoHTML += `<p><strong>Tipo:</strong> ${tipo === 'admin' ? 'Administrador' : 'Comum'}</p>`;

        let servicosHTML = '';
        if (servicoLinkSelecionado) {
            const velocidades = document.querySelectorAll('.velocidade-item');
            velocidades.forEach((item, i) => {
                const down = item.querySelector('.velocidade_download')?.value.trim() || '';
                const tipo = document.querySelectorAll('.tipo_cobranca')[i]?.value || '';
                const preco = document.querySelectorAll('.preco_link')[i]?.value || '';
                servicosHTML += `<li>Link ${down} – ${tipo} – ${preco}</li>`;
            });
        }
        if (servicoProjecaoSelecionado) {
            const tipo = document.querySelector('[name="tipo_cobranca_proj"]')?.value || '';
            const preco = document.querySelector('[name="preco_proj"]')?.value || '';
            servicosHTML += `<li>Projeção – ${tipo} – ${preco}</li>`;
        }
        if (servicoSinalizacaoSelecionado) {
            const tipo = document.querySelector('[name="tipo_cobranca_sinalizacao"]')?.value || '';
            const preco = document.querySelector('[name="preco_sinalizacao"]')?.value || '';
            servicosHTML += `<li>Sinalização – ${tipo} – ${preco}</li>`;
        }

        resumoHTML += `<p><strong>Serviços e Valores:</strong></p><ul>${servicosHTML || '<li>Nenhum</li>'}</ul>`;

        const locais = document.querySelectorAll('#containerLocais .form-group');
        let locaisHTML = '';
        locais.forEach((div, i) => {
            const nomeLocal = div.querySelector('input[type="text"]')?.value.trim() || '';
            const temLink = div.querySelector(`#link_${i + 1}`)?.checked ? 'Link' : '';
            const temProj = div.querySelector(`#projecao_${i + 1}`)?.checked ? 'Projeção' : '';
            const temSinal = div.querySelector(`#sinalizacao_${i + 1}`)?.checked ? 'Sinalização' : '';
            const servicos = [temLink, temProj, temSinal].filter(s => s).join(', ');
            locaisHTML += `<li>${nomeLocal} – ${servicos || 'Nenhum serviço selecionado'}</li>`;
        });

        resumoHTML += `<p><strong>Locais do Cliente:</strong></p><ul>${locaisHTML || '<li>Nenhum local cadastrado</li>'}</ul>`;

        const step5 = document.getElementById('step-5');
        if (step5) {
            step5.innerHTML = `
                <h3>5. Resumo e Confirmação</h3>
                ${resumoHTML}
                <button onclick="voltarPasso(4)" class="btn-secondary">Voltar</button>
                <button class="btn" onclick="salvarCliente()">Finalizar Cadastro</button>
            `;
        }
    }

    document.querySelectorAll('.wizard-step').forEach(step => {
        step.classList.remove('active');
        step.style.display = 'none';
    });
    const nextStep = document.getElementById('step-' + n);
    if (nextStep) {
        nextStep.style.display = 'block';
        nextStep.classList.add('active');
    } else {
        console.error('Step ' + n + ' não encontrado.');
        alert('Erro: Etapa ' + n + ' não encontrada.');
    }
}

function voltarPasso(n) {
    document.querySelectorAll('.wizard-step').forEach(step => {
        step.classList.remove('active');
        step.style.display = 'none';
    });
    const prevStep = document.getElementById('step-' + n);
    if (prevStep) {
        prevStep.style.display = 'block';
        prevStep.classList.add('active');
    } else {
        console.error('Step ' + n + ' não encontrado.');
        alert('Erro: Etapa ' + n + ' não encontrada.');
    }
}

function validarServicos() {
    const link = document.getElementById('servico_link')?.checked || false;
    const projecao = document.getElementById('servico_projecao')?.checked || false;
    const sinalizacao = document.getElementById('servico_sinalizacao')?.checked || false;

    if (!link && !projecao && !sinalizacao) {
        alert('Selecione pelo menos um serviço para continuar.');
        return false;
    }

    return true;
}

function adicionarLocal() {
    console.log("🔧 adicionarLocal foi chamada");
    contadorLocais++;
    const container = document.getElementById('containerLocais');
    if (!container) {
        console.error('Contêiner de locais não encontrado.');
        alert('Erro: Contêiner de locais não encontrado.');
        return;
    }

    const div = document.createElement('div');
    div.className = 'form-group';
    div.dataset.localIndex = contadorLocais;

    let checkboxes = '';
    if (servicoLinkSelecionado) {
        checkboxes += `<label><input type="checkbox" id="link_${contadorLocais}"> Link</label>`;
    }
    if (servicoProjecaoSelecionado) {
        checkboxes += `<label><input type="checkbox" id="projecao_${contadorLocais}"> Projeção</label>`;
    }
    if (servicoSinalizacaoSelecionado) {
        checkboxes += `<label><input type="checkbox" id="sinalizacao_${contadorLocais}"> Sinalização Digital</label>`;
    }

div.innerHTML = `
    <div style="border: 2px solid red; padding: 10px; background: #ffe;">
        <strong>⚠️ Bloco de Local ${contadorLocais} gerado</strong>
        <input type="text" placeholder="Nome do Local">
        <div class="checkbox-group" style="margin-top: 10px;">
            ${servicoLinkSelecionado ? `<label><input type="checkbox" id="link_${contadorLocais}"> Link</label>` : ''}
            ${servicoProjecaoSelecionado ? `<label><input type="checkbox" id="projecao_${contadorLocais}"> Projeção</label>` : ''}
            ${servicoSinalizacaoSelecionado ? `<label><input type="checkbox" id="sinalizacao_${contadorLocais}"> Sinalização Digital</label>` : ''}
        </div>
    </div>
`;
console.log("🧱 div gerado:", div.outerHTML);

    container.appendChild(div);
    atualizarNumeracaoLocais();
}

function removerLocal(button) {
    const div = button.closest('.form-group');
    div.remove();
    atualizarNumeracaoLocais();
}

function atualizarNumeracaoLocais() {
    const grupos = document.querySelectorAll('#containerLocais .form-group');
    grupos.forEach((grupo, index) => {
        const span = grupo.querySelector('.local-container span');
        if (span) span.textContent = `Local ${index + 1}`;
    });

    const botoesRemover = document.querySelectorAll('.btn-remover');
    if (grupos.length === 1) {
        botoesRemover.forEach(btn => btn.style.display = 'none');
    } else {
        botoesRemover.forEach(btn => btn.style.display = 'inline-block');
    }
}

function toggleOpcoes(id) {
    const box = document.getElementById(`opcoes_${id}`);
    const button = document.querySelector(`.btn-opcoes[onclick="toggleOpcoes(${id})"]`);
    const visivel = box.style.display === 'flex';
    box.style.display = visivel ? 'none' : 'flex';
    button.textContent = visivel ? '🔽' : '🔼';
}

function salvarCliente() {
    const nome = document.getElementById('nomeCliente')?.value.trim() || '';
    const senha = document.getElementById('senhaCliente')?.value.trim() || '';
    const tipo = document.getElementById('tipoUsuario')?.value || '';

    const servicoLink = document.getElementById('servico_link')?.checked || false;
    const servicoProjecao = document.getElementById('servico_projecao')?.checked || false;
    const servicoSinalizacao = document.getElementById('servico_sinalizacao')?.checked || false;

    const servicos = {};

    if (servicoLink) {
        const velocidades = [];
        const velocidadeItens = document.querySelectorAll('.velocidade-item');
        velocidadeItens.forEach((item, index) => {
            const download = item.querySelector('.velocidade_download')?.value.trim() || '';
            const upload = item.querySelector('.velocidade_upload')?.value.trim() || '';
            const tipoCobranca = document.querySelector(`select[name="velocidades_link[${index}][tipo]"]`)?.value || '';
            const preco = document.querySelector(`input[name="velocidades_link[${index}][preco]"]`)?.value || 'R$ 0,00';
            velocidades.push({ download, upload, tipo_cobranca: tipoCobranca, preco });
        });
        servicos.link = velocidades;
    }

    if (servicoProjecao) {
        servicos.projecao = {
            tipo_cobranca: document.querySelector('[name="tipo_cobranca_proj"]')?.value || '',
            preco: document.querySelector('[name="preco_proj"]')?.value || 'R$ 0,00'
        };
    }

    if (servicoSinalizacao) {
        servicos.sinalizacao = {
            tipo_cobranca: document.querySelector('[name="tipo_cobranca_sinalizacao"]')?.value || '',
            preco: document.querySelector('[name="preco_sinalizacao"]')?.value || 'R$ 0,00'
        };
    }

    const locais = [];
    document.querySelectorAll('#containerLocais .form-group').forEach((div, i) => {
        const nome = div.querySelector(`input[type="text"]`)?.value?.trim() || '';
        const link = div.querySelector(`#link_${i + 1}`)?.checked || false;
        const projecao = div.querySelector(`#projecao_${i + 1}`)?.checked || false;
        const sinalizacao = div.querySelector(`#sinalizacao_${i + 1}`)?.checked || false;
        locais.push({ nome, link, projecao, sinalizacao });
    });

    const dados = {
        nomeCliente: nome,
        senhaCliente: senha,
        tipoCliente: tipo,
        servicos: servicos,
        locais: locais
    };

    fetch(getUrl('salvar_wizard.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(dados)
    })
    .then(async res => {
        const texto = await res.text();
        try {
            const json = JSON.parse(texto);
            alert(json.mensagem || 'Cliente salvo com sucesso!');
            window.location.reload();
        } catch (e) {
            console.error('Erro ao salvar:', texto);
            alert('Erro ao salvar cliente. Verifique o console.');
        }
    })
    .catch(err => {
        console.error('Erro de rede:', err);
        alert('Erro de conexão com o servidor.');
    });
}

function aplicarMascaraMoeda(input) {
    function formatarValor(valor) {
        valor = valor.replace(/\D/g, '');
        if (!valor) valor = '0';
        const centavos = parseInt(valor) || 0;
        const reais = centavos / 100;
        const valorFormatado = reais.toFixed(2)
            .replace('.', ',')
            .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return `R$ ${valorFormatado}`;
    }

    input.value = 'R$ 0,00';

    input.addEventListener('focus', (e) => {
        e.target.select();
    });

    input.addEventListener('input', (e) => {
        e.target.value = formatarValor(e.target.value);
    });
}

function toggleVelocidades() {
    const checkbox = document.getElementById('servico_link');
    const container = document.getElementById('velocidades_container');
    const bloco = document.getElementById('blocoVelocidades');

    if (!checkbox || !container || !bloco) {
        console.error('Elementos de velocidades não encontrados.');
        return;
    }

    if (checkbox.checked) {
        container.style.display = 'block';
        if (bloco.children.length === 0) {
            adicionarVelocidade();
        }
    } else {
        container.style.display = 'none';
        bloco.innerHTML = '';
    }
}

function adicionarVelocidade() {
    contadorVelocidades++;
    const bloco = document.getElementById('blocoVelocidades');
    if (!bloco) {
        console.error('Bloco de velocidades não encontrado.');
        return;
    }

    const div = document.createElement('div');
    div.className = 'velocidade-item';
    div.innerHTML = `
        <div class="servico-container" style="margin-bottom: 8px;">
            <input type="text" class="velocidade_download" placeholder="Download (Mbps)" oninput="atualizarUpload(this)">
            <input type="text" class="velocidade_upload" placeholder="Upload (Mbps)">
            <button type="button" onclick="this.parentElement.parentElement.remove(); atualizarContadorVelocidades()">❌</button>
        </div>
    `;

    bloco.appendChild(div);
}

function atualizarUpload(input) {
    const valorLimpo = input.value.replace(/\D/g, '');
    input.value = valorLimpo ? `${valorLimpo}mb` : '';
    const uploadInput = input.parentElement.querySelector('.velocidade_upload');

    if (uploadInput && uploadInput !== input) {
        uploadInput.value = input.value;
    }
}

function atualizarContadorVelocidades() {
    contadorVelocidades = document.querySelectorAll('.velocidade-item').length;
}

function carregarConfiguracaoValores() {
    const container = document.getElementById('config_valores');
    if (!container) {
        console.error('Contêiner config_valores não encontrado.');
        alert('Erro: Contêiner de configuração não encontrado.');
        return;
    }
    container.innerHTML = '';

    if (document.getElementById('servico_link')?.checked) {
        const velocidades = document.querySelectorAll('.velocidade-item');
        velocidades.forEach((item, index) => {
            const down = item.querySelector('.velocidade_download')?.value || '';
            const label = document.createElement('label');
            label.innerText = `Link ${down.toUpperCase()}:`;

            const select = document.createElement('select');
            select.className = 'tipo_cobranca';
            select.name = `velocidades_link[${index}][tipo]`;
            ['hora', 'dia', 'mês', 'evento'].forEach(opt => {
                const option = document.createElement('option');
                option.value = opt;
                option.textContent = opt.charAt(0).toUpperCase() + opt.slice(1);
                select.appendChild(option);
            });

            const inputPreco = document.createElement('input');
            inputPreco.type = 'text';
            inputPreco.placeholder = 'Preço R$';
            inputPreco.name = `velocidades_link[${index}][preco]`;
            inputPreco.className = 'preco_link';

            container.appendChild(label);
            container.appendChild(select);
            container.appendChild(inputPreco);
            container.appendChild(document.createElement('hr'));
        });
    }

    if (document.getElementById('servico_projecao')?.checked) {
        const label = document.createElement('label');
        label.innerText = 'Projeção:';

        const select = document.createElement('select');
        select.name = 'tipo_cobranca_proj';
        ['hora', 'dia', 'mês', 'evento'].forEach(opt => {
            const option = document.createElement('option');
            option.value = opt;
            option.textContent = opt.charAt(0).toUpperCase() + opt.slice(1);
            select.appendChild(option);
        });

        const inputPreco = document.createElement('input');
        inputPreco.type = 'text';
        inputPreco.placeholder = 'Preço R$';
        inputPreco.name = 'preco_proj';

        container.appendChild(label);
        container.appendChild(select);
        container.appendChild(inputPreco);
        container.appendChild(document.createElement('hr'));
    }

    if (document.getElementById('servico_sinalizacao')?.checked) {
        const label = document.createElement('label');
        label.innerText = 'Sinalização Digital:';

        const select = document.createElement('select');
        select.name = 'tipo_cobranca_sinalizacao';
        ['hora', 'dia', 'mês', 'evento'].forEach(opt => {
            const option = document.createElement('option');
            option.value = opt;
            option.textContent = opt.charAt(0).toUpperCase() + opt.slice(1);
            select.appendChild(option);
        });

        const inputPreco = document.createElement('input');
        inputPreco.type = 'text';
        inputPreco.placeholder = 'Preço R$';
        inputPreco.name = 'preco_sinalizacao';

        container.appendChild(label);
        container.appendChild(select);
        container.appendChild(inputPreco);
        container.appendChild(document.createElement('hr'));
    }

    container.querySelectorAll('input[type="text"]').forEach(input => {
        aplicarMascaraMoeda(input);
    });
}

function toggleHardware() {
    const container = document.getElementById('cadastroHardware');
    const seta = document.getElementById('setaHardware');
    const visivel = container.style.display === 'block';

    container.style.display = visivel ? 'none' : 'block';
    seta.textContent = visivel ? '🔽' : '🔼';
}

function toggleSubHardware(id) {
    const box = document.getElementById(id);
    const setaId = id === 'rbContainer' ? 'setaRb' : id === 'gboxContainer' ? 'setaGbox' : 'setaPainel';
    const seta = document.getElementById(setaId);
    const visivel = box.style.display === 'block';

    if (id === 'rbContainer' && rbCadastrada) {
        return;
    }

    box.style.display = visivel ? 'none' : 'block';
    seta.textContent = visivel ? '🔽' : '🔼';
}

function salvarRB() {
    const campos = [
        document.getElementById('rb_ip'),
        document.getElementById('rb_porta'),
        document.getElementById('rb_usuario'),
        document.getElementById('rb_senha')
    ];

    if (!validarCamposObrigatorios(campos)) return;

    const ip = campos[0].value.trim();
    const porta = campos[1].value.trim();
    const usuario = campos[2].value.trim();
    const senha = campos[3].value.trim();

    fetch(getUrl('salvar_rb.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ip, porta, usuario, senha })
    })
    .then(res => res.json())
    .then(resp => {
        if (resp.success) {
            alert(resp.message);
            rbCadastrada = true;
            document.getElementById('labelRb').style.display = 'none';
            salvarEListarPortas();
        } else {
            alert("Erro: " + resp.message);
        }
    })
    .catch(err => {
        console.error("Erro ao salvar RB:", err);
        alert("Erro ao salvar RB.");
    });
}

function atualizarSelecaoPortas() {
    const selects = document.querySelectorAll('#locaisPortasContainer select');
    const portasSelecionadas = Array.from(selects)
        .map(select => select.value)
        .filter(value => value !== '');

    selects.forEach(select => {
        const valorAtual = select.value;
        Array.from(select.options).forEach(option => {
            if (option.value === '' || option.value === valorAtual) {
                option.disabled = false;
            } else {
                option.disabled = portasSelecionadas.includes(option.value);
            }
        });
    });
}

function limparPorta(localId) {
    const select = document.querySelector(`#locaisPortasContainer select[data-local="${localId}"]`);
    select.value = '';
    atualizarSelecaoPortas();
}

function salvarAssociacoesPortas(rbId) {
    const selects = document.querySelectorAll('#locaisPortasContainer select');
    const associacoes = {};
    selects.forEach(select => {
        const localId = select.dataset.local;
        const portaSelecionada = select.value;
        if (portaSelecionada) {
            associacoes[portaSelecionada] = parseInt(localId);
        }
    });

    fetch(getUrl('salvar_associacao_portas.php'), {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ rb_id: rbId, associacoes })
    })
    .then(res => res.json())
    .then(resp => {
        if (resp.success) {
            alert(resp.message);
            location.reload();
        } else {
            alert("Erro: " + resp.message);
        }
    })
    .catch(err => {
        console.error("Erro na requisição:", err);
        alert("Erro ao salvar associações.");
    });
}

function salvarEListarPortas(rbDados = null) {
    let ip, porta, usuario, senha, rbId;

    if (rbDados) {
        ip = rbDados.ip || '';
        porta = rbDados.porta || '8728';
        usuario = rbDados.usuario || '';
        senha = rbDados.senha || '';
        rbId = rbDados.id;
    } else {
        const campos = [
            document.getElementById('rb_ip'),
            document.getElementById('rb_porta'),
            document.getElementById('rb_usuario'),
            document.getElementById('rb_senha')
        ];

        if (!document.getElementById('rb_ip').disabled && !validarCamposObrigatorios(campos, "Preencha todos os campos da RB.")) {
            return;
        }

        ip = campos[0].value.trim();
        porta = campos[1].value.trim();
        usuario = campos[2].value.trim();
        senha = campos[3].value.trim();
    }

    fetch(getUrl('consultar_portas_rb.php'), {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ ip, porta, usuario, senha })
    })
    .then(async res => {
        const text = await res.text();
        try {
            return JSON.parse(text);
        } catch (e) {
            console.error("Erro ao parsear JSON:", text);
            throw new Error("Resposta do servidor não é JSON válido.");
        }
    })
    .then(dados => {
        const resultado = document.getElementById('resultadoPortasRB');
        resultado.innerHTML = '';

        if (!dados.success) {
            resultado.innerHTML = `<p style="color:#636e72;">${dados.message}</p>`;
            return;
        }

        if (!rbDados) {
            document.getElementById('rb_ip').disabled = true;
            document.getElementById('rb_porta').disabled = true;
            document.getElementById('rb_usuario').disabled = true;
            document.getElementById('rb_senha').disabled = true;
            document.querySelector('#rbContainer button.btn').style.display = 'none';

            document.getElementById('infoRbCadastrada').style.display = 'block';
            document.getElementById('info_rb_ip').textContent = ip;
            document.getElementById('info_rb_porta').textContent = porta;
            document.getElementById('info_rb_usuario').textContent = usuario;

            rbId = dados.rb_id;
        }

        const locais = dados.salas || [];
        const portas = dados.portas || [];
        portasDisponiveisGlobal = [...portas.map(p => p.name)];
        locaisGlobal = locais;

        const container = document.getElementById('locaisPortasContainer');
        container.innerHTML = '<h4 style="margin-top: 15px; color: #2d3436;">Associar Portas aos Locais:</h4>';

        if (locais.length === 0) {
            container.innerHTML += '<p style="color:#666;">Nenhum local disponível para associação.</p>';
            return;
        }

        if (portas.length === 0) {
            container.innerHTML += '<p style="color:#666;">Nenhuma porta disponível na RB.</p>';
            return;
        }

        locais.forEach(local => {
            const div = document.createElement('div');
            div.className = 'local-porta-container';

            const label = document.createElement('label');
            label.textContent = `📍 ${local.nome}`;
            label.style.display = 'block';
            label.style.marginTop = '10px';

            const select = document.createElement('select');
            select.name = `local_${local.id}`;
            select.dataset.local = local.id;
            select.style.marginBottom = '6px';

            const opcaoPadrao = document.createElement('option');
            opcaoPadrao.value = '';
            opcaoPadrao.textContent = '-- Selecione a porta --';
            select.appendChild(opcaoPadrao);

            portasDisponiveisGlobal.forEach(porta => {
                const opt = document.createElement('option');
                opt.value = porta;
                opt.textContent = porta;
                if (local.porta_mikrotik === porta) {
                    opt.selected = true;
                }
                select.appendChild(opt);
            });

            select.addEventListener('change', atualizarSelecaoPortas);

            const btnLimpar = document.createElement('button');
            btnLimpar.textContent = 'Limpar';
            btnLimpar.className = 'btn-clear';
            btnLimpar.onclick = () => limparPorta(local.id);

            div.appendChild(label);
            div.appendChild(select);
            div.appendChild(btnLimpar);
            container.appendChild(div);
        });

        atualizarSelecaoPortas();

        const btnAtualizar = document.createElement('button');
        btnAtualizar.textContent = 'Atualizar';
        btnAtualizar.className = 'btn';
        btnAtualizar.style.marginTop = '15px';
        btnAtualizar.onclick = () => salvarAssociacoesPortas(rbId);
        container.appendChild(btnAtualizar);

        const resultadoPortas = document.getElementById('resultadoPortasRB');
        resultadoPortas.innerHTML = '';
    })
    .catch(erro => {
        console.error('Erro ao consultar portas:', erro);
        const container = document.getElementById('locaisPortasContainer');
        container.innerHTML = '<p style="color:#636e72;">Erro ao consultar a RB. Verifique o console para mais detalhes.</p>';
    });
}

function excluirRb(rbId) {
    if (!confirm("Tem certeza que deseja excluir esta RB?")) return;

    fetch(getUrl('excluir_rb.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ rb_id: rbId })
    })
    .then(res => res.json())
    .then(resp => {
        if (resp.success) {
            alert('RB excluída com sucesso!');
            rbCadastrada = false;
            document.getElementById('labelRb').style.display = 'block';
            location.reload();
        } else {
            alert('Erro: ' + (resp.message || 'Erro ao excluir.'));
        }
    })
    .catch(err => {
        console.error('Erro ao excluir RB:', err);
        alert('Erro ao excluir RB.');
    });
}

function abrirModalTrocarSenha() {
    const modal = document.getElementById('modalTrocarSenha');
    if (modal) {
        modal.style.display = 'flex';
    }
}

function fecharModalTrocarSenha() {
    const modal = document.getElementById('modalTrocarSenha');
    if (modal) {
        modal.style.display = 'none';
        document.getElementById('novaSenha').value = '';
        document.getElementById('confirmarSenha').value = '';
    }
}

function enviarTrocaSenha() {
    const nova = document.getElementById('novaSenha');
    const confirmar = document.getElementById('confirmarSenha');

    if (!validarCamposObrigatorios([nova, confirmar], 'Preencha os dois campos.')) {
        return;
    }
    if (nova.value !== confirmar.value) {
        alert('As senhas não coincidem.');
        return;
    }

    fetch(getUrl('trocar_senha.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ novaSenha: nova.value.trim() })
    })
    .then(res => res.json())
    .then(resp => {
        if (resp.success) {
            alert('Senha alterada com sucesso!');
            fecharModalTrocarSenha();
        } else {
            alert('Erro: ' + (resp.message || 'Erro desconhecido'));
        }
    })
    .catch(err => {
        console.error('Erro ao trocar senha:', err);
        alert('Erro ao trocar senha.');
    });
}

document.addEventListener('DOMContentLoaded', () => {
    // Esconder elementos de hardware por padrão
    const hardwareElements = [
        'cadastroHardware',
        'grupoRB',
        'grupoGbox',
        'grupoPainel'
    ];
    hardwareElements.forEach(id => {
        const element = document.getElementById(id);
        if (element) {
            element.style.display = 'none';
        }
    });

    const inputs = [
        document.getElementById('preco_link'),
        document.getElementById('preco_proj'),
        document.getElementById('preco_sinalizacao')
    ];
    inputs.forEach(input => {
        if (input) aplicarMascaraMoeda(input);
    });

    const botaoSenha = document.getElementById('btnTrocarSenha');
    if (botaoSenha) {
        botaoSenha.addEventListener('click', () => {
            abrirModalTrocarSenha();
        });
    }

    document.querySelectorAll('.modal-wizard').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                if (modal.id === 'modalWizard') {
                    fecharWizard();
                } else if (modal.id === 'modalTrocarSenha') {
                    fecharModalTrocarSenha();
                }
            }
        });
    });

    fetch(getUrl('dados_clientes.php'))
        .then(res => res.json())
        .then(dados => {
            if (dados.success) {
				// Mostrar APs cadastrados na interface
if (dados.aps_wifi && dados.aps_wifi.length > 0) {
    const container = document.getElementById('apWifiContainer');
    const lista = document.createElement('div');
    lista.style.marginTop = '15px';
    lista.innerHTML = '<h4>📡 APs Cadastrados:</h4>';

    dados.aps_wifi.forEach(ap => {
        const linha = document.createElement('div');
        linha.style.marginBottom = '6px';
        linha.innerHTML = `
            📡 <strong>${ap.nome}</strong> (${ap.ip})
            <button class="btn-secondary" style="margin-left:10px;" onclick="excluirApWifi(${ap.id})">❌ Excluir</button>
        `;
        lista.appendChild(linha);
    });

    container.appendChild(lista);
}

                document.getElementById('clienteNome').textContent = dados.cliente.nome;
                document.getElementById('clienteUsuario').textContent = dados.cliente.usuario;
                document.getElementById('clienteTipo').textContent = dados.cliente.tipo;
                document.getElementById('infoCliente').style.display = 'block';

                if (dados.rb) {
                    rbCadastrada = true;
                    const ip = dados.rb.ip || '';
                    const porta = dados.rb.porta || '8728';
                    const usuario = dados.rb.usuario || '';

                    document.getElementById('labelRb').style.display = 'none';
                    document.getElementById('rbContainer').style.display = 'none';
                    document.getElementById('infoRbCadastrada').style.display = 'block';
                    document.getElementById('info_rb_ip').textContent = ip;
                    document.getElementById('info_rb_porta').textContent = porta;
                    document.getElementById('info_rb_usuario').textContent = usuario;

                    const btnExcluir = document.createElement('button');
                    btnExcluir.textContent = "❌ Excluir RB";
                    btnExcluir.className = "btn-secondary";
                    btnExcluir.style.marginTop = "10px";
                    btnExcluir.onclick = () => excluirRb(dados.rb.id);
                    document.getElementById('infoRbCadastrada').appendChild(btnExcluir);

                    salvarEListarPortas(dados.rb);
                }

                const idLogado = dados.usuario_logado_id;
                const idCliente = dados.cliente.id;
                const tipoLogado = dados.tipo_usuario_logado;

                if (tipoLogado === 'admin' || idLogado === idCliente) {
                    document.getElementById('btnTrocarSenha').style.display = 'inline-block';
                }

                const lista = document.getElementById('listaLocais');
                lista.innerHTML = '';
                const ehAdmin = dados.tipo_usuario_logado === 'admin';
                dados.salas.forEach(local => {
                    const li = document.createElement('li');
                    li.className = 'local-item';
                    let html = `
                        <div class="local-info">
                            <span class="local-name">${local.nome}`;
                    if (local.porta_mikrotik) html += ` <span style="color:#666;">(${local.porta_mikrotik})</span>`;
                    html += `</span>
                            <span class="local-icons">`;
                    if (local.tem_link == 1) html += '🔗';
                    if (local.tem_projecao == 1) html += '🎥';
                    if (local.tem_sinalizacao == 1) html += '📺';
					if (local.tem_ap_wifi == 1) html += '📡';

                    html += `</span>
                        </div>`;

                    if (ehAdmin) {
                        html += `
                            <div class="local-actions">
                                <button class="btn-edit" onclick="toggleEdicaoLocal(${local.id})">✏️</button>
                                <button class="btn-delete" onclick="excluirLocal(${local.id})">🗑️</button>
                            </div>`;
                    }

                    html += `
                        <div id="edicaoLocal_${local.id}" class="form-group" style="display:none; margin-top: 10px; padding-left: 10px;">
                            <input type="text" id="inputNome_${local.id}" value="${local.nome}" placeholder="Nome do Local" style="margin-bottom: 4px; width: 200px;">
                            <label><input type="checkbox" id="checkLink_${local.id}" ${local.tem_link == 1 ? 'checked' : ''}> Link</label>
                            <label><input type="checkbox" id="checkProjecao_${local.id}" ${local.tem_projecao == 1 ? 'checked' : ''}> Projeção</label>
                            <label><input type="checkbox" id="checkSinalizacao_${local.id}" ${local.tem_sinalizacao == 1 ? 'checked' : ''}> Sinalização</label>
                            <div class="button-group" style="margin-top: 8px;">
                                <button class="btn-secondary" onclick="toggleEdicaoLocal(${local.id})">Cancelar</button>
                                <button class="btn" onclick="salvarEdicaoLocal(${local.id})">Salvar</button>
                            </div>
                        </div>
                    `;

                    li.innerHTML = html;
					
                    lista.appendChild(li);
                    document.getElementById('locaisCliente').style.display = 'block';
                });

                let mostrarRB = false;
                let mostrarGbox = false;
                let mostrarPainel = false;

                dados.salas.forEach(local => {
                    if (local.tem_link == 1) mostrarRB = true;
                    if (local.tem_projecao == 1) mostrarGbox = true;
                    if (local.tem_sinalizacao == 1) mostrarPainel = true;
                });

                if (mostrarRB) {
                    document.querySelector('.form-group label[onclick*="toggleSubHardware(\'rbContainer\')"]').parentElement.style.display = 'block';
                }
                if (mostrarGbox) {
                    document.querySelector('.form-group label[onclick*="toggleSubHardware(\'gboxContainer\')"]').parentElement.style.display = 'block';
                }
                if (mostrarPainel) {
                    document.querySelector('.form-group label[onclick*="toggleSubHardware(\'painelContainer\')"]').parentElement.style.display = 'block';
                }
            }
        })
        .catch(err => console.error('Erro ao buscar dados do cliente:', err));
});

function toggleEdicaoLocal(id) {
    const div = document.getElementById(`edicaoLocal_${id}`);
    div.style.display = (div.style.display === 'none' || div.style.display === '') ? 'block' : 'none';
}

function salvarEdicaoLocal(id) {
    const nome = document.getElementById(`inputNome_${id}`).value.trim();
    const link = document.getElementById(`checkLink_${id}`).checked ? 1 : 0;
    const projecao = document.getElementById(`checkProjecao_${id}`).checked ? 1 : 0;
    const sinalizacao = document.getElementById(`checkSinalizacao_${id}`).checked ? 1 : 0;

    if (!nome) {
        alert('Informe o nome do local.');
        return;
    }

    fetch(getUrl('salvar_edicao_local.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, nome, link, projecao, sinalizacao })
    })
    .then(res => res.json())
    .then(resp => {
        if (resp.success) {
            alert('Local atualizado com sucesso!');
            toggleEdicaoLocal(id);
            location.reload();
        } else {
            alert('Erro ao salvar: ' + (resp.message || 'Erro desconhecido'));
        }
    })
    .catch(err => {
        console.error('Erro na requisição:', err);
        alert('Erro ao salvar o local.');
    });
}

document.addEventListener('input', function (e) {
    if (e.target.classList.contains('velocidade_upload')) {
        const valor = e.target.value.replace(/\D/g, '');
        e.target.value = valor ? `${valor}mb` : '';
    }
});
function salvarApWifi() {
    const ip       = document.getElementById('ap_ip');
    const modelo   = document.getElementById('ap_modelo');
    const usuario  = document.getElementById('ap_usuario');
    const senha    = document.getElementById('ap_senha');
    const porta    = document.getElementById('ap_porta');
    const sala_id  = document.getElementById('ap_sala');
	const nome     = document.getElementById('ap_nome'); // Novo campo

    const resp = document.getElementById('resultadoApWifi');

    if (!ip || !modelo || !usuario || !senha || !porta || !sala_id) {
        resp.innerHTML = `<span style="color:red;">❌ Elemento(s) não encontrado(s) no DOM.</span>`;
        return;
    }

    if (
        !ip.value.trim() || !usuario.value.trim() ||
        !senha.value.trim() || !porta.value.trim() ||
        !sala_id.value.trim()
    ) {
        resp.innerHTML = `<span style="color:red;">❌ Campos obrigatórios ausentes.</span>`;
        return;
    }

    const dados = new FormData();

    if (!modelo.value || modelo.value.trim() === "") {
        modelo.selectedIndex = 0;
    }

    dados.append('ip', ip.value);
    dados.append('modelo', modelo.value);
    dados.append('usuario', usuario.value);
    dados.append('senha', senha.value);
    dados.append('porta', porta.value);
    dados.append('sala_id', sala_id.value);
	dados.append('nome', nome.value); // Adicionado

    fetch(getUrl('salvar_ap_wifi.php'), {
        method: 'POST',
        body: dados
    })
    .then(res => res.json())
    .then(res => {
        if (res.ok) {
            // Mensagem
            resp.innerHTML = `<span style="color:green;">✅ ${res.mensagem}</span>`;

            // Adiciona novo AP na lista
            const container = document.getElementById('apWifiContainer');
            const lista = container.querySelector('div') || (() => {
                const novo = document.createElement('div');
                novo.style.marginTop = '15px';
                novo.innerHTML = '<h4>📡 APs Cadastrados:</h4>';
                container.appendChild(novo);
                return novo;
            })();

            const linha = document.createElement('div');
            linha.style.marginBottom = '6px';
            linha.innerHTML = `
📡 <strong>${nome.value}</strong> (${ip.value})
                <button class="btn-secondary" style="margin-left:10px;" onclick="excluirApWifi(${res.id || 0})">❌ Excluir</button>
            `;
            lista.appendChild(linha);

            // Limpa o formulário
            ip.value = '';
            usuario.value = '';
            senha.value = '';
            porta.value = '80';
            sala_id.selectedIndex = 0;
            modelo.selectedIndex = 0;
			nome.value = ''; // Limpa o novo campo
        } else {
            resp.innerHTML = `<span style="color:red;">❌ ${res.mensagem}</span>`;
        }
    })
    .catch(erro => {
        resp.innerHTML = `<span style="color:red;">Erro ao salvar AP.</span>`;
        console.error(erro);
    });
}

window.salvarApWifi = salvarApWifi;

function excluirApWifi(apId) {
    if (!confirm('Tem certeza que deseja excluir este AP?')) return;

    fetch(getUrl('excluir_ap_wifi.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: apId })
    })
    .then(res => res.json())
    .then(resp => {
        if (resp.success) {
            alert(resp.message || 'AP excluído com sucesso!');
            location.reload();
        } else {
            alert(resp.message || 'Erro ao excluir AP.');
        }
    })
    .catch(err => {
        console.error('Erro ao excluir AP:', err);
        alert('Erro de rede.');
    });
}
