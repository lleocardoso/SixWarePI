-- Dados iniciais para instalação NOVA (depois de schema.sql).
SET NAMES utf8mb4;
USE lavra;

INSERT INTO usuarios (usuario, nome, iniciais, tipo, senha_hash) VALUES
('rafaella', 'Rafaella', 'RF', 'root', '$2y$12$SfLqAL35nm6D0YMp8ohqeOXmgNvybzIy3o7UVI.gFQmgWKsi/kk4e');

INSERT INTO empresas (id, nome, zonas, area, status) VALUES
(1, 'Fazenda Santa Luzia', 5, 100, 'Ativo'),
(2, 'Fazenda Helena Rizz', 3, 40, 'Ativo'),
(3, 'Fazenda Ana Lucia', 5, 60, 'Ativo');

INSERT INTO cultivos (id, empresa_id, nome) VALUES
(1, 1, 'Soja'),
(2, 1, 'Milho'),
(3, 2, 'Milho'),
(4, 3, 'Algodão'),
(5, 3, 'Soja');

INSERT INTO funcionarios (empresa_id, nome, cargo, tempo, status) VALUES
(1, 'Cibele', 'Técnica de agronomia', '12h 20min', 'Folga'),
(1, 'Rafaella', 'Diretora administrativa', '4h 21min', 'Em serviço'),
(2, 'Leonardo', 'Diretor de TI', '14d', 'Férias'),
(3, 'Rafaela', 'Bióloga', '10d', 'Férias'),
(2, 'Pietra', 'Técnica de agronomia', '5h 11min', 'Em serviço'),
(3, 'Emily', 'Técnica de agronomia', '5h 12min', 'Em serviço');

INSERT INTO dispositivos (codigo, nome, tipo, empresa_id, cultivo_id, status, leitura) VALUES
('SL-T01', 'Sensor de temperatura 1', 'Temperatura', 1, 1, 'Online', 24.5),
('SL-U01', 'Sensor de umidade 1', 'Umidade', 1, 1, 'Online', 72),
('SL-I01', 'Bomba de irrigação 1', 'Irrigação', 1, 1, 'Online', NULL),
('SL-T02', 'Sensor de temperatura 2', 'Temperatura', 1, 2, 'Online', 33),
('SL-I02', 'Bomba de irrigação 2', 'Irrigação', 1, 2, 'Online', NULL),
('SL-U02', 'Sensor de umidade 2', 'Umidade', 1, 2, 'Online', 41),
('HR-T01', 'Sensor de temperatura 1', 'Temperatura', 2, 3, 'Online', 27),
('HR-U01', 'Sensor de umidade 1', 'Umidade', 2, 3, 'Offline', 65),
('AL-T01', 'Sensor de temperatura 1', 'Temperatura', 3, 4, 'Online', 29),
('AL-U01', 'Sensor de umidade 1', 'Umidade', 3, 4, 'Online', 58),
('AL-U02', 'Sensor de umidade 2', 'Umidade', 3, 5, 'Manutenção', NULL);

INSERT INTO pragas (nome, empresa_id, cultivo_id, nivel, status, detectada_em) VALUES
('Lagarta-da-soja', 1, 1, 'Médio', 'Em tratamento', CURDATE() - INTERVAL 3 DAY),
('Cigarrinha-do-milho', 1, 2, 'Alto', 'Ativa', CURDATE() - INTERVAL 1 DAY),
('Bicudo-do-algodoeiro', 3, 4, 'Baixo', 'Controlada', CURDATE() - INTERVAL 10 DAY);
