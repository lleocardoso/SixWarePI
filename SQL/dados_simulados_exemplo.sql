-- OPCIONAL, para bancos JÁ EXISTENTES (depois da migração).
-- Cria, para cada cultivo cadastrado, um sensor de temperatura, um de umidade
-- e uma bomba de irrigação, para a simulação de dados ter o que mostrar.
-- Pode rodar mais de uma vez: os códigos repetidos são ignorados.
SET NAMES utf8mb4;
USE lavra;

INSERT IGNORE INTO dispositivos (codigo, nome, tipo, empresa_id, cultivo_id, status, leitura)
SELECT CONCAT('SIM-T', c.id), CONCAT('Sensor de temperatura · ', c.nome), 'Temperatura', c.empresa_id, c.id, 'Online', NULL
FROM cultivos c;

INSERT IGNORE INTO dispositivos (codigo, nome, tipo, empresa_id, cultivo_id, status, leitura)
SELECT CONCAT('SIM-U', c.id), CONCAT('Sensor de umidade · ', c.nome), 'Umidade', c.empresa_id, c.id, 'Online', NULL
FROM cultivos c;

INSERT IGNORE INTO dispositivos (codigo, nome, tipo, empresa_id, cultivo_id, status, leitura)
SELECT CONCAT('SIM-I', c.id), CONCAT('Bomba de irrigação · ', c.nome), 'Irrigação', c.empresa_id, c.id, 'Online', NULL
FROM cultivos c;
