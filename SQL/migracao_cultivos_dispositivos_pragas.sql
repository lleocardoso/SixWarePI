-- Migração para bancos JÁ EXISTENTES (que já rodaram schema.sql antigo,
-- dados.sql e migracao_tipo_usuarios.sql). Rode UMA vez.
-- Instalação nova: use apenas schema.sql + dados.sql.
--
-- O que muda:
--   * uma fazenda passa a ter vários cultivos (tabela cultivos);
--   * cadastro de dispositivos (sensores) e de pragas;
--   * funcionário vinculado a uma empresa;
--   * controle de notificações lidas por usuário.
SET NAMES utf8mb4;

USE lavra;

CREATE TABLE IF NOT EXISTS cultivos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id INT UNSIGNED NOT NULL,
    nome VARCHAR(60) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cultivos_empresa_nome (empresa_id, nome),
    CONSTRAINT fk_cultivos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Copia o cultivo único que cada fazenda tinha para a nova tabela
INSERT IGNORE INTO cultivos (empresa_id, nome)
SELECT id, cultivo FROM empresas WHERE cultivo IS NOT NULL AND TRIM(cultivo) <> '';

ALTER TABLE empresas DROP COLUMN cultivo;

ALTER TABLE funcionarios
    ADD COLUMN empresa_id INT UNSIGNED NULL AFTER id,
    ADD CONSTRAINT fk_funcionarios_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS dispositivos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo VARCHAR(40) NOT NULL,
    nome VARCHAR(60) NOT NULL,
    tipo ENUM('Temperatura', 'Umidade', 'Irrigação') NOT NULL,
    empresa_id INT UNSIGNED NOT NULL,
    cultivo_id INT UNSIGNED NULL,
    status ENUM('Online', 'Offline', 'Manutenção') NOT NULL DEFAULT 'Online',
    leitura DECIMAL(6,2) NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dispositivos_codigo (codigo),
    CONSTRAINT fk_dispositivos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE CASCADE,
    CONSTRAINT fk_dispositivos_cultivo FOREIGN KEY (cultivo_id) REFERENCES cultivos (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pragas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(60) NOT NULL,
    empresa_id INT UNSIGNED NOT NULL,
    cultivo_id INT UNSIGNED NULL,
    nivel ENUM('Baixo', 'Médio', 'Alto') NOT NULL DEFAULT 'Baixo',
    status ENUM('Ativa', 'Em tratamento', 'Controlada') NOT NULL DEFAULT 'Ativa',
    detectada_em DATE NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_pragas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE CASCADE,
    CONSTRAINT fk_pragas_cultivo FOREIGN KEY (cultivo_id) REFERENCES cultivos (id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE usuarios
    ADD COLUMN notificacoes_vistas_em TIMESTAMP NULL DEFAULT NULL AFTER tipo;
