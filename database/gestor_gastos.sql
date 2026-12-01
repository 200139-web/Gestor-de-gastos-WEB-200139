-- ==========================================================
--  database/gestor_gastos.sql   (versión 2)
--  Script completo de la base de datos del Gestor de Gastos.
--
--  CÓMO IMPORTARLO EN phpMyAdmin:
--   1. Abre http://localhost/phpmyadmin
--   2. Pestaña "Importar" -> elige este archivo -> "Importar".
--      (también puedes pegarlo completo en la pestaña "SQL")
--
--  Crea la base "gestor_gastos" con 6 tablas:
--   usuarios, ingresos, gastos, recurrentes, tarjetas, comprobantes
--  La página web y la app Android usan ESTA misma base.
--
--  ¿Ya habías importado la versión 1? No borres nada:
--  importa solo database/actualizar_v2.sql (una sola vez).
-- ==========================================================

-- Le dice a MySQL que este archivo está en UTF-8 (para que los acentos se lean bien)
SET NAMES utf8mb4;

-- utf8mb4 permite acentos, ñ y emojis sin problemas
CREATE DATABASE IF NOT EXISTS gestor_gastos
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gestor_gastos;

-- ----------------------------------------------------------
--  Tabla USUARIOS
--  "usuario" y "correo" son UNIQUE: no pueden repetirse.
--  "password" guarda el HASH (nunca la contraseña real).
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre    VARCHAR(80)  NOT NULL,
    usuario   VARCHAR(20)  NOT NULL,
    correo    VARCHAR(100) NOT NULL,
    password  VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuario (usuario),
    UNIQUE KEY uq_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
--  Tabla INGRESOS
--  usuario_id enlaza con usuarios.id (llave foránea).
--  ON DELETE CASCADE: si se borra un usuario, se borran sus datos.
--  monto es DECIMAL (no FLOAT) para que el dinero sea exacto.
--  frecuencia: 'Único' o cada cuánto se repite (la app avisa con
--  una notificación cuando toca recibirlo).
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS ingresos (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED  NOT NULL,
    nombre      VARCHAR(60)   NOT NULL,
    monto       DECIMAL(10,2) NOT NULL,
    fecha       DATE          NOT NULL,
    descripcion VARCHAR(200)  NOT NULL DEFAULT '',
    frecuencia  ENUM('Único','Semanal','Quincenal','Mensual') NOT NULL DEFAULT 'Único',
    PRIMARY KEY (id),
    KEY idx_ingresos_usuario_fecha (usuario_id, fecha),
    CONSTRAINT fk_ingresos_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
--  Tabla GASTOS
--  "categoria" guarda el nombre de la categoría. Las categorías
--  por defecto (Alimentación, Transporte, Servicios, Entretenimiento,
--  Educación, Salud, Hogar, Otros) están en includes/funciones.php.
--  tipo_pago: con qué se pagó.
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS gastos (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED  NOT NULL,
    nombre      VARCHAR(60)   NOT NULL,
    categoria   VARCHAR(30)   NOT NULL DEFAULT 'Otros',
    monto       DECIMAL(10,2) NOT NULL,
    fecha       DATE          NOT NULL,
    descripcion VARCHAR(200)  NOT NULL DEFAULT '',
    tipo_pago   ENUM('Débito','Crédito','Efectivo','Transferencia') NOT NULL DEFAULT 'Efectivo',
    PRIMARY KEY (id),
    KEY idx_gastos_usuario_fecha (usuario_id, fecha),
    CONSTRAINT fk_gastos_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
--  Tabla RECURRENTES
--  frecuencia: 'Semanal' (cada 7 días), 'Quincenal' (cada 15 días)
--  o 'Mensual' (el mismo día de cada mes).
--  proxima_fecha: próximo día de pago; cuando el usuario marca el
--  pago como realizado, se mueve hacia adelante según la frecuencia.
--  categoria: tipo de gasto (Servicios, Entretenimiento...) con el que
--  se registrará el gasto al marcarlo como pagado.
--  recordatorio: 1 = la app Android avisa con una notificación.
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS recurrentes (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    usuario_id    INT UNSIGNED  NOT NULL,
    nombre        VARCHAR(60)   NOT NULL,
    frecuencia    ENUM('Semanal','Quincenal','Mensual') NOT NULL,
    monto         DECIMAL(10,2) NOT NULL,
    proxima_fecha DATE          NOT NULL,
    categoria     VARCHAR(30)   NOT NULL DEFAULT 'Servicios',
    recordatorio  TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_recurrentes_usuario (usuario_id, proxima_fecha),
    CONSTRAINT fk_recurrentes_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
--  Tabla TARJETAS   (módulo "Mis Tarjetas")
--  fecha_corte y fecha_pago guardan el DÍA DEL MES (1 a 31) en que
--  la tarjeta corta y en que vence el pago, porque se repiten cada mes.
--  Las tarjetas de débito no tienen corte ni pago (quedan en NULL).
--  Solo se guardan los ÚLTIMOS 4 dígitos, nunca el número completo.
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS tarjetas (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id     INT UNSIGNED NOT NULL,
    nombre_tarjeta VARCHAR(40)  NOT NULL,
    banco          VARCHAR(40)  NOT NULL,
    tipo           ENUM('Crédito','Débito') NOT NULL,
    ultimos_digitos CHAR(4)     NOT NULL,
    fecha_corte    TINYINT UNSIGNED NULL,
    fecha_pago     TINYINT UNSIGNED NULL,
    color          VARCHAR(7)   NOT NULL DEFAULT '#4F46E5',
    PRIMARY KEY (id),
    KEY idx_tarjetas_usuario (usuario_id),
    CONSTRAINT fk_tarjetas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
--  Tabla COMPROBANTES   (fotos de tickets, facturas y comprobantes)
--  La imagen se guarda como archivo JPG en el servidor PHP y aquí
--  solo se guarda su RUTA (no la imagen dentro de MySQL).
-- ----------------------------------------------------------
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
