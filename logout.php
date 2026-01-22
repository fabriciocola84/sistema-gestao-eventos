<?php
// Define nome e caminho do cookie da sessão
ini_set('session.name', 'job_sessao');
ini_set('session.cookie_path', '/');

// Inicia sessão
session_start();

// Encerra sessão
session_unset();
session_destroy();

// Redireciona para o login com mensagem de sucesso
header("Location: /login.php?logout=1");
exit;
