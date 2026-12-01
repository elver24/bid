-- Ejecutar una sola vez en phpMyAdmin > bd_integrantes > pestaña SQL
USE bd_integrantes;

CREATE TABLE IF NOT EXISTS obligaciones (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    integrante_id INT NOT NULL,
    anio          SMALLINT NOT NULL,
    mes           TINYINT NULL,            -- 1 a 12 (mes aproximado)
    actividad     VARCHAR(150) NULL,       -- nombre de la actividad
    tipo          VARCHAR(30) NULL,        -- Comida, Cerveza, Artículo
    detalle       VARCHAR(255) NULL,       -- qué puso exactamente
    cumplido      TINYINT(1) NOT NULL DEFAULT 0,   -- 1 = ya puso, 0 = falta
    creado        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_integrante_anio (integrante_id, anio),  -- 1 obligación por persona y año
    KEY idx_anio (anio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- EJEMPLO para cargar datos históricos (se busca a la persona por su DNI):
-- INSERT INTO obligaciones (integrante_id, anio, mes, actividad, tipo, detalle, cumplido)
-- SELECT id, 2025, 6, 'Nombre de la actividad', 'Comida', 'Cuy al horno', 1
-- FROM integrantes WHERE dni = '41518697';
