<?php
// Devolve os dados de monitoramento em JSON para a tela se atualizar sozinha.
require __DIR__ . '/funcoes.php';
require __DIR__ . '/conexao.php';
require __DIR__ . '/monitoramento.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

exigir_login();
echo json_encode(dados_cliente(carregar_monitoramento()), JSON_UNESCAPED_UNICODE);
