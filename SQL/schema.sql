-- Instalação NOVA: rode schema.sql e depois dados.sql.
-- Banco já existente: rode só migracao_cultivos_dispositivos_pragas.sql
-- (e antes migracao_tipo_usuarios.sql, se ainda não tiver rodado).
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS lavra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lavra;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario VARCHAR(40) NOT NULL,
    nome VARCHAR(60) NOT NULL,
    iniciais VARCHAR(3) NOT NULL,
    tipo ENUM('root', 'admin', 'usuario') NOT NULL DEFAULT 'usuario',
    notificacoes_vistas_em TIMESTAMP NULL DEFAULT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_usuario (usuario)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tentativas_login (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip VARCHAR(45) NOT NULL,
    usuario VARCHAR(40) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tentativas_ip_data (ip, criado_em)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS empresas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(60) NOT NULL,
    zonas INT UNSIGNED NOT NULL DEFAULT 0,
    area DECIMAL(10,2) NOT NULL,
    status ENUM('Ativo', 'Inativo') NOT NULL DEFAULT 'Ativo',
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_empresas_nome (nome)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cultivos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id INT UNSIGNED NOT NULL,
    nome VARCHAR(60) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cultivos_empresa_nome (empresa_id, nome),
    CONSTRAINT fk_cultivos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS funcionarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id INT UNSIGNED NULL,
    nome VARCHAR(60) NOT NULL,
    cargo VARCHAR(60) NOT NULL,
    tempo VARCHAR(60) NOT NULL,
    status ENUM('Em serviço', 'Folga', 'Férias') NOT NULL DEFAULT 'Em serviço',
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_funcionarios_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE SET NULL
) ENGINE=InnoDB;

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
