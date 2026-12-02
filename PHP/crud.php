<?php
function tipo_bind($tipo)
{
    $mapa = ['inteiro' => 'i', 'decimal' => 'd', 'numero' => 'd', 'referencia' => 'i'];
    return $mapa[$tipo] ?? 's';
}

function coluna_do_campo($nome, $campo)
{
    return $campo['coluna'] ?? $nome;
}

function listar_registros($entidade)
{
    if (isset($entidade['listar'])) {
        $listar = $entidade['listar'];
        return $listar();
    }
    $colunas = [];
    foreach ($entidade['campos'] as $nome => $campo) {
        if ($campo['tipo'] !== 'senha') {
            $colunas[] = '`' . coluna_do_campo($nome, $campo) . '` AS `' . $nome . '`';
        }
    }
    return consultar('SELECT id, ' . implode(', ', $colunas) . ' FROM `' . $entidade['tabela'] . '` ORDER BY id');
}

function buscar_registro($entidade, $id)
{
    $linhas = consultar('SELECT * FROM `' . $entidade['tabela'] . '` WHERE id = ? LIMIT 1', 'i', [$id]);
    return $linhas[0] ?? null;
}

function validar_campos($campos, $entrada, $editando)
{
    $valores = [];
    foreach ($campos as $nome => $campo) {
        $bruto = (string) ($entrada[$nome] ?? '');
        $valor = $campo['tipo'] === 'senha' ? $bruto : trim($bruto);

        if ($valor === '') {
            if ($campo['tipo'] === 'senha' && $editando) {
                continue;
            }
            if (!empty($campo['opcional'])) {
                $valores[$nome] = null;
                continue;
            }
            return [null, 'Preencha o campo ' . $campo['rotulo'] . '.'];
        }

        if ($campo['tipo'] === 'texto') {
            if (!empty($campo['minusculo'])) {
                $valor = mb_strtolower($valor);
            }
            if (mb_strlen($valor) > $campo['max']) {
                return [null, 'O campo ' . $campo['rotulo'] . ' aceita no máximo ' . $campo['max'] . ' caracteres.'];
            }
            if (isset($campo['padrao']) && !preg_match($campo['padrao'], $valor)) {
                return [null, $campo['mensagem_padrao']];
            }
        } elseif ($campo['tipo'] === 'opcao') {
            if (!in_array($valor, $campo['opcoes'], true)) {
                return [null, 'Selecione um valor válido para ' . $campo['rotulo'] . '.'];
            }
        } elseif ($campo['tipo'] === 'inteiro') {
            if (!ctype_digit($valor) || (int) $valor > $campo['maximo']) {
                return [null, 'O campo ' . $campo['rotulo'] . ' deve ser um número inteiro válido.'];
            }
            $valor = (int) $valor;
        } elseif ($campo['tipo'] === 'decimal') {
            $numero = str_replace(',', '.', $valor);
            if (!preg_match('/^\d+(\.\d+)?$/', $numero) || (float) $numero <= 0 || (float) $numero > $campo['maximo']) {
                return [null, 'Informe ' . $campo['rotulo'] . ' válida, maior que zero (ex.: 100 ou 12,5).'];
            }
            $valor = round((float) $numero, 2);
        } elseif ($campo['tipo'] === 'numero') {
            $numero = str_replace(',', '.', $valor);
            if (!preg_match('/^-?\d+(\.\d+)?$/', $numero) || (float) $numero < $campo['minimo'] || (float) $numero > $campo['maximo']) {
                return [null, 'Informe ' . $campo['rotulo'] . ' entre ' . $campo['minimo'] . ' e ' . $campo['maximo'] . ' (ex.: 25 ou 12,5).'];
            }
            $valor = round((float) $numero, 2);
        } elseif ($campo['tipo'] === 'data') {
            $data = DateTime::createFromFormat('!Y-m-d', $valor);
            if (!$data || $data->format('Y-m-d') !== $valor) {
                return [null, 'Informe uma data válida para ' . $campo['rotulo'] . '.'];
            }
            if ($data > new DateTime('today')) {
                return [null, 'A data de ' . $campo['rotulo'] . ' não pode estar no futuro.'];
            }
        } elseif ($campo['tipo'] === 'referencia') {
            if (!ctype_digit($valor) || !consultar('SELECT id FROM `' . $campo['tabela'] . '` WHERE id = ? LIMIT 1', 'i', [(int) $valor])) {
                return [null, 'Selecione um valor válido para ' . $campo['rotulo'] . '.'];
            }
            $valor = (int) $valor;
        } elseif ($campo['tipo'] === 'senha') {
            if (mb_strlen($valor) < $campo['minimo']) {
                return [null, 'A senha deve ter pelo menos ' . $campo['minimo'] . ' caracteres.'];
            }
            if (strlen($valor) > 72) {
                return [null, 'A senha deve ter no máximo 72 caracteres.'];
            }
            if (isset($campo['confirmar']) && $valor !== (string) ($entrada[$campo['confirmar']] ?? '')) {
                return [null, 'A confirmação da senha não confere.'];
            }
            $valor = password_hash($valor, PASSWORD_DEFAULT);
        }

        $valores[$nome] = $valor;
    }
    return [$valores, null];
}

function salvar_registro($entidade, $entrada)
{
    $tabela = $entidade['tabela'];
    $campos = $entidade['campos'];
    $id = (int) ($entrada['id'] ?? 0);

    $atual = null;
    if ($id > 0) {
        $atual = buscar_registro($entidade, $id);
        if ($atual === null) {
            return 'Registro não encontrado.';
        }
    }

    list($valores, $erro) = validar_campos($campos, $entrada, $id > 0);
    if ($erro !== null) {
        return $erro;
    }

    if (isset($entidade['validar_extra'])) {
        $validarExtra = $entidade['validar_extra'];
        $resultado = $validarExtra($valores, $entrada);
        if (is_string($resultado)) {
            return $resultado;
        }
        if (is_array($resultado)) {
            $valores = $resultado;
        }
    }

    if (isset($entidade['autorizar_salvar'])) {
        $autorizar = $entidade['autorizar_salvar'];
        $erro = $autorizar($atual, $valores);
        if ($erro !== null) {
            return $erro;
        }
    }

    if (isset($entidade['unico'])) {
        $nomeUnico = $entidade['unico'];
        $colunaUnica = coluna_do_campo($nomeUnico, $campos[$nomeUnico]);
        $existente = consultar(
            'SELECT id FROM `' . $tabela . '` WHERE `' . $colunaUnica . '` = ? AND id <> ? LIMIT 1',
            'si',
            [$valores[$nomeUnico], $id]
        );
        if ($existente) {
            return $entidade['mensagem_unico'];
        }
    }

    if (isset($entidade['derivar'])) {
        $derivar = $entidade['derivar'];
        $valores = array_merge($valores, $derivar($valores));
    }

    $colunas = [];
    $tipos = '';
    $parametros = [];
    foreach ($valores as $nome => $valor) {
        $campo = $campos[$nome] ?? null;
        $colunas[] = $campo !== null ? coluna_do_campo($nome, $campo) : $nome;
        $tipos .= $campo !== null ? tipo_bind($campo['tipo']) : 's';
        $parametros[] = $valor;
    }

    $conexao = conectar();
    $conexao->begin_transaction();
    try {
        if ($id > 0) {
            $atribuicoes = implode(', ', array_map(function ($coluna) {
                return '`' . $coluna . '` = ?';
            }, $colunas));
            modificar(
                'UPDATE `' . $tabela . '` SET ' . $atribuicoes . ' WHERE id = ?',
                $tipos . 'i',
                array_merge($parametros, [$id])
            );
            $mensagem = $entidade['avisos']['editado'];
        } else {
            $listaColunas = '`' . implode('`, `', $colunas) . '`';
            $marcadores = implode(', ', array_fill(0, count($colunas), '?'));
            modificar('INSERT INTO `' . $tabela . '` (' . $listaColunas . ') VALUES (' . $marcadores . ')', $tipos, $parametros);
            $id = (int) $conexao->insert_id;
            $mensagem = $entidade['avisos']['criado'];
        }

        if (isset($entidade['apos_salvar'])) {
            $aposSalvar = $entidade['apos_salvar'];
            $aposSalvar($id, $entrada);
        }
        $conexao->commit();
    } catch (Throwable $erro) {
        $conexao->rollback();
        throw $erro;
    }

    return $mensagem;
}

function excluir_registros($entidade, $ids)
{
    $limpos = [];
    foreach ((array) $ids as $id) {
        if (is_scalar($id) && (int) $id > 0) {
            $limpos[(int) $id] = (int) $id;
        }
    }
    $limpos = array_slice(array_values($limpos), 0, 500);
    if (!$limpos) {
        return 'Selecione pelo menos um item para remover.';
    }

    $marcadores = implode(', ', array_fill(0, count($limpos), '?'));
    $tipos = str_repeat('i', count($limpos));

    if (isset($entidade['autorizar_excluir'])) {
        $registros = consultar('SELECT * FROM `' . $entidade['tabela'] . '` WHERE id IN (' . $marcadores . ')', $tipos, $limpos);
        $autorizar = $entidade['autorizar_excluir'];
        $erro = $autorizar($registros);
        if ($erro !== null) {
            return $erro;
        }
    }

    modificar('DELETE FROM `' . $entidade['tabela'] . '` WHERE id IN (' . $marcadores . ')', $tipos, $limpos);

    if (count($limpos) === 1) {
        return $entidade['avisos']['excluido'];
    }
    return count($limpos) . ' ' . $entidade['avisos']['excluidos'];
}