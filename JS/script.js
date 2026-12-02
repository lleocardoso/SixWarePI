(function () {
  'use strict';

  var botaoMenu = document.getElementById('botao-menu');
  var navPrincipal = document.getElementById('nav-principal');
  var linksNav = document.querySelectorAll('.nav-link');
  var avisoEl = document.getElementById('aviso');
  var avisoTimer = null;

  function fecharMenuMobile() {
    if (navPrincipal && navPrincipal.classList.contains('aberto')) {
      navPrincipal.classList.remove('aberto');
      if (botaoMenu) botaoMenu.setAttribute('aria-expanded', 'false');
    }
  }

  if (botaoMenu && navPrincipal) {
    botaoMenu.addEventListener('click', function () {
      var aberto = navPrincipal.classList.toggle('aberto');
      botaoMenu.setAttribute('aria-expanded', String(aberto));
    });
  }

  function trocarView(nomeView) {
    document.querySelectorAll('.view').forEach(function (view) {
      var estaAtiva = view.id === 'view-' + nomeView;
      view.hidden = !estaAtiva;
      view.classList.toggle('view-ativa', estaAtiva);
    });

    linksNav.forEach(function (link) {
      link.classList.toggle('ativo', link.dataset.view === nomeView);
    });

    atualizarUrl({ view: nomeView });
    window.scrollTo({ top: 0, behavior: 'smooth' });
    fecharMenuMobile();
  }

  function atualizarUrl(parametros) {
    if (!window.history || !window.history.replaceState) return;
    var url = new URL(window.location.href);
    Object.keys(parametros).forEach(function (chave) {
      if (parametros[chave] === null) url.searchParams.delete(chave);
      else url.searchParams.set(chave, parametros[chave]);
    });
    if (parametros.view && parametros.view !== 'empresa') url.searchParams.delete('aba');
    window.history.replaceState(null, '', url.toString());
  }

  linksNav.forEach(function (link) {
    link.addEventListener('click', function () {
      trocarView(link.dataset.view);
    });
  });

  function mostrarAviso(mensagem) {
    if (!avisoEl) return;
    avisoEl.textContent = mensagem;
    avisoEl.hidden = false;
    window.clearTimeout(avisoTimer);
    avisoTimer = window.setTimeout(function () { avisoEl.hidden = true; }, 2800);
  }

  if (avisoEl && !avisoEl.hidden) {
    avisoTimer = window.setTimeout(function () { avisoEl.hidden = true; }, 2800);
  }

  function criarEl(tag, classe, texto) {
    var el = document.createElement(tag);
    if (classe) el.className = classe;
    if (texto !== undefined) el.textContent = texto;
    return el;
  }

  var dialogConfirmar = document.getElementById('dialog-confirmar');
  var formConfirmar = document.getElementById('form-confirmar');
  var textoConfirmar = document.getElementById('dialog-confirmar-texto');
  var formExcluir = document.getElementById('form-excluir');
  var acaoConfirmada = null;

  function pedirConfirmacao(texto, aoConfirmar) {
    acaoConfirmada = aoConfirmar;
    textoConfirmar.textContent = texto;
    dialogConfirmar.showModal();
  }

  if (formConfirmar) {
    formConfirmar.addEventListener('submit', function (evento) {
      evento.preventDefault();
      var acao = acaoConfirmada;
      acaoConfirmada = null;
      dialogConfirmar.close();
      if (acao) acao();
    });
  }

  document.querySelectorAll('dialog.dialogo').forEach(function (dialogo) {
    dialogo.addEventListener('click', function (evento) {
      if (evento.target === dialogo || evento.target.hasAttribute('data-fechar')) {
        dialogo.close();
      }
    });
  });

  function enviarExclusao(entidade, ids) {
    formExcluir.querySelectorAll('input.id-dinamico').forEach(function (campo) {
      campo.remove();
    });
    formExcluir.elements.entidade.value = entidade;
    ids.forEach(function (id) {
      var campo = document.createElement('input');
      campo.type = 'hidden';
      campo.name = 'ids[]';
      campo.value = id;
      campo.className = 'id-dinamico';
      formExcluir.appendChild(campo);
    });
    formExcluir.submit();
  }

  function criarTabela(cfg) {
    var corpo = document.getElementById(cfg.tbodyId);
    if (!corpo) return;

    var vazio = document.getElementById(cfg.vazioId);
    var campoBusca = document.getElementById(cfg.buscaId);
    var marcarTodos = document.getElementById(cfg.prefixo + '-marcar-todos');
    var botaoAdicionar = document.getElementById(cfg.prefixo + '-adicionar');
    var botaoRemover = document.getElementById(cfg.prefixo + '-remover');
    var botaoOrdenar = document.getElementById(cfg.prefixo + '-ordenar');
    var menuOrdenar = document.getElementById('menu-' + cfg.prefixo);
    var dialogo = document.getElementById(cfg.dialogId);
    var form = document.getElementById(cfg.formId);
    if (!dialogo || !form) return;
    var tituloDialogo = dialogo.querySelector('h2');
    var erroForm = form.querySelector('.form-erro');

    var registros = Array.prototype.slice.call(corpo.querySelectorAll('tr'));
    var termo = '';
    var ordem = null;

    registros.forEach(function (tr, indice) {
      tr.dataset.posicao = indice;
    });

    function marcada(tr) {
      return tr.querySelector('input[type="checkbox"]').checked;
    }

    function valorColuna(tr, coluna) {
      var valor = tr.dataset[coluna.chave];
      return coluna.numerico ? parseFloat(String(valor).replace(',', '.')) : valor;
    }

    function selecionaveis() {
      return Array.prototype.slice.call(corpo.querySelectorAll('tr')).filter(function (tr) {
        return !tr.querySelector('input[type="checkbox"]').disabled;
      });
    }

    function atualizarMarcarTodos() {
      if (!marcarTodos) return;
      var visiveis = selecionaveis();
      var marcados = visiveis.filter(marcada).length;
      marcarTodos.checked = visiveis.length > 0 && marcados === visiveis.length;
      marcarTodos.indeterminate = marcados > 0 && marcados < visiveis.length;
    }

    function render() {
      var lista = registros.filter(function (tr) {
        return tr.textContent.toLowerCase().indexOf(termo) !== -1;
      });

      lista.sort(function (a, b) {
        if (!ordem) return a.dataset.posicao - b.dataset.posicao;
        var coluna = cfg.colunas.filter(function (c) { return c.chave === ordem.chave; })[0];
        var va = valorColuna(a, coluna);
        var vb = valorColuna(b, coluna);
        var r = coluna.numerico
          ? va - vb
          : String(va).localeCompare(String(vb), 'pt-BR', { sensitivity: 'base', numeric: true });
        return r * ordem.direcao;
      });

      corpo.textContent = '';
      lista.forEach(function (tr) { corpo.appendChild(tr); });

      if (vazio) {
        vazio.hidden = lista.length > 0;
        vazio.textContent = registros.length === 0 ? vazio.dataset.semItens : vazio.dataset.semResultado;
      }

      atualizarMarcarTodos();
      if (botaoOrdenar) botaoOrdenar.classList.toggle('ativo', !!ordem);
      renderMenuOrdenar();
    }

    function fecharMenu() {
      if (!menuOrdenar) return;
      menuOrdenar.hidden = true;
      botaoOrdenar.setAttribute('aria-expanded', 'false');
    }

    function renderMenuOrdenar() {
      if (!menuOrdenar) return;
      menuOrdenar.textContent = '';

      cfg.colunas.forEach(function (coluna) {
        var ativo = ordem && ordem.chave === coluna.chave;
        var b = criarEl('button', ativo ? 'ativo' : '');
        b.type = 'button';
        b.dataset.chave = coluna.chave;
        b.appendChild(criarEl('span', '', coluna.rotulo));
        b.appendChild(criarEl('span', '', ativo ? (ordem.direcao === 1 ? '↑ A–Z' : '↓ Z–A') : ''));
        menuOrdenar.appendChild(b);
      });

      if (ordem) {
        var limpar = criarEl('button', '', 'Limpar ordenação');
        limpar.type = 'button';
        limpar.dataset.chave = '';
        menuOrdenar.appendChild(limpar);
      }
    }

    if (botaoOrdenar && menuOrdenar) {
      botaoOrdenar.addEventListener('click', function (evento) {
        evento.stopPropagation();
        var abrir = menuOrdenar.hidden;
        menuOrdenar.hidden = !abrir;
        botaoOrdenar.setAttribute('aria-expanded', String(abrir));
      });

      menuOrdenar.addEventListener('click', function (evento) {
        var b = evento.target.closest('button');
        if (!b) return;
        var chave = b.dataset.chave;
        if (!chave) {
          ordem = null;
        } else if (ordem && ordem.chave === chave) {
          ordem.direcao = -ordem.direcao;
        } else {
          ordem = { chave: chave, direcao: 1 };
        }
        fecharMenu();
        render();
      });

      document.addEventListener('click', function (evento) {
        if (!menuOrdenar.hidden && !menuOrdenar.parentNode.contains(evento.target)) fecharMenu();
      });
      document.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape' && !menuOrdenar.hidden) {
          fecharMenu();
          botaoOrdenar.focus();
        }
      });
    }

    if (campoBusca) {
      campoBusca.addEventListener('input', function () {
        termo = campoBusca.value.trim().toLowerCase();
        render();
      });
    }

    corpo.addEventListener('change', function (evento) {
      var alvo = evento.target;
      if (alvo.type !== 'checkbox') return;
      alvo.closest('tr').classList.toggle('selecionada', alvo.checked);
      atualizarMarcarTodos();
    });

    if (marcarTodos) {
      marcarTodos.addEventListener('change', function () {
        selecionaveis().forEach(function (tr) {
          tr.querySelector('input[type="checkbox"]').checked = marcarTodos.checked;
          tr.classList.toggle('selecionada', marcarTodos.checked);
        });
        atualizarMarcarTodos();
      });
    }

    function confirmarExclusao(linhas) {
      var texto = linhas.length === 1
        ? 'Tem certeza que deseja excluir "' + linhas[0].dataset.nome + '"? Essa ação não pode ser desfeita.'
        : 'Tem certeza que deseja excluir os ' + linhas.length + ' itens selecionados? Essa ação não pode ser desfeita.';
      pedirConfirmacao(texto, function () {
        enviarExclusao(cfg.entidade, linhas.map(function (tr) { return tr.dataset.id; }));
      });
    }

    if (botaoRemover) {
      botaoRemover.addEventListener('click', function () {
        var selecionadas = registros.filter(marcada);
        if (selecionadas.length === 0) {
          mostrarAviso('Selecione pelo menos um item na tabela para remover.');
          return;
        }
        confirmarExclusao(selecionadas);
      });
    }

    function abrirFormulario(tr) {
      form.reset();
      form.elements.id.value = tr ? tr.dataset.id : '';
      Array.prototype.forEach.call(form.elements, function (campo) {
        if (tr && campo.name && campo.type !== 'hidden' && tr.dataset[campo.name] !== undefined) {
          campo.value = tr.dataset[campo.name];
        }
      });
      tituloDialogo.textContent = tr ? cfg.tituloEditar : cfg.tituloAdicionar;
      if (cfg.aoAbrir) cfg.aoAbrir(form, tr);
      erroForm.hidden = true;
      dialogo.showModal();
      var primeiro = form.querySelector('input[type="text"]:not([disabled])');
      if (primeiro) primeiro.focus();
    }

    corpo.addEventListener('click', function (evento) {
      var b = evento.target.closest('button[data-acao]');
      if (!b) return;
      var tr = b.closest('tr');
      if (b.dataset.acao === 'editar') {
        abrirFormulario(tr);
      } else {
        confirmarExclusao([tr]);
      }
    });

    if (botaoAdicionar) {
      botaoAdicionar.addEventListener('click', function () { abrirFormulario(null); });
    }

    form.addEventListener('submit', function (evento) {
      var erro = cfg.validar(form.elements);
      if (erro) {
        evento.preventDefault();
        erroForm.textContent = erro;
        erroForm.hidden = false;
      }
    });

    render();
  }

  /* ---------- Selects de cultivo dependentes da fazenda ---------- */

  function filtrarCultivos(selectEmpresa, selectCultivo) {
    var empresa = selectEmpresa.value;
    var atualValido = false;
    Array.prototype.forEach.call(selectCultivo.options, function (opcao) {
      if (!opcao.value) return;
      var pertence = opcao.dataset.empresa === empresa;
      opcao.hidden = !pertence;
      opcao.disabled = !pertence;
      if (pertence && opcao.selected) atualValido = true;
    });
    if (!atualValido) selectCultivo.value = '';
  }

  document.querySelectorAll('select[data-filtra-cultivo]').forEach(function (selectEmpresa) {
    var selectCultivo = document.getElementById(selectEmpresa.dataset.filtraCultivo);
    if (!selectCultivo) return;
    selectEmpresa.addEventListener('change', function () { filtrarCultivos(selectEmpresa, selectCultivo); });
  });

  function exigirEmpresa(campos) {
    if (!campos.empresa_id.value) return 'Cadastre uma fazenda antes, na aba Fazendas.';
    return '';
  }

  function hoje() {
    var d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

  /* ---------- Cultivos da fazenda (vários por fazenda) ---------- */

  var listaCultivos = document.getElementById('emp-cultivos');
  var modeloCultivo = document.getElementById('modelo-cultivo');
  var botaoAddCultivo = document.getElementById('emp-adicionar-cultivo');

  function atualizarBotoesCultivo() {
    var linhas = listaCultivos.querySelectorAll('.linha-cultivo');
    linhas.forEach(function (linha) {
      linha.querySelector('[data-remover-cultivo]').disabled = linhas.length === 1;
    });
  }

  function adicionarLinhaCultivo(cultivo, focar) {
    var fragmento = modeloCultivo.content.cloneNode(true);
    var linha = fragmento.querySelector('.linha-cultivo');
    linha.querySelector('input[name="cultivo_id[]"]').value = cultivo ? cultivo.id : '';
    var campoNome = linha.querySelector('input[name="cultivo_nome[]"]');
    campoNome.value = cultivo ? cultivo.nome : '';
    listaCultivos.appendChild(fragmento);
    atualizarBotoesCultivo();
    if (focar) campoNome.focus();
  }

  if (listaCultivos && modeloCultivo) {
    botaoAddCultivo.addEventListener('click', function () { adicionarLinhaCultivo(null, true); });
    listaCultivos.addEventListener('click', function (evento) {
      var botao = evento.target.closest('[data-remover-cultivo]');
      if (!botao) return;
      var linhas = listaCultivos.querySelectorAll('.linha-cultivo');
      if (linhas.length > 1) botao.closest('.linha-cultivo').remove();
      atualizarBotoesCultivo();
    });
  }

  /* ---------- Tabelas ---------- */

  criarTabela({
    prefixo: 'func',
    entidade: 'funcionario',
    tbodyId: 'tabela-funcionarios',
    vazioId: 'funcionarios-vazio',
    buscaId: 'busca-funcionario',
    dialogId: 'dialog-funcionario',
    formId: 'form-funcionario',
    tituloAdicionar: 'Adicionar funcionário',
    tituloEditar: 'Editar funcionário',
    colunas: [
      { chave: 'nome', rotulo: 'Nome' },
      { chave: 'empresa', rotulo: 'Empresa' },
      { chave: 'cargo', rotulo: 'Cargo' },
      { chave: 'status', rotulo: 'Status' }
    ],
    validar: function (campos) {
      if (!campos.nome.value.trim() || !campos.cargo.value.trim() || !campos.tempo.value.trim()) {
        return 'Preencha nome, cargo e tempo.';
      }
      return '';
    }
  });

  criarTabela({
    prefixo: 'emp',
    entidade: 'empresa',
    tbodyId: 'tabela-empresas',
    vazioId: 'empresas-vazio',
    buscaId: 'busca-empresa',
    dialogId: 'dialog-empresa',
    formId: 'form-empresa',
    tituloAdicionar: 'Adicionar empresa',
    tituloEditar: 'Editar empresa',
    colunas: [
      { chave: 'nome', rotulo: 'Empresa' },
      { chave: 'zonas', rotulo: 'Zonas', numerico: true },
      { chave: 'area', rotulo: 'Área', numerico: true },
      { chave: 'cultivo', rotulo: 'Cultivos' },
      { chave: 'status', rotulo: 'Status' }
    ],
    aoAbrir: function (form, tr) {
      listaCultivos.textContent = '';
      var cultivos = [];
      if (tr && tr.dataset.cultivos) {
        try { cultivos = JSON.parse(tr.dataset.cultivos); } catch (erro) { cultivos = []; }
      }
      if (cultivos.length === 0) adicionarLinhaCultivo(null, false);
      cultivos.forEach(function (c) { adicionarLinhaCultivo(c, false); });
    },
    validar: function (campos) {
      var nome = campos.nome.value.trim();
      var zonas = campos.zonas.value.trim();
      var area = campos.area.value.trim();

      if (!nome || !zonas || !area) return 'Preencha empresa, zonas e área.';
      if (!/^\d+$/.test(zonas)) return 'Zonas deve ser um número inteiro (ex.: 5).';
      if (!/^\d+([.,]\d+)?$/.test(area) || parseFloat(area.replace(',', '.')) <= 0) {
        return 'Informe uma área válida, maior que zero (ex.: 100 ou 12,5).';
      }

      var vistos = {};
      var preenchidos = 0;
      var repetido = '';
      listaCultivos.querySelectorAll('input[name="cultivo_nome[]"]').forEach(function (campo) {
        var valor = campo.value.trim().replace(/\s+/g, ' ');
        if (!valor) return;
        preenchidos++;
        var chave = valor.toLowerCase();
        if (vistos[chave]) repetido = valor;
        vistos[chave] = true;
      });
      if (preenchidos === 0) return 'Informe pelo menos um cultivo para a fazenda.';
      if (repetido) return 'O cultivo "' + repetido + '" foi informado mais de uma vez.';
      return '';
    }
  });

  var tipoDispositivo = document.getElementById('disp-tipo');
  var campoLeitura = document.getElementById('disp-campo-leitura');
  var unidadeLeitura = document.getElementById('disp-unidade');

  function atualizarCampoLeitura() {
    if (!tipoDispositivo) return;
    var tipo = tipoDispositivo.value;
    var semLeitura = tipo === 'Irrigação';
    campoLeitura.hidden = semLeitura;
    campoLeitura.querySelector('input').disabled = semLeitura;
    unidadeLeitura.textContent = tipo === 'Umidade' ? '%' : '°C';
  }

  if (tipoDispositivo) tipoDispositivo.addEventListener('change', atualizarCampoLeitura);

  criarTabela({
    prefixo: 'disp',
    entidade: 'dispositivo',
    tbodyId: 'tabela-dispositivos',
    vazioId: 'dispositivos-vazio',
    buscaId: 'busca-dispositivo',
    dialogId: 'dialog-dispositivo',
    formId: 'form-dispositivo',
    tituloAdicionar: 'Cadastrar dispositivo',
    tituloEditar: 'Editar dispositivo',
    colunas: [
      { chave: 'codigo', rotulo: 'Código' },
      { chave: 'nome', rotulo: 'Dispositivo' },
      { chave: 'tipo', rotulo: 'Tipo' },
      { chave: 'empresa', rotulo: 'Fazenda' },
      { chave: 'cultivo', rotulo: 'Cultivo' },
      { chave: 'status', rotulo: 'Status' }
    ],
    aoAbrir: function (form, tr) {
      var cultivo = tr ? tr.dataset.cultivo_id : '';
      filtrarCultivos(form.elements.empresa_id, form.elements.cultivo_id);
      if (cultivo) form.elements.cultivo_id.value = cultivo;
      atualizarCampoLeitura();
    },
    validar: function (campos) {
      var erro = exigirEmpresa(campos);
      if (erro) return erro;
      if (!campos.codigo.value.trim() || !campos.nome.value.trim()) return 'Preencha código e nome do dispositivo.';
      if (!/^[A-Za-z0-9._-]{2,40}$/.test(campos.codigo.value.trim())) {
        return 'O código deve ter de 2 a 40 caracteres, usando letras, números, ponto, hífen ou sublinhado.';
      }
      var leitura = campos.leitura.disabled ? '' : campos.leitura.value.trim();
      if (leitura) {
        if (!/^-?\d+([.,]\d+)?$/.test(leitura)) return 'Informe a leitura como número (ex.: 24,5).';
        var valor = parseFloat(leitura.replace(',', '.'));
        if (campos.tipo.value === 'Umidade' && (valor < 0 || valor > 100)) return 'A leitura de umidade deve ficar entre 0 e 100%.';
        if (campos.tipo.value === 'Temperatura' && (valor < -30 || valor > 80)) return 'A leitura de temperatura deve ficar entre -30 e 80 °C.';
      }
      return '';
    }
  });

  criarTabela({
    prefixo: 'prag',
    entidade: 'praga',
    tbodyId: 'tabela-pragas',
    vazioId: 'pragas-vazio',
    buscaId: 'busca-praga',
    dialogId: 'dialog-praga',
    formId: 'form-praga',
    tituloAdicionar: 'Registrar praga',
    tituloEditar: 'Editar praga',
    colunas: [
      { chave: 'nome', rotulo: 'Praga' },
      { chave: 'empresa', rotulo: 'Fazenda' },
      { chave: 'cultivo', rotulo: 'Cultivo' },
      { chave: 'nivel_ordem', rotulo: 'Nível', numerico: true },
      { chave: 'detectada_em', rotulo: 'Data de detecção' },
      { chave: 'status', rotulo: 'Status' }
    ],
    aoAbrir: function (form, tr) {
      var cultivo = tr ? tr.dataset.cultivo_id : '';
      filtrarCultivos(form.elements.empresa_id, form.elements.cultivo_id);
      if (cultivo) form.elements.cultivo_id.value = cultivo;
      if (!tr) form.elements.detectada_em.value = hoje();
    },
    validar: function (campos) {
      var erro = exigirEmpresa(campos);
      if (erro) return erro;
      if (!campos.nome.value.trim()) return 'Informe o nome da praga.';
      if (!campos.detectada_em.value) return 'Informe a data de detecção.';
      if (campos.detectada_em.value > hoje()) return 'A data de detecção não pode estar no futuro.';
      return '';
    }
  });

  criarTabela({
    prefixo: 'usu',
    entidade: 'usuario',
    tbodyId: 'tabela-usuarios',
    vazioId: 'usuarios-vazio',
    buscaId: 'busca-usuario',
    dialogId: 'dialog-usuario',
    formId: 'form-usuario',
    tituloAdicionar: 'Adicionar usuário',
    tituloEditar: 'Editar usuário',
    colunas: [
      { chave: 'usuario', rotulo: 'Usuário' },
      { chave: 'nome', rotulo: 'Nome' },
      { chave: 'tipo', rotulo: 'Tipo' }
    ],
    aoAbrir: function (form, tr) {
      form.elements.senha.placeholder = tr
        ? 'Deixe em branco para manter a senha atual'
        : 'Mínimo de 8 caracteres';
    },
    validar: function (campos) {
      var editando = campos.id.value !== '';
      var login = campos.usuario.value.trim();
      var senha = campos.senha.value;

      if (!login || !campos.nome.value.trim()) return 'Preencha usuário e nome.';
      if (!/^[a-z0-9._-]{3,40}$/i.test(login)) {
        return 'O usuário deve ter de 3 a 40 caracteres, usando letras, números, ponto, hífen ou sublinhado.';
      }
      if (!editando && !senha) return 'Informe uma senha.';
      if (senha && senha.length < 8) return 'A senha deve ter pelo menos 8 caracteres.';
      if (senha !== campos.senha_confirmacao.value) return 'A confirmação da senha não confere.';
      return '';
    }
  });

  /* ---------- Abas da tela Empresa ---------- */

  var abas = document.querySelectorAll('.abas [role="tab"]');
  function ativarAba(nome, focar) {
    abas.forEach(function (aba) {
      var ativa = aba.dataset.aba === nome;
      aba.classList.toggle('ativa', ativa);
      aba.setAttribute('aria-selected', String(ativa));
      aba.tabIndex = ativa ? 0 : -1;
      document.getElementById(aba.getAttribute('aria-controls')).hidden = !ativa;
      if (ativa && focar) aba.focus();
    });
    atualizarUrl({ aba: nome });
  }
  abas.forEach(function (aba, indice) {
    aba.tabIndex = aba.classList.contains('ativa') ? 0 : -1;
    aba.addEventListener('click', function () { ativarAba(aba.dataset.aba, false); });
    aba.addEventListener('keydown', function (evento) {
      var passo = evento.key === 'ArrowRight' ? 1 : evento.key === 'ArrowLeft' ? -1 : 0;
      if (!passo) return;
      evento.preventDefault();
      var proxima = abas[(indice + passo + abas.length) % abas.length];
      ativarAba(proxima.dataset.aba, true);
    });
  });

  /* ---------- Utilitários de exibição ---------- */

  var dadosEl = document.getElementById('dados-lavra');
  var dados = { plantacoes: [], relatorios: {} };
  try { dados = JSON.parse(dadosEl.textContent); } catch (erro) { /* mantém vazio */ }

  function numero(valor) {
    if (valor === null || valor === undefined) return '—';
    return String(Math.round(valor * 10) / 10).replace('.', ',');
  }

  function doisDigitos(valor) {
    return String(valor).padStart(2, '0');
  }

  function preencher(raiz, atributo, mapa) {
    Object.keys(mapa).forEach(function (chave) {
      raiz.querySelectorAll('[' + atributo + '="' + chave + '"]').forEach(function (el) {
        el.textContent = mapa[chave];
      });
    });
  }

  function etiquetar(el, info) {
    if (!el) return;
    el.className = 'etiqueta etiqueta-' + info.classe;
    el.textContent = info.rotulo;
  }

  function barra(el, percentual, classe, textoAcessivel) {
    if (!el) return;
    var valor = Math.max(0, Math.min(100, Math.round(percentual || 0)));
    var preenchimento = el.querySelector('.barra-progresso-preenchimento');
    el.setAttribute('aria-valuenow', String(valor));
    if (textoAcessivel) el.setAttribute('aria-valuetext', textoAcessivel);
    if (classe !== undefined) {
      preenchimento.className = 'barra-progresso-preenchimento' + (classe ? ' ' + classe : '');
    }
    if (preenchimento.dataset.animado) {
      preenchimento.style.width = valor + '%';
    } else {
      preenchimento.dataset.animado = '1';
      preenchimento.style.setProperty('--valor', valor + '%');
      window.setTimeout(function () {
        preenchimento.style.animation = 'none';
        preenchimento.style.width = preenchimento.style.getPropertyValue('--valor');
      }, 1300);
    }
  }

  function milhar(valor) {
    return Number(valor || 0).toLocaleString('pt-BR');
  }

  function duracao(minutos) {
    var h = Math.floor(minutos / 60);
    var m = minutos % 60;
    if (!h) return m + ' min';
    return h + 'h' + (m ? ' ' + String(m).padStart(2, '0') + 'min' : '');
  }

  function variacao(el, valor) {
    if (!el) return;
    var positiva = valor >= 0;
    el.className = 'metrica-variacao ' + (positiva ? 'positiva' : 'negativa');
    el.textContent = (positiva ? '+' : '') + numero(valor) + '% ' + (positiva ? '↗' : '↘');
  }

  function classeBarra(classe, padrao) {
    if (classe === 'erro') return 'barra-erro';
    if (classe === 'alerta') return 'barra-alerta';
    return padrao;
  }

  function renderProblemas(lista, problemas, textoVazio) {
    lista.textContent = '';
    if (!problemas.length) {
      lista.appendChild(criarEl('li', 'historico-vazio', textoVazio));
      return;
    }
    problemas.forEach(function (p) {
      var li = criarEl('li');
      var texto = criarEl('div');
      texto.appendChild(criarEl('h3', '', p.titulo));
      texto.appendChild(criarEl('p', '', p.descricao));
      var status = criarEl('div', 'historico-status');
      status.appendChild(criarEl('span', 'etiqueta etiqueta-' + p.classe, p.etiqueta));
      status.appendChild(criarEl('span', 'status-' + p.situacao_classe, p.situacao));
      li.appendChild(texto);
      li.appendChild(status);
      lista.appendChild(li);
    });
  }

  /* ---------- Dashboard: troca de plantação ---------- */

  var seletorPlantacao = document.getElementById('seletor-cultivo');
  var dashCartoes = document.getElementById('dashboard-cartoes');
  var POSICOES_PINS = [[32, 58], [58, 24], [68, 66], [22, 30], [46, 80], [84, 20], [40, 48], [80, 82]];

  function plantacaoPorId(id) {
    return dados.plantacoes.filter(function (p) { return String(p.id) === String(id); })[0] || null;
  }

  function renderDashboard(id) {
    var plantacao = plantacaoPorId(id);
    if (!plantacao || !dashCartoes) return;
    var r = plantacao.resumo;
    var view = document.getElementById('view-dashboard');
    var f = r.faixa;

    var empresaEl = document.getElementById('dash-empresa');
    var cultivoEl = document.getElementById('dash-cultivo');
    if (empresaEl) empresaEl.textContent = plantacao.empresa;
    if (cultivoEl) cultivoEl.textContent = plantacao.cultivo;

    var offline = r.dispositivos_total - r.dispositivos_online;
    preencher(view, 'data-dash', {
      'cultivo': plantacao.cultivo,
      'atualizado': r.atualizado_em ? 'Última leitura: ' + r.atualizado_em : 'Sem leituras registradas',
      'bombas': 'Bombas online: ' + r.bombas_online + '/' + r.bombas_total,
      'irrigacao-meta': 'Umidade mínima ideal: ' + f.umin + '%',
      'irrigacao-valor': r.umidade === null ? 'Sem leitura de umidade' : 'Umidade atual: ' + numero(r.umidade) + '%',
      'temperatura-faixa': 'Faixa ideal: ' + f.tmin + '–' + f.tmax + '°C',
      'temperatura-valor': r.temperatura === null ? 'Sem leitura' : numero(r.temperatura) + '°C',
      'umidade-faixa': 'Faixa ideal: ' + f.umin + '–' + f.umax + '%',
      'umidade-valor': r.umidade === null ? 'Sem leitura' : numero(r.umidade) + '%',
      'dispositivos': r.dispositivos_online + '/' + r.dispositivos_total,
      'dispositivos-variacao': offline > 0 ? offline + ' com falha' : 'Todos ok',
      'pragas': doisDigitos(r.pragas_ativas),
      'pragas-texto': 'de ' + r.pragas_total + ' registrada' + (r.pragas_total === 1 ? '' : 's'),
      'pragas-variacao': r.pragas_ativas > 0 ? 'Atenção' : 'Sob controle',
      'problemas-total': r.problemas.length + (r.problemas.length === 1 ? ' problema total' : ' problemas totais') + ' · ' + r.alertas + ' em aberto',
      'mapa-legenda': r.dispositivos_total + ' dispositivo' + (r.dispositivos_total === 1 ? '' : 's') + ' · ' + r.dispositivos_online + ' online'
    });

    var ciclo = r.ciclo;
    var cicloEl = view.querySelector('[data-dash="irrigacao-ciclo"]');
    if (cicloEl) {
      cicloEl.textContent = !ciclo ? '' : ciclo.ativo
        ? 'Irrigando: início ' + ciclo.inicio + ' · previsão de término ' + ciclo.fim + ' (' + ciclo.progresso + '%)'
        : ciclo.texto;
    }

    var ind = r.indicadores;
    if (ind && view.querySelector('[data-dash="eficiencia"]')) {
      preencher(view, 'data-dash', {
        'eficiencia': numero(ind.eficiencia) + '%',
        'economia': milhar(ind.economia),
        'irrigacoes': doisDigitos(ind.irrigacoes),
        'irrigacoes-duracao': ind.irrigacoes ? duracao(ind.irrigacao_minutos) + ' no total' : 'nenhuma hoje'
      });
      variacao(view.querySelector('[data-dash="eficiencia-variacao"]'), ind.eficiencia_variacao);
      variacao(view.querySelector('[data-dash="economia-variacao"]'), ind.economia_variacao);
    }

    view.querySelector('[data-dash="dispositivos-variacao"]').className = 'metrica-variacao ' + (offline > 0 ? 'negativa' : 'positiva');
    view.querySelector('[data-dash="pragas-variacao"]').className = 'metrica-variacao ' + (r.pragas_ativas > 0 ? 'negativa' : 'positiva');

    etiquetar(view.querySelector('[data-dash="irrigacao-status"]'), r.irrigacao);
    etiquetar(view.querySelector('[data-dash="temperatura-status"]'), r.status_temperatura);
    etiquetar(view.querySelector('[data-dash="umidade-status"]'), r.status_umidade);

    barra(view.querySelector('[data-dash="irrigacao-barra"]'), r.umidade === null ? 0 : (r.umidade / f.umin) * 100,
      classeBarra(r.irrigacao.classe, ''), r.umidade === null ? 'Sem leitura' : numero(r.umidade) + '% de umidade');
    barra(view.querySelector('[data-dash="temperatura-barra"]'), r.temperatura === null ? 0 : (r.temperatura / 50) * 100,
      classeBarra(r.status_temperatura.classe, 'barra-sucesso'), r.temperatura === null ? 'Sem leitura' : numero(r.temperatura) + ' graus Celsius');
    barra(view.querySelector('[data-dash="umidade-barra"]'), r.umidade === null ? 0 : r.umidade,
      classeBarra(r.status_umidade.classe, 'barra-info'), r.umidade === null ? 'Sem leitura' : numero(r.umidade) + '%');

    var pins = document.getElementById('dash-pins');
    pins.textContent = '';
    for (var i = 0; i < Math.min(r.dispositivos_total, POSICOES_PINS.length); i++) {
      var pin = criarEl('span', i < r.dispositivos_online ? 'pin' : 'pin pin-falha');
      pin.setAttribute('aria-hidden', 'true');
      pin.style.top = POSICOES_PINS[i][0] + '%';
      pin.style.left = POSICOES_PINS[i][1] + '%';
      pins.appendChild(pin);
    }
    document.getElementById('dash-mapa').setAttribute('aria-label',
      'Mapa da plantação de ' + plantacao.cultivo + ' com ' + r.dispositivos_total + ' dispositivos, ' + r.dispositivos_online + ' online');

    renderProblemas(document.getElementById('dash-problemas'), r.problemas, 'Nenhum problema registrado para esta plantação.');
  }

  function selecionarPlantacao(id) {
    if (!seletorPlantacao || !plantacaoPorId(id)) return false;
    seletorPlantacao.value = String(id);
    renderDashboard(id);
    try { localStorage.setItem('lavra-plantacao', String(id)); } catch (erro) { /* sem armazenamento */ }
    return true;
  }

  if (seletorPlantacao && dados.plantacoes.length) {
    var salva = null;
    try { salva = localStorage.getItem('lavra-plantacao'); } catch (erro) { salva = null; }
    if (!selecionarPlantacao(salva)) selecionarPlantacao(dados.plantacoes[0].id);
    seletorPlantacao.addEventListener('change', function () { selecionarPlantacao(seletorPlantacao.value); });
  }

  /* ---------- Relatório ---------- */

  var seletorFazenda = document.getElementById('seletor-fazenda');
  var seletorCultivoRel = document.getElementById('seletor-cultivo-relatorio');
  var botaoPdf = document.getElementById('botao-pdf');

  function preencherCultivosRelatorio() {
    var empresa = seletorFazenda.value;
    var anterior = seletorCultivoRel.value;
    seletorCultivoRel.textContent = '';
    var todos = criarEl('option', '', 'Todos os cultivos');
    todos.value = 'todos';
    seletorCultivoRel.appendChild(todos);
    dados.plantacoes.forEach(function (p) {
      if (String(p.empresa_id) !== empresa) return;
      var opcao = criarEl('option', '', p.cultivo);
      opcao.value = String(p.id);
      seletorCultivoRel.appendChild(opcao);
    });
    seletorCultivoRel.value = anterior;
    if (seletorCultivoRel.selectedIndex < 0) seletorCultivoRel.value = 'todos';
  }

  function renderRelatorio() {
    var rel = dados.relatorios[seletorFazenda.value + ':' + seletorCultivoRel.value];
    var view = document.getElementById('view-relatorio');
    if (!rel) return;
    var r = rel.resumo;
    var f = r.faixa;
    var falhas = r.dispositivos_total - r.dispositivos_online;

    preencher(view, 'data-rel', {
      'zonas': doisDigitos(rel.zonas),
      'area': rel.area + ' hectares',
      'bombas': r.bombas_online + '/' + r.bombas_total,
      'alertas': doisDigitos(r.alertas),
      'cultivo': rel.cultivo,
      'atualizado': r.atualizado_em ? 'Última leitura: ' + r.atualizado_em : 'Sem leituras registradas',
      'temperatura-faixa': f ? 'Faixa ideal: ' + f.tmin + '–' + f.tmax + '°C' : 'Faixa ideal varia por cultivo',
      'umidade-faixa': f ? 'Faixa ideal: ' + f.umin + '–' + f.umax + '%' : 'Faixa ideal varia por cultivo',
      'temperatura-valor': r.temperatura === null ? 'Sem leitura' : numero(r.temperatura) + '°C',
      'umidade-valor': r.umidade === null ? 'Sem leitura' : numero(r.umidade) + '%',
      'dispositivos': r.dispositivos_online + '/' + r.dispositivos_total,
      'dispositivos-rodape': falhas > 0 ? doisDigitos(falhas) + ' offline ou em manutenção' : 'Todos operando',
      'pragas': doisDigitos(r.pragas_ativas),
      'pragas-rodape': r.pragas_total + ' registrada' + (r.pragas_total === 1 ? '' : 's') + ' no total',
      'cultivos': doisDigitos(rel.linhas.length),
      'alertas-total': r.alertas + (r.alertas === 1 ? ' alerta em aberto' : ' alertas em aberto')
    });

    var indRel = r.indicadores;
    if (indRel && view.querySelector('[data-rel="irrigacoes"]')) {
      preencher(view, 'data-rel', {
        'irrigacoes': doisDigitos(indRel.irrigacoes),
        'irrigacoes-rodape': indRel.irrigacoes ? duracao(indRel.irrigacao_minutos) + ' de duração total' : 'Nenhuma irrigação hoje',
        'inspecoes': doisDigitos(indRel.inspecoes),
        'eficiencia-rodape': indRel.eficiencia !== null ? 'Eficiência média da irrigação: ' + numero(indRel.eficiencia) + '%' : ''
      });
    }

    etiquetar(view.querySelector('[data-rel="temperatura-status"]'), r.status_temperatura);
    etiquetar(view.querySelector('[data-rel="umidade-status"]'), r.status_umidade);
    barra(view.querySelector('[data-rel="temperatura-barra"]'), r.temperatura === null ? 0 : (r.temperatura / 50) * 100,
      classeBarra(r.status_temperatura.classe, 'barra-sucesso'));
    barra(view.querySelector('[data-rel="umidade-barra"]'), r.umidade === null ? 0 : r.umidade,
      classeBarra(r.status_umidade.classe, 'barra-info'));

    renderProblemas(document.getElementById('rel-problemas'), r.problemas, 'Nenhuma ocorrência registrada.');

    var corpo = document.getElementById('rel-linhas');
    corpo.textContent = '';
    rel.linhas.forEach(function (linha) {
      var tr = criarEl('tr');
      tr.appendChild(criarEl('td', '', linha.cultivo));
      tr.appendChild(criarEl('td', '', linha.umidade));
      tr.appendChild(criarEl('td', '', linha.temperatura));
      var tdIrrigacao = criarEl('td');
      tdIrrigacao.appendChild(criarEl('span', 'etiqueta etiqueta-' + linha.irrigacao.classe, linha.irrigacao.rotulo));
      tr.appendChild(tdIrrigacao);
      var tdStatus = criarEl('td');
      tdStatus.appendChild(criarEl('span', 'ponto-status ' + (linha.atencao ? 'ponto-alerta' : 'ponto-normal')));
      tdStatus.appendChild(document.createTextNode(linha.atencao ? 'Atenção (' + linha.alertas + ')' : 'Normal'));
      tr.appendChild(tdStatus);
      corpo.appendChild(tr);
    });
    document.getElementById('rel-linhas-vazio').hidden = rel.linhas.length > 0;
  }

  if (seletorFazenda && seletorCultivoRel && seletorFazenda.value && document.getElementById('rel-linhas')) {
    preencherCultivosRelatorio();
    renderRelatorio();
    seletorFazenda.addEventListener('change', function () {
      preencherCultivosRelatorio();
      renderRelatorio();
    });
    seletorCultivoRel.addEventListener('change', renderRelatorio);
  }

  if (botaoPdf && seletorFazenda) {
    botaoPdf.addEventListener('click', function () {
      if (!seletorFazenda.value) return;
      var rotulo = botaoPdf.querySelector('span');
      var textoOriginal = rotulo.textContent;
      botaoPdf.disabled = true;
      rotulo.textContent = 'Gerando PDF…';
      var url = 'relatorio_pdf.php?empresa=' + encodeURIComponent(seletorFazenda.value) +
        '&cultivo=' + encodeURIComponent(seletorCultivoRel.value || 'todos');
      window.location.href = url;
      window.setTimeout(function () {
        botaoPdf.disabled = false;
        rotulo.textContent = textoOriginal;
      }, 2000);
    });
  }

  /* ---------- Atualização automática (dados simulados) ---------- */

  if (dados.simulado && window.fetch) {
    window.setInterval(function () {
      if (document.hidden) return;
      fetch('dados.php', { credentials: 'same-origin', cache: 'no-store' })
        .then(function (resposta) { return resposta.ok ? resposta.json() : null; })
        .then(function (novos) {
          if (!novos || !novos.plantacoes) return;
          dados = novos;
          if (seletorPlantacao && dados.plantacoes.length && plantacaoPorId(seletorPlantacao.value)) {
            renderDashboard(seletorPlantacao.value);
          }
          if (seletorFazenda && seletorFazenda.value && document.getElementById('rel-linhas')) {
            renderRelatorio();
          }
        })
        .catch(function () { /* tenta de novo no próximo ciclo */ });
    }, 30000);
  }

  /* ---------- Notificações ---------- */

  var botaoNotificacoes = document.getElementById('botao-notificacoes');
  var painelNotificacoes = document.getElementById('painel-notificacoes');
  var notificacoesMarcadas = false;

  function fecharNotificacoes() {
    if (!painelNotificacoes || painelNotificacoes.hidden) return;
    painelNotificacoes.hidden = true;
    botaoNotificacoes.setAttribute('aria-expanded', 'false');
  }

  function marcarNotificacoesLidas() {
    var badge = botaoNotificacoes.querySelector('.badge-notificacao');
    if (!badge || notificacoesMarcadas) return;
    notificacoesMarcadas = true;
    var corpo = new FormData();
    corpo.append('csrf', window.LAVRA_CSRF || '');
    fetch('notificacoes.php', { method: 'POST', body: corpo, credentials: 'same-origin' })
      .then(function (resposta) { return resposta.ok ? resposta.json() : { ok: false }; })
      .then(function (resultado) {
        if (!resultado.ok) { notificacoesMarcadas = false; return; }
        badge.remove();
        botaoNotificacoes.setAttribute('aria-label', 'Ver notificações, nenhuma nova');
      })
      .catch(function () { notificacoesMarcadas = false; });
  }

  if (botaoNotificacoes && painelNotificacoes) {
    botaoNotificacoes.addEventListener('click', function (evento) {
      evento.stopPropagation();
      var abrir = painelNotificacoes.hidden;
      painelNotificacoes.hidden = !abrir;
      botaoNotificacoes.setAttribute('aria-expanded', String(abrir));
      if (abrir) marcarNotificacoesLidas();
    });

    painelNotificacoes.addEventListener('click', function (evento) {
      var item = evento.target.closest('.notificacao');
      if (!item) return;
      fecharNotificacoes();
      if (item.dataset.cultivo && selecionarPlantacao(item.dataset.cultivo)) {
        trocarView('dashboard');
      } else {
        trocarView('empresa');
        ativarAba('dispositivos', false);
      }
    });

    document.addEventListener('click', function (evento) {
      if (!painelNotificacoes.hidden && !painelNotificacoes.parentNode.contains(evento.target)) fecharNotificacoes();
    });
    document.addEventListener('keydown', function (evento) {
      if (evento.key === 'Escape' && !painelNotificacoes.hidden) {
        fecharNotificacoes();
        botaoNotificacoes.focus();
      }
    });
  }

  /* ---------- Configurações da conta ---------- */

  var dialogConfig = document.getElementById('dialog-config');
  var formConfig = document.getElementById('form-config');

  function abrirConfiguracoes() {
    if (!dialogConfig) return;
    formConfig.reset();
    var viewAtiva = document.querySelector('.view.view-ativa');
    if (viewAtiva) formConfig.elements.view.value = viewAtiva.id.replace('view-', '');
    formConfig.querySelector('.form-erro').hidden = true;
    dialogConfig.showModal();
    formConfig.elements.nome.focus();
  }

  ['botao-config', 'botao-avatar'].forEach(function (id) {
    var botao = document.getElementById(id);
    if (botao) botao.addEventListener('click', abrirConfiguracoes);
  });

  if (formConfig) {
    formConfig.addEventListener('submit', function (evento) {
      var c = formConfig.elements;
      var erro = '';
      var trocarSenha = c.senha_nova.value || c.senha_confirmacao.value;
      if (!c.nome.value.trim()) erro = 'Informe seu nome.';
      else if (trocarSenha && !c.senha_atual.value) erro = 'Informe sua senha atual para trocar a senha.';
      else if (trocarSenha && c.senha_nova.value.length < 8) erro = 'A nova senha deve ter pelo menos 8 caracteres.';
      else if (trocarSenha && c.senha_nova.value !== c.senha_confirmacao.value) erro = 'A confirmação da nova senha não confere.';
      if (erro) {
        evento.preventDefault();
        var erroEl = formConfig.querySelector('.form-erro');
        erroEl.textContent = erro;
        erroEl.hidden = false;
      }
    });
  }
})();
