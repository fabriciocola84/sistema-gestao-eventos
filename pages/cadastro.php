<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('job_sessao');
    session_start();
}

require_once __DIR__ . '/../conexao.php';

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciamento de Clientes</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/cadastro.css">
</head>
<body>
<?php include __DIR__ . '/../components/info_cliente.php'; ?>
<?php include __DIR__ . '/../components/locais_cliente.php'; ?>
<?php include __DIR__ . '/../components/modal_wizard.php'; ?>
<?php include __DIR__ . '/../components/modal_trocar_senha.php'; ?>

<div id="blocoCadastroRB">
    <?php include __DIR__ . '/../components/cadastro_hardware.php'; ?>
</div>
<script>
    const clienteEditado = <?php echo (int) ($_SESSION['cliente_editado'] ?? 0); ?>;
</script>
<script src="../js/cadastro.js"></script>
<script src="../js/gbox_provisionamento.js"></script>

</body>
</html>