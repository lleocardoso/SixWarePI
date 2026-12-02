<?php
$iconeEditar = '<svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$iconeExcluir = '<svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$classeStatusFunc = ['Em serviço' => 'etiqueta-sucesso', 'Folga' => 'etiqueta-erro', 'Férias' => 'etiqueta-alerta'];
$classeTipo = ['root' => 'etiqueta-info', 'admin' => 'etiqueta-alerta', 'usuario' => 'etiqueta-sucesso'];
$classeDispositivo = ['Online' => 'etiqueta-sucesso', 'Offline' => 'etiqueta-erro', 'Manutenção' => 'etiqueta-alerta'];
$classeNivel = ['Baixo' => 'etiqueta-info', 'Médio' => 'etiqueta-alerta', 'Alto' => 'etiqueta-erro'];
$classePraga = ['Ativa' => 'etiqueta-erro', 'Em tratamento' => 'etiqueta-alerta', 'Controlada' => 'etiqueta-sucesso'];
$unidadeLeitura = ['Temperatura' => '°C', 'Umidade' => '%'];

function formatar_numero($valor, $milhar)
{
    $texto = number_format((float) $valor, 2, ',', $milhar ? '.' : '');
    return rtrim(rtrim($texto, '0'), ',');
}

function barra_ferramentas($prefixo, $nomeItem, $buscaId, $podeAlterar)
{
    ?>
        <div class="barra-ferramentas">
          <div class="ferramentas-esquerda">
<?php if ($podeAlterar): ?>
            <button type="button" class="icone-botao" id="<?= e($prefixo) ?>-adicionar" aria-label="Adicionar <?= e($nomeItem) ?>" title="Adicionar">
              <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
            <button type="button" class="icone-botao" id="<?= e($prefixo) ?>-remover" aria-label="Remover <?= e($nomeItem) ?> selecionado" title="Remover selecionados">
              <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
<?php endif; ?>
            <div class="menu-wrap">
              <button type="button" class="icone-botao" id="<?= e($prefixo) ?>-ordenar" aria-label="Ordenar lista" title="Ordenar" aria-haspopup="true" aria-expanded="false" aria-controls="menu-<?= e($prefixo) ?>">
                <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M8 5v14M8 5l-3 3M8 5l3 3M16 19V5M16 19l-3-3M16 19l3-3" stroke="currentColor" stroke-width="1.6" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </button>
              <div class="menu-ordenar" id="menu-<?= e($prefixo) ?>" hidden></div>
            </div>
          </div>
          <div class="campo-busca">
            <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.6" fill="none"/><path d="M20 20l-4.35-4.35" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
            <label for="<?= e($buscaId) ?>" class="sr-only">Pesquisar <?= e($nomeItem) ?></label>
            <input type="search" id="<?= e($buscaId) ?>" placeholder="Pesquisar">
          </div>
        </div>
    <?php
}

function opcoes_empresas($empresas, $rotuloVazio = null)
{
    if ($rotuloVazio !== null) {
        echo '<option value="">' . e($rotuloVazio) . '</option>';
    }
    foreach ($empresas as $emp) {
        echo '<option value="' . e($emp['id']) . '">' . e($emp['nome']) . '</option>';
    }
}

function opcoes_cultivos($empresas)
{
    echo '<option value="">Sem cultivo específico</option>';
    foreach ($empresas as $emp) {
        foreach ($emp['cultivos'] as $cultivo) {
            echo '<option value="' . e($cultivo['id']) . '" data-empresa="' . e($emp['id']) . '">' . e($cultivo['nome']) . '</option>';
        }
    }
}
?>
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

  <div id="app" class="app">

    <header class="cabecalho">
      <div class="cabecalho-container">

        <div class="marca">
          <svg viewBox="0 0 24 24" width="26" height="26" fill="none" aria-hidden="true">
            <path d="M12 21C12 21 5 16.5 5 10.5C5 6.9 7.9 4 11.5 4C11.5 8 12 12 12 12C12 12 12.5 8 12.5 4C16.1 4 19 6.9 19 10.5C19 16.5 12 21 12 21Z" fill="#004517"/>
          </svg>
          <span class="marca-nome">LAVRA</span>
        </div>

        <button id="botao-menu" class="botao-menu" type="button" aria-expanded="false" aria-controls="nav-principal">
          <span class="linha-menu"></span>
          <span class="linha-menu"></span>
          <span class="linha-menu"></span>
          <span class="sr-only">Abrir menu de navegação</span>
        </button>

        <nav id="nav-principal" class="nav-principal" aria-label="Navegação principal">
          <ul>
            <li><button type="button" class="nav-link<?= $view === 'dashboard' ? ' ativo' : '' ?>" data-view="dashboard">Dashboard</button></li>
            <li><button type="button" class="nav-link<?= $view === 'funcionario' ? ' ativo' : '' ?>" data-view="funcionario">Funcionário</button></li>
            <li><button type="button" class="nav-link<?= $view === 'empresa' ? ' ativo' : '' ?>" data-view="empresa">Empresa</button></li>
            <li><button type="button" class="nav-link<?= $view === 'relatorio' ? ' ativo' : '' ?>" data-view="relatorio">Relatórios</button></li>
            <?php if ($podeUsuarios): ?>
            <li><button type="button" class="nav-link<?= $view === 'usuario' ? ' ativo' : '' ?>" data-view="usuario">Usuários</button></li>
            <?php endif; ?>
          </ul>
        </nav>

        <div class="cabecalho-acoes">
          <button type="button" class="icone-botao" id="botao-config" aria-label="Abrir configurações" title="Configurações" aria-haspopup="dialog">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z" stroke="currentColor" stroke-width="1.6" fill="none"/><path d="M19.4 13.5a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V19.6a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1.08-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H4.4a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 6 7.1a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 10.32 3a1.65 1.65 0 0 0 1-1.51V1.4a2 2 0 1 1 4 0v.09A1.65 1.65 0 0 0 16.32 3c.6.26 1.29.14 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 20.6 7.1c.26.6.83 1 1.5 1h.1a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z" stroke="currentColor" stroke-width="1.2" fill="none" opacity="0.55"/></svg>
          </button>

          <div class="notificacoes-wrap">
            <button type="button" class="icone-botao" id="botao-notificacoes" aria-haspopup="true" aria-expanded="false" aria-controls="painel-notificacoes"
              aria-label="<?= $notificacoesNovas ? 'Ver notificações, ' . $notificacoesNovas . ($notificacoesNovas === 1 ? ' nova' : ' novas') : 'Ver notificações, nenhuma nova' ?>" title="Notificações">
              <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 3a6 6 0 0 0-6 6v3.3c0 .5-.2 1-.5 1.4L4 15.5c-.6.8 0 2 1 2h14c1 0 1.6-1.2 1-2l-1.5-1.8a2.2 2.2 0 0 1-.5-1.4V9a6 6 0 0 0-6-6Z" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linejoin="round"/><path d="M9.5 19a2.5 2.5 0 0 0 5 0" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>
              <?php if ($notificacoesNovas): ?><span class="badge-notificacao"><?= $notificacoesNovas > 9 ? '9+' : e($notificacoesNovas) ?></span><?php endif; ?>
            </button>
            <div id="painel-notificacoes" class="painel-notificacoes" hidden>
              <div class="painel-notificacoes-cabecalho">
                <h2>Notificações</h2>
                <span class="historico-total"><?= count($notificacoes) ?> no total</span>
              </div>
              <?php if (!$notificacoes): ?>
              <p class="painel-notificacoes-vazio">Tudo em ordem. Nenhum alerta no momento.</p>
              <?php else: ?>
              <ul class="lista-notificacoes">
                <?php foreach ($notificacoes as $n): ?>
                <li>
                  <button type="button" class="notificacao<?= $n['nova'] ? ' nova' : '' ?>"<?= $n['cultivo_id'] !== null ? ' data-cultivo="' . e($n['cultivo_id']) . '"' : '' ?>>
                    <span class="notificacao-ponto ponto-<?= e($n['classe']) ?>" aria-hidden="true"></span>
                    <span class="notificacao-corpo">
                      <strong><?= e($n['titulo']) ?></strong>
                      <span><?= e($n['texto']) ?></span>
                      <small><?= e($n['quando_texto']) ?><?= $n['nova'] ? ' · nova' : '' ?></small>
                    </span>
                  </button>
                </li>
                <?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </div>
          </div>

          <button type="button" class="avatar-botao" id="botao-avatar" aria-label="Perfil de <?= e($usuario['nome']) ?>, abrir configurações da conta" title="Minha conta" aria-haspopup="dialog">
            <span class="avatar" aria-hidden="true"><?= e($usuario['iniciais']) ?></span>
          </button>

          <form method="post" action="sair.php">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button type="submit" id="botao-sair" class="botao-sair" aria-label="Sair do sistema">
            <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span class="botao-sair-texto">Sair</span>
          </button>
          </form>
        </div>
      </div>
    </header>

    <main id="conteudo-principal" class="conteudo-principal" tabindex="-1">

      <!-- ===================== DASHBOARD ===================== -->
      <section id="view-dashboard" class="view<?= $view === 'dashboard' ? ' view-ativa' : '' ?>" aria-labelledby="titulo-dashboard"<?= $view === 'dashboard' ? '' : ' hidden' ?>>
        <div class="topo-secao">
          <div>
            <h1 id="titulo-dashboard">Bem vinda, <span id="nome-usuario"><?= e($usuario['nome']) ?></span></h1>
            <p class="descricao-secao" id="dash-descricao">
              <?php if ($plantacoes): ?>
              Aqui está um resumo sobre a <strong id="dash-empresa"><?= e($plantacoes[0]['empresa']) ?></strong> · plantação de <strong id="dash-cultivo"><?= e($plantacoes[0]['cultivo']) ?></strong>
              <?php else: ?>
              Cadastre uma fazenda e seus cultivos na tela Empresa para ver o resumo aqui.
              <?php endif; ?>
            </p>
          </div>
          <div class="topo-acoes">
          <?php if ($simulado): ?><span class="etiqueta etiqueta-info selo-simulado" title="Leituras e indicadores gerados automaticamente para demonstração">Dados simulados</span><?php endif; ?>
          <div class="campo-select">
            <label for="seletor-cultivo" class="sr-only">Selecionar plantação</label>
            <select id="seletor-cultivo"<?= $plantacoes ? '' : ' disabled' ?>>
              <?php if (!$plantacoes): ?>
              <option>Nenhuma plantação</option>
              <?php endif; ?>
              <?php foreach ($empresas as $emp): ?>
                <?php if ($emp['cultivos']): ?>
                <optgroup label="<?= e($emp['nome']) ?>">
                  <?php foreach ($emp['cultivos'] as $cultivo): ?>
                  <option value="<?= e($cultivo['id']) ?>"><?= e($cultivo['nome']) ?></option>
                  <?php endforeach; ?>
                </optgroup>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
          </div>
          </div>
        </div>

        <?php if (!$plantacoes): ?>
        <div class="cartao estado-vazio">
          <h2>Nenhuma plantação cadastrada</h2>
          <p>Vá em <strong>Empresa</strong>, adicione uma fazenda e informe um ou mais cultivos. Depois cadastre os dispositivos (sensores) de cada cultivo para acompanhar temperatura, umidade e irrigação.</p>
        </div>
        <?php else: ?>
        <div class="grade grade-dashboard" id="dashboard-cartoes">
          <article class="cartao anime-entrada" style="--atraso:0">
            <div class="cartao-cabecalho">
              <div>
                <h2>Irrigação · Solo: <span data-dash="cultivo"></span></h2>
                <p class="cartao-data" data-dash="atualizado"></p>
                <p class="cartao-meta" data-dash="bombas"></p>
                <p class="cartao-meta" data-dash="irrigacao-meta"></p>
                <p class="cartao-meta" data-dash="irrigacao-ciclo"></p>
              </div>
              <span class="cartao-icone" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="26" height="26"><path d="M12 3C12 3 6 9 6 14a6 6 0 0 0 12 0c0-5-6-11-6-11Z" fill="#004517"/></svg>
              </span>
            </div>
            <span class="etiqueta" data-dash="irrigacao-status"></span>
            <div class="barra-progresso" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-dash="irrigacao-barra" aria-label="Água no solo em relação ao mínimo ideal">
              <div class="barra-progresso-preenchimento"></div>
            </div>
            <p class="barra-progresso-valor" data-dash="irrigacao-valor"></p>
          </article>

          <article class="cartao anime-entrada" style="--atraso:1">
            <div class="cartao-cabecalho">
              <div>
                <h2>Temperatura · Solo: <span data-dash="cultivo"></span></h2>
                <p class="cartao-data" data-dash="atualizado"></p>
                <p class="cartao-meta" data-dash="temperatura-faixa"></p>
              </div>
              <span class="cartao-icone" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="26" height="26"><path d="M10 14.76V5a2 2 0 1 1 4 0v9.76a4 4 0 1 1-4 0Z" stroke="#e0663c" stroke-width="1.6" fill="none"/><circle cx="12" cy="17" r="2" fill="#e0663c"/></svg>
              </span>
            </div>
            <span class="etiqueta" data-dash="temperatura-status"></span>
            <div class="barra-progresso" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-dash="temperatura-barra" aria-label="Temperatura média do solo">
              <div class="barra-progresso-preenchimento barra-sucesso"></div>
            </div>
            <p class="barra-progresso-valor" data-dash="temperatura-valor"></p>
          </article>

          <div class="cartao cartao-mapa anime-entrada" style="--atraso:2">
            <div class="mapa-fake" role="img" id="dash-mapa" aria-label="Mapa da plantação com os dispositivos instalados">
              <svg viewBox="0 0 300 320" preserveAspectRatio="none" aria-hidden="true">
                <rect width="300" height="320" fill="#bfe3d8"/>
                <path d="M0 90 L120 60 L300 130" stroke="#ffffff" stroke-width="4" fill="none" opacity="0.7"/>
                <path d="M0 220 L160 190 L300 250" stroke="#ffffff" stroke-width="4" fill="none" opacity="0.7"/>
                <path d="M40 0 L80 320" stroke="#7fb8cf" stroke-width="5" fill="none" opacity="0.6"/>
              </svg>
              <div id="dash-pins"></div>
              <span class="pin-central" style="top:74%; left:42%;" aria-hidden="true"></span>
              <p class="mapa-legenda" data-dash="mapa-legenda"></p>
              <div class="mapa-controles">
                <button type="button" aria-label="Aumentar zoom do mapa">+</button>
                <button type="button" aria-label="Diminuir zoom do mapa">−</button>
              </div>
            </div>
          </div>

          <article class="cartao anime-entrada" style="--atraso:3">
            <div class="cartao-cabecalho">
              <div>
                <h2>Umidade · Solo: <span data-dash="cultivo"></span></h2>
                <p class="cartao-data" data-dash="atualizado"></p>
                <p class="cartao-meta" data-dash="umidade-faixa"></p>
              </div>
              <span class="cartao-icone" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="26" height="26"><path d="M12 3C12 3 6 9 6 14a6 6 0 0 0 12 0c0-5-6-11-6-11Z" fill="#2f7dd6"/></svg>
              </span>
            </div>
            <span class="etiqueta" data-dash="umidade-status"></span>
            <div class="barra-progresso" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-dash="umidade-barra" aria-label="Umidade média do solo">
              <div class="barra-progresso-preenchimento barra-info"></div>
            </div>
            <p class="barra-progresso-valor" data-dash="umidade-valor"></p>
          </article>

          <article class="cartao cartao-metrica anime-entrada" style="--atraso:4">
            <h2>Dispositivos operacionais</h2>
            <p class="metrica-valor"><span data-dash="dispositivos"></span> <small>online</small> <span class="metrica-variacao" data-dash="dispositivos-variacao"></span></p>
          </article>

          <article class="cartao cartao-metrica anime-entrada" style="--atraso:5">
            <h2>Pragas ativas</h2>
            <p class="metrica-valor"><span data-dash="pragas"></span> <small data-dash="pragas-texto"></small> <span class="metrica-variacao" data-dash="pragas-variacao"></span></p>
          </article>

          <?php if ($simulado): ?>
          <article class="cartao cartao-metrica anime-entrada" style="--atraso:6">
            <h2>Eficiência da irrigação</h2>
            <p class="metrica-valor"><span data-dash="eficiencia"></span> <span class="metrica-variacao" data-dash="eficiencia-variacao"></span></p>
          </article>

          <article class="cartao cartao-metrica anime-entrada" style="--atraso:7">
            <h2>Economia de água</h2>
            <p class="metrica-valor"><span data-dash="economia"></span> <small>Litros</small> <span class="metrica-variacao" data-dash="economia-variacao"></span></p>
          </article>

          <article class="cartao cartao-metrica anime-entrada" style="--atraso:8">
            <h2>Irrigações hoje</h2>
            <p class="metrica-valor"><span data-dash="irrigacoes"></span> <small data-dash="irrigacoes-duracao"></small></p>
          </article>
          <?php endif; ?>
        </div>

        <section class="cartao cartao-historico anime-entrada" aria-labelledby="titulo-historico" style="--atraso:6">
          <div class="historico-cabecalho">
            <h2 id="titulo-historico">Histórico de problemas</h2>
            <span class="historico-total" data-dash="problemas-total"></span>
          </div>
          <ul class="lista-historico" id="dash-problemas"></ul>
        </section>
        <?php endif; ?>
      </section>

      <!-- ===================== FUNCIONÁRIOS ===================== -->
      <section id="view-funcionario" class="view<?= $view === 'funcionario' ? ' view-ativa' : '' ?>" aria-labelledby="titulo-funcionario"<?= $view === 'funcionario' ? '' : ' hidden' ?>>
        <div class="topo-secao">
          <div>
            <h1 id="titulo-funcionario">Funcionários</h1>
            <p class="descricao-secao">Acompanhe a equipe em campo, a empresa de cada pessoa e seus status atuais</p>
          </div>
        </div>

        <?php barra_ferramentas('func', 'funcionário', 'busca-funcionario', $podeAlterar); ?>

        <div class="tabela-wrap cartao">
          <table class="tabela">
            <caption class="sr-only">Lista de funcionários, empresa, cargo, tempo em atividade e status</caption>
            <thead>
              <tr>
                <th scope="col" class="coluna-selecao"><input type="checkbox" id="func-marcar-todos" aria-label="Selecionar todos"></th>
                <th scope="col">Funcionário</th>
                <th scope="col">Empresa</th>
                <th scope="col">Cargo</th>
                <th scope="col">Tempo</th>
                <th scope="col">Status</th>
                <th scope="col"><span class="sr-only">Ações</span></th>
              </tr>
            </thead>
            <tbody id="tabela-funcionarios">
              <?php foreach ($funcionarios as $f): ?>
                <tr data-id="<?= e($f['id']) ?>" data-nome="<?= e($f['nome']) ?>" data-cargo="<?= e($f['cargo']) ?>" data-tempo="<?= e($f['tempo']) ?>" data-status="<?= e($f['status']) ?>" data-empresa_id="<?= e($f['empresa_id'] ?? '') ?>" data-empresa="<?= e($f['empresa'] ?? '') ?>">
                  <td class="coluna-selecao"><input type="checkbox" data-id="<?= e($f['id']) ?>" aria-label="Selecionar <?= e($f['nome']) ?>"></td>
                  <td><span class="celula-pessoa"><span class="avatar-pequeno" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($f['nome'], 0, 1))) ?></span><span><?= e($f['nome']) ?></span></span></td>
                  <td><?= $f['empresa'] !== null ? e($f['empresa']) : '<span class="texto-suave">Sem empresa</span>' ?></td>
                  <td><?= e($f['cargo']) ?></td>
                  <td><?= e($f['tempo']) ?></td>
                  <td><span class="etiqueta <?= e($classeStatusFunc[$f['status']] ?? 'etiqueta-info') ?>"><?= e($f['status']) ?></span></td>
                  <td class="celula-acoes">
                    <?php if ($podeAlterar): ?>
                    <button type="button" class="icone-botao" data-acao="editar" data-id="<?= e($f['id']) ?>" aria-label="Editar <?= e($f['nome']) ?>" title="Editar <?= e($f['nome']) ?>"><?= $iconeEditar ?></button>
                    <button type="button" class="icone-botao icone-perigo" data-acao="excluir" data-id="<?= e($f['id']) ?>" aria-label="Excluir <?= e($f['nome']) ?>" title="Excluir <?= e($f['nome']) ?>"><?= $iconeExcluir ?></button><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <p id="funcionarios-vazio" class="tabela-vazio" data-sem-itens="Nenhum funcionário cadastrado. Use o botão + para adicionar." data-sem-resultado="Nenhum funcionário encontrado para essa busca."<?= $funcionarios ? ' hidden' : '' ?>><?= $funcionarios ? '' : 'Nenhum funcionário cadastrado. Use o botão + para adicionar.' ?></p>
        </div>
      </section>

      <!-- ===================== EMPRESA ===================== -->
      <section id="view-empresa" class="view<?= $view === 'empresa' ? ' view-ativa' : '' ?>" aria-labelledby="titulo-empresa"<?= $view === 'empresa' ? '' : ' hidden' ?>>
        <div class="topo-secao">
          <div>
            <h1 id="titulo-empresa">Empresa</h1>
            <p class="descricao-secao">Panorama das fazendas, cultivos, dispositivos e pragas cadastrados</p>
          </div>
        </div>

        <div class="grade grade-empresa">
          <div class="cartao cartao-resumo">
            <h2>Resumo geral</h2>
            <p class="cartao-data"><?= e(date('d/m/Y')) ?></p>
            <ul class="lista-resumo">
              <li><strong><?= e(str_pad((string) $totais['fazendas_ativas'], 2, '0', STR_PAD_LEFT)) ?></strong> Fazendas ativas</li>
              <li><strong><?= e(str_pad((string) $totais['cultivos'], 2, '0', STR_PAD_LEFT)) ?></strong> Cultivos cadastrados</li>
              <li><strong><?= e(str_pad((string) $totais['dispositivos'], 2, '0', STR_PAD_LEFT)) ?></strong> Dispositivos instalados</li>
              <li><strong><?= e(str_pad((string) $totais['pragas_ativas'], 2, '0', STR_PAD_LEFT)) ?></strong> Pragas ativas</li>
            </ul>
          </div>

          <div class="cartao cartao-zona">
            <h2>Plantação que pede atenção</h2>
            <?php if ($destaque && $destaque['resumo']['alertas'] > 0): ?>
            <div class="zona-destaque">
              <div class="zona-imagem" aria-hidden="true"></div>
              <div class="zona-info">
                <p class="zona-cultivo"><?= e($destaque['cultivo']) ?></p>
                <p class="zona-fazenda"><?= e($destaque['empresa']) ?></p>
              </div>
            </div>
            <ul class="zona-detalhes">
              <li><strong><?= e($destaque['resumo']['alertas']) ?></strong> alerta(s) em aberto</li>
              <li><strong><?= e($destaque['resumo']['dispositivos_online'] . '/' . $destaque['resumo']['dispositivos_total']) ?></strong> dispositivos online</li>
              <li><strong><?= $destaque['resumo']['temperatura'] !== null ? e(formatar_decimal($destaque['resumo']['temperatura'])) . '°C' : '—' ?></strong> temperatura média do solo</li>
            </ul>
            <?php else: ?>
            <p class="texto-suave texto-espaco">Nenhuma plantação com alertas no momento.</p>
            <?php endif; ?>
          </div>

          <div class="cartao cartao-mapa cartao-mapa-empresa" style="grid-row: span 2">
            <div class="mapa-fake" role="img" aria-label="Mapa das fazendas com zonas marcadas">
              <svg viewBox="0 0 300 320" preserveAspectRatio="none" aria-hidden="true">
                <rect width="300" height="320" fill="#bfe3d8"/>
                <path d="M0 70 L140 40 L300 110" stroke="#ffffff" stroke-width="4" fill="none" opacity="0.7"/>
                <path d="M0 230 L150 200 L300 260" stroke="#ffffff" stroke-width="4" fill="none" opacity="0.7"/>
              </svg>
              <span class="pin" style="top:28%; left:60%;" aria-hidden="true"></span>
              <span class="pin" style="top:56%; left:22%;" aria-hidden="true"></span>
              <span class="pin" style="top:66%; left:70%;" aria-hidden="true"></span>
              <span class="pin-central" style="top:74%; left:44%;" aria-hidden="true"></span>
              <div class="mapa-controles">
                <button type="button" aria-label="Aumentar zoom do mapa">+</button>
                <button type="button" aria-label="Diminuir zoom do mapa">−</button>
              </div>
            </div>
          </div>

          <article class="cartao cartao-estatistica">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#0a6b2b" stroke-width="1.6" fill="none"/></svg>
              Total de área cultivada
            </p>
            <p class="estatistica-valor"><?= e(formatar_numero($totais['area'], true)) ?> <small>Hectares</small></p>
          </article>

          <article class="cartao cartao-estatistica">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#2f7dd6" stroke-width="1.6" fill="none"/></svg>
              Dispositivos online
            </p>
            <p class="estatistica-valor"><?= e($totais['dispositivos_online'] . '/' . $totais['dispositivos']) ?> <small>Dispositivos</small></p>
          </article>

          <article class="cartao cartao-estatistica">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#0a6b2b" stroke-width="1.6" fill="none"/></svg>
              Total de zonas
            </p>
            <p class="estatistica-valor"><?= e(str_pad((string) $totais['zonas'], 2, '0', STR_PAD_LEFT)) ?> <small>Zonas</small></p>
          </article>

          <article class="cartao cartao-estatistica">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#c0392b" stroke-width="1.6" fill="none"/></svg>
              Total de pragas ativas
            </p>
            <p class="estatistica-valor"><?= e(str_pad((string) $totais['pragas_ativas'], 2, '0', STR_PAD_LEFT)) ?> <small>Pragas</small></p>
          </article>
        </div>

        <div class="abas" role="tablist" aria-label="Cadastros da empresa">
          <button type="button" role="tab" class="aba<?= $abaEmpresa === 'fazendas' ? ' ativa' : '' ?>" id="aba-fazendas" aria-controls="painel-fazendas" aria-selected="<?= $abaEmpresa === 'fazendas' ? 'true' : 'false' ?>" data-aba="fazendas">Fazendas <span class="aba-contador"><?= count($empresas) ?></span></button>
          <button type="button" role="tab" class="aba<?= $abaEmpresa === 'dispositivos' ? ' ativa' : '' ?>" id="aba-dispositivos" aria-controls="painel-dispositivos" aria-selected="<?= $abaEmpresa === 'dispositivos' ? 'true' : 'false' ?>" data-aba="dispositivos">Dispositivos <span class="aba-contador"><?= count($dispositivos) ?></span></button>
          <button type="button" role="tab" class="aba<?= $abaEmpresa === 'pragas' ? ' ativa' : '' ?>" id="aba-pragas" aria-controls="painel-pragas" aria-selected="<?= $abaEmpresa === 'pragas' ? 'true' : 'false' ?>" data-aba="pragas">Pragas <span class="aba-contador"><?= count($pragas) ?></span></button>
        </div>

        <!-- Fazendas -->
        <div id="painel-fazendas" class="painel-aba" role="tabpanel" aria-labelledby="aba-fazendas"<?= $abaEmpresa === 'fazendas' ? '' : ' hidden' ?>>
          <?php barra_ferramentas('emp', 'empresa', 'busca-empresa', $podeAlterar); ?>
          <div class="tabela-wrap cartao">
            <table class="tabela">
              <caption class="sr-only">Lista de fazendas, zonas, área, cultivos e status</caption>
              <thead>
                <tr>
                  <th scope="col" class="coluna-selecao"><input type="checkbox" id="emp-marcar-todos" aria-label="Selecionar todos"></th>
                  <th scope="col">Empresa</th>
                  <th scope="col">Zonas</th>
                  <th scope="col">Área</th>
                  <th scope="col">Cultivos</th>
                  <th scope="col">Status</th>
                  <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
              </thead>
              <tbody id="tabela-empresas">
                <?php foreach ($empresas as $emp): ?>
                  <?php $nomesCultivos = array_column($emp['cultivos'], 'nome'); ?>
                  <tr data-id="<?= e($emp['id']) ?>" data-nome="<?= e($emp['nome']) ?>" data-zonas="<?= e($emp['zonas']) ?>" data-area="<?= e(formatar_numero($emp['area'], false)) ?>" data-cultivo="<?= e(implode(', ', $nomesCultivos)) ?>" data-cultivos="<?= e(json_encode($emp['cultivos'], JSON_UNESCAPED_UNICODE)) ?>" data-status="<?= e($emp['status']) ?>">
                    <td class="coluna-selecao"><input type="checkbox" data-id="<?= e($emp['id']) ?>" aria-label="Selecionar <?= e($emp['nome']) ?>"></td>
                    <td><?= e($emp['nome']) ?></td>
                    <td><?= e(str_pad((string) $emp['zonas'], 2, '0', STR_PAD_LEFT)) ?></td>
                    <td><?= e(formatar_numero($emp['area'], true)) ?> Hectares</td>
                    <td>
                      <?php if ($nomesCultivos): ?>
                      <span class="lista-chips"><?php foreach ($nomesCultivos as $nomeCultivo): ?><span class="chip"><?= e($nomeCultivo) ?></span><?php endforeach; ?></span>
                      <?php else: ?>
                      <span class="texto-suave">Nenhum</span>
                      <?php endif; ?>
                    </td>
                    <td><span class="etiqueta <?= $emp['status'] === 'Ativo' ? 'etiqueta-sucesso' : 'etiqueta-erro' ?>"><?= e($emp['status']) ?></span></td>
                    <td class="celula-acoes">
                      <?php if ($podeAlterar): ?>
                      <button type="button" class="icone-botao" data-acao="editar" data-id="<?= e($emp['id']) ?>" aria-label="Editar <?= e($emp['nome']) ?>" title="Editar <?= e($emp['nome']) ?>"><?= $iconeEditar ?></button>
                      <button type="button" class="icone-botao icone-perigo" data-acao="excluir" data-id="<?= e($emp['id']) ?>" aria-label="Excluir <?= e($emp['nome']) ?>" title="Excluir <?= e($emp['nome']) ?>"><?= $iconeExcluir ?></button><?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <p id="empresas-vazio" class="tabela-vazio" data-sem-itens="Nenhuma empresa cadastrada. Use o botão + para adicionar." data-sem-resultado="Nenhuma empresa encontrada para essa busca."<?= $empresas ? ' hidden' : '' ?>><?= $empresas ? '' : 'Nenhuma empresa cadastrada. Use o botão + para adicionar.' ?></p>
          </div>
        </div>

        <!-- Dispositivos -->
        <div id="painel-dispositivos" class="painel-aba" role="tabpanel" aria-labelledby="aba-dispositivos"<?= $abaEmpresa === 'dispositivos' ? '' : ' hidden' ?>>
          <?php barra_ferramentas('disp', 'dispositivo', 'busca-dispositivo', $podeAlterar); ?>
          <div class="tabela-wrap cartao">
            <table class="tabela">
              <caption class="sr-only">Lista de dispositivos (sensores), fazenda, cultivo, última leitura e status</caption>
              <thead>
                <tr>
                  <th scope="col" class="coluna-selecao"><input type="checkbox" id="disp-marcar-todos" aria-label="Selecionar todos"></th>
                  <th scope="col">Código</th>
                  <th scope="col">Dispositivo</th>
                  <th scope="col">Tipo</th>
                  <th scope="col">Fazenda</th>
                  <th scope="col">Cultivo</th>
                  <th scope="col">Última leitura</th>
                  <th scope="col">Status</th>
                  <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
              </thead>
              <tbody id="tabela-dispositivos">
                <?php foreach ($dispositivos as $d): ?>
                  <?php
                    $leitura = $d['leitura'] !== null ? formatar_decimal($d['leitura'], 2) : '';
                    $leituraBase = array_key_exists('leitura_cadastrada', $d) ? $d['leitura_cadastrada'] : $d['leitura'];
                  ?>
                  <tr data-id="<?= e($d['id']) ?>" data-codigo="<?= e($d['codigo']) ?>" data-nome="<?= e($d['nome']) ?>" data-tipo="<?= e($d['tipo']) ?>" data-empresa_id="<?= e($d['empresa_id']) ?>" data-cultivo_id="<?= e($d['cultivo_id'] ?? '') ?>" data-empresa="<?= e($d['empresa']) ?>" data-cultivo="<?= e($d['cultivo'] ?? '') ?>" data-status="<?= e($d['status']) ?>" data-leitura="<?= e($leituraBase !== null ? formatar_decimal($leituraBase, 2) : '') ?>">
                    <td class="coluna-selecao"><input type="checkbox" data-id="<?= e($d['id']) ?>" aria-label="Selecionar <?= e($d['codigo']) ?>"></td>
                    <td><code class="codigo"><?= e($d['codigo']) ?></code></td>
                    <td><?= e($d['nome']) ?></td>
                    <td><?= e($d['tipo']) ?></td>
                    <td><?= e($d['empresa']) ?></td>
                    <td><?= $d['cultivo'] !== null ? e($d['cultivo']) : '<span class="texto-suave">—</span>' ?></td>
                    <td><?= $leitura !== '' ? e($leitura . ($unidadeLeitura[$d['tipo']] ?? '')) : '<span class="texto-suave">—</span>' ?><?= !empty($d['simulado']) ? ' <span class="texto-suave" title="Leitura simulada">(sim.)</span>' : '' ?></td>
                    <td><span class="etiqueta <?= e($classeDispositivo[$d['status']] ?? 'etiqueta-info') ?>"><?= e($d['status']) ?></span></td>
                    <td class="celula-acoes">
                      <?php if ($podeAlterar): ?>
                      <button type="button" class="icone-botao" data-acao="editar" data-id="<?= e($d['id']) ?>" aria-label="Editar <?= e($d['codigo']) ?>" title="Editar <?= e($d['codigo']) ?>"><?= $iconeEditar ?></button>
                      <button type="button" class="icone-botao icone-perigo" data-acao="excluir" data-id="<?= e($d['id']) ?>" aria-label="Excluir <?= e($d['codigo']) ?>" title="Excluir <?= e($d['codigo']) ?>"><?= $iconeExcluir ?></button><?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <p id="dispositivos-vazio" class="tabela-vazio" data-sem-itens="Nenhum dispositivo cadastrado. Use o botão + para adicionar um sensor." data-sem-resultado="Nenhum dispositivo encontrado para essa busca."<?= $dispositivos ? ' hidden' : '' ?>><?= $dispositivos ? '' : 'Nenhum dispositivo cadastrado. Use o botão + para adicionar um sensor.' ?></p>
          </div>
        </div>

        <!-- Pragas -->
        <div id="painel-pragas" class="painel-aba" role="tabpanel" aria-labelledby="aba-pragas"<?= $abaEmpresa === 'pragas' ? '' : ' hidden' ?>>
          <?php barra_ferramentas('prag', 'praga', 'busca-praga', $podeAlterar); ?>
          <div class="tabela-wrap cartao">
            <table class="tabela">
              <caption class="sr-only">Lista de pragas registradas, fazenda, cultivo, nível, data de detecção e status</caption>
              <thead>
                <tr>
                  <th scope="col" class="coluna-selecao"><input type="checkbox" id="prag-marcar-todos" aria-label="Selecionar todos"></th>
                  <th scope="col">Praga</th>
                  <th scope="col">Fazenda</th>
                  <th scope="col">Cultivo</th>
                  <th scope="col">Nível</th>
                  <th scope="col">Detectada em</th>
                  <th scope="col">Status</th>
                  <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
              </thead>
              <tbody id="tabela-pragas">
                <?php foreach ($pragas as $p): ?>
                  <tr data-id="<?= e($p['id']) ?>" data-nome="<?= e($p['nome']) ?>" data-empresa_id="<?= e($p['empresa_id']) ?>" data-cultivo_id="<?= e($p['cultivo_id'] ?? '') ?>" data-empresa="<?= e($p['empresa']) ?>" data-cultivo="<?= e($p['cultivo'] ?? '') ?>" data-nivel="<?= e($p['nivel']) ?>" data-nivel_ordem="<?= ['Baixo' => 1, 'Médio' => 2, 'Alto' => 3][$p['nivel']] ?? 0 ?>" data-status="<?= e($p['status']) ?>" data-detectada_em="<?= e($p['detectada_em']) ?>">
                    <td class="coluna-selecao"><input type="checkbox" data-id="<?= e($p['id']) ?>" aria-label="Selecionar <?= e($p['nome']) ?>"></td>
                    <td><?= e($p['nome']) ?></td>
                    <td><?= e($p['empresa']) ?></td>
                    <td><?= $p['cultivo'] !== null ? e($p['cultivo']) : '<span class="texto-suave">Fazenda inteira</span>' ?></td>
                    <td><span class="etiqueta <?= e($classeNivel[$p['nivel']] ?? 'etiqueta-info') ?>"><?= e($p['nivel']) ?></span></td>
                    <td><?= e(formatar_data_br($p['detectada_em'])) ?></td>
                    <td><span class="etiqueta <?= e($classePraga[$p['status']] ?? 'etiqueta-info') ?>"><?= e($p['status']) ?></span></td>
                    <td class="celula-acoes">
                      <?php if ($podeAlterar): ?>
                      <button type="button" class="icone-botao" data-acao="editar" data-id="<?= e($p['id']) ?>" aria-label="Editar <?= e($p['nome']) ?>" title="Editar <?= e($p['nome']) ?>"><?= $iconeEditar ?></button>
                      <button type="button" class="icone-botao icone-perigo" data-acao="excluir" data-id="<?= e($p['id']) ?>" aria-label="Excluir <?= e($p['nome']) ?>" title="Excluir <?= e($p['nome']) ?>"><?= $iconeExcluir ?></button><?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <p id="pragas-vazio" class="tabela-vazio" data-sem-itens="Nenhuma praga registrada. Use o botão + para registrar." data-sem-resultado="Nenhuma praga encontrada para essa busca."<?= $pragas ? ' hidden' : '' ?>><?= $pragas ? '' : 'Nenhuma praga registrada. Use o botão + para registrar.' ?></p>
          </div>
        </div>
      </section>

      <!-- ===================== RELATÓRIO ===================== -->
      <section id="view-relatorio" class="view<?= $view === 'relatorio' ? ' view-ativa' : '' ?>" aria-labelledby="titulo-relatorio"<?= $view === 'relatorio' ? '' : ' hidden' ?>>
        <div class="topo-secao">
          <div>
            <h1 id="titulo-relatorio">Relatório</h1>
            <p class="descricao-secao">Acompanhe os dados e o desempenho das fazendas e cultivos monitorados</p>
          </div>
          <div class="relatorio-filtros">
            <?php if ($simulado): ?><span class="etiqueta etiqueta-info selo-simulado" title="Leituras e indicadores gerados automaticamente para demonstração">Dados simulados</span><?php endif; ?>
            <div class="campo-select campo-select-escuro">
              <label for="seletor-fazenda" class="sr-only">Selecionar fazenda</label>
              <select id="seletor-fazenda"<?= $empresas ? '' : ' disabled' ?>>
                <?php if (!$empresas): ?><option>Nenhuma fazenda</option><?php endif; ?>
                <?php opcoes_empresas($empresas); ?>
              </select>
            </div>
            <div class="campo-select campo-select-escuro">
              <label for="seletor-cultivo-relatorio" class="sr-only">Selecionar cultivo</label>
              <select id="seletor-cultivo-relatorio"<?= $empresas ? '' : ' disabled' ?>>
                <option value="todos">Todos os cultivos</option>
              </select>
            </div>
            <button type="button" id="botao-pdf" class="botao botao-primario botao-pdf"<?= $empresas ? '' : ' disabled' ?>>
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14" stroke="#fff" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
              <span>Baixar PDF</span>
            </button>
          </div>
        </div>

        <?php if (!$empresas): ?>
        <div class="cartao estado-vazio">
          <h2>Nenhuma fazenda cadastrada</h2>
          <p>Cadastre uma fazenda na tela Empresa para gerar relatórios.</p>
        </div>
        <?php else: ?>
        <div class="grade grade-relatorio">
          <article class="cartao cartao-estatistica anime-entrada" style="--atraso:0">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#0a6b2b" stroke-width="1.6" fill="none"/></svg>
              Zonas monitoradas
            </p>
            <p class="estatistica-valor"><span data-rel="zonas"></span> <small>Zonas</small></p>
            <p class="estatistica-rodape" data-rel="area"></p>
          </article>

          <article class="cartao cartao-estatistica anime-entrada" style="--atraso:1">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#2f7dd6" stroke-width="1.6" fill="none"/></svg>
              Bombas de irrigação
            </p>
            <p class="estatistica-valor"><span data-rel="bombas"></span> <small>Online</small></p>
          </article>

          <article class="cartao cartao-estatistica anime-entrada" style="--atraso:2">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path d="M12 2L2 20h20L12 2Z" stroke="#d99a00" stroke-width="1.6" fill="none" stroke-linejoin="round"/></svg>
              Alertas em aberto
            </p>
            <p class="estatistica-valor"><span data-rel="alertas"></span> <small>Alertas</small></p>
          </article>

          <article class="cartao anime-entrada" style="--atraso:3">
            <div class="cartao-cabecalho">
              <div>
                <h2>Temperatura · Solo: <span data-rel="cultivo"></span></h2>
                <p class="cartao-data" data-rel="atualizado"></p>
                <p class="cartao-meta" data-rel="temperatura-faixa"></p>
              </div>
              <span class="cartao-icone" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="24" height="24"><path d="M10 14.76V5a2 2 0 1 1 4 0v9.76a4 4 0 1 1-4 0Z" stroke="#e0663c" stroke-width="1.6" fill="none"/><circle cx="12" cy="17" r="2" fill="#e0663c"/></svg>
              </span>
            </div>
            <span class="etiqueta" data-rel="temperatura-status"></span>
            <div class="barra-progresso" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-rel="temperatura-barra" aria-label="Temperatura média do solo">
              <div class="barra-progresso-preenchimento barra-sucesso"></div>
            </div>
            <p class="barra-progresso-valor" data-rel="temperatura-valor"></p>
          </article>

          <article class="cartao anime-entrada" style="--atraso:4">
            <div class="cartao-cabecalho">
              <div>
                <h2>Umidade · Solo: <span data-rel="cultivo"></span></h2>
                <p class="cartao-data" data-rel="atualizado"></p>
                <p class="cartao-meta" data-rel="umidade-faixa"></p>
              </div>
              <span class="cartao-icone" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="24" height="24"><path d="M12 3C12 3 6 9 6 14a6 6 0 0 0 12 0c0-5-6-11-6-11Z" fill="#2f7dd6"/></svg>
              </span>
            </div>
            <span class="etiqueta" data-rel="umidade-status"></span>
            <div class="barra-progresso" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-rel="umidade-barra" aria-label="Umidade média do solo">
              <div class="barra-progresso-preenchimento barra-info"></div>
            </div>
            <p class="barra-progresso-valor" data-rel="umidade-valor"></p>
          </article>

          <article class="cartao cartao-estatistica anime-entrada" style="--atraso:5">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#0a6b2b" stroke-width="1.6" fill="none"/></svg>
              Dispositivos
            </p>
            <p class="estatistica-valor"><span data-rel="dispositivos"></span> <small>Operacionais</small></p>
            <p class="estatistica-rodape" data-rel="dispositivos-rodape"></p>
          </article>

          <article class="cartao cartao-estatistica anime-entrada" style="--atraso:6">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#c0392b" stroke-width="1.6" fill="none"/></svg>
              Pragas ativas
            </p>
            <p class="estatistica-valor"><span data-rel="pragas"></span> <small>Pragas</small></p>
            <p class="estatistica-rodape" data-rel="pragas-rodape"></p>
          </article>

          <article class="cartao cartao-estatistica anime-entrada" style="--atraso:7">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#0a6b2b" stroke-width="1.6" fill="none"/></svg>
              Cultivos no relatório
            </p>
            <p class="estatistica-valor"><span data-rel="cultivos"></span> <small>Cultivos</small></p>
          </article>

          <?php if ($simulado): ?>
          <article class="cartao cartao-estatistica anime-entrada" style="--atraso:8">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#2f7dd6" stroke-width="1.6" fill="none"/></svg>
              Irrigações realizadas hoje
            </p>
            <p class="estatistica-valor"><span data-rel="irrigacoes"></span> <small>Irrigações</small></p>
            <p class="estatistica-rodape" data-rel="irrigacoes-rodape"></p>
          </article>

          <article class="cartao cartao-estatistica anime-entrada" style="--atraso:9">
            <p class="estatistica-rotulo">
              <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="#0a6b2b" stroke-width="1.6" fill="none"/></svg>
              Inspeções realizadas hoje
            </p>
            <p class="estatistica-valor"><span data-rel="inspecoes"></span> <small>Inspeções</small></p>
            <p class="estatistica-rodape" data-rel="eficiencia-rodape"></p>
          </article>
          <?php endif; ?>
        </div>

        <section class="cartao cartao-historico anime-entrada" aria-labelledby="titulo-alertas">
          <div class="historico-cabecalho">
            <h2 id="titulo-alertas">Alertas e ocorrências</h2>
            <span class="historico-total" data-rel="alertas-total"></span>
          </div>
          <ul class="lista-historico" id="rel-problemas"></ul>
        </section>

        <section class="cartao anime-entrada" aria-labelledby="titulo-status-zona">
          <h2 id="titulo-status-zona">Status geral por cultivo</h2>
          <div class="tabela-wrap">
            <table class="tabela">
              <caption class="sr-only">Umidade, temperatura, necessidade de irrigação e status por cultivo</caption>
              <thead>
                <tr>
                  <th scope="col">Cultivo</th>
                  <th scope="col">Umidade</th>
                  <th scope="col">Temperatura</th>
                  <th scope="col">Irrigação</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody id="rel-linhas"></tbody>
            </table>
            <p id="rel-linhas-vazio" class="tabela-vazio" hidden>Nenhum cultivo cadastrado para esta fazenda.</p>
          </div>
        </section>
        <?php endif; ?>
      </section>

      <!-- ===================== USUÁRIOS ===================== -->
      <?php if ($podeUsuarios): ?>
      <section id="view-usuario" class="view<?= $view === 'usuario' ? ' view-ativa' : '' ?>" aria-labelledby="titulo-usuario"<?= $view === 'usuario' ? '' : ' hidden' ?>>
        <div class="topo-secao">
          <div>
            <h1 id="titulo-usuario">Usuários</h1>
            <p class="descricao-secao">Cadastre os acessos ao sistema e defina o nível de permissão de cada pessoa</p>
          </div>
        </div>

        <?php barra_ferramentas('usu', 'usuário', 'busca-usuario', true); ?>

        <div class="tabela-wrap cartao">
          <table class="tabela">
            <caption class="sr-only">Lista de usuários, nome e tipo de acesso</caption>
            <thead>
              <tr>
                <th scope="col" class="coluna-selecao"><input type="checkbox" id="usu-marcar-todos" aria-label="Selecionar todos"></th>
                <th scope="col">Usuário</th>
                <th scope="col">Nome</th>
                <th scope="col">Tipo</th>
                <th scope="col"><span class="sr-only">Ações</span></th>
              </tr>
            </thead>
            <tbody id="tabela-usuarios">
              <?php foreach ($usuarios as $u): ?>
                <?php $podeEditarUsuario = pode_editar_usuario($u); $podeExcluirUsuario = pode_excluir_usuario($u); ?>
                <tr data-id="<?= e($u['id']) ?>" data-usuario="<?= e($u['usuario']) ?>" data-nome="<?= e($u['nome']) ?>" data-tipo="<?= e($u['tipo']) ?>">
                  <td class="coluna-selecao"><input type="checkbox" data-id="<?= e($u['id']) ?>" aria-label="Selecionar <?= e($u['usuario']) ?>"<?= $podeExcluirUsuario ? '' : ' disabled' ?>></td>
                  <td><span class="celula-pessoa"><span class="avatar-pequeno" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['nome'], 0, 1))) ?></span><span><?= e($u['usuario']) ?></span></span></td>
                  <td><?= e($u['nome']) ?></td>
                  <td><span class="etiqueta <?= e($classeTipo[$u['tipo']] ?? 'etiqueta-info') ?>"><?= e(rotulo_tipo($u['tipo'])) ?></span></td>
                  <td class="celula-acoes">
                    <?php if ($podeEditarUsuario): ?><button type="button" class="icone-botao" data-acao="editar" data-id="<?= e($u['id']) ?>" aria-label="Editar <?= e($u['usuario']) ?>" title="Editar <?= e($u['usuario']) ?>"><?= $iconeEditar ?></button><?php endif; ?>
                    <?php if ($podeExcluirUsuario): ?><button type="button" class="icone-botao icone-perigo" data-acao="excluir" data-id="<?= e($u['id']) ?>" aria-label="Excluir <?= e($u['usuario']) ?>" title="Excluir <?= e($u['usuario']) ?>"><?= $iconeExcluir ?></button><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <p id="usuarios-vazio" class="tabela-vazio" data-sem-itens="Nenhum usuário cadastrado. Use o botão + para adicionar." data-sem-resultado="Nenhum usuário encontrado para essa busca."<?= $usuarios ? ' hidden' : '' ?>><?= $usuarios ? '' : 'Nenhum usuário cadastrado. Use o botão + para adicionar.' ?></p>
        </div>
      </section>
      <?php endif; ?>

    </main>

    <footer class="rodape">
      <p>&copy; 2026 LAVRA — Gestão inteligente de irrigação. Todos os direitos reservados.</p>
    </footer>
  </div>

  <!-- ===================== DIÁLOGOS ===================== -->
  <dialog id="dialog-funcionario" class="dialogo" aria-labelledby="dialog-funcionario-titulo">
    <form id="form-funcionario" class="dialogo-form" method="post" action="acao.php" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="entidade" value="funcionario">
      <input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="id" value="">
      <h2 id="dialog-funcionario-titulo">Adicionar funcionário</h2>
      <div class="campo">
        <label for="func-nome">Nome</label>
        <input type="text" id="func-nome" name="nome" maxlength="60" placeholder="Ex.: Maria" required autocomplete="off">
      </div>
      <div class="campo">
        <label for="func-empresa">Empresa</label>
        <select id="func-empresa" name="empresa_id">
          <?php opcoes_empresas($empresas, 'Sem empresa vinculada'); ?>
        </select>
      </div>
      <div class="campo">
        <label for="func-cargo">Cargo</label>
        <input type="text" id="func-cargo" name="cargo" maxlength="60" placeholder="Ex.: Técnica de agronomia" required autocomplete="off">
      </div>
      <div class="campo">
        <label for="func-tempo">Tempo</label>
        <input type="text" id="func-tempo" name="tempo" maxlength="60" placeholder="Ex.: 4h 20min ou 10d" required autocomplete="off">
      </div>
      <div class="campo">
        <label for="func-status">Status</label>
        <select id="func-status" name="status">
          <option>Em serviço</option>
          <option>Folga</option>
          <option>Férias</option>
        </select>
      </div>
      <p class="form-erro" role="alert" hidden></p>
      <div class="dialogo-acoes">
        <button type="button" class="botao botao-secundario" data-fechar>Cancelar</button>
        <button type="submit" class="botao botao-primario">Salvar</button>
      </div>
    </form>
  </dialog>

  <dialog id="dialog-empresa" class="dialogo" aria-labelledby="dialog-empresa-titulo">
    <form id="form-empresa" class="dialogo-form" method="post" action="acao.php" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="entidade" value="empresa">
      <input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="id" value="">
      <h2 id="dialog-empresa-titulo">Adicionar empresa</h2>
      <div class="campo">
        <label for="emp-nome">Empresa</label>
        <input type="text" id="emp-nome" name="nome" maxlength="60" placeholder="Ex.: Fazenda Boa Vista" required autocomplete="off">
      </div>
      <div class="campos-lado-a-lado">
        <div class="campo">
          <label for="emp-zonas">Zonas</label>
          <input type="text" id="emp-zonas" name="zonas" maxlength="6" inputmode="numeric" placeholder="Ex.: 5" required autocomplete="off">
        </div>
        <div class="campo">
          <label for="emp-area">Área (hectares)</label>
          <input type="text" id="emp-area" name="area" maxlength="12" inputmode="decimal" placeholder="Ex.: 100" required autocomplete="off">
        </div>
      </div>
      <fieldset class="campo campo-cultivos">
        <legend>Cultivos</legend>
        <p class="campo-ajuda">Uma fazenda pode ter vários cultivos. Cada cultivo vira uma plantação no Dashboard.</p>
        <div id="emp-cultivos" class="lista-cultivos"></div>
        <button type="button" class="botao botao-secundario botao-pequeno" id="emp-adicionar-cultivo">
          <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          Adicionar outro cultivo
        </button>
      </fieldset>
      <div class="campo">
        <label for="emp-status">Status</label>
        <select id="emp-status" name="status">
          <option>Ativo</option>
          <option>Inativo</option>
        </select>
      </div>
      <p class="form-erro" role="alert" hidden></p>
      <div class="dialogo-acoes">
        <button type="button" class="botao botao-secundario" data-fechar>Cancelar</button>
        <button type="submit" class="botao botao-primario">Salvar</button>
      </div>
    </form>
  </dialog>

  <template id="modelo-cultivo">
    <div class="linha-cultivo">
      <input type="hidden" name="cultivo_id[]" value="">
      <input type="text" name="cultivo_nome[]" maxlength="60" placeholder="Ex.: Soja" autocomplete="off" aria-label="Nome do cultivo" list="sugestoes-cultivo">
      <button type="button" class="icone-botao icone-perigo" data-remover-cultivo aria-label="Remover este cultivo" title="Remover cultivo"><?= $iconeExcluir ?></button>
    </div>
  </template>
  <datalist id="sugestoes-cultivo">
    <option value="Soja"></option>
    <option value="Milho"></option>
    <option value="Algodão"></option>
    <option value="Café"></option>
    <option value="Feijão"></option>
    <option value="Trigo"></option>
    <option value="Arroz"></option>
    <option value="Cana-de-açúcar"></option>
  </datalist>

  <dialog id="dialog-dispositivo" class="dialogo" aria-labelledby="dialog-dispositivo-titulo">
    <form id="form-dispositivo" class="dialogo-form" method="post" action="acao.php" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="entidade" value="dispositivo">
      <input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="id" value="">
      <h2 id="dialog-dispositivo-titulo">Cadastrar dispositivo</h2>
      <div class="campos-lado-a-lado">
        <div class="campo">
          <label for="disp-codigo">Código / nº de série</label>
          <input type="text" id="disp-codigo" name="codigo" maxlength="40" placeholder="Ex.: SL-T03" required autocomplete="off">
        </div>
        <div class="campo">
          <label for="disp-tipo">Tipo</label>
          <select id="disp-tipo" name="tipo">
            <option value="Temperatura">Sensor de temperatura</option>
            <option value="Umidade">Sensor de umidade</option>
            <option value="Irrigação">Bomba / válvula de irrigação</option>
          </select>
        </div>
      </div>
      <div class="campo">
        <label for="disp-nome">Nome</label>
        <input type="text" id="disp-nome" name="nome" maxlength="60" placeholder="Ex.: Sensor de temperatura 3" required autocomplete="off">
      </div>
      <div class="campos-lado-a-lado">
        <div class="campo">
          <label for="disp-empresa">Fazenda</label>
          <select id="disp-empresa" name="empresa_id" data-filtra-cultivo="disp-cultivo">
            <?php opcoes_empresas($empresas); ?>
          </select>
        </div>
        <div class="campo">
          <label for="disp-cultivo">Cultivo</label>
          <select id="disp-cultivo" name="cultivo_id">
            <?php opcoes_cultivos($empresas); ?>
          </select>
        </div>
      </div>
      <div class="campos-lado-a-lado">
        <div class="campo">
          <label for="disp-status">Status</label>
          <select id="disp-status" name="status">
            <option>Online</option>
            <option>Offline</option>
            <option>Manutenção</option>
          </select>
        </div>
        <div class="campo" id="disp-campo-leitura">
          <label for="disp-leitura"><?= $simulado ? 'Leitura base' : 'Última leitura' ?> (<span id="disp-unidade">°C</span>)</label>
          <input type="text" id="disp-leitura" name="leitura" maxlength="8" inputmode="decimal" placeholder="Opcional" autocomplete="off">
        </div>
      </div>
      <p class="form-erro" role="alert" hidden></p>
      <div class="dialogo-acoes">
        <button type="button" class="botao botao-secundario" data-fechar>Cancelar</button>
        <button type="submit" class="botao botao-primario">Salvar</button>
      </div>
    </form>
  </dialog>

  <dialog id="dialog-praga" class="dialogo" aria-labelledby="dialog-praga-titulo">
    <form id="form-praga" class="dialogo-form" method="post" action="acao.php" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="entidade" value="praga">
      <input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="id" value="">
      <h2 id="dialog-praga-titulo">Registrar praga</h2>
      <div class="campo">
        <label for="prag-nome">Praga</label>
        <input type="text" id="prag-nome" name="nome" maxlength="60" placeholder="Ex.: Lagarta-da-soja" required autocomplete="off" list="sugestoes-praga">
        <datalist id="sugestoes-praga">
          <option value="Lagarta-da-soja"></option>
          <option value="Percevejo-marrom"></option>
          <option value="Cigarrinha-do-milho"></option>
          <option value="Lagarta-do-cartucho"></option>
          <option value="Bicudo-do-algodoeiro"></option>
          <option value="Mosca-branca"></option>
          <option value="Ferrugem-asiática"></option>
        </datalist>
      </div>
      <div class="campos-lado-a-lado">
        <div class="campo">
          <label for="prag-empresa">Fazenda</label>
          <select id="prag-empresa" name="empresa_id" data-filtra-cultivo="prag-cultivo">
            <?php opcoes_empresas($empresas); ?>
          </select>
        </div>
        <div class="campo">
          <label for="prag-cultivo">Cultivo</label>
          <select id="prag-cultivo" name="cultivo_id">
            <?php opcoes_cultivos($empresas); ?>
          </select>
        </div>
      </div>
      <div class="campos-lado-a-lado">
        <div class="campo">
          <label for="prag-nivel">Nível de infestação</label>
          <select id="prag-nivel" name="nivel">
            <option>Baixo</option>
            <option>Médio</option>
            <option>Alto</option>
          </select>
        </div>
        <div class="campo">
          <label for="prag-status">Status</label>
          <select id="prag-status" name="status">
            <option>Ativa</option>
            <option>Em tratamento</option>
            <option>Controlada</option>
          </select>
        </div>
      </div>
      <div class="campo">
        <label for="prag-data">Detectada em</label>
        <input type="date" id="prag-data" name="detectada_em" max="<?= e(date('Y-m-d')) ?>" required>
      </div>
      <p class="form-erro" role="alert" hidden></p>
      <div class="dialogo-acoes">
        <button type="button" class="botao botao-secundario" data-fechar>Cancelar</button>
        <button type="submit" class="botao botao-primario">Salvar</button>
      </div>
    </form>
  </dialog>

  <?php if ($podeUsuarios): ?>
  <dialog id="dialog-usuario" class="dialogo" aria-labelledby="dialog-usuario-titulo">
    <form id="form-usuario" class="dialogo-form" method="post" action="acao.php" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="entidade" value="usuario">
      <input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="id" value="">
      <h2 id="dialog-usuario-titulo">Adicionar usuário</h2>
      <div class="campo">
        <label for="usu-usuario">Usuário (login)</label>
        <input type="text" id="usu-usuario" name="usuario" maxlength="40" placeholder="Ex.: maria.silva" required autocomplete="off">
      </div>
      <div class="campo">
        <label for="usu-nome">Nome</label>
        <input type="text" id="usu-nome" name="nome" maxlength="60" placeholder="Ex.: Maria Silva" required autocomplete="off">
      </div>
      <div class="campo">
        <label for="usu-tipo">Tipo de acesso</label>
        <select id="usu-tipo" name="tipo">
          <?php foreach ($tiposPermitidos as $tipoOpcao): ?>
          <option value="<?= e($tipoOpcao) ?>"<?= $tipoOpcao === 'usuario' ? ' selected' : '' ?>><?= e(rotulo_tipo($tipoOpcao)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="campo">
        <label for="usu-senha">Senha</label>
        <input type="password" id="usu-senha" name="senha" maxlength="72" placeholder="Mínimo de 8 caracteres" autocomplete="new-password">
      </div>
      <div class="campo">
        <label for="usu-senha-confirmacao">Confirmar senha</label>
        <input type="password" id="usu-senha-confirmacao" name="senha_confirmacao" maxlength="72" placeholder="Repita a senha" autocomplete="new-password">
      </div>
      <p class="form-erro" role="alert" hidden></p>
      <div class="dialogo-acoes">
        <button type="button" class="botao botao-secundario" data-fechar>Cancelar</button>
        <button type="submit" class="botao botao-primario">Salvar</button>
      </div>
    </form>
  </dialog>
  <?php endif; ?>

  <dialog id="dialog-config" class="dialogo" aria-labelledby="dialog-config-titulo">
    <form id="form-config" class="dialogo-form" method="post" action="conta.php" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="view" value="<?= e($view) ?>">
      <h2 id="dialog-config-titulo">Configurações da conta</h2>
      <div class="conta-resumo">
        <span class="avatar avatar-grande" aria-hidden="true"><?= e($usuario['iniciais']) ?></span>
        <div>
          <p class="conta-login"><?= e($usuario['usuario']) ?></p>
          <p class="texto-suave">Acesso: <?= e(rotulo_tipo($usuario['tipo'])) ?></p>
        </div>
      </div>
      <div class="campo">
        <label for="config-nome">Nome de exibição</label>
        <input type="text" id="config-nome" name="nome" maxlength="60" value="<?= e($usuario['nome']) ?>" required autocomplete="name">
      </div>
      <fieldset class="campo campo-grupo">
        <legend>Alterar senha</legend>
        <p class="campo-ajuda">Deixe em branco para manter a senha atual.</p>
        <div class="campo">
          <label for="config-senha-atual">Senha atual</label>
          <input type="password" id="config-senha-atual" name="senha_atual" maxlength="72" autocomplete="current-password">
        </div>
        <div class="campos-lado-a-lado">
          <div class="campo">
            <label for="config-senha-nova">Nova senha</label>
            <input type="password" id="config-senha-nova" name="senha_nova" maxlength="72" placeholder="Mínimo de 8 caracteres" autocomplete="new-password">
          </div>
          <div class="campo">
            <label for="config-senha-confirmacao">Confirmar nova senha</label>
            <input type="password" id="config-senha-confirmacao" name="senha_confirmacao" maxlength="72" autocomplete="new-password">
          </div>
        </div>
      </fieldset>
      <p class="form-erro" role="alert" hidden></p>
      <div class="dialogo-acoes">
        <button type="button" class="botao botao-secundario" data-fechar>Cancelar</button>
        <button type="submit" class="botao botao-primario">Salvar</button>
      </div>
    </form>
  </dialog>

  <dialog id="dialog-confirmar" class="dialogo dialogo-pequeno" aria-labelledby="dialog-confirmar-titulo">
    <form id="form-confirmar" class="dialogo-form" novalidate>
      <h2 id="dialog-confirmar-titulo">Confirmar exclusão</h2>
      <p id="dialog-confirmar-texto" class="dialogo-texto"></p>
      <div class="dialogo-acoes">
        <button type="button" class="botao botao-secundario" data-fechar>Cancelar</button>
        <button type="submit" class="botao botao-perigo">Excluir</button>
      </div>
    </form>
  </dialog>

  <form id="form-excluir" method="post" action="acao.php" hidden>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="entidade" value="">
    <input type="hidden" name="acao" value="excluir">
  </form>

  <div id="aviso" class="aviso" role="status" aria-live="polite"<?= $aviso === null ? ' hidden' : '' ?>><?= e($aviso ?? '') ?></div>

  <script type="application/json" id="dados-lavra"><?= json_encode($dadosCliente, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
  <script>window.LAVRA_CSRF = <?= json_encode($csrf) ?>;</script>
  <script src="../JS/script.js"></script>
</body>
</html>
