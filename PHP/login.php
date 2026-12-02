<?php
require __DIR__ . '/funcoes.php';
require __DIR__ . '/conexao.php';

if (usuario_logado() !== null) {
    redirecionar('sistema.php');
}

$erro = '';
$usuarioDigitado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioDigitado = mb_strtolower(trim($_POST['usuario'] ?? ''));
    $senha = $_POST['senha'] ?? '';

    if ($usuarioDigitado === '' || $senha === '') {
        $erro = 'Preencha usuário e senha para continuar.';
    } else {
        $resultado = autenticar($usuarioDigitado, $senha);
        if (isset($resultado['erro'])) {
            $erro = $resultado['erro'];
        } else {
            abrir_sessao($resultado['usuario'], isset($_POST['manter-conectado']));
            redirecionar('sistema.php');
        }
    }
}

header('Cache-Control: no-store');
require __DIR__ . '/../HTML/login.php';