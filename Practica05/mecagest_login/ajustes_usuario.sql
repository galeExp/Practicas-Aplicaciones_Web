-- Ajustes personales: foto de perfil y colores. Extiende la tabla usuarios (justificado en la documentación).
USE db_login;

ALTER TABLE usuarios
    ADD COLUMN foto VARCHAR(255) NULL,
    ADD COLUMN color_fuente CHAR(7) NOT NULL DEFAULT '#1F2937',
    ADD COLUMN color_fondo CHAR(7) NOT NULL DEFAULT '#F8FAFC';
