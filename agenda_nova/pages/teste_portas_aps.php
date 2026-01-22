<?php
session_name('job_sessao');
session_start();

// Simula o cliente
$_SESSION['cliente_editado'] = 129; // Altere conforme o ID real usado

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Teste Portas e APs</title>
</head>
<body>

<h3>Teste de Consulta de Portas e APs</h3>

<button onclick="testarConsulta()">Testar</button>

<pre id="resultado" style="background:#eee;padding:10px;"></pre>

<script>
function testarConsulta() {
  fetch('carregar_portas_aps.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      ids_salas: [54] // coloque aqui os IDs reais das salas associadas ao cliente
    })
  })
  .then(res => res.json())
  .then(data => {
    document.getElementById('resultado').textContent = JSON.stringify(data, null, 2);
  })
  .catch(err => {
    document.getElementById('resultado').textContent = 'Erro: ' + err;
  });
}
</script>

</body>
</html>
