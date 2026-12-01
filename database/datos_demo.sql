-- ==========================================================
--  database/datos_demo.sql   (OPCIONAL, solo para la exposición)
--
--  Crea un usuario de ejemplo con ingresos, gastos y pagos
--  recurrentes, para que el dashboard, la gráfica, el calendario
--  y los reportes se vean llenos desde el primer momento.
--
--    Usuario:     demo      (o demo@correo.com)
--    Contraseña:  demo1234
--
--  IMPORTANTE: importa primero gestor_gastos.sql.
--  Las fechas se calculan a partir de HOY (CURDATE), así que los
--  datos siempre se ven recientes. Se puede importar varias veces:
--  borra y vuelve a crear al usuario demo.
--  Borra este usuario si algún día publicas el sitio de verdad.
-- ==========================================================

-- Le dice a MySQL que este archivo está en UTF-8 (para que los acentos se guarden bien)
SET NAMES utf8mb4;

USE gestor_gastos;

-- Si ya existía el usuario demo, se borra junto con sus datos (ON DELETE CASCADE)
DELETE FROM usuarios WHERE usuario = 'demo';

INSERT INTO usuarios (nombre, usuario, correo, password) VALUES
('Usuario Demo', 'demo', 'demo@correo.com', '$2y$10$KX8aQGFENEx6va/lMa9hbe3i3DPLkzND1.EiRfe/iFdzlUkD5gMAG');

-- Guardamos el id del usuario demo en una variable para usarlo abajo
SET @uid = LAST_INSERT_ID();

-- Ingresos
INSERT INTO ingresos (usuario_id, nombre, monto, fecha, descripcion, frecuencia) VALUES
(@uid, 'Sueldo',         8500.00, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'Quincena', 'Quincenal'),
(@uid, 'Sueldo',         8500.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY),  'Quincena', 'Quincenal'),
(@uid, 'Beca',           1800.00, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Beca escolar del mes', 'Mensual'),
(@uid, 'Venta de ropa',   650.00, DATE_SUB(CURDATE(), INTERVAL 6 DAY),  'Venta en línea', 'Único'),
(@uid, 'Apoyo familiar',  500.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  '', 'Único');

-- Gastos (uno por categoría, como mínimo)
INSERT INTO gastos (usuario_id, nombre, categoria, monto, fecha, descripcion, tipo_pago) VALUES
(@uid, 'Despensa',        'Alimentación',    1250.00, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Compra del súper', 'Débito'),
(@uid, 'Tacos',           'Alimentación',     180.50, DATE_SUB(CURDATE(), INTERVAL 2 DAY),  'Cena con amigos', 'Efectivo'),
(@uid, 'Gasolina',        'Transporte',       600.00, DATE_SUB(CURDATE(), INTERVAL 9 DAY),  '', 'Crédito'),
(@uid, 'Camión',          'Transporte',        90.00, DATE_SUB(CURDATE(), INTERVAL 4 DAY),  'Pasajes de la semana', 'Efectivo'),
(@uid, 'Luz',             'Servicios',        420.00, DATE_SUB(CURDATE(), INTERVAL 8 DAY),  'Recibo bimestral', 'Transferencia'),
(@uid, 'Internet',        'Servicios',        399.00, DATE_SUB(CURDATE(), INTERVAL 7 DAY),  '', 'Débito'),
(@uid, 'Cine',            'Entretenimiento',  210.00, DATE_SUB(CURDATE(), INTERVAL 5 DAY),  'Película del fin de semana', 'Crédito'),
(@uid, 'Libros',          'Educación',        350.00, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'Libros del semestre', 'Débito'),
(@uid, 'Farmacia',        'Salud',            130.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  '', 'Efectivo'),
(@uid, 'Foco y cerradura','Hogar',            280.00, DATE_SUB(CURDATE(), INTERVAL 6 DAY),  'Arreglos de la casa', 'Efectivo'),
(@uid, 'Regalo',          'Otros',            250.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY),  'Cumpleaños', 'Efectivo'),
-- Gastos hormiga de ejemplo (compras chiquitas y repetidas; los usa la FASE 2)
(@uid, 'Café',            'Alimentación',      45.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY),  '', 'Efectivo'),
(@uid, 'Café',            'Alimentación',      45.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY),  '', 'Efectivo'),
(@uid, 'Café',            'Alimentación',      45.00, DATE_SUB(CURDATE(), INTERVAL 4 DAY),  '', 'Efectivo'),
(@uid, 'Refresco',        'Alimentación',      28.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  '', 'Efectivo');

-- Pagos recurrentes (próximas fechas a partir de hoy)
INSERT INTO recurrentes (usuario_id, nombre, frecuencia, monto, proxima_fecha, categoria, recordatorio) VALUES
(@uid, 'Renta',    'Mensual',   3500.00, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  'Hogar',           1),
(@uid, 'Netflix',  'Mensual',    219.00, DATE_ADD(CURDATE(), INTERVAL 4 DAY),  'Entretenimiento', 1),
(@uid, 'Spotify',  'Mensual',    129.00, DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'Entretenimiento', 1),
(@uid, 'Agua',     'Mensual',    180.00, DATE_ADD(CURDATE(), INTERVAL 17 DAY), 'Servicios',       1),
(@uid, 'Despensa semanal', 'Semanal',   450.00, DATE_ADD(CURDATE(), INTERVAL 2 DAY),  'Alimentación', 0),
(@uid, 'Pago de tarjeta',  'Quincenal', 800.00, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  'Otros',        1);

-- Tarjetas (fecha_corte y fecha_pago son el DÍA del mes; las de débito no tienen)
INSERT INTO tarjetas (usuario_id, nombre_tarjeta, banco, tipo, ultimos_digitos, fecha_corte, fecha_pago, color) VALUES
(@uid, 'BBVA Azul', 'BBVA', 'Crédito', '4821', DAY(DATE_ADD(CURDATE(), INTERVAL 1 DAY)), DAY(DATE_ADD(CURDATE(), INTERVAL 3 DAY)), '#1D4ED8'),
(@uid, 'Nu',        'Nu',   'Crédito', '1507', DAY(CURDATE()),                            DAY(DATE_ADD(CURDATE(), INTERVAL 10 DAY)), '#7C3AED'),
(@uid, 'Nómina',    'Banorte', 'Débito', '9033', NULL, NULL, '#16A34A');
