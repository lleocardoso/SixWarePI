<?php
require __DIR__ . '/funcoes.php';
require __DIR__ . '/conexao.php';
require __DIR__ . '/permissoes.php';
require __DIR__ . '/crud.php';
require __DIR__ . '/monitoramento.php';

exigir_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('sistema.php');
}

if (!csrf_valido()) {
    avisar('Sessão expirada. Atualize a página e tente novamente.');
    redirecionar('sistema.php');
}

$entidades = require __DIR__ . '/entidades.php';
$chave = $_POST['entidade'] ?? '';
if (!isset($entidades[$chave])) {
    redirecionar('sistema.php');
}
$entidade = $entidades[$chave];
$acao = $_POST['acao'] ?? '';

if (!pode($entidade['permissao'])) {
    avisar(MENSAGEM_SEM_PERMISSAO);
    redirecionar('sistema.php');
}

try {
    if ($acao === 'salvar') {
        $mensagem = salvar_registro($entidade, $_POST);
    } elseif ($acao === 'excluir') {
        $mensagem = excluir_registros($entidade, $_POST['ids'] ?? []);
    } else {
        $mensagem = 'Ação inválida.';
    }
} catch (mysqli_sql_exception $erro) {
    if ($erro->getCode() === 1062) {
        $mensagem = $entidade['mensagem_unico'] ?? 'Já existe um registro com esses dados.';
    } elseif ($erro->getCode() === 1451) {
        $mensagem = 'Não é possível remover: existem registros vinculados a este item.';
    } else {
        throw $erro;
    }
}

avisar($mensagem);
redirecionar('sistema.php?view=' . $entidade['view'] . (isset($entidade['aba']) ? '&aba=' . $entidade['aba'] : ''));