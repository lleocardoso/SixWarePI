<?php
require __DIR__ . '/funcoes.php';
require __DIR__ . '/conexao.php';
require __DIR__ . '/permissoes.php';

$usuario = exigir_login();

$voltar = 'sistema.php';
$viewOrigem = (string) ($_POST['view'] ?? '');
if (preg_match('/^[a-z]+$/', $viewOrigem)) {
    $voltar .= '?view=' . $viewOrigem;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('sistema.php');
}
if (!csrf_valido()) {
    avisar('Sessão expirada. Atualize a página e tente novamente.');
    redirecionar($voltar);
}

function salvar_conta($usuario, $entrada)
{
    $nome = preg_replace('/\s+/u', ' ', trim((string) ($entrada['nome'] ?? '')));
    $senhaAtual = (string) ($entrada['senha_atual'] ?? '');
    $senhaNova = (string) ($entrada['senha_nova'] ?? '');
    $confirmacao = (string) ($entrada['senha_confirmacao'] ?? '');

    if ($nome === '') {
        return 'Informe seu nome.';
    }
    if (mb_strlen($nome) > 60) {
        return 'O nome aceita no máximo 60 caracteres.';
    }

    $iniciais = iniciais_do_nome($nome);

    if ($senhaNova === '' && $confirmacao === '') {
        modificar('UPDATE usuarios SET nome = ?, iniciais = ? WHERE id = ?', 'ssi', [$nome, $iniciais, $usuario['id']]);
        return 'Configurações salvas.';
    }

    $registro = consultar('SELECT senha_hash FROM usuarios WHERE id = ? LIMIT 1', 'i', [$usuario['id']]);
    if (!$registro || !password_verify($senhaAtual, $registro[0]['senha_hash'])) {
        return 'A senha atual está incorreta.';
    }
    if (mb_strlen($senhaNova) < 8) {
        return 'A nova senha deve ter pelo menos 8 caracteres.';
    }
    if (strlen($senhaNova) > 72) {
        return 'A nova senha deve ter no máximo 72 caracteres.';
    }
    if ($senhaNova !== $confirmacao) {
        return 'A confirmação da nova senha não confere.';
    }

    modificar(
        'UPDATE usuarios SET nome = ?, iniciais = ?, senha_hash = ? WHERE id = ?',
        'sssi',
        [$nome, $iniciais, password_hash($senhaNova, PASSWORD_DEFAULT), $usuario['id']]
    );
    session_regenerate_id(true);
    return 'Configurações salvas. Sua senha foi alterada.';
}

avisar(salvar_conta($usuario, $_POST));
redirecionar($voltar);
