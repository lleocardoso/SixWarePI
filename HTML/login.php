<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LAVRA | Gestão inteligente de irrigação</title>
  <meta name="description" content="LAVRA — plataforma de monitoramento e irrigação inteligente para o campo.">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../CSS/styles.css">
  <link rel="stylesheet" href="../CSS/header.css">
</head>
<body>

  <a class="link-pular" href="#conteudo-principal">Pular para o conteúdo principal</a>

  <main id="tela-login" class="tela-login" aria-label="Autenticação no sistema LAVRA">
    <section class="login-painel">
      <div class="login-conteudo">

        <div class="login-marca" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="28" height="28" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 21C12 21 5 16.5 5 10.5C5 6.9 7.9 4 11.5 4C11.5 8 12 12 12 12C12 12 12.5 8 12.5 4C16.1 4 19 6.9 19 10.5C19 16.5 12 21 12 21Z" fill="#004517"/>
          </svg>
          <span>LAVRA</span>
        </div>

        <h1>Bem-vindo!</h1>
        <p class="login-subtitulo">Dados que fluem no campo, água que rende na safra.</p>

        <form id="form-login" class="form-login" method="post" action="login.php" novalidate>
          <div class="campo">
            <label for="usuario">Usuário</label>
            <input
              type="text"
              id="usuario"
              name="usuario"
              placeholder="Digite seu usuário"
              value="<?= e($usuarioDigitado) ?>"
              autocomplete="username"
              required>
          </div>

          <div class="campo">
            <label for="senha">Senha</label>
            <input
              type="password"
              id="senha"
              name="senha"
              placeholder="Digite sua senha"
              autocomplete="current-password"
              required
              minlength="4">
          </div>

          <div class="campo campo-checkbox">
            <input type="checkbox" id="manter-conectado" name="manter-conectado">
            <label for="manter-conectado">Permanecer conectado</label>
          </div>

          <p id="login-erro" class="login-erro" role="alert" aria-live="polite"<?= $erro === '' ? ' hidden' : '' ?>>
            <?= e($erro !== '' ? $erro : 'Usuário ou senha inválidos. Tente novamente.') ?>
          </p>

          <button type="submit" class="botao botao-primario botao-entrar">
            <span class="botao-texto">Entrar</span>
            <span class="botao-spinner" aria-hidden="true" hidden></span>
          </button>

          <p class="login-dica">Dica de teste: usuário <strong>rafaella</strong> / senha <strong>1234</strong></p>
        </form>
      </div>
    </section>

    
  </main>

</body>
</html>