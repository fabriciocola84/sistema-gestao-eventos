<?php
session_start();

if ($_SESSION['tipo'] !== 'admin') {
  http_response_code(403);
  exit;
}

if (isset($_POST['cliente_id'])) {
  $_SESSION['cliente_editado'] = intval($_POST['cliente_id']);
  echo 'ok';
} else {
  http_response_code(400);
  echo 'cliente_id ausente';
}
