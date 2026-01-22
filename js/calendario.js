let dataSelecionada = null;

// Reset formulário para estado padrão (habilitado)
function resetFormulario() {
    document.querySelectorAll('#formEvento input, #formEvento select, #formEvento textarea').forEach(el => {
        el.disabled = false;
        el.readOnly = false;
        el.style.backgroundColor = '';
        el.style.color = '';
        if (el.id === 'sala_id') {
            el.classList.remove('bloqueado');
        }
    });

    document.querySelectorAll('.ajusteHora, .ajusteData, #btnAgora').forEach(btn => {
        btn.disabled = false;
        btn.style.display = '';
    });

    document.getElementById('btnSalvar').style.display = 'inline-block';
    document.getElementById('btnSalvar').disabled = false;
    document.getElementById('btnExcluir').style.display = 'inline-block';
}

document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('calendar');

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'pt-br',
        timeZone: 'local',
        headerToolbar: {
            left: 'prev',
            center: 'today',
            right: 'next',
        },
        buttonText: {
            today: 'Hoje',
            month: 'Mês'
        },
        events: function(fetchInfo, successCallback, failureCallback) {
            fetch(`/agendamento/eventos.php?start=${fetchInfo.startStr}&end=${fetchInfo.endStr}`)
                .then(response => response.json())
                .then(data => {
                    const eventosConvertidos = data.map(ev => ({
                        id: ev.id,
                        title: ev.titulo,
                        start: ev.data_inicio,
                        end: ev.data_fim,
                        extendedProps: {
                            email_contato: ev.email_contato,
                            descricao_evento: ev.descricao_evento,
                            sala_id: ev.sala_id,
                            velocidade: ev.velocidade_id,
                    ssid: ev.ssid || '',
                    senha: ev.senha || ''
                        }
                    }));
                    successCallback(eventosConvertidos);
                })
                .catch(error => {
                    console.error('Erro ao carregar eventos:', error);
                    failureCallback(error);
                });
        },
dayCellDidMount: function (info) {
    const agora = new Date();
    agora.setHours(0, 0, 0, 0);

    const cellDate = new Date(info.date);
    cellDate.setHours(0, 0, 0, 0);

    if (cellDate < agora) {
        info.el.classList.add('fc-day-disabled');

        // 🔽 Aplique visualmente a cor cinza forçando no .fc-daygrid-day-frame
        const frame = info.el.querySelector('.fc-daygrid-day-frame');
        if (frame) {
            frame.style.backgroundColor = '#e0e0e0';
            frame.style.opacity = '0.6';
            frame.style.pointerEvents = 'none';
            frame.style.cursor = 'not-allowed';
        }
    }
},
dateClick: function (info) {
    const agora = new Date();
    agora.setHours(0, 0, 0, 0);

    const cellDate = new Date(info.date);
    cellDate.setHours(0, 0, 0, 0);

    // Se a data clicada é anterior a hoje, bloqueia
    if (cellDate < agora) return;

    dataSelecionada = info.dateStr;
    const isHoje = info.dateStr === new Date().toISOString().split('T')[0];
    abrirModal({ dateStr: info.dateStr, isHoje });
},
        eventClick: function (info) {
            setTimeout(() => abrirModal(info), 0); // garante renderização correta
        }
    });
document.getElementById('sala_id').addEventListener('change', async function () {
    const salaId = this.value;
    const blocoWifi = document.getElementById('bloco_wifi');

    if (!salaId) {
        blocoWifi.style.display = 'none';
        return;
    }

    try {
        const porta = window.location.port;
        const url = porta === '8888'
            ? `http://192.1.15.15:8888/pages/verifica_ap_por_sala.php?sala_id=${salaId}`
            : `pages/verifica_ap_por_sala.php?sala_id=${salaId}`;

        const resposta = await fetch(url);
        const dados = await resposta.json();

        // ✅ Se tiver antena para essa sala, mostra os campos de Wi-Fi
        // ❌ Se não tiver, oculta tudo
        blocoWifi.style.display = dados.tem_ap ? 'block' : 'none';
    } catch (e) {
        console.error('Erro ao verificar AP da sala:', e);
        blocoWifi.style.display = 'none';
    }
});
    calendar.render();
function atualizarMesReferencia() {
    const dataAtual = calendar.getDate();
    const opcoes = { month: 'long', year: 'numeric' };
    const mesFormatado = dataAtual.toLocaleDateString('pt-BR', opcoes);
    document.getElementById('mesReferencia').innerText =
        mesFormatado.charAt(0).toUpperCase() + mesFormatado.slice(1);
}

calendar.on('datesSet', atualizarMesReferencia);
atualizarMesReferencia();

    function abrirModal(info = null) {
        const evento = info?.event;
        const isNovo = !evento;

        if (!isNovo && (!evento.start || !evento.end)) {
            alert("Não foi possível abrir o evento. Dados incompletos.");
            return;
        }

        resetFormulario();
        document.getElementById('formEvento').reset();
        document.getElementById('eventoId').value = '';
        const agora = new Date();
        const agoraHoras = agora.toTimeString().substring(0, 5);

        if (!isNovo) {
            // Formata a data no fuso horário local
            const startDate = new Date(evento.start);
            const endDate = new Date(evento.end);
            const dataInicio = `${startDate.getFullYear()}-${String(startDate.getMonth() + 1).padStart(2, '0')}-${String(startDate.getDate()).padStart(2, '0')}`;
            const dataFim = `${endDate.getFullYear()}-${String(endDate.getMonth() + 1).padStart(2, '0')}-${String(endDate.getDate()).padStart(2, '0')}`;

            document.getElementById('data_inicio').value = dataInicio;
            document.getElementById('modalTitulo').innerText = 'Editar Evento';
            document.getElementById('btnSalvar').innerText = 'Atualizar';
            document.getElementById('eventoId').value = evento.id;
            document.getElementById('titulo').value = (evento.title || '').split(' - ')[0];

const salaId = evento.extendedProps.sala_id;
const selectSala = document.getElementById('sala_id');
if (selectSala && salaId) {
    selectSala.value = salaId;
    selectSala.readOnly = true;
    selectSala.classList.add('bloqueado');

    // ✅ Força a verificação do AP ao abrir o evento
    const eventoChange = new Event('change');
    selectSala.dispatchEvent(eventoChange);
}

            document.getElementById('inicio').value = new Date(evento.start).toTimeString().substring(0, 5);
            document.getElementById('fim').value = new Date(evento.end).toTimeString().substring(0, 5);
            document.getElementById('data_fim').value = dataFim;

            const campoEmail = document.getElementById('email_contato');
            if (campoEmail) campoEmail.value = evento.extendedProps.email_contato || '';

            const campoDescricao = document.getElementById('descricao_evento');
            if (campoDescricao) campoDescricao.value = evento.extendedProps.descricao_evento || '';

            const selectVelocidade = document.getElementById('velocidade_id');
            if (selectVelocidade && evento.extendedProps.velocidade) {
                selectVelocidade.value = evento.extendedProps.velocidade;
            }
// Preenche campos de Wi-Fi, se existirem
if (evento.extendedProps.ssid || evento.extendedProps.senha) {
    document.getElementById('wifi_ativo').checked = true;
    document.getElementById('campos_wifi').style.display = 'block';
    document.getElementById('ssid').value = evento.extendedProps.ssid || '';
    document.getElementById('senha_wifi').value = evento.extendedProps.senha || '';
} else {
    document.getElementById('wifi_ativo').checked = false;
    document.getElementById('campos_wifi').style.display = 'none';
    document.getElementById('ssid').value = '';
    document.getElementById('senha_wifi').value = '';
}

            const inicioEvento = new Date(evento.start);
            const fimEvento = new Date(evento.end);
            const isSomenteLeitura = (inicioEvento <= agora || fimEvento <= agora) && !usuarioAdmin;

            if (isSomenteLeitura) {
                document.querySelectorAll('#formEvento input, #formEvento select, #formEvento textarea').forEach(el => {
                    el.disabled = true;
                    el.readOnly = true;
                    el.style.backgroundColor = '#f0f0f0';
                    el.style.color = '#888';
                });

                document.querySelectorAll('.ajusteHora, .ajusteData, #btnAgora').forEach(btn => {
                    btn.disabled = true;
                    btn.style.display = 'none';
                });

                document.getElementById('btnSalvar').style.display = 'none';
                document.getElementById('btnExcluir').style.display = 'none';
            }

            document.getElementById('btnExcluir').onclick = function () {
                if (confirm("Deseja excluir este evento?")) {
                    fetch('agendamento/eventos.php', {
                        method: 'POST',
                        body: new URLSearchParams({
                            acao: 'excluir',
                            id: evento.id
                        })
                    })
                        .then(res => res.json())
                        .then(res => {
                            if (res.success) {
                                calendar.refetchEvents();
                                fecharModal();
                            } else {
                                alert(res.error || 'Erro ao excluir.');
                            }
                        });
                }
            };
        } else {
            document.getElementById('modalTitulo').innerText = 'Novo Evento';
const selectSala = document.getElementById('sala_id');
selectSala.disabled = false;
selectSala.readOnly = false;
selectSala.classList.remove('bloqueado');
            document.getElementById('btnSalvar').innerText = 'Salvar';
            document.getElementById('btnExcluir').style.display = 'none';

            let inicioHora = info.isHoje ? agoraHoras : '09:00';
            document.getElementById('inicio').value = inicioHora;
            document.getElementById('data_inicio').value = info.dateStr;

            const dataInicio = new Date(`${info.dateStr}T${inicioHora}:00`);
            let dataFim = new Date(dataInicio.getTime() + 30 * 60 * 1000);

            let horaFim = dataFim.getHours();
            let minFim = dataFim.getMinutes();
            let dataFimStr = info.dateStr; // Mantém a mesma data do início por padrão

            // Se cruzar a meia-noite, ajusta a data de término
            if (dataFim.getDate() !== dataInicio.getDate()) {
                dataFimStr = dataFim.toISOString().split('T')[0];
                horaFim = 0;
                minFim = (dataFim - new Date(dataFim.toISOString().split('T')[0] + 'T00:00:00')) / (1000 * 60);
            }

            document.getElementById('fim').value = `${String(horaFim).padStart(2, '0')}:${String(minFim).padStart(2, '0')}`;
            document.getElementById('data_fim').value = dataFimStr;
        }

        document.getElementById('modalEvento').style.display = 'block';
        document.getElementById('modalBackdrop').style.display = 'block';
    }

    function fecharModal() {
        document.getElementById('modalEvento').style.display = 'none';
        document.getElementById('modalBackdrop').style.display = 'none';
    }

    document.getElementById('btnAgora').addEventListener('click', function () {
        const agora = new Date();
        const horaAtual = agora.toTimeString().substring(0, 5);
        const campoInicio = document.getElementById('inicio');

        if (campoInicio.value !== horaAtual) {
            campoInicio.value = horaAtual;
            campoInicio.dispatchEvent(new Event('change'));
        }
    });

    document.getElementById('inicio').addEventListener('change', function () {
        const inicio = this.value;
        if (!inicio) return;

        let [h, m] = inicio.split(':').map(Number);
        let dataInicio = new Date(`${document.getElementById('data_inicio').value}T${inicio}:00`);
        let dataFim = new Date(dataInicio.getTime() + 30 * 60 * 1000); // Adiciona 30 minutos

        let hFim = dataFim.getHours();
        let mFim = dataFim.getMinutes();
        let dataFimStr = dataFim.toISOString().split('T')[0];

        // Se o horário de término cruzar a meia-noite, ajusta a data de término
        if (dataFim.getDate() !== dataInicio.getDate()) {
            hFim = 0; // Início do próximo dia
            mFim = (dataFim - new Date(dataFim.toISOString().split('T')[0] + 'T00:00:00')) / (1000 * 60); // Minutos restantes
        } else {
            // Se não cruza a meia-noite, a data de término deve ser a mesma do início
            dataFimStr = document.getElementById('data_inicio').value;
        }

        document.getElementById('fim').value = `${String(hFim).padStart(2, '0')}:${String(mFim).padStart(2, '0')}`;
        document.getElementById('data_fim').value = dataFimStr;
    });

    document.querySelectorAll('.ajusteHora').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.target;
            const input = document.getElementById(targetId);
            let [h, m] = input.value.split(':').map(Number);
            let passo = parseInt(btn.dataset.valor);

            m += passo;
            if (m >= 60) {
                h += Math.floor(m / 60);
                m = m % 60;
            } else if (m < 0) {
                h -= Math.ceil(Math.abs(m) / 60);
                m = 60 + (m % 60);
                if (m === 60) {
                    m = 0;
                    h += 1;
                }
            }

            // Limita o horário de início até 23:59 e não abaixo de 00:00
            if (targetId === 'inicio') {
                if (h > 23) {
                    h = 23;
                    m = 59;
                } else if (h < 0) {
                    h = 0;
                    m = 0;
                }
            } else {
                // Para o campo 'fim', permite que o horário cruze a meia-noite
                h = (h + 24) % 24;
            }

            input.value = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;

            // Se o campo ajustado for o "inicio", recalcula o "fim" e a "data_fim"
            if (targetId === 'inicio') {
                let dataInicio = new Date(`${document.getElementById('data_inicio').value}T${input.value}:00`);
                let dataFim = new Date(dataInicio.getTime() + 30 * 60 * 1000);

                let hFim = dataFim.getHours();
                let mFim = dataFim.getMinutes();
                let dataFimStr = dataFim.toISOString().split('T')[0];

                // Verifica se o evento cruza a meia-noite
                if (dataFim.getDate() !== dataInicio.getDate()) {
                    hFim = 0; // Início do próximo dia
                    mFim = (dataFim - new Date(dataFim.toISOString().split('T')[0] + 'T00:00:00')) / (1000 * 60); // Minutos restantes
                } else {
                    // Se não cruza a meia-noite, a data de término deve ser a mesma do início
                    dataFimStr = document.getElementById('data_inicio').value;
                }

                document.getElementById('fim').value = `${String(hFim).padStart(2, '0')}:${String(mFim).padStart(2, '0')}`;
                document.getElementById('data_fim').value = dataFimStr;
            }
        });
    });

    document.querySelectorAll('.ajusteData').forEach(btn => {
        btn.addEventListener('click', () => {
            const valor = parseInt(btn.dataset.valor);
            const input = document.getElementById('data_fim');
            const dataAtual = new Date(input.value);
            dataAtual.setDate(dataAtual.getDate() + valor);
            const novaData = dataAtual.toISOString().split('T')[0];
            input.value = novaData;
        });
    });

    document.getElementById('modalBackdrop').addEventListener('click', function (e) {
        if (e.target === this) fecharModal();
    });

    document.getElementById('formEvento').addEventListener('submit', function (e) {
        e.preventDefault();

        const inicio = document.getElementById('inicio').value;
        const fim = document.getElementById('fim').value;
        const dataInicio = dataSelecionada;
        const dataFim = document.getElementById('data_fim').value;
        const velocidade = document.getElementById('velocidade_id').value;
        if (!velocidade) {
            alert('Por favor, selecione uma velocidade de link.');
            return;
        }

        const dtInicio = new Date(`${dataInicio}T${inicio}`);
        const dtFim = new Date(`${dataFim}T${fim}`);
        const agora = new Date();

        dtInicio.setSeconds(0, 0);
        dtFim.setSeconds(0, 0);
        agora.setSeconds(0, 0);

        const cincoMinAntes = new Date(agora.getTime() - 5 * 60 * 1000);

        if (dtInicio < cincoMinAntes) {
            alert('O horário de início não pode ser mais de 5 minutos antes da hora atual.');
            return;
        }

        if ((dtFim - dtInicio) < 30 * 60 * 1000) {
            alert('O horário de fim deve ser pelo menos 30 minutos após o início.');
            return;
        }

        const dados = new FormData(this);
        if (!dados.has('data_inicio')) {
            dados.append('data_inicio', document.getElementById('data_inicio').value);
        }
        dados.append('data_fim', dataFim);

        fetch('agendamento/eventos.php', {
            method: 'POST',
            body: dados,
            credentials: 'same-origin'
        })
            .then(response => response.json())
            .then(resultado => {
                if (resultado.success) {
                    calendar.refetchEvents();
                    fecharModal();
                } else {
                    alert('Erro ao salvar: ' + resultado.error);
                }
            })
            .catch(error => {
                console.error("Erro na requisição:", error);
            });
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const checkboxWifi = document.getElementById('wifi_ativo');
    const camposWifi = document.getElementById('campos_wifi');

    if (checkboxWifi && camposWifi) {
        checkboxWifi.addEventListener('change', function () {
            camposWifi.style.display = this.checked ? 'block' : 'none';
        });
    }
});
