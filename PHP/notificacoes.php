<?php
require __DIR__ . '/funcoes.php';
require __DIR__ . '/conexao.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$usuario = exigir_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido()) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'erro' => 'Requisição inválida.']);
    exit;
}

modificar('UPDATE usuarios SET notificacoes_vistas_em = NOW() WHERE id = ?', 'i', [$usuario['id']]);
echo json_encode(['ok' => true]);
