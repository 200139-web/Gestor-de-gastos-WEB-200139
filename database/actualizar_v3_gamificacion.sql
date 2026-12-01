-- ==========================================================
--  database/actualizar_v3_gamificacion.sql
--  Módulo de gamificación financiera ("Pesoberto").
--  Importar UNA sola vez en phpMyAdmin (pestaña Importar), con la
--  base gestor_gastos ya creada. NO modifica ni borra nada anterior:
--  solo agrega 4 tablas nuevas.
-- ==========================================================
SET NAMES utf8mb4;
USE gestor_gastos;

-- Árbol del usuario (una fila por usuario; se crea sola la primera vez)
CREATE TABLE IF NOT EXISTS tabla_arbol (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED NOT NULL,
    nivel       TINYINT UNSIGNED NOT NULL DEFAULT 1,     -- nivel del árbol (1 a 6)
    salud       TINYINT UNSIGNED NOT NULL DEFAULT 70,    -- 0 a 100
    experiencia INT UNSIGNED NOT NULL DEFAULT 0,
    puntos      INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_arbol_usuario (usuario_id),
    CONSTRAINT fk_arbol_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catálogo de logros (los mismos para todos los usuarios)
-- "clave" es el nombre corto que usa el código para saber cómo se evalúa cada logro.
CREATE TABLE IF NOT EXISTS tabla_logros (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave       VARCHAR(30)  NOT NULL,
    nombre      VARCHAR(60)  NOT NULL,
    descripcion VARCHAR(200) NOT NULL,
    puntos      INT UNSIGNED NOT NULL DEFAULT 0,
    icono       VARCHAR(10)  NOT NULL DEFAULT '🏅',
    PRIMARY KEY (id),
    UNIQUE KEY uq_logro_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Logros que ya desbloqueó cada usuario
CREATE TABLE IF NOT EXISTS tabla_usuario_logros (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id       INT UNSIGNED NOT NULL,
    logro_id         INT UNSIGNED NOT NULL,
    fecha_desbloqueo DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuario_logro (usuario_id, logro_id),
    CONSTRAINT fk_ul_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_ul_logro FOREIGN KEY (logro_id)
        REFERENCES tabla_logros (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Metas de ahorro
CREATE TABLE IF NOT EXISTS tabla_metas (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    usuario_id     INT UNSIGNED  NOT NULL,
    nombre         VARCHAR(60)   NOT NULL,
    descripcion    VARCHAR(200)  NOT NULL DEFAULT '',
    monto_objetivo DECIMAL(12,2) NOT NULL,
    monto_actual   DECIMAL(12,2) NOT NULL DEFAULT 0,
    tipo           ENUM('Semanal','Quincenal','Mensual') NOT NULL DEFAULT 'Mensual',
    fecha_limite   DATE          NOT NULL,
    completada     TINYINT(1)    NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_metas_usuario (usuario_id, completada),
    CONSTRAINT fk_metas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Los 10 logros del sistema (si ya existen, no se repiten)
INSERT IGNORE INTO tabla_logros (id, clave, nombre, descripcion, puntos, icono) VALUES
(1,  'primer_movimiento', 'Primer Movimiento',       'Registra tu primer gasto o ingreso.',                      50,   '🥉'),
(2,  'ahorrador_novato',  'Ahorrador Novato',        'Ahorra $500 (ingresos menos gastos).',                     100,  '💰'),
(3,  'ahorrador_pro',     'Ahorrador Profesional',   'Ahorra $5,000.',                                           300,  '🏆'),
(4,  'maestro_ahorro',    'Maestro del Ahorro',      'Ahorra $20,000.',                                          1000, '👑'),
(5,  'cazador_hormiga',   'Cazador de Gastos Hormiga','Pasa 30 días sin gastos hormiga (compras de $100 o menos).', 300, '☕'),
(6,  'organizado',        'Organizado',              'Registra movimientos 30 días seguidos.',                   300,  '📅'),
(7,  'cliente_responsable','Cliente Responsable',    'Paga tu tarjeta de crédito a tiempo 3 meses seguidos (gasto llamado "Pago tarjeta" antes de tu día de pago).', 400, '💳'),
(8,  'constante',         'Constante',               'Completa 4 metas semanales.',                              400,  '🚀'),
(9,  'imparable',         'Imparable',               'Cumple una meta mensual.',                                 200,  '🔥'),
(10, 'maestro_financiero','Maestro Financiero',      'Desbloquea todos los demás logros.',                       1000, '🎖');
