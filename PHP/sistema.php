<?php
require __DIR__ . '/funcoes.php';
require __DIR__ . '/conexao.php';
require __DIR__ . '/permissoes.php';
require __DIR__ . '/crud.php';
require __DIR__ . '/monitoramento.php';

$usuario = exigir_login();
$entidades = require __DIR__ . '/entidades.php';

$podeUsuarios = pode('gerenciar_usuarios');
$podeAlterar = pode('alterar_dados');

$views = ['dashboard', 'funcionario', 'empresa', 'relatorio'];
if ($podeUsuarios) {
    $views[] = 'usuario';
}
$view = in_array($_GET['view'] ?? '', $views, true) ? $_GET['view'] : 'dashboard';
$abasEmpresa = ['fazendas', 'dispositivos', 'pragas'];
$abaEmpresa = in_array($_GET['aba'] ?? '', $abasEmpresa, true) ? $_GET['aba'] : 'fazendas';

$monitoramento = carregar_monitoramento();
$empresas = $monitoramento['empresas'];
$dispositivos = $monitoramento['dispositivos'];
$pragas = $monitoramento['pragas'];
$plantacoes = $monitoramento['plantacoes'];
$funcionarios = listar_registros($entidades['funcionario']);
$usuarios = $podeUsuarios ? listar_registros($entidades['usuario']) : [];
$tiposPermitidos = tipos_que_pode_atribuir();

$notificacoes = gerar_notificacoes($monitoramento, notificacoes_vistas_em($usuario['id']));
$notificacoesNovas = count(array_filter($notificacoes, function ($n) {
    return $n['nova'];
}));

// Números do painel da tela Empresa
$totais = [
    'fazendas_ativas' => 0,
    'area' => 0.0,
    'zonas' => 0,
    'cultivos' => 0,
    'dispositivos' => count($dispositivos),
    'dispositivos_online' => 0,
    'pragas_ativas' => 0,
];
foreach ($empresas as $emp) {
    $totais['fazendas_ativas'] += $emp['status'] === 'Ativo' ? 1 : 0;
    $totais['area'] += (float) $emp['area'];
    $totais['zonas'] += (int) $emp['zonas'];
    $totais['cultivos'] += count($emp['cultivos']);
}
foreach ($dispositivos as $d) {
    $totais['dispositivos_online'] += $d['status'] === 'Online' ? 1 : 0;
}
foreach ($pragas as $p) {
    $totais['pragas_ativas'] += $p['status'] === 'Controlada' ? 0 : 1;
}
$destaque = null;
foreach ($plantacoes as $pl) {
    if ($destaque === null || $pl['resumo']['alertas'] > $destaque['resumo']['alertas']) {
        $destaque = $pl;
    }
}

$csrf = token_csrf();
$aviso = pegar_aviso();

$dadosCliente = dados_cliente($monitoramento);
$simulado = dados_simulados();

header('Cache-Control: no-store');
require __DIR__ . '/../HTML/sistema.php';
