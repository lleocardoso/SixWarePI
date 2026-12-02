<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('session.gc_maxlifetime', '2592000');
ini_set('session.use_strict_mode', '1');
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

const DURACAO_LEMBRAR = 2592000;
const MAX_TENTATIVAS = 5;
const HASH_FALSO = '$2y$12$5y1FH.YSeEMBeFcOPsSEduvpMuWP9hPww330f2y.TZ7MQ2l081ctq';

set_exception_handler(function ($excecao) {
    error_log($excecao->getMessage());
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo 'Não foi possível concluir a operação agora. Tente novamente em instantes.';
});

function e($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function redirecionar($destino)
{
    header('Location: ' . $destino);
    exit;
}

function iniciar_sessao()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('lavra_sessao');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function usuario_logado()
{
    iniciar_sessao();
    return $_SESSION['usuario'] ?? null;
}

function exigir_login()
{
    $sessao = usuario_logado();
    if ($sessao === null) {
        redirecionar('login.php');
    }

    $atuais = consultar(
        'SELECT id, usuario, nome, iniciais, tipo FROM usuarios WHERE id = ? LIMIT 1',
        'i',
        [(int) $sessao['id']]
    );
    if (!$atuais) {
        encerrar_sessao();
        redirecionar('login.php');
    }

    $atual = $atuais[0];
    $atual['id'] = (int) $atual['id'];
    $_SESSION['usuario'] = $atual;
    return $atual;
}

function abrir_sessao($usuario, $lembrar)
{
    iniciar_sessao();
    session_regenerate_id(true);
    $_SESSION['usuario'] = $usuario;
    if ($lembrar) {
        setcookie(session_name(), session_id(), [
            'expires' => time() + DURACAO_LEMBRAR,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function encerrar_sessao()
{
    iniciar_sessao();
    $_SESSION = [];
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_destroy();
}

function token_csrf()
{
    iniciar_sessao();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido()
{
    iniciar_sessao();
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

function avisar($mensagem)
{
    iniciar_sessao();
    $_SESSION['aviso'] = $mensagem;
}

function pegar_aviso()
{
    iniciar_sessao();
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    return $aviso;
}

function autenticar($usuario, $senha)
{
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);

    $recentes = consultar(
        'SELECT COUNT(*) AS total FROM tentativas_login WHERE ip = ? AND criado_em > (NOW() - INTERVAL 10 MINUTE)',
        's',
        [$ip]
    );
    if ((int) $recentes[0]['total'] >= MAX_TENTATIVAS) {
        return ['erro' => 'Muitas tentativas. Aguarde alguns minutos e tente novamente.'];
    }

    $encontrados = consultar(
        'SELECT id, usuario, nome, iniciais, tipo, senha_hash FROM usuarios WHERE usuario = ? LIMIT 1',
        's',
        [$usuario]
    );
    $registro = $encontrados[0] ?? null;

    $hash = $registro !== null ? $registro['senha_hash'] : HASH_FALSO;
    if (!password_verify($senha, $hash) || $registro === null) {
        modificar('INSERT INTO tentativas_login (ip, usuario) VALUES (?, ?)', 'ss', [$ip, substr($usuario, 0, 40)]);
        modificar('DELETE FROM tentativas_login WHERE criado_em < (NOW() - INTERVAL 1 DAY)');
        return ['erro' => 'Usuário ou senha inválidos. Tente novamente.'];
    }

    modificar('DELETE FROM tentativas_login WHERE ip = ?', 's', [$ip]);

    if (password_needs_rehash($registro['senha_hash'], PASSWORD_DEFAULT)) {
        modificar(
            'UPDATE usuarios SET senha_hash = ? WHERE id = ?',
            'si',
            [password_hash($senha, PASSWORD_DEFAULT), (int) $registro['id']]
        );
    }

    return [
        'usuario' => [
            'id' => (int) $registro['id'],
            'usuario' => $registro['usuario'],
            'nome' => $registro['nome'],
            'iniciais' => $registro['iniciais'],
            'tipo' => $registro['tipo'],
        ],
    ];
}