<?php
// Função para processar agendamento
function agendarEvento($evento, $sala, $inicio, $fim) {
    // Recebe dados do evento e o sala, ativa a porta do Mikrotik
    ativarPortaMikrotik($sala);

    // Gerar ID único para o evento
    $eventoId = 'evento_' . uniqid();

    // Adiciona o evento na sessão
    $eventosPersistidos = isset($_SESSION['eventos']) ? $_SESSION['eventos'] : [];
    $eventosPersistidos[] = [
        'id' => $eventoId,
        'title' => "$evento - $sala",
        'start' => $inicio,
        'end' => $fim,
        'sala' => $sala
    ];

    $_SESSION['eventos'] = $eventosPersistidos;

    return $eventoId;  // Retorna o ID do evento
}

// Função para cancelar o evento
function cancelarEvento($eventoIdCancelado) {
    $eventosPersistidos = isset($_SESSION['eventos']) ? $_SESSION['eventos'] : [];
    $eventosPersistidos = array_filter($eventosPersistidos, function($evento) use ($eventoIdCancelado) {
        return $evento['id'] !== $eventoIdCancelado;
    });

    $_SESSION['eventos'] = array_values($eventosPersistidos); // Re-indexa o array
}
?>
