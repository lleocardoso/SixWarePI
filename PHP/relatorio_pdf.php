<?php
require __DIR__ . '/funcoes.php';
require __DIR__ . '/conexao.php';
require __DIR__ . '/permissoes.php';
require __DIR__ . '/monitoramento.php';
require __DIR__ . '/pdf.php';

exigir_login();

$dados = carregar_monitoramento();
$empresaId = (string) ($_GET['empresa'] ?? '');
$cultivo = (string) ($_GET['cultivo'] ?? 'todos');
$chave = $empresaId . ':' . $cultivo;

if (!isset($dados['relatorios'][$chave])) {
    avisar('Selecione uma fazenda válida para gerar o relatório.');
    redirecionar('sistema.php?view=relatorio');
}
$rel = $dados['relatorios'][$chave];
$resumo = $rel['resumo'];

const CORES_CLASSE = [
    'sucesso' => [[215, 249, 226], [4, 92, 31]],
    'alerta' => [[255, 233, 194], [138, 83, 0]],
    'erro' => [[251, 218, 218], [122, 31, 31]],
    'info' => [[211, 228, 254], [31, 61, 115]],
    'resolvido' => [[215, 249, 226], [4, 92, 31]],
    'analise' => [[255, 233, 194], [138, 83, 0]],
    'pendente' => [[251, 218, 218], [122, 31, 31]],
];
const MARGEM = 40;
const LIMITE_INFERIOR = 790;

$pdf = new Pdf('Relatório LAVRA - ' . $rel['empresa']);
$largura = Pdf::LARGURA - 2 * MARGEM;
$geradoEm = date('d/m/Y') . ' às ' . date('H:i');

function cabecalho($pdf, $rel, $geradoEm)
{
    $pdf->novaPagina();
    $pdf->corPreenchimento(0, 69, 23);
    $pdf->retangulo(0, 0, Pdf::LARGURA, 78);
    $pdf->corPreenchimento(255, 255, 255);
    $pdf->fonte('negrito', 20);
    $pdf->texto(MARGEM, 40, 'LAVRA');
    $pdf->fonte('normal', 10);
    $pdf->texto(MARGEM, 58, 'Relatório de monitoramento');
    $pdf->texto(MARGEM, 40, $rel['empresa'], 'direita', Pdf::LARGURA - 2 * MARGEM);
    $pdf->texto(MARGEM, 58, 'Gerado em ' . $geradoEm, 'direita', Pdf::LARGURA - 2 * MARGEM);
    return 110;
}

function etiqueta($pdf, $x, $y, $texto, $classe, $alinharDireita = false)
{
    $cores = CORES_CLASSE[$classe] ?? CORES_CLASSE['info'];
    $pdf->fonte('negrito', 8);
    $w = $pdf->larguraTexto($texto) + 14;
    if ($alinharDireita) {
        $x -= $w;
    }
    $pdf->corPreenchimento($cores[0][0], $cores[0][1], $cores[0][2]);
    $pdf->retangulo($x, $y - 10, $w, 15);
    $pdf->corPreenchimento($cores[1][0], $cores[1][1], $cores[1][2]);
    $pdf->texto($x + 7, $y, $texto);
    $pdf->corPreenchimento(28, 28, 30);
    return $w;
}

function titulo_secao($pdf, $y, $texto)
{
    $pdf->corPreenchimento(28, 28, 30);
    $pdf->fonte('negrito', 12);
    $pdf->texto(MARGEM, $y, $texto);
    $pdf->corLinha(232, 232, 234);
    $pdf->linha(MARGEM, $y + 8, Pdf::LARGURA - MARGEM, $y + 8);
    return $y + 26;
}

function caixa($pdf, $x, $y, $w, $h)
{
    $pdf->corPreenchimento(247, 247, 248);
    $pdf->retangulo($x, $y, $w, $h);
    $pdf->corPreenchimento(28, 28, 30);
}

$y = cabecalho($pdf, $rel, $geradoEm);

// Identificação
$pdf->corPreenchimento(28, 28, 30);
$pdf->fonte('negrito', 15);
$pdf->texto(MARGEM, $y, $rel['empresa'] . ' — ' . $rel['cultivo']);
$y += 18;
$pdf->fonte('normal', 9.5);
$pdf->corPreenchimento(107, 108, 112);
$pdf->texto(MARGEM, $y, 'Zonas: ' . str_pad((string) $rel['zonas'], 2, '0', STR_PAD_LEFT)
    . '   ·   Área: ' . $rel['area'] . ' hectares'
    . '   ·   Última leitura: ' . ($resumo['atualizado_em'] ?? 'sem leituras')
    . (dados_simulados() ? '   ·   Dados simulados' : ''));
$y += 28;

// Indicadores
$indicadores = [
    ['Dispositivos operacionais', $resumo['dispositivos_online'] . '/' . $resumo['dispositivos_total']],
    ['Bombas online', $resumo['bombas_online'] . '/' . $resumo['bombas_total']],
    ['Pragas ativas', str_pad((string) $resumo['pragas_ativas'], 2, '0', STR_PAD_LEFT)],
    ['Alertas em aberto', str_pad((string) $resumo['alertas'], 2, '0', STR_PAD_LEFT)],
];
$espaco = 10;
$wBox = ($largura - $espaco * 3) / 4;
foreach ($indicadores as $i => $ind) {
    $x = MARGEM + $i * ($wBox + $espaco);
    caixa($pdf, $x, $y, $wBox, 58);
    $pdf->fonte('normal', 8.5);
    $pdf->corPreenchimento(107, 108, 112);
    $pdf->texto($x + 10, $y + 18, $pdf->encurtar($ind[0], $wBox - 20));
    $pdf->fonte('negrito', 20);
    $pdf->corPreenchimento(28, 28, 30);
    $pdf->texto($x + 10, $y + 45, $ind[1]);
}
$y += 76;

$ind = $resumo['indicadores'] ?? null;
if ($ind !== null) {
    $simulados = [
        ['Eficiência da irrigação', $ind['eficiencia'] !== null ? formatar_decimal($ind['eficiencia']) . '%' : '—'],
        ['Economia de água (L)', number_format((float) $ind['economia'], 0, ',', '.')],
        ['Irrigações hoje' . ($ind['irrigacoes'] ? ' (' . formatar_duracao($ind['irrigacao_minutos']) . ')' : ''), str_pad((string) $ind['irrigacoes'], 2, '0', STR_PAD_LEFT)],
        ['Inspeções hoje', str_pad((string) $ind['inspecoes'], 2, '0', STR_PAD_LEFT)],
    ];
    foreach ($simulados as $i => $item) {
        $x = MARGEM + $i * ($wBox + $espaco);
        caixa($pdf, $x, $y, $wBox, 58);
        $pdf->fonte('normal', 8.5);
        $pdf->corPreenchimento(107, 108, 112);
        $pdf->texto($x + 10, $y + 18, $pdf->encurtar($item[0], $wBox - 20));
        $pdf->fonte('negrito', 17);
        $pdf->corPreenchimento(28, 28, 30);
        $pdf->texto($x + 10, $y + 45, $pdf->encurtar($item[1], $wBox - 20));
    }
    $y += 76;
}

// Temperatura e umidade
$wMeia = ($largura - $espaco) / 2;
$faixa = $resumo['faixa'];
$medidas = [
    [
        'Temperatura média do solo',
        $resumo['temperatura'] !== null ? formatar_decimal($resumo['temperatura']) . ' °C' : 'Sem leitura',
        $resumo['status_temperatura'],
        $faixa ? 'Faixa ideal: ' . $faixa['tmin'] . '–' . $faixa['tmax'] . ' °C' : 'Faixa ideal varia por cultivo',
    ],
    [
        'Umidade média do solo',
        $resumo['umidade'] !== null ? formatar_decimal($resumo['umidade']) . '%' : 'Sem leitura',
        $resumo['status_umidade'],
        $faixa ? 'Faixa ideal: ' . $faixa['umin'] . '–' . $faixa['umax'] . '%' : 'Faixa ideal varia por cultivo',
    ],
];
foreach ($medidas as $i => $m) {
    $x = MARGEM + $i * ($wMeia + $espaco);
    caixa($pdf, $x, $y, $wMeia, 74);
    $pdf->fonte('normal', 9);
    $pdf->corPreenchimento(107, 108, 112);
    $pdf->texto($x + 12, $y + 18, $m[0]);
    $pdf->fonte('negrito', 20);
    $pdf->corPreenchimento(28, 28, 30);
    $pdf->texto($x + 12, $y + 46, $m[1]);
    etiqueta($pdf, $x + $wMeia - 12, $y + 20, $m[2]['rotulo'], $m[2]['classe'], true);
    $pdf->fonte('normal', 8.5);
    $pdf->corPreenchimento(107, 108, 112);
    $pdf->texto($x + 12, $y + 64, $m[3]);
}
$y += 92;

if (isset($resumo['irrigacao'])) {
    caixa($pdf, MARGEM, $y, $largura, 34);
    $pdf->fonte('negrito', 10);
    $pdf->texto(MARGEM + 12, $y + 21, 'Necessidade de irrigação');
    etiqueta($pdf, MARGEM + $largura - 12, $y + 21, $resumo['irrigacao']['rotulo'], $resumo['irrigacao']['classe'], true);
    $y += 52;
}

// Tabela por cultivo
$y = titulo_secao($pdf, $y + 6, 'Status geral por cultivo');
$colunas = [
    ['Cultivo', 0.30],
    ['Umidade', 0.15],
    ['Temperatura', 0.17],
    ['Irrigação', 0.22],
    ['Status', 0.16],
];
$pdf->fonte('negrito', 8.5);
$pdf->corPreenchimento(107, 108, 112);
$x = MARGEM;
foreach ($colunas as $c) {
    $pdf->texto($x + 4, $y, $c[0]);
    $x += $c[1] * $largura;
}
$y += 8;
$pdf->corLinha(232, 232, 234);
$pdf->linha(MARGEM, $y, MARGEM + $largura, $y);
$y += 18;

if (!$rel['linhas']) {
    $pdf->fonte('normal', 9.5);
    $pdf->corPreenchimento(107, 108, 112);
    $pdf->texto(MARGEM + 4, $y, 'Nenhum cultivo cadastrado para esta fazenda.');
    $y += 20;
}
foreach ($rel['linhas'] as $linha) {
    if ($y > LIMITE_INFERIOR) {
        $y = cabecalho($pdf, $rel, $geradoEm);
    }
    $x = MARGEM;
    $pdf->fonte('normal', 9.5);
    $pdf->corPreenchimento(28, 28, 30);
    $valores = [$linha['cultivo'], $linha['umidade'], $linha['temperatura']];
    foreach ($valores as $i => $valor) {
        $pdf->texto($x + 4, $y, $pdf->encurtar($valor, $colunas[$i][1] * $largura - 8));
        $x += $colunas[$i][1] * $largura;
    }
    etiqueta($pdf, $x + 4, $y, $linha['irrigacao']['rotulo'], $linha['irrigacao']['classe']);
    $x += $colunas[3][1] * $largura;
    etiqueta($pdf, $x + 4, $y, $linha['atencao'] ? 'Atenção' : 'Normal', $linha['atencao'] ? 'alerta' : 'sucesso');
    $y += 10;
    $pdf->corLinha(240, 240, 242);
    $pdf->linha(MARGEM, $y, MARGEM + $largura, $y);
    $y += 18;
}

// Alertas e ocorrências
$y += 10;
if ($y > LIMITE_INFERIOR - 40) {
    $y = cabecalho($pdf, $rel, $geradoEm);
}
$abertos = $resumo['alertas'];
$y = titulo_secao($pdf, $y, 'Alertas e ocorrências (' . $abertos . ' em aberto)');
if (!$resumo['problemas']) {
    $pdf->fonte('normal', 9.5);
    $pdf->corPreenchimento(107, 108, 112);
    $pdf->texto(MARGEM, $y, 'Nenhuma ocorrência registrada.');
    $y += 20;
}
foreach ($resumo['problemas'] as $problema) {
    $pdf->fonte('normal', 9);
    $linhasDescricao = $pdf->quebrarLinhas($problema['descricao'], $largura - 190);
    $altura = 18 + count($linhasDescricao) * 12;
    if ($y + $altura > LIMITE_INFERIOR + 20) {
        $y = cabecalho($pdf, $rel, $geradoEm);
    }
    $pdf->fonte('negrito', 10);
    $pdf->corPreenchimento(28, 28, 30);
    $pdf->texto(MARGEM, $y, $pdf->encurtar($problema['titulo'], $largura - 190));
    $wSituacao = etiqueta($pdf, MARGEM + $largura, $y, $problema['situacao'], $problema['situacao_classe'], true);
    etiqueta($pdf, MARGEM + $largura - $wSituacao - 6, $y, $problema['etiqueta'], $problema['classe'], true);
    $pdf->fonte('normal', 9);
    $pdf->corPreenchimento(107, 108, 112);
    foreach ($linhasDescricao as $i => $texto) {
        $pdf->texto(MARGEM, $y + 14 + $i * 12, $texto);
    }
    $y += $altura;
    $pdf->corLinha(240, 240, 242);
    $pdf->linha(MARGEM, $y - 6, MARGEM + $largura, $y - 6);
    $y += 10;
}

// Rodapé com numeração
$total = $pdf->totalPaginas();
for ($i = 0; $i < $total; $i++) {
    $pdf->irParaPagina($i);
    $pdf->fonte('normal', 8);
    $pdf->corPreenchimento(150, 150, 155);
    $pdf->texto(MARGEM, Pdf::ALTURA - 24, 'LAVRA — Gestão inteligente de irrigação');
    $pdf->texto(MARGEM, Pdf::ALTURA - 24, 'Página ' . ($i + 1) . ' de ' . $total, 'direita', $largura);
}

$slug = trim(preg_replace('/[^a-z0-9]+/', '-', normalizar_nome($rel['empresa'] . ' ' . $rel['cultivo'])), '-');
$arquivo = 'relatorio-lavra-' . $slug . '-' . date('Y-m-d') . '.pdf';
$conteudo = $pdf->gerar();

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $arquivo . '"');
header('Content-Length: ' . strlen($conteudo));
header('Cache-Control: no-store');
echo $conteudo;
