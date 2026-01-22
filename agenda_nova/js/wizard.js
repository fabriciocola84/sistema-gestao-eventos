// Espera o DOM carregar para adicionar listeners
document.addEventListener('DOMContentLoaded', () => {
    const abrirBtn = document.getElementById('abrirWizard');
    if (abrirBtn) {
        abrirBtn.addEventListener('click', () => {
            document.getElementById('modalWizard').classList.add('active');
            mostrarEtapa(1);
            // Reset fusível ao abrir
            window.__EVENTO_FINALIZADO__ = false;
        });
    } else {
        console.warn('Elemento #abrirWizard não encontrado!');
    }

    // Configura listener para botão finalizar
    const candidatos = [
        document.getElementById('btnFinalizarEvento'),
        document.querySelector('button[data-action="finalizar"]'),
        document.querySelector('.btn-finalizar')
    ].filter(Boolean);
    candidatos.forEach((btn) => {
        // Impede submit
        btn.setAttribute('type', 'button');
        // Remove handlers inline
        btn.removeAttribute('onclick');
        btn.removeAttribute('onmousedown');
        btn.removeAttribute('onmouseup');
        // Clona para zerar listeners
        const limpo = btn.cloneNode(true);
        limpo.setAttribute('type', 'button');
        if (btn.id) limpo.id = btn.id; // Preserva ID
        limpo.textContent = btn.textContent;
        btn.replaceWith(limpo);
        // Adiciona listener
        limpo.addEventListener('click', onFinalizarClick);
        console.log('Listener adicionado a:', limpo.outerHTML);
    });
});

function fecharModal() {
    const modal = document.getElementById('modalWizard');
    if (modal) modal.classList.remove('active');
    // Reset para próxima abertura
    window.__EVENTO_FINALIZADO__ = false;
}
function mostrarEtapa(n) {
    const steps = document.querySelectorAll('.wizard-step');
    if (steps.length === 0) {
        console.warn('Nenhum .wizard-step encontrado!');
        return;
    }
    steps.forEach((step, index) => {
        step.classList.toggle('active', index === n - 1);
    });
    if (n === 2) {
        carregarSalasDoCliente();
    } else if (n === 5) {
        const idsSalas = Array.from(document.querySelectorAll('input[name="locais"]:checked')).map(cb => parseInt(cb.value));
        carregarPortasEAPsDasSalas(idsSalas);
    }
}
function validarEtapa1() {
    const titulo = document.getElementById('tituloEvento')?.value?.trim() || '';
    const dataInicio = document.getElementById('dataInicio')?.value || '';
    const horaInicio = document.getElementById('horaInicio')?.value || '';
    const dataFim = document.getElementById('dataFim')?.value || '';
    const horaFim = document.getElementById('horaFim')?.value || '';
    const erro = document.getElementById('erroHorario');
    if (erro) erro.textContent = "";
    if (!titulo || !dataInicio || !horaInicio || !dataFim || !horaFim) {
        if (erro) erro.textContent = "Preencha todos os campos obrigatórios.";
        return;
    }
    const inicio = new Date(`${dataInicio}T${horaInicio}`);
    const fim = new Date(`${dataFim}T${horaFim}`);
    const agora = new Date();
    const cincoMinAtras = new Date(agora.getTime() - 5 * 60000);
    if (inicio < cincoMinAtras) {
        if (erro) erro.textContent = "O início deve ser no mínimo 5 minutos após o horário atual.";
        return;
    }
    const diffMinutos = (fim - inicio) / 60000;
    if (diffMinutos < 30) {
        if (erro) erro.textContent = "A duração do evento deve ser de pelo menos 30 minutos.";
        return;
    }
    proximaEtapa(2);
}
function validarEtapa2() {
    const selecionados = document.querySelectorAll('input[name="locais"]:checked');
    const erro = document.getElementById('erroLocais');
    if (erro) erro.textContent = "";
    if (selecionados.length === 0) {
        if (erro) erro.textContent = "Selecione pelo menos um local para continuar.";
        return;
    }
    proximaEtapa(3);
}
function validarEtapa3() {
    const select = document.getElementById('velocidadeEvento');
    const erro = document.getElementById('erroVelocidade');
    if (erro) erro.textContent = "";
    if (!select?.value) {
        if (erro) erro.textContent = "Selecione uma velocidade para continuar.";
        return;
    }
    proximaEtapa(4);
}
function validarEtapa4() {
    const ssid = document.getElementById('ssidWifi')?.value?.trim() || '';
    const senha = document.getElementById('senhaWifi')?.value?.trim() || '';
    const erro = document.getElementById('erroWifi');
    if (erro) erro.textContent = "";
    if ((ssid && !senha) || (!ssid && senha)) {
        if (erro) erro.textContent = "Se preencher o SSID, a senha também deve ser informada (e vice-versa).";
        return;
    }
    const idsSalas = Array.from(document.querySelectorAll('input[name="locais"]:checked')).map(cb => parseInt(cb.value));
    // Aguarda a resolução da promise antes de avançar
    carregarPortasEAPsDasSalas(idsSalas)
        .then(() => {
            const grupo = document.querySelector('#step5 .form-group');
            if (grupo?.innerHTML.trim() === '') {
                grupo.innerHTML = '<p>Carregando...</p>'; // Placeholder temporário
                setTimeout(() => proximaEtapa(5), 100); // Pequeno delay para garantir renderização
            } else {
                proximaEtapa(5);
            }
        })
        .catch(err => {
            if (erro) erro.textContent = "Erro ao carregar portas e APs.";
            console.error("Erro em validarEtapa4:", err);
        });
}
function validarEtapa5() {
    const erro = document.getElementById('erroPortas');
    if (erro) erro.textContent = "";
    try {
        const portas = document.querySelectorAll('input[name="portas"]:checked');
        const aps = document.querySelectorAll('input[name="aps"]:checked');
        if (portas.length === 0 && aps.length === 0) {
            if (erro) erro.textContent = "Selecione pelo menos uma porta ou um AP para continuar.";
            return;
        }
        // APENAS monta o resumo e avança para a etapa 6.
        montarResumoFinal();
        proximaEtapa(6);
    } catch (e) {
        if (erro) erro.textContent = "Erro ao validar as seleções.";
        console.error("Erro em validarEtapa5:", e);
    }
}
function montarResumoFinal() {
  const titulo = document.getElementById('tituloEvento')?.value?.trim() || '';
  const dataInicio = document.getElementById('dataInicio')?.value || '';
  const horaInicio = document.getElementById('horaInicio')?.value || '';
  const dataFim = document.getElementById('dataFim')?.value || '';
  const horaFim = document.getElementById('horaFim')?.value || '';
  const locaisSel = Array.from(document.querySelectorAll('input[name="locais"]:checked')).map(e => e.value);
  const velSel = document.getElementById('velocidadeEvento');
  const velocidadeTxt = velSel?.value || '';
  const ssid = document.getElementById('ssidWifi')?.value?.trim();
  const senha = document.getElementById('senhaWifi')?.value?.trim();
  const portasVals = Array.from(document.querySelectorAll('input[name="portas"]:checked')).map(e => e.value);
  const apsVals = Array.from(document.querySelectorAll('input[name="aps"]:checked')).map(e => e.value);
  const resumoBox = document.getElementById('resumoEvento');
  if (!resumoBox) return;
  // === mesmo layout “antigo/organizado” ===
  const html = `
    <div style="background:#f9f9f9; border:1px solid #ccc; padding:5px; border-radius:5px; max-height:300px; overflow-y:auto;">
      <h3 style="color:#2c3e50; margin:5px 0; border-bottom:1px solid #ccc; padding-bottom:5px;">Relatório do Evento</h3>
      <div style="margin:5px 0;"><strong>Título:</strong> <span>${titulo || 'Não especificado'}</span></div>
      <hr style="margin:5px 0; border:0; border-top:1px dashed #ccc;">
      <div style="margin:5px 0;"><strong>Início:</strong> <span>${dataInicio && horaInicio ? formatarData(dataInicio) + ' - ' + horaInicio : 'Não especificado'}</span></div>
      <hr style="margin:5px 0; border:0; border-top:1px dashed #ccc;">
      <div style="margin:5px 0;"><strong>Fim:</strong> <span>${dataFim && horaFim ? formatarData(dataFim) + ' - ' + horaFim : 'Não especificado'}</span></div>
      <hr style="margin:5px 0; border:0; border-top:1px dashed #ccc;">
      <div style="margin:5px 0;"><strong>Salas:</strong> <span>${locaisSel.length ? locaisSel.join(', ') : 'Nenhuma'}</span></div>
      <hr style="margin:5px 0; border:0; border-top:1px dashed #ccc;">
      <div style="margin:5px 0;"><strong>Velocidade:</strong> <span>${velocidadeTxt ? `${velocidadeTxt}Mb` : 'Não especificado'}</span></div>
      <hr style="margin:5px 0; border:0; border-top:1px dashed #ccc;">
      <div style="margin:5px 0;"><strong>Wi-Fi:</strong> <span>${ssid ? `SSID: ${ssid}, Senha: ${senha}` : 'Sem Wi-Fi'}</span></div>
      <hr style="margin:5px 0; border:0; border-top:1px dashed #ccc;">
      <div style="margin:5px 0;"><strong>Portas:</strong> <span>${portasVals.length ? portasVals.join(', ') : 'Nenhuma'}</span></div>
      <hr style="margin:5px 0; border:0; border-top:1px dashed #ccc;">
      <div style="margin:5px 0;"><strong>APs:</strong> <span>${apsVals.length ? apsVals.join(', ') : 'Nenhum'}</span></div>
    </div>
  `;
  resumoBox.innerHTML = html;
}
// trava geral: depois de criado, ninguém mais chama POST
window.__EVENTO_FINALIZADO__ = false;
async function finalizarCadastro() {
    // FUSÍVEL: se já finalizou, não reenvia - APENAS fecha
    if (window.__EVENTO_FINALIZADO__ === true) {
        if (typeof fecharModal === 'function') fecharModal();
        return true;
    }
    // Desabilita botão (se existir) para evitar clique duplo
    const btn = document.getElementById('btnFinalizarEvento');
    if (btn) { 
        btn.disabled = true; 
        btn.dataset._oldText = btn.textContent; 
        btn.textContent = 'Finalizando...'; 
    }
    try {
        // Coleta campos
        const titulo = document.getElementById('tituloEvento')?.value?.trim() || '';
        const dataInicio = document.getElementById('dataInicio')?.value || '';
        const horaInicio = document.getElementById('horaInicio')?.value || '';
        const dataFim = document.getElementById('dataFim')?.value || '';
        const horaFim = document.getElementById('horaFim')?.value || '';
        const inicio_iso = (dataInicio && horaInicio) ? `${dataInicio}T${horaInicio}` : null;
        const fim_iso = (dataFim && horaFim) ? `${dataFim}T${horaFim}` : null;
        // Locais selecionados (usaremos o primeiro como sala_id do evento)
        const locaisSel = Array.from(document.querySelectorAll('input[name="locais"]:checked')).map(e => parseInt(e.value, 10));
        const sala_id = locaisSel.length ? locaisSel[0] : 0;
        // Velocidade (se o seu select guarda id numérico, envia; se não, vai null)
        let velocidade_id = null;
        const velSel = document.getElementById('velocidadeEvento');
        if (velSel && velSel.value) {
            const parsed = parseInt(velSel.value, 10);
            velocidade_id = Number.isNaN(parsed) ? null : parsed;
        }
        // Wi-Fi opcional
        const ssid = document.getElementById('ssidWifi')?.value?.trim();
        const senha = document.getElementById('senhaWifi')?.value?.trim();
        const wifi = (ssid && senha) ? { ssid, senha, banda: 'ambas' } : null;
        // Portas e APs (por enquanto, só IDs simples; RB fica no próximo passo)
        const portasMarcadas = Array.from(document.querySelectorAll('input[name="portas"]:checked'));
        const apsMarcados = Array.from(document.querySelectorAll('input[name="aps"]:checked'));
        // OBS: o backend espera objetos {porta_id, rb_id}. Vamos enviar as portas depois,
        // quando incluirmos os data-atributos. Por agora, seguimos sem portas para validar o fluxo.
        const portas = []; // (próximo passo a gente preenche certo)
        const aps = apsMarcados.map(el => ({ ap_id: parseInt(el.value, 10) })).filter(x => x.ap_id > 0);
        // Valida mínimos (o resto o backend valida)
        if (!sala_id || !titulo || !inicio_iso || !fim_iso) {
            alert('Preencha sala, título, início e fim.');
            if (btn) { btn.disabled = false; btn.textContent = btn.dataset._oldText || 'Finalizar'; }
            return false;
        }
        // Monta payload
        const payload = {
            sala_id,
            titulo,
            email_contato: null,
            descricao: null,
            inicio_iso,
            fim_iso,
            velocidade_id,
            portas, // vazio por enquanto (vamos completar no próximo passo)
            aps,
            wifi,
            vlan_id: null, // backend aloca 101–110 automaticamente
            criado_por_modal_novo: 1
        };
        // Chama backend do PHP
        const resp = await fetch('/agendamento/provisionar_wizard.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify(payload)
        });
        const json = await resp.json().catch(() => ({}));
        if (!resp.ok || !json.ok) {
            // tenta extrair detalhes do backend (porta 8888 envia "erro")
            let detalhe = '';
            try { detalhe = json && json.erro ? `\nDetalhe: ${json.erro}` : ''; } catch(e){}
            // se não for JSON, pega o texto da resposta
            if (!detalhe) {
                try {
                    const txt = await resp.text();
                    if (txt && txt.length && txt.trim()[0] !== '{') detalhe = `\nHTTP ${resp.status}\n${txt.slice(0,300)}`;
                } catch(e){}
            }
            console.error('Falha ao criar evento:', json || resp);
            alert(`${json?.msg || 'Falha ao criar evento.'}${detalhe}`);
            if (btn) { btn.disabled = false; btn.textContent = btn.dataset._oldText || 'Finalizar'; }
            return false;
        }
        // Sucesso — mostra ID do evento e VLAN alocada
        const evento_id = json.evento_id;
        const vlan_id = json.vlan_id;
        // Atualiza o resumo (se existir)
        const resumoBox = document.getElementById('resumoEvento');
        if (resumoBox) {
            const extra = document.createElement('div');
            extra.style.margin = '5px 0';
            extra.innerHTML = `
                <hr style="margin:5px 0; border:0; border-top:1px dashed #ccc;">
                <div style="margin:5px 0;"><strong>VLAN alocada:</strong> <span>${vlan_id ?? '—'}</span></div>
                <div style="margin:5px 0;"><strong>ID do evento:</strong> <span>${evento_id}</span></div>
            `;
            // tenta anexar dentro do primeiro <div> do resumo; se não tiver, anexa direto
            (resumoBox.querySelector('div') || resumoBox).appendChild(extra);
        }
        // Marca como finalizado
        window.__EVENTO_FINALIZADO__ = true;
        // Agora sim mostramos o popup (por último)
        alert(`Evento #${evento_id} criado.\nVLAN alocada: ${vlan_id}.`);
        // Fecha o modal imediatamente após o sucesso
        if (typeof fecharModal === 'function') fecharModal();
        return true;
    } catch (e) {
        console.error('Erro em finalizarCadastro:', e);
        alert('Erro inesperado ao finalizar o evento.');
        if (btn) { btn.disabled = false; btn.textContent = btn.dataset._oldText || 'Finalizar Evento'; }
        return false;
    }
}
// Função auxiliar para formatar data
function formatarData(dataISO) {
    const partes = dataISO.split('-');
    return `${partes[2]}/${partes[1]}/${partes[0]}`;
}
function carregarSalasDoCliente() {
    const container = document.querySelector('#step2 .form-group');
    if (!container) {
        console.warn('#step2 .form-group não encontrado!');
        return;
    }
    container.innerHTML = '<label>Carregando salas...</label>';
    fetch('pages/listar_salas_cliente.php')
        .then(res => {
            if (!res.ok) throw new Error('Erro ao carregar salas');
            return res.json();
        })
        .then(res => {
            if (!res.salas || !Array.isArray(res.salas)) {
                container.innerHTML = '<label>Nenhuma sala encontrada.</label>';
                return;
            }
            const html = ['<label>Selecione as salas que serão utilizadas:</label>'];
            res.salas.forEach(sala => {
                html.push(`
                    <div class="local-container">
                        <label><input type="checkbox" name="locais" value="${sala.id}" aria-label="Sala ${sala.nome}"> ${sala.nome}</label>
                    </div>
                `);
            });
            container.innerHTML = html.join('');
        })
        .catch(err => {
            container.innerHTML = '<label>Erro ao carregar salas. <button onclick="carregarSalasDoCliente()">Tentar novamente</button></label>';
            console.error('Erro em carregarSalasDoCliente:', err);
        });
}
function carregarPortasEAPsDasSalas(salasSelecionadas) {
    const grupo = document.querySelector('#step5 .form-group');
    if (!grupo) {
        console.warn('#step5 .form-group não encontrado!');
        return Promise.reject(new Error('Grupo não encontrado'));
    }
    grupo.innerHTML = '<p>Carregando portas e APs...</p>';
    return fetch('pages/obter_portas_aps_por_salas.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ salas: salasSelecionadas })
    })
    .then(res => {
        if (!res.ok) throw new Error('Erro na resposta do servidor');
        return res.json();
    })
    .then(dados => {
        grupo.innerHTML = '';
        if (!dados.salas || dados.salas.length === 0) {
            grupo.innerHTML = '<p>Nenhum dado encontrado.</p>';
            return;
        }
        dados.salas.forEach(sala => {
            const wrapper = document.createElement('div');
            wrapper.className = 'sala-bloco';
            const toggleBtn = document.createElement('button');
            toggleBtn.textContent = (sala.selecionada ? '🔽' : '▶️') + ' ' + sala.nome;
            toggleBtn.style.cssText = "background:none;border:none;font-weight:bold;font-size:1em;margin-top:8px;margin-bottom:4px;color:#2c3e50;cursor:pointer";
            toggleBtn.setAttribute('aria-expanded', sala.selecionada ? 'true' : 'false');
            const divInterno = document.createElement('div');
            divInterno.className = sala.selecionada ? '' : 'hidden';
            divInterno.style.marginLeft = '12px';
            let hasContent = false;
            if (sala.portas && sala.portas.length > 0) {
                hasContent = true;
                divInterno.appendChild(document.createElement('hr'));
                sala.portas.forEach(porta => {
                    const p = document.createElement('div');
                    p.className = 'local-container';
                    p.innerHTML = `
                        <label>
                            <input type="checkbox" name="portas" value="${porta.default}" ${porta.selecionada ? 'checked' : ''} aria-label="Porta ${porta.nome}">
                            🔗 ${porta.nome}
                        </label>`;
                    divInterno.appendChild(p);
                });
            }
            if (sala.aps && sala.aps.length > 0) {
                hasContent = true;
                divInterno.appendChild(document.createElement('hr'));
                sala.aps.forEach(ap => {
                    const a = document.createElement('div');
                    a.className = 'local-container';
                    a.innerHTML = `
                        <label>
                            <input type="checkbox" name="aps" value="${ap.id}" ${ap.selecionada ? 'checked' : ''} aria-label="AP ${ap.nome}">
                            📡 ${ap.nome}
                        </label>`;
                    divInterno.appendChild(a);
                });
            }
            if (!hasContent) {
                divInterno.innerHTML = '<p>Nenhuma porta ou AP disponível.</p>';
            }
            toggleBtn.addEventListener('click', () => {
                console.log('Toggle clicado para', sala.nome);
                divInterno.classList.toggle('hidden');
                const isExpanded = !divInterno.classList.contains('hidden');
                toggleBtn.textContent = (isExpanded ? '🔽' : '▶️') + ' ' + sala.nome;
                toggleBtn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
            });
            wrapper.appendChild(toggleBtn);
            wrapper.appendChild(divInterno);
            grupo.appendChild(wrapper);
        });
    })
    .catch(err => {
        grupo.innerHTML = '<p>Erro ao carregar portas e APs. <button onclick="carregarPortasEAPsDasSalas(' + JSON.stringify(salasSelecionadas) + ')">Tentar novamente</button></p>';
        console.error('Erro em carregarPortasEAPsDasSalas:', err);
        throw err; // Re-throw para catch em validarEtapa4
    });
}
function proximaEtapa(n) {
    mostrarEtapa(n);
}
function voltarEtapa(n) {
    mostrarEtapa(n);
}
// === Controle do botão Finalizar ===
let _enviandoEvento = false;
async function onFinalizarClick(e) {
    if (e && typeof e.preventDefault === 'function') e.preventDefault();
    let btn = document.getElementById('btnFinalizarEvento') || (e && e.currentTarget);
    if (!btn) {
        // Fallback
        btn = document.querySelector('button[data-action="finalizar"], .btn-finalizar');
        if (!btn) {
            console.warn('Botão não encontrado em onFinalizarClick');
            return;
        }
    }
    btn.setAttribute('type', 'button'); // garante que não seja submit
    if (_enviandoEvento) {
        console.log('Já enviando, ignorando clique.');
        return;
    }
    _enviandoEvento = true;
    const textoOriginal = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Finalizando...';
    try {
        const ok = await finalizarCadastro();
        if (!ok) {
            // Restaura se falhou
            btn.disabled = false;
            btn.textContent = textoOriginal;
        }
        // Se ok, o fecharModal já foi chamado dentro de finalizarCadastro
    } catch (e) {
        console.error('Erro em onFinalizarClick:', e);
        btn.disabled = false;
        btn.textContent = textoOriginal;
    } finally {
        _enviandoEvento = false;
    }
}