SET NAMES utf8mb4;
USE lavra;

ALTER TABLE usuarios
    ADD COLUMN tipo ENUM('root', 'admin', 'usuario') NOT NULL DEFAULT 'usuario' AFTER iniciais;

UPDATE usuarios SET tipo = 'root' WHERE usuario = 'rafaella';