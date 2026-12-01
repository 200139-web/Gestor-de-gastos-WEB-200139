# Gestor de Gastos Online

Proyecto escolar hecho solo con **PHP, MySQL, HTML, CSS y JavaScript** (sin frameworks). La página web y la app Android comparten **la misma base de datos MySQL** (administrada con phpMyAdmin).

## Cómo instalarlo (XAMPP)

1. Copia la carpeta `gestor-gastos` dentro de `htdocs` (XAMPP) o `www` (WAMP).
2. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
3. Abre `http://localhost/phpmyadmin` → pestaña **Importar** → elige `database/gestor_gastos.sql` → **Importar**.
4. *(Opcional, recomendado para exponer)* Importa también `database/datos_demo.sql`: crea el usuario **demo** / contraseña **demo1234** con datos de ejemplo.
5. Abre `http://localhost/gestor-gastos/`.

Si tu MySQL no usa el usuario `root` sin contraseña (lo normal en XAMPP), cambia los datos en `includes/conexion.php`. Requiere PHP 7.4 o superior. La gráfica usa Chart.js desde internet (CDN); el resto funciona sin conexión.

## Estructura y qué hace cada archivo

### Base de datos
| Archivo | Qué hace |
|---|---|
| `database/gestor_gastos.sql` | Crea la base `gestor_gastos` y sus 6 tablas: `usuarios`, `ingresos`, `gastos`, `recurrentes`, `tarjetas`, `comprobantes`. Se importa en phpMyAdmin. |
| `database/actualizar_v2.sql` | Solo si ya tenías la versión 1 importada: la actualiza sin borrar tus datos (importar una sola vez). |
| `database/datos_demo.sql` | Opcional. Usuario `demo` con ingresos, gastos y pagos recurrentes de ejemplo. |

### Núcleo (`includes/`)
| Archivo | Qué hace |
|---|---|
| `conexion.php` | Conecta PHP con MySQL (PDO) y crea la variable `$pdo`. Es el único lugar con los datos de conexión. |
| `funciones.php` | **Todas** las funciones: validaciones, consultas a MySQL, sesión, CSRF y ayudas de la API. Las usan la web y la API, así que las reglas se escriben una sola vez. |
| `header.php` / `footer.php` | Parte de arriba (menú) y de abajo que se repite en todas las páginas. |

### Páginas web
| Archivo | Qué hace |
|---|---|
| `index.php` | Redirige: al dashboard si hay sesión, al login si no. |
| `registro.php` | Crear cuenta (nombre, usuario, correo, contraseña con hash). |
| `login.php` | Iniciar sesión con usuario o correo. |
| `logout.php` | Cerrar sesión. |
| `dashboard.php` | Totales, balance, resumen rápido, próximos pagos, últimos movimientos y gráfica de ingresos vs gastos. |
| `ingresos.php` | Agregar, editar y eliminar ingresos. |
| `gastos.php` | Agregar, editar y eliminar gastos, con categoría. |
| `recurrentes.php` | Pagos semanales, quincenales o mensuales (renta, Netflix...). "Marcar pagado" registra un gasto y mueve la próxima fecha. |
| `tarjetas.php` | Mis tarjetas: banco, últimos 4 dígitos, día de corte y de pago. |
| `comprobante.php` | Sirve la foto de un gasto (solo a su dueño). |
| `calendario.php` | Calendario del mes con ingresos, gastos y recurrentes; al tocar un día se ven sus movimientos. |
| `reportes.php` | Totales, balance, gastos por categoría, historial y buscador (nombre, fecha, categoría). |
| `perfil.php` | Mi Perfil: cambiar nombre y usuario, ver el correo (bloqueado) y cambiar contraseña. |

### API para Android (`api/`)
30 archivos PHP, uno por acción: `login`, `registro`, `obtener_/agregar_/editar_/eliminar_` de `ingreso`, `gasto`, `recurrente` y `tarjeta`, más `pagar_recurrente`, `obtener_reportes`, `obtener_calendario`, `subir_imagen`, `ver_imagen`, `editar_perfil` y `cambiar_password`. El `.htaccess` permite que Apache entregue el encabezado `Authorization` a PHP.

El detalle completo (JSON de cada endpoint, errores y notas para Android) está en **`docs/CONTRATO_API.md`**.

### Presentación
| Archivo | Qué hace |
|---|---|
| `css/estilos.css` | Todos los estilos. Los colores están como variables al inicio. |
| `js/script.js` | Gráfica (Chart.js), calendario interactivo, confirmación al eliminar y validación de contraseñas. |

## Ideas clave para explicar

- **Sesiones PHP.** Al iniciar sesión, PHP guarda el id del usuario en `$_SESSION`. Cada página llama a `requerir_login()`; si no hay sesión, manda al login. En la API la sesión viaja por un **token** (el id de la sesión) en vez de una cookie, para que la app no tenga que manejar cookies.
- **Un solo backend.** Web y API llaman a las mismas funciones de `funciones.php` y a la misma base MySQL: lo que se guarda en la app aparece en la web y al revés.
- **Cada página PHP hace tres cosas en orden:** (1) revisa la sesión, (2) procesa el formulario si llegó un POST, (3) muestra el HTML.
- **CRUD.** Un campo oculto `accion` (agregar, editar, eliminar) le dice a PHP qué hacer. Editar abre la misma página con `?editar=ID` y llena el formulario.
- **PHP y JavaScript se hablan con `data-`.** PHP pone los datos en atributos HTML (`data-ingresos`, `data-eventos`) y JavaScript los lee.
- **Recurrentes.** Son recordatorios con su próxima fecha. No cuentan en el balance hasta pulsar **Marcar pagado**; entonces se crea un gasto de hoy y la fecha avanza 7 días, 15 días o 1 mes.

## Seguridad básica incluida

- Contraseñas con `password_hash` / `password_verify` (nunca se guardan en texto).
- **Consultas preparadas** (PDO) en todas las consultas: evitan la inyección SQL.
- Todo texto mostrado pasa por `e()` (`htmlspecialchars`): evita XSS.
- **Token CSRF** en todos los formularios web.
- Validación en el servidor de montos, fechas, categorías y longitudes.
- Cada consulta incluye `usuario_id`: nadie puede ver, editar ni borrar datos de otra persona.
- `session_regenerate_id` al iniciar sesión; mensaje genérico en login fallido.
- La API nunca muestra errores técnicos al cliente.
- El correo del perfil no se puede modificar (ni desde la web ni desde la API).

## Limitaciones (conviene mencionarlas)

- No hay recuperación de contraseña ni verificación del correo.
- No hay límite de intentos de login (se podría agregar para frenar la fuerza bruta).
- Para publicarlo en internet se debe usar **HTTPS** y una contraseña propia para MySQL.
- Los pagos mensuales que empiezan el día 29, 30 o 31 se ajustan al último día de los meses cortos y conservan ese día después (31 ene → 28 feb → 28 mar).
- La descripción es opcional tanto en ingresos como en gastos.
- Las fotos de comprobantes se guardan en `uploads/comprobantes/`; el `.htaccess` de `uploads/` bloquea el acceso directo en Apache (el servidor interno `php -S` lo ignora). Solo se sirven por `ver_imagen.php` con sesión.


## Módulo de gamificación (v3) — "Pesoberto"

1. En phpMyAdmin importa **una vez** `database/actualizar_v3_gamificacion.sql` (agrega 4 tablas; no toca las anteriores).
2. Web: el árbol aparece en el Dashboard; nuevas páginas `logros.php` y `metas.php` (menú superior).
3. API: `obtener_arbol`, `obtener_logros`, `obtener_metas`, `agregar_meta`, `editar_meta`, `eliminar_meta`, `aportar_meta` (ver `docs/CONTRATO_API.md`).
4. Lógica en `includes/gamificacion.php`; el SVG del árbol sale de `arbol_svg()`.
