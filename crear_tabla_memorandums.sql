-- Ejecutar una sola vez en phpMyAdmin > bd_integrantes > pestaña SQL
USE bd_integrantes;

CREATE TABLE IF NOT EXISTS memorandums (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    integrante_id   INT NOT NULL,
    titulo          VARCHAR(150) NULL,        -- asunto o número del memorándum
    fecha           DATE NULL,                -- fecha del documento
    nombre_original VARCHAR(255) NOT NULL,    -- nombre con el que se subió
    ruta            VARCHAR(255) NOT NULL,    -- ruta relativa dentro de almacen/memorandums/
    tipo            VARCHAR(50) NOT NULL,     -- application/pdf, image/jpeg, ...
    tamanio         INT UNSIGNED NOT NULL DEFAULT 0,   -- bytes
    creado          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_integrante (integrante_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
