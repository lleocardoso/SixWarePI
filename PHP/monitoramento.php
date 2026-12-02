<?php
// Regras de negócio de cultivos, dispositivos, pragas, monitoramento e notificações.

// Faixas ideais aproximadas por cultivo (temperatura em °C, umidade do solo em %).
const FAIXAS_CULTIVO = [
    'soja' => ['tmin' => 20, 'tmax' => 30, 'umin' => 60, 'umax' => 85],
    'milho' => ['tmin' => 18, 'tmax' => 32, 'umin' => 60, 'umax' => 80],
    'algodao' => ['tmin' => 20, 'tmax' => 35, 'umin' => 50, 'umax' => 75],
    'cafe' => ['tmin' => 18, 'tmax' => 26, 'umin' => 60, 'umax' => 80],
    'feijao' => ['tmin' => 18, 'tmax' => 30, 'umin' => 60, 'umax' => 80],
    'trigo' => ['tmin' => 12, 'tmax' => 25, 'umin' => 55, 'umax' => 75],
    'arroz' => ['tmin' => 20, 'tmax' => 35, 'umin' => 80, 'umax' => 100],
    'cana-de-acucar' => ['tmin' => 20, 'tmax' => 35, 'umin' => 60, 'umax' => 85],
];
const FAIXA_PADRAO = ['tmin' => 15, 'tmax' => 35, 'umin' => 60, 'umax' => 85];
const MAX_CULTIVOS_POR_EMPRESA = 30;

function normalizar_nome($texto)
{
    $semAcento = strtr(mb_strtolower(trim($texto)), [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i',
        'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c',
    ]);
    return preg_replace('/\s+/', '-', $semAcento);
}

function faixa_ideal($nomeCultivo)
{
    return FAIXAS_CULTIVO[normalizar_nome($nomeCultivo)] ?? FAIXA_PADRAO;
}

function formatar_decimal($valor, $casas = 1)
{
    if ($valor === null) {
        return '—';
    }
    $texto = number_format((float) $valor, $casas, ',', '.');
    return $casas > 0 ? rtrim(rtrim($texto, '0'), ',') : $texto;
}

function formatar_data_br($data)
{
    $obj = DateTime::createFromFormat('!Y-m-d', substr((string) $data, 0, 10));
    return $obj ? $obj->format('d/m/Y') : '';
}

function tempo_relativo($dataHora)
{
    $quando = new DateTime($dataHora);
    $segundos = time() - $quando->getTimestamp();
    if ($segundos < 60) {
        return 'agora mesmo';
    }
    if ($segundos < 3600) {
        return 'há ' . floor($segundos / 60) . ' min';
    }
    if ($segundos < 86400) {
        return 'há ' . floor($segundos / 3600) . ' h';
    }
    if ($segundos < 172800) {
        return 'ontem';
    }
    if ($segundos < 604800) {
        return 'há ' . floor($segundos / 86400) . ' dias';
    }
    return $quando->format('d/m/Y');
}

/* ---------- Cultivos de uma empresa ---------- */

function ler_cultivos_da_entrada($entrada)
{
    $ids = (array) ($entrada['cultivo_id'] ?? []);
    $nomes = (array) ($entrada['cultivo_nome'] ?? []);
    $lista = [];
    $vistos = [];

    foreach ($nomes as $indice => $nome) {
        if (!is_scalar($nome)) {
            continue;
        }
        $nome = preg_replace('/\s+/u', ' ', trim((string) $nome));
        if ($nome === '') {
            continue;
        }
        if (mb_strlen($nome) > 60) {
            return [null, 'O nome do cultivo aceita no máximo 60 caracteres.'];
        }
        $chave = mb_strtolower($nome);
        if (isset($vistos[$chave])) {
            return [null, 'O cultivo "' . $nome . '" foi informado mais de uma vez.'];
        }
        $vistos[$chave] = true;
        $id = $ids[$indice] ?? '';
        $lista[] = ['id' => is_scalar($id) && ctype_digit((string) $id) ? (int) $id : 0, 'nome' => $nome];
    }

    if (!$lista) {
        return [null, 'Informe pelo menos um cultivo para a fazenda.'];
    }
    if (count($lista) > MAX_CULTIVOS_POR_EMPRESA) {
        return [null, 'Uma fazenda pode ter no máximo ' . MAX_CULTIVOS_POR_EMPRESA . ' cultivos.'];
    }
    return [$lista, null];
}

function validar_empresa($valores, $entrada)
{
    list(, $erro) = ler_cultivos_da_entrada($entrada);
    return $erro;
}

function salvar_cultivos_empresa($empresaId, $entrada)
{
    list($lista) = ler_cultivos_da_entrada($entrada);
    $existentes = array_map('intval', array_column(
        consultar('SELECT id FROM cultivos WHERE empresa_id = ?', 'i', [$empresaId]),
        'id'
    ));

    $mantidos = [];
    $novos = [];
    foreach ($lista as $item) {
        if ($item['id'] > 0 && in_array($item['id'], $existentes, true) && !isset($mantidos[$item['id']])) {
            $mantidos[$item['id']] = $item['nome'];
        } else {
            $novos[] = $item['nome'];
        }
    }

    foreach (array_diff($existentes, array_keys($mantidos)) as $idRemovido) {
        modificar('DELETE FROM cultivos WHERE id = ?', 'i', [$idRemovido]);
    }
    // Renomeia em duas etapas para não colidir com o índice único (empresa, nome)
    foreach (array_keys($mantidos) as $idMantido) {
        modificar('UPDATE cultivos SET nome = ? WHERE id = ?', 'si', ['#tmp-' . $idMantido, $idMantido]);
    }
    foreach ($mantidos as $idMantido => $nome) {
        modificar('UPDATE cultivos SET nome = ? WHERE id = ?', 'si', [$nome, $idMantido]);
    }
    foreach ($novos as $nome) {
        modificar('INSERT INTO cultivos (empresa_id, nome) VALUES (?, ?)', 'is', [$empresaId, $nome]);
    }
}

function validar_vinculo_cultivo($valores)
{
    if ($valores['cultivo_id'] === null) {
        return null;
    }
    $linhas = consultar('SELECT empresa_id FROM cultivos WHERE id = ? LIMIT 1', 'i', [$valores['cultivo_id']]);
    if (!$linhas || (int) $linhas[0]['empresa_id'] !== (int) $valores['empresa_id']) {
        return 'O cultivo selecionado não pertence a essa fazenda.';
    }
    return null;
}

function validar_dispositivo($valores, $entrada)
{
    $erro = validar_vinculo_cultivo($valores);
    if ($erro !== null) {
        return $erro;
    }
    if ($valores['tipo'] === 'Irrigação') {
        $valores['leitura'] = null;
    } elseif ($valores['leitura'] !== null) {
        if ($valores['tipo'] === 'Umidade' && ($valores['leitura'] < 0 || $valores['leitura'] > 100)) {
            return 'A leitura de umidade deve ficar entre 0 e 100%.';
        }
        if ($valores['tipo'] === 'Temperatura' && ($valores['leitura'] < -30 || $valores['leitura'] > 80)) {
            return 'A leitura de temperatura deve ficar entre -30 e 80 °C.';
        }
    }
    return $valores;
}

function validar_praga($valores, $entrada)
{
    return validar_vinculo_cultivo($valores);
}

/* ---------- Listagens com nomes relacionados ---------- */

function listar_empresas()
{
    $empresas = consultar('SELECT id, nome, zonas, area, status FROM empresas ORDER BY id');
    $cultivos = consultar('SELECT id, empresa_id, nome FROM cultivos ORDER BY id');
    $porEmpresa = [];
    foreach ($cultivos as $cultivo) {
        $porEmpresa[(int) $cultivo['empresa_id']][] = ['id' => (int) $cultivo['id'], 'nome' => $cultivo['nome']];
    }
    foreach ($empresas as &$empresa) {
        $empresa['id'] = (int) $empresa['id'];
        $empresa['cultivos'] = $porEmpresa[$empresa['id']] ?? [];
    }
    unset($empresa);
    return $empresas;
}

function listar_funcionarios()
{
    return consultar(
        'SELECT f.id, f.nome, f.cargo, f.tempo, f.status, f.empresa_id, e.nome AS empresa
         FROM funcionarios f LEFT JOIN empresas e ON e.id = f.empresa_id
         ORDER BY f.id'
    );
}

function listar_dispositivos()
{
    return consultar(
        'SELECT d.id, d.codigo, d.nome, d.tipo, d.empresa_id, d.cultivo_id, d.status, d.leitura, d.atualizado_em,
                e.nome AS empresa, c.nome AS cultivo
         FROM dispositivos d
         JOIN empresas e ON e.id = d.empresa_id
         LEFT JOIN cultivos c ON c.id = d.cultivo_id
         ORDER BY d.id'
    );
}

function listar_pragas()
{
    return consultar(
        'SELECT p.id, p.nome, p.empresa_id, p.cultivo_id, p.nivel, p.status, p.detectada_em, p.criado_em,
                e.nome AS empresa, c.nome AS cultivo
         FROM pragas p
         JOIN empresas e ON e.id = p.empresa_id
         LEFT JOIN cultivos c ON c.id = p.cultivo_id
         ORDER BY p.detectada_em DESC, p.id DESC'
    );
}

/* ---------- Avaliações ---------- */

function avaliar_temperatura($valor, $faixa)
{
    if ($valor === null) {
        return ['rotulo' => 'Sem leitura', 'classe' => 'info'];
    }
    if ($valor > $faixa['tmax']) {
        return ['rotulo' => 'Acima do ideal', 'classe' => 'erro'];
    }
    if ($valor < $faixa['tmin']) {
        return ['rotulo' => 'Abaixo do ideal', 'classe' => 'alerta'];
    }
    if ($valor >= $faixa['tmax'] - 2 || $valor <= $faixa['tmin'] + 2) {
        return ['rotulo' => 'Próximo ao limite', 'classe' => 'alerta'];
    }
    return ['rotulo' => 'Normal', 'classe' => 'sucesso'];
}

function avaliar_umidade($valor, $faixa)
{
    if ($valor === null) {
        return ['rotulo' => 'Sem leitura', 'classe' => 'info'];
    }
    if ($valor < $faixa['umin']) {
        return ['rotulo' => 'Abaixo do ideal', 'classe' => 'erro'];
    }
    if ($valor > $faixa['umax']) {
        return ['rotulo' => 'Acima do ideal', 'classe' => 'alerta'];
    }
    return ['rotulo' => 'Ideal', 'classe' => 'sucesso'];
}

function avaliar_irrigacao($umidade, $faixa)
{
    if ($umidade === null) {
        return ['rotulo' => 'Sem leitura de umidade', 'classe' => 'info', 'precisa' => null];
    }
    if ($umidade < $faixa['umin']) {
        return ['rotulo' => 'Irrigar agora', 'classe' => 'erro', 'precisa' => true];
    }
    if ($umidade < $faixa['umin'] + 5) {
        return ['rotulo' => 'Irrigar em breve', 'classe' => 'alerta', 'precisa' => true];
    }
    return ['rotulo' => 'Não necessária', 'classe' => 'sucesso', 'precisa' => false];
}

// Leitura de um dispositivo fora da faixa ideal do cultivo dele (ou null se ok)
function leitura_fora_da_faixa($dispositivo)
{
    if ($dispositivo['status'] !== 'Online' || $dispositivo['leitura'] === null) {
        return null;
    }
    $faixa = faixa_ideal($dispositivo['cultivo'] ?? '');
    $valor = (float) $dispositivo['leitura'];
    if ($dispositivo['tipo'] === 'Temperatura') {
        if ($valor > $faixa['tmax']) {
            return ['titulo' => 'Temperatura acima do ideal', 'classe' => 'erro', 'valor' => formatar_decimal($valor) . '°C', 'faixa' => $faixa['tmin'] . '–' . $faixa['tmax'] . '°C'];
        }
        if ($valor < $faixa['tmin']) {
            return ['titulo' => 'Temperatura abaixo do ideal', 'classe' => 'alerta', 'valor' => formatar_decimal($valor) . '°C', 'faixa' => $faixa['tmin'] . '–' . $faixa['tmax'] . '°C'];
        }
    } elseif ($dispositivo['tipo'] === 'Umidade') {
        if ($valor < $faixa['umin']) {
            return ['titulo' => 'Umidade abaixo do ideal', 'classe' => 'erro', 'valor' => formatar_decimal($valor) . '%', 'faixa' => $faixa['umin'] . '–' . $faixa['umax'] . '%'];
        }
        if ($valor > $faixa['umax']) {
            return ['titulo' => 'Umidade acima do ideal', 'classe' => 'alerta', 'valor' => formatar_decimal($valor) . '%', 'faixa' => $faixa['umin'] . '–' . $faixa['umax'] . '%'];
        }
    }
    return null;
}

function media_leituras($dispositivos, $tipo)
{
    $valores = [];
    foreach ($dispositivos as $d) {
        if ($d['tipo'] === $tipo && $d['status'] === 'Online' && $d['leitura'] !== null) {
            $valores[] = (float) $d['leitura'];
        }
    }
    return $valores ? round(array_sum($valores) / count($valores), 1) : null;
}

/* ---------- Resumo de uma área (um cultivo ou a fazenda inteira) ---------- */

function resumir_area($dispositivos, $pragas, $faixa)
{
    $temperatura = media_leituras($dispositivos, 'Temperatura');
    $umidade = media_leituras($dispositivos, 'Umidade');

    $problemas = [];
    foreach ($pragas as $praga) {
        $classeNivel = ['Alto' => 'erro', 'Médio' => 'alerta', 'Baixo' => 'info'][$praga['nivel']] ?? 'info';
        $classeSituacao = ['Controlada' => 'resolvido', 'Em tratamento' => 'analise', 'Ativa' => 'pendente'][$praga['status']] ?? 'pendente';
        $problemas[] = [
            'titulo' => 'Praga: ' . $praga['nome'],
            'descricao' => 'Nível ' . mb_strtolower($praga['nivel']) . ' · detectada em ' . formatar_data_br($praga['detectada_em'])
                . ($praga['cultivo'] ? ' · Cultivo: ' . $praga['cultivo'] : ''),
            'etiqueta' => 'Nível ' . $praga['nivel'],
            'classe' => $classeNivel,
            'situacao' => $praga['status'],
            'situacao_classe' => $classeSituacao,
            'resolvido' => $praga['status'] === 'Controlada',
        ];
    }

    $online = 0;
    $bombas = 0;
    $bombasOnline = 0;
    foreach ($dispositivos as $d) {
        if ($d['tipo'] === 'Irrigação') {
            $bombas++;
        }
        if ($d['status'] === 'Online') {
            $online++;
            if ($d['tipo'] === 'Irrigação') {
                $bombasOnline++;
            }
            $fora = leitura_fora_da_faixa($d);
            if ($fora !== null) {
                $problemas[] = [
                    'titulo' => $fora['titulo'],
                    'descricao' => $d['nome'] . ' (' . $d['codigo'] . '): ' . $fora['valor'] . ' · ideal ' . $fora['faixa']
                        . ($d['cultivo'] ? ' · Cultivo: ' . $d['cultivo'] : ''),
                    'etiqueta' => 'Leitura',
                    'classe' => $fora['classe'],
                    'situacao' => 'Em análise',
                    'situacao_classe' => 'analise',
                    'resolvido' => false,
                ];
            }
            continue;
        }
        $problemas[] = [
            'titulo' => $d['tipo'] === 'Irrigação' ? 'Falha na irrigação' : 'Falha no sensor',
            'descricao' => $d['nome'] . ' (' . $d['codigo'] . ') · ' . $d['status']
                . ($d['cultivo'] ? ' · Cultivo: ' . $d['cultivo'] : ''),
            'etiqueta' => $d['status'],
            'classe' => $d['status'] === 'Offline' ? 'erro' : 'alerta',
            'situacao' => 'Pendente',
            'situacao_classe' => 'pendente',
            'resolvido' => false,
        ];
    }

    usort($problemas, function ($a, $b) {
        return (int) $a['resolvido'] - (int) $b['resolvido'];
    });

    $alertas = 0;
    $pragasAtivas = 0;
    foreach ($problemas as $p) {
        $alertas += $p['resolvido'] ? 0 : 1;
    }
    foreach ($pragas as $praga) {
        $pragasAtivas += $praga['status'] === 'Controlada' ? 0 : 1;
    }

    $ultima = null;
    foreach ($dispositivos as $d) {
        if ($ultima === null || $d['atualizado_em'] > $ultima) {
            $ultima = $d['atualizado_em'];
        }
        if (isset($d['leitura_em']) && ($ultima === null || $d['leitura_em'] > $ultima)) {
            $ultima = $d['leitura_em'];
        }
    }

    $resumo = [
        'temperatura' => $temperatura,
        'umidade' => $umidade,
        'dispositivos_total' => count($dispositivos),
        'dispositivos_online' => $online,
        'bombas_total' => $bombas,
        'bombas_online' => $bombasOnline,
        'pragas_total' => count($pragas),
        'pragas_ativas' => $pragasAtivas,
        'alertas' => $alertas,
        'problemas' => $problemas,
        'atualizado_em' => $ultima !== null ? (new DateTime($ultima))->format('d/m/Y H:i') : null,
        'faixa' => $faixa,
    ];

    if ($faixa !== null) {
        $resumo['status_temperatura'] = avaliar_temperatura($temperatura, $faixa);
        $resumo['status_umidade'] = avaliar_umidade($umidade, $faixa);
        $resumo['irrigacao'] = avaliar_irrigacao($umidade, $faixa);
        $resumo['ciclo'] = simular_ciclo_irrigacao($resumo);
    } else {
        $foraTemp = 0;
        $foraUmid = 0;
        foreach ($dispositivos as $d) {
            if (leitura_fora_da_faixa($d) !== null) {
                $d['tipo'] === 'Temperatura' ? $foraTemp++ : $foraUmid++;
            }
        }
        $resumo['status_temperatura'] = $temperatura === null
            ? ['rotulo' => 'Sem leitura', 'classe' => 'info']
            : ($foraTemp ? ['rotulo' => $foraTemp . ' sensor(es) fora da faixa', 'classe' => 'alerta'] : ['rotulo' => 'Normal', 'classe' => 'sucesso']);
        $resumo['status_umidade'] = $umidade === null
            ? ['rotulo' => 'Sem leitura', 'classe' => 'info']
            : ($foraUmid ? ['rotulo' => $foraUmid . ' sensor(es) fora da faixa', 'classe' => 'alerta'] : ['rotulo' => 'Ideal', 'classe' => 'sucesso']);
    }

    return $resumo;
}

/* ---------- Montagem dos dados de monitoramento ---------- */

function carregar_monitoramento()
{
    $empresas = listar_empresas();
    $dispositivos = simular_leituras(listar_dispositivos());
    $pragas = listar_pragas();

    $plantacoes = [];
    $relatorios = [];
    foreach ($empresas as $empresa) {
        $dispEmpresa = array_values(array_filter($dispositivos, function ($d) use ($empresa) {
            return (int) $d['empresa_id'] === $empresa['id'];
        }));
        $pragasEmpresa = array_values(array_filter($pragas, function ($p) use ($empresa) {
            return (int) $p['empresa_id'] === $empresa['id'];
        }));

        $linhas = [];
        $indicadoresEmpresa = [];
        foreach ($empresa['cultivos'] as $cultivo) {
            $faixa = faixa_ideal($cultivo['nome']);
            $dispCultivo = array_values(array_filter($dispEmpresa, function ($d) use ($cultivo) {
                return (int) $d['cultivo_id'] === $cultivo['id'];
            }));
            $pragasCultivo = array_values(array_filter($pragasEmpresa, function ($p) use ($cultivo) {
                return (int) $p['cultivo_id'] === $cultivo['id'];
            }));
            $resumo = resumir_area($dispCultivo, $pragasCultivo, $faixa);
            $resumo['indicadores'] = simular_indicadores('cultivo-' . $cultivo['id'], $resumo);
            $indicadoresEmpresa[] = $resumo['indicadores'];

            $plantacao = [
                'id' => $cultivo['id'],
                'empresa_id' => $empresa['id'],
                'empresa' => $empresa['nome'],
                'cultivo' => $cultivo['nome'],
                'resumo' => $resumo,
            ];
            $plantacoes[] = $plantacao;
            $linhas[] = linha_status_cultivo($cultivo['nome'], $resumo);

            $relatorios[$empresa['id'] . ':' . $cultivo['id']] = montar_relatorio($empresa, $cultivo['nome'], $resumo, [linha_status_cultivo($cultivo['nome'], $resumo)]);
        }

        $resumoEmpresa = resumir_area($dispEmpresa, $pragasEmpresa, null);
        $resumoEmpresa['indicadores'] = somar_indicadores($indicadoresEmpresa);
        $relatorios[$empresa['id'] . ':todos'] = montar_relatorio($empresa, 'Todos os cultivos', $resumoEmpresa, $linhas);
    }

    return [
        'empresas' => $empresas,
        'dispositivos' => $dispositivos,
        'pragas' => $pragas,
        'plantacoes' => $plantacoes,
        'relatorios' => $relatorios,
    ];
}

function linha_status_cultivo($nome, $resumo)
{
    return [
        'cultivo' => $nome,
        'umidade' => $resumo['umidade'] !== null ? formatar_decimal($resumo['umidade']) . '%' : '—',
        'temperatura' => $resumo['temperatura'] !== null ? formatar_decimal($resumo['temperatura']) . '°C' : '—',
        'irrigacao' => $resumo['irrigacao'],
        'atencao' => $resumo['alertas'] > 0,
        'alertas' => $resumo['alertas'],
    ];
}

function montar_relatorio($empresa, $rotuloCultivo, $resumo, $linhas)
{
    return [
        'empresa' => $empresa['nome'],
        'cultivo' => $rotuloCultivo,
        'zonas' => (int) $empresa['zonas'],
        'area' => formatar_decimal($empresa['area'], 2),
        'resumo' => $resumo,
        'linhas' => $linhas,
    ];
}

/* ---------- Notificações ---------- */

function gerar_notificacoes($dados, $vistasEm)
{
    $lista = [];
    foreach ($dados['dispositivos'] as $d) {
        $local = $d['empresa'] . ($d['cultivo'] ? ' · ' . $d['cultivo'] : '');
        if ($d['status'] !== 'Online') {
            $lista[] = [
                'titulo' => ($d['status'] === 'Offline' ? 'Dispositivo offline: ' : 'Dispositivo em manutenção: ') . $d['nome'],
                'texto' => $d['codigo'] . ' — ' . $local,
                'classe' => $d['status'] === 'Offline' ? 'erro' : 'alerta',
                'quando' => $d['atualizado_em'],
                'cultivo_id' => $d['cultivo_id'] !== null ? (int) $d['cultivo_id'] : null,
            ];
            continue;
        }
        $fora = leitura_fora_da_faixa($d);
        if ($fora !== null) {
            $lista[] = [
                'titulo' => $fora['titulo'] . ' (' . $fora['valor'] . ')',
                'texto' => $d['nome'] . ' — ' . $local . ' · ideal ' . $fora['faixa'],
                'classe' => $fora['classe'],
                'quando' => $d['atualizado_em'],
                'cultivo_id' => $d['cultivo_id'] !== null ? (int) $d['cultivo_id'] : null,
            ];
        }
    }
    foreach ($dados['pragas'] as $p) {
        if ($p['status'] === 'Controlada') {
            continue;
        }
        $lista[] = [
            'titulo' => ($p['status'] === 'Ativa' ? 'Praga detectada: ' : 'Praga em tratamento: ') . $p['nome'],
            'texto' => 'Nível ' . mb_strtolower($p['nivel']) . ' — ' . $p['empresa'] . ($p['cultivo'] ? ' · ' . $p['cultivo'] : ''),
            'classe' => ['Alto' => 'erro', 'Médio' => 'alerta', 'Baixo' => 'info'][$p['nivel']] ?? 'info',
            'quando' => $p['criado_em'],
            'cultivo_id' => $p['cultivo_id'] !== null ? (int) $p['cultivo_id'] : null,
        ];
    }

    usort($lista, function ($a, $b) {
        return strcmp($b['quando'], $a['quando']);
    });
    $lista = array_slice($lista, 0, 30);

    foreach ($lista as &$item) {
        $item['nova'] = $vistasEm === null || $item['quando'] > $vistasEm;
        $item['quando_texto'] = tempo_relativo($item['quando']);
    }
    unset($item);
    return $lista;
}

function notificacoes_vistas_em($usuarioId)
{
    $linhas = consultar('SELECT notificacoes_vistas_em FROM usuarios WHERE id = ? LIMIT 1', 'i', [$usuarioId]);
    return $linhas[0]['notificacoes_vistas_em'] ?? null;
}

/* ---------- Simulação de dados ----------
   Enquanto os sensores reais não enviam leituras, o sistema simula os valores.
   Para usar só os dados cadastrados, troque SIMULAR_DADOS para false
   (ou defina a variável de ambiente LAVRA_SIMULAR=0). */

const SIMULAR_DADOS = true;
const SIMULACAO_PERIODO = 600;      // segundos de um ciclo completo de oscilação das leituras
const SIMULACAO_CICLO_IRRIGACAO = 1800; // duração simulada de um ciclo de irrigação

function dados_simulados()
{
    $ambiente = getenv('LAVRA_SIMULAR');
    if ($ambiente !== false && $ambiente !== '') {
        return $ambiente !== '0';
    }
    return SIMULAR_DADOS;
}

// Gera leituras que variam suavemente com o tempo para cada sensor online.
// A leitura cadastrada (se houver) serve de base; sem ela, usa o meio da faixa ideal do cultivo.
function simular_leituras($dispositivos)
{
    if (!dados_simulados()) {
        return $dispositivos;
    }
    $agora = time();
    $leituraEm = date('Y-m-d H:i:s', $agora - $agora % 30);

    foreach ($dispositivos as &$d) {
        $d['leitura_cadastrada'] = $d['leitura'];
        if ($d['status'] !== 'Online' || $d['tipo'] === 'Irrigação') {
            continue;
        }
        $faixa = faixa_ideal($d['cultivo'] ?? '');
        $id = (int) $d['id'];
        $fase = 2 * M_PI * $agora / SIMULACAO_PERIODO + $id * 1.7;

        if ($d['tipo'] === 'Temperatura') {
            $base = $d['leitura'] !== null ? (float) $d['leitura'] : ($faixa['tmin'] + $faixa['tmax']) / 2;
            $valor = $base + 1.2 * sin($fase) + 0.4 * sin(3 * $fase + $id);
            $valor = max(-30, min(80, $valor));
        } else {
            $base = $d['leitura'] !== null ? (float) $d['leitura'] : ($faixa['umin'] + $faixa['umax']) / 2;
            $valor = $base + 3 * sin($fase) + 1 * sin(2 * $fase + $id);
            $valor = max(0, min(100, $valor));
        }
        $d['leitura'] = round($valor, 1);
        $d['leitura_em'] = $leituraEm;
        $d['simulado'] = true;
    }
    unset($d);
    return $dispositivos;
}

// Ciclo de irrigação simulado: com bomba online e solo pedindo água, a bomba roda em ciclos de 30 min.
function simular_ciclo_irrigacao($resumo)
{
    if (!dados_simulados()) {
        return null;
    }
    if ($resumo['bombas_online'] === 0) {
        return ['ativo' => false, 'texto' => $resumo['bombas_total'] > 0 ? 'Bomba fora de operação' : 'Nenhuma bomba cadastrada'];
    }
    if (empty($resumo['irrigacao']['precisa'])) {
        return ['ativo' => false, 'texto' => 'Bomba em espera'];
    }
    $agora = time();
    $inicio = $agora - $agora % SIMULACAO_CICLO_IRRIGACAO;
    $fim = $inicio + SIMULACAO_CICLO_IRRIGACAO;
    return [
        'ativo' => true,
        'inicio' => date('H:i', $inicio),
        'fim' => date('H:i', $fim),
        'progresso' => (int) round(($agora - $inicio) / SIMULACAO_CICLO_IRRIGACAO * 100),
        'texto' => 'Em progresso',
    ];
}

// Indicadores sem fonte no banco (eficiência, economia de água, irrigações e inspeções do dia).
// São estáveis ao longo do dia para cada plantação e mudam de um dia para o outro.
function simular_indicadores($semente, $resumo)
{
    if (!dados_simulados()) {
        return null;
    }
    mt_srand(crc32($semente . '|' . date('Y-m-d')));
    $temBomba = $resumo['bombas_online'] > 0;
    $irrigacoes = $temBomba ? mt_rand(2, 6) : mt_rand(0, 2);
    $indicadores = [
        'eficiencia' => mt_rand(780, 960) / 10,
        'eficiencia_variacao' => mt_rand(-35, 65) / 10,
        'economia' => mt_rand(40, 160) * 100,
        'economia_variacao' => mt_rand(-25, 95) / 10,
        'irrigacoes' => $irrigacoes,
        'irrigacao_minutos' => $irrigacoes * mt_rand(20, 45),
        'inspecoes' => mt_rand(2, 8),
    ];
    mt_srand();
    return $indicadores;
}

function somar_indicadores($lista)
{
    $lista = array_values(array_filter($lista));
    if (!$lista) {
        return dados_simulados()
            ? ['eficiencia' => null, 'eficiencia_variacao' => 0, 'economia' => 0, 'economia_variacao' => 0, 'irrigacoes' => 0, 'irrigacao_minutos' => 0, 'inspecoes' => 0]
            : null;
    }
    $total = count($lista);
    $soma = function ($chave) use ($lista) {
        return array_sum(array_column($lista, $chave));
    };
    return [
        'eficiencia' => round($soma('eficiencia') / $total, 1),
        'eficiencia_variacao' => round($soma('eficiencia_variacao') / $total, 1),
        'economia' => $soma('economia'),
        'economia_variacao' => round($soma('economia_variacao') / $total, 1),
        'irrigacoes' => $soma('irrigacoes'),
        'irrigacao_minutos' => $soma('irrigacao_minutos'),
        'inspecoes' => $soma('inspecoes'),
    ];
}

function formatar_duracao($minutos)
{
    $horas = intdiv((int) $minutos, 60);
    $resto = (int) $minutos % 60;
    if ($horas === 0) {
        return $resto . ' min';
    }
    return $horas . 'h' . ($resto ? ' ' . str_pad((string) $resto, 2, '0', STR_PAD_LEFT) . 'min' : '');
}

function dados_cliente($monitoramento)
{
    return [
        'simulado' => dados_simulados(),
        'plantacoes' => $monitoramento['plantacoes'],
        'relatorios' => $monitoramento['relatorios'],
    ];
}
