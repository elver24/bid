-- Ejecutar una sola vez en phpMyAdmin > bd_integrantes > pestaña SQL
USE bd_integrantes;

CREATE TABLE IF NOT EXISTS reuniones (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    fecha       DATE NOT NULL,
    tipo        VARCHAR(30) NOT NULL DEFAULT 'Ordinaria',  -- Ordinaria, Extraordinaria, Actividad
    titulo      VARCHAR(150) NULL,
    observacion VARCHAR(255) NULL,
    creado      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fecha_tipo (fecha, tipo),   -- evita registrar dos veces la misma reunión
    KEY idx_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asistencias (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    reunion_id    INT NOT NULL,
    integrante_id INT NOT NULL,
    estado        VARCHAR(10) NOT NULL DEFAULT 'falta',   -- presente, tardanza, falta, permiso
    UNIQUE KEY uq_reunion_integrante (reunion_id, integrante_id),
    KEY idx_integrante (integrante_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
