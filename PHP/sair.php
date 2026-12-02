<?php
require __DIR__ . '/funcoes.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    encerrar_sessao();
    redirecionar('login.php');
}

redirecionar('sistema.php');