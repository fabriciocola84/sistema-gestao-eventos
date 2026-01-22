// Inicializando o Flatpickr para as datas
flatpickr(".datepicker", {
    enableTime: true,
    dateFormat: "Y-m-d H:i",
    minDate: "today",  // Impede a seleção de datas retroativas
});

// Inicializa o FullCalendar
let eventosPersistidos = JSON.parse(localStorage.getItem("eventos")) || [];

$('#calendar').fullCalendar({
    events: eventosPersistidos,
    editable: true,
    droppable: true,
    header: {
        left: 'prev,next today',
        center: 'title',
        right: 'month,agendaWeek,agendaDay'
    },
    eventClick: function(event) {
        document.getElementById("eventoDetalhes").textContent = 
            `Evento: ${event.title}\nSala: ${event.sala}\nInício: ${event.start.format('YYYY-MM-DD HH:mm')}\nFim: ${event.end.format('YYYY-MM-DD HH:mm')}`;
        document.getElementById("eventoInfo").style.display = "block";

        document.getElementById("cancelarEventoBtn").onclick = function() {
            $('#calendar').fullCalendar('removeEvents', event.id);
            eventosPersistidos = eventosPersistidos.filter(function(evt) {
                return evt.id !== event.id;
            });
            localStorage.setItem("eventos", JSON.stringify(eventosPersistidos));
            document.getElementById("eventoInfo").style.display = "none";
            alert("Evento cancelado com sucesso!");
        };
    }
});

// Captura a submissão do formulário
document.getElementById("agendamentoForm").addEventListener("submit", function(event) {
    event.preventDefault();

    var evento = document.getElementById("evento").value;
    var sala = document.getElementById("sala").value;
    var inicio = document.getElementById("inicio").value;
    var fim = document.getElementById("fim").value;

    // Verificar se todos os campos estão preenchidos
    if (!evento || !sala || !inicio || !fim) {
        alert("Todos os campos devem ser preenchidos.");
        return;
    }

    var eventoId = 'evento_' + Math.random().toString(36).substr(2, 9);

    var eventoNovo = {
        id: eventoId,
        title: evento + ' - ' + sala,
        start: inicio,
        end: fim,
        sala: sala
    };

    $('#calendar').fullCalendar('renderEvent', eventoNovo);
    eventosPersistidos.push(eventoNovo);
    localStorage.setItem("eventos", JSON.stringify(eventosPersistidos));

    alert("Evento agendado com sucesso!");
});

document.getElementById("btnAgora").addEventListener("click", function() {
    var agora = moment().format("YYYY-MM-DD HH:mm");
    document.getElementById("inicio").value = agora;
});

document.getElementById("closeInfo").addEventListener("click", function() {
    document.getElementById("eventoInfo").style.display = "none";
});
