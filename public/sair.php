<?php
require_once __DIR__ . '/../src/conexao.php';
iniciarSessao();

// Sair só por POST com token, para outro site não deslogar o dono.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    $_SESSION = [];
    session_destroy();
}
header('Location: login.php');
