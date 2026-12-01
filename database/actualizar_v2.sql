-- ==========================================================
--  database/actualizar_v2.sql
--  Actualiza una base creada con la VERSIÓN 1 a la versión 2,
--  sin perder los datos que ya tengas.
--
--  Importa este archivo UNA SOLA VEZ en phpMyAdmin
--  (pestaña "Importar"). Si lo importas dos veces dará error
--  porque las columnas ya existen.
--
--  Si empiezas desde cero, NO lo necesitas: usa gestor_gastos.sql.
-- ==========================================================

SET NAMES utf8mb4;
USE gestor_gastos;

-- Ingresos: cada cuánto se repiten
ALTER TABLE ingresos
    ADD COLUMN frecuencia ENUM('Único','Semanal','Quincenal','Mensual') NOT NULL DEFAULT 'Único'
    AFTER descripcion;

-- Gastos: con qué se pagó
ALTER TABLE gastos
    ADD COLUMN tipo_pago ENUM('Débito','Crédito','Efectivo','Transferencia') NOT NULL DEFAULT 'Efectivo'
    AFTER descripcion;

-- Recurrentes: "tipo" pasa a llamarse "frecuencia" y ahora admite Quincenal
ALTER TABLE recurrentes
    CHANGE tipo frecuencia ENUM('Semanal','Quincenal','Mensual') NOT NULL;

ALTER TABLE recurrentes
    ADD COLUMN categoria    VARCHAR(30) NOT NULL DEFAULT 'Servicios',
    ADD COLUMN recordatorio TINYINT(1)  NOT NULL DEFAULT 1;

-- Tablas nuevas
CREATE TABLE IF NOT EXISTS tarjetas (
    id              INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    usuario_id      INT UNSIGNED     NOT NULL,
    nombre_tarjeta  VARCHAR(40)      NOT NULL,
    banco           VARCHAR(40)      NOT NULL,
    tipo            ENUM('Crédito','Débito') NOT NULL,
    ultimos_digitos CHAR(4)          NOT NULL,
    fecha_corte     TINYINT UNSIGNED NULL,
    fecha_pago      TINYINT UNSIGNED NULL,
    color           VARCHAR(7)       NOT NULL DEFAULT '#4F46E5',
    PRIMARY KEY (id),
    KEY idx_tarjetas_usuario (usuario_id),
    CONSTRAINT fk_tarjetas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comprobantes (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id   INT UNSIGNED NOT NULL,
    gasto_id     INT UNSIGNED NOT NULL,
    ruta_imagen  VARCHAR(255) NOT NULL,
    fecha_subida DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_comprobantes_gasto (gasto_id),
    CONSTRAINT fk_comprobantes_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_comprobantes_gasto FOREIGN KEY (gasto_id)
        REFERENCES gastos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
