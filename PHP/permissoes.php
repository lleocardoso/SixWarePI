<?php
const ROTULOS_TIPO = ['root' => 'Root', 'admin' => 'Admin', 'usuario' => 'Usuário'];
const MENSAGEM_SEM_PERMISSAO = 'Você não tem permissão para esta ação.';

function tipo_do_usuario()
{
    $usuario = usuario_logado();
    return $usuario['tipo'] ?? 'usuario';
}

function rotulo_tipo($tipo)
{
    return ROTULOS_TIPO[$tipo] ?? $tipo;
}

function pode($permissao)
{
    $mapa = [
        'ver_dados' => ['root', 'admin', 'usuario'],
        'alterar_dados' => ['root', 'admin'],
        'gerenciar_usuarios' => ['root', 'admin'],
    ];
    return in_array(tipo_do_usuario(), $mapa[$permissao] ?? [], true);
}

function tipos_que_pode_atribuir()
{
    $tipo = tipo_do_usuario();
    if ($tipo === 'root') {
        return ['root', 'admin', 'usuario'];
    }
    if ($tipo === 'admin') {
        return ['usuario'];
    }
    return [];
}

function pode_editar_usuario($alvo)
{
    return in_array($alvo['tipo'], tipos_que_pode_atribuir(), true);
}

function pode_excluir_usuario($alvo)
{
    $logado = usuario_logado();
    return pode_editar_usuario($alvo) && (int) $alvo['id'] !== (int) $logado['id'];
}

function contar_usuarios_do_tipo($tipo)
{
    $linhas = consultar('SELECT COUNT(*) AS total FROM usuarios WHERE tipo = ?', 's', [$tipo]);
    return (int) $linhas[0]['total'];
}

function iniciais_do_nome($nome)
{
    $partes = preg_split('/\s+/u', trim($nome), -1, PREG_SPLIT_NO_EMPTY);
    if (count($partes) >= 2) {
        $iniciais = mb_substr($partes[0], 0, 1) . mb_substr($partes[count($partes) - 1], 0, 1);
    } else {
        $iniciais = mb_substr($partes[0] ?? '', 0, 2);
    }
    return mb_strtoupper($iniciais);
}

function derivar_usuario($valores)
{
    return ['iniciais' => iniciais_do_nome($valores['nome'])];
}

function autorizar_salvar_usuario($atual, $valores)
{
    if (!pode('gerenciar_usuarios')) {
        return MENSAGEM_SEM_PERMISSAO;
    }

    $tipoNovo = $valores['tipo'];
    if (!in_array($tipoNovo, tipos_que_pode_atribuir(), true)) {
        return 'Você não tem permissão para atribuir o tipo ' . rotulo_tipo($tipoNovo) . '.';
    }

    if ($atual !== null) {
        if (!pode_editar_usuario($atual)) {
            return MENSAGEM_SEM_PERMISSAO;
        }
        if ($atual['tipo'] === 'root' && $tipoNovo !== 'root' && contar_usuarios_do_tipo('root') <= 1) {
            return 'É necessário manter pelo menos um usuário root.';
        }
    }

    return null;
}

function autorizar_excluir_usuario($registros)
{
    $roots = 0;
    foreach ($registros as $registro) {
        if (!pode_excluir_usuario($registro)) {
            return 'Você não tem permissão para excluir um ou mais usuários selecionados.';
        }
        if ($registro['tipo'] === 'root') {
            $roots++;
        }
    }

    if ($roots > 0 && contar_usuarios_do_tipo('root') - $roots < 1) {
        return 'É necessário manter pelo menos um usuário root.';
    }

    return null;
}