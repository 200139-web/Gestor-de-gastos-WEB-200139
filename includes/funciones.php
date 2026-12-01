<?php
/**
 * includes/funciones.php
 * ------------------------------------------------------------------
 * Funciones compartidas por la página web Y por la API de Android.
 * Así las reglas (validaciones, consultas) están escritas UNA sola vez
 * y web y app se comportan igual.
 *
 * Secciones:
 *   1. Configuración y sesión web
 *   2. Utilidades (formato y validaciones simples)
 *   3. Usuarios (registro, login, perfil, contraseña)
 *   4. Ingresos
 *   5. Gastos
 *   6. Recurrentes
 *   7. Totales, reportes y calendario
 *   8. Ayudas para la API (JSON y sesión por token)
 *
 * Requiere que antes se haya incluido conexion.php (usa la variable $pdo).
 * ------------------------------------------------------------------
 */

/* ==================================================================
   1. CONFIGURACIÓN Y SESIÓN WEB
   ================================================================== */

date_default_timezone_set('America/Tijuana');

// Categorías por defecto de los gastos
const CATEGORIAS = ['Alimentación', 'Transporte', 'Servicios', 'Entretenimiento', 'Educación', 'Salud', 'Hogar', 'Otros'];

// Cada cuánto se repite un ingreso
const FRECUENCIAS_INGRESO = ['Único', 'Semanal', 'Quincenal', 'Mensual'];

// Cada cuánto se repite un pago recurrente
const FRECUENCIAS_PAGO = ['Semanal', 'Quincenal', 'Mensual'];

// Con qué se paga un gasto
const TIPOS_PAGO_GASTO = ['Débito', 'Crédito', 'Efectivo', 'Transferencia'];

// Tipos de tarjeta
const TIPOS_TARJETA = ['Crédito', 'Débito'];

// En la web iniciamos la sesión automáticamente. La API (que define
// ES_API antes de incluir este archivo) la maneja por su cuenta.
if (!defined('ES_API') && session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** ¿Hay un usuario con sesión iniciada? */
function usuario_logueado(): bool
{
    return isset($_SESSION['usuario_id']);
}

/** Id del usuario con sesión (0 si no hay). */
function usuario_id(): int
{
    return (int)($_SESSION['usuario_id'] ?? 0);
}

/** Manda al usuario a otra página y detiene el script. */
function redirigir(string $pagina): void
{
    header('Location: ' . $pagina);
    exit;
}

/** Protege una página: si no hay sesión, manda al login. */
function requerir_login(): void
{
    if (!usuario_logueado()) {
        redirigir('login.php');
    }
}

/** Inicia la sesión web de un usuario (después de login correcto). */
function iniciar_sesion_web(array $usuario): void
{
    session_regenerate_id(true); // seguridad: id de sesión nuevo al entrar
    $_SESSION['usuario_id']     = (int)$usuario['id'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
}

/** Guarda un aviso para mostrarlo en la siguiente página (tipo: exito | error). */
function poner_mensaje(string $tipo, string $texto): void
{
    $_SESSION['mensaje'] = ['tipo' => $tipo, 'texto' => $texto];
}

/** Muestra el aviso guardado (una sola vez) y lo borra. */
function mostrar_mensaje(): void
{
    if (isset($_SESSION['mensaje'])) {
        $m = $_SESSION['mensaje'];
        echo '<div class="alerta alerta-' . e($m['tipo']) . '">' . e($m['texto']) . '</div>';
        unset($_SESSION['mensaje']);
    }
}

/**
 * CSRF: evita que otra página engañe al navegador para enviar
 * formularios a nuestro sitio. Cada formulario lleva un código secreto
 * (guardado en la sesión) y al recibirlo comprobamos que coincida.
 */
function csrf_campo(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

/** Se llama al inicio de cada página que recibe formularios (POST). */
function validar_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $enviado = (string)($_POST['csrf'] ?? '');
    $real    = (string)($_SESSION['csrf'] ?? '');

    if ($real === '' || !hash_equals($real, $enviado)) {
        http_response_code(403);
        exit('Solicitud no válida. Regresa a la página anterior, recárgala e inténtalo de nuevo.');
    }
}


/* ==================================================================
   2. UTILIDADES
   ================================================================== */

/** Escapa texto antes de mostrarlo en HTML (evita XSS). */
function e($texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

/** Formato de dinero: 1500 -> $1,500.00 */
function dinero($cantidad): string
{
    $cantidad = (float)$cantidad;
    return ($cantidad < 0 ? '-' : '') . '$' . number_format(abs($cantidad), 2);
}

/** ¿La fecha es AAAA-MM-DD, existe de verdad y está entre 2000 y 2100? */
function fecha_valida(string $fecha): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return $d && $d->format('Y-m-d') === $fecha && $d->format('Y') >= 2000 && $d->format('Y') <= 2100;
}

/** Valida un monto: devuelve el número con 2 decimales o false si no sirve. */
function monto_valido($valor)
{
    $valor = str_replace(',', '.', trim((string)$valor));

    if (!is_numeric($valor) || (float)$valor <= 0 || (float)$valor > 99999999) {
        return false;
    }
    return round((float)$valor, 2);
}

/** Lee un campo de texto de un arreglo (POST o JSON) ya sin espacios sobrantes. */
function texto(array $datos, string $campo): string
{
    $valor = $datos[$campo] ?? '';
    return is_scalar($valor) ? trim((string)$valor) : '';
}

/** Convierte ids, montos y banderas a su tipo real (para que el JSON de la API lleve números y booleanos). */
function normalizar(array $filas): array
{
    foreach ($filas as &$f) {
        foreach (['id', 'usuario_id', 'comprobante_id', 'fecha_corte', 'fecha_pago'] as $campo) {
            if (isset($f[$campo])) {          // los NULL se quedan como null
                $f[$campo] = (int)$f[$campo];
            }
        }
        if (isset($f['recordatorio'])) {
            $f['recordatorio'] = (bool)$f['recordatorio'];
        }
        if (isset($f['monto'])) {
            $f['monto'] = (float)$f['monto'];
        }
    }
    return $filas;
}


/* ==================================================================
   3. USUARIOS
   Las funciones validar_* devuelven ['errores' => [...], 'datos' => [...]]
   ================================================================== */

/** Valida el nombre completo (se usa en registro y en perfil). */
function errores_nombre(string $nombre): array
{
    return (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 80)
        ? ['El nombre completo debe tener entre 2 y 80 caracteres.'] : [];
}

/** Valida el nombre de usuario y que no lo use otra persona. */
function errores_usuario(string $usuario, int $excepto_id = 0): array
{
    global $pdo;

    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $usuario)) {
        return ['El usuario debe tener de 3 a 20 caracteres: letras, números o guion bajo.'];
    }

    $q = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = :usuario AND id <> :id');
    $q->execute([':usuario' => $usuario, ':id' => $excepto_id]);

    return $q->fetch() ? ['Ese nombre de usuario ya está en uso.'] : [];
}

/** Valida los datos de registro. */
function validar_registro(array $d): array
{
    global $pdo;

    $datos = [
        'nombre'   => texto($d, 'nombre'),
        'usuario'  => texto($d, 'usuario'),
        'correo'   => strtolower(texto($d, 'correo')),
        'password' => is_string($d['password'] ?? null) ? $d['password'] : '',
    ];

    $errores = array_merge(errores_nombre($datos['nombre']), errores_usuario($datos['usuario']));

    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) || strlen($datos['correo']) > 100) {
        $errores[] = 'El correo no es válido.';
    } else {
        $q = $pdo->prepare('SELECT id FROM usuarios WHERE correo = :correo');
        $q->execute([':correo' => $datos['correo']]);
        if ($q->fetch()) {
            $errores[] = 'Ese correo ya está registrado.';
        }
    }

    $errores = array_merge($errores, errores_password($datos['password']));

    // La web manda "confirmar"; la API no lo necesita
    if (isset($d['confirmar']) && $d['confirmar'] !== $datos['password']) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    return ['errores' => $errores, 'datos' => $datos];
}

/** Reglas de una contraseña nueva (bcrypt solo usa los primeros 72 bytes). */
function errores_password(string $password): array
{
    if (strlen($password) < 6 || strlen($password) > 72) {
        return ['La contraseña debe tener entre 6 y 72 caracteres.'];
    }
    return [];
}

/** Inserta el usuario con la contraseña protegida con hash. Devuelve su id. */
function crear_usuario(array $datos): int
{
    global $pdo;

    $q = $pdo->prepare(
        'INSERT INTO usuarios (nombre, usuario, correo, password)
         VALUES (:nombre, :usuario, :correo, :password)'
    );
    $q->execute([
        ':nombre'   => $datos['nombre'],
        ':usuario'  => $datos['usuario'],
        ':correo'   => $datos['correo'],
        ':password' => password_hash($datos['password'], PASSWORD_DEFAULT), // nunca se guarda la real
    ]);
    return (int)$pdo->lastInsertId();
}

/**
 * Comprueba usuario (o correo) y contraseña.
 * Devuelve los datos del usuario SIN la contraseña, o null si no coincide.
 */
function autenticar(string $identificador, string $password): ?array
{
    global $pdo;

    $q = $pdo->prepare('SELECT * FROM usuarios WHERE usuario = :a OR correo = :b LIMIT 1');
    $q->execute([':a' => $identificador, ':b' => strtolower($identificador)]);
    $u = $q->fetch();

    if ($u && password_verify($password, $u['password'])) {
        unset($u['password']);
        return $u;
    }
    return null;
}

/** Datos del usuario (sin contraseña). */
function usuario_por_id(int $id): ?array
{
    global $pdo;

    $q = $pdo->prepare('SELECT id, nombre, usuario, correo FROM usuarios WHERE id = :id');
    $q->execute([':id' => $id]);
    return $q->fetch() ?: null;
}

/**
 * Valida y guarda el perfil. Solo cambian NOMBRE y USUARIO:
 * el correo no se puede modificar (aunque alguien lo mande, se ignora).
 * Devuelve la lista de errores (vacía si todo salió bien).
 */
function actualizar_perfil(int $uid, array $d): array
{
    global $pdo;

    $nombre  = texto($d, 'nombre');
    $usuario = texto($d, 'usuario');
    $errores = array_merge(errores_nombre($nombre), errores_usuario($usuario, $uid));

    if (empty($errores)) {
        $q = $pdo->prepare('UPDATE usuarios SET nombre = :nombre, usuario = :usuario WHERE id = :id');
        $q->execute([':nombre' => $nombre, ':usuario' => $usuario, ':id' => $uid]);
    }
    return $errores;
}

/** Cambia la contraseña. Devuelve la lista de errores (vacía si salió bien). */
function cambiar_password(int $uid, string $actual, string $nueva, ?string $confirmar = null): array
{
    global $pdo;

    $q = $pdo->prepare('SELECT password FROM usuarios WHERE id = :id');
    $q->execute([':id' => $uid]);
    $hash = $q->fetchColumn();

    $errores = [];
    if (!$hash || !password_verify($actual, $hash)) {
        $errores[] = 'La contraseña actual no es correcta.';
    }
    $errores = array_merge($errores, errores_password($nueva));
    if ($confirmar !== null && $confirmar !== $nueva) {
        $errores[] = 'La confirmación no coincide con la contraseña nueva.';
    }

    if (empty($errores)) {
        $q = $pdo->prepare('UPDATE usuarios SET password = :password WHERE id = :id');
        $q->execute([':password' => password_hash($nueva, PASSWORD_DEFAULT), ':id' => $uid]);
    }
    return $errores;
}


/* ==================================================================
   4. INGRESOS
   ================================================================== */

/** Valida los datos de un ingreso (nombre, monto, fecha, descripción, frecuencia). */
function validar_ingreso(array $d): array
{
    $datos = [
        'nombre'      => texto($d, 'nombre'),
        'monto'       => monto_valido($d['monto'] ?? ''),
        'fecha'       => texto($d, 'fecha'),
        'descripcion' => texto($d, 'descripcion'),
        'frecuencia'  => texto($d, 'frecuencia') ?: 'Único',   // si no la mandan, es un ingreso único
    ];
    $errores = [];

    if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 60) {
        $errores[] = 'El nombre es obligatorio (máximo 60 caracteres).';
    }
    if ($datos['monto'] === false) {
        $errores[] = 'El monto debe ser un número mayor que cero.';
    }
    if (!fecha_valida($datos['fecha'])) {
        $errores[] = 'La fecha no es válida (usa el formato AAAA-MM-DD).';
    }
    if (mb_strlen($datos['descripcion']) > 200) {
        $errores[] = 'La descripción es muy larga (máximo 200 caracteres).';
    }
    if (!in_array($datos['frecuencia'], FRECUENCIAS_INGRESO, true)) {
        $errores[] = 'Elige una frecuencia válida (Único, Semanal, Quincenal o Mensual).';
    }

    return ['errores' => $errores, 'datos' => $datos];
}

/** Todos los ingresos del usuario, del más reciente al más antiguo. */
function ingresos_de(int $uid): array
{
    global $pdo;

    $q = $pdo->prepare('SELECT * FROM ingresos WHERE usuario_id = :u ORDER BY fecha DESC, id DESC');
    $q->execute([':u' => $uid]);
    return $q->fetchAll();
}

/** Un ingreso del usuario (null si no existe o es de otra persona). */
function ingreso_por_id(int $uid, int $id): ?array
{
    global $pdo;

    $q = $pdo->prepare('SELECT * FROM ingresos WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
    return $q->fetch() ?: null;
}

/** Agrega (id = 0) o edita (id > 0) un ingreso. Devuelve el id. */
function guardar_ingreso(int $uid, array $d, int $id = 0): int
{
    global $pdo;

    if ($id === 0) {
        $q = $pdo->prepare(
            'INSERT INTO ingresos (usuario_id, nombre, monto, fecha, descripcion, frecuencia)
             VALUES (:u, :nombre, :monto, :fecha, :descripcion, :frecuencia)'
        );
        $q->execute([':u' => $uid, ':nombre' => $d['nombre'], ':monto' => $d['monto'], ':fecha' => $d['fecha'],
                     ':descripcion' => $d['descripcion'], ':frecuencia' => $d['frecuencia']]);
        return (int)$pdo->lastInsertId();
    }

    // WHERE usuario_id = ...: nadie puede editar datos de otra persona
    $q = $pdo->prepare(
        'UPDATE ingresos SET nombre = :nombre, monto = :monto, fecha = :fecha,
                             descripcion = :descripcion, frecuencia = :frecuencia
         WHERE id = :id AND usuario_id = :u'
    );
    $q->execute([':nombre' => $d['nombre'], ':monto' => $d['monto'], ':fecha' => $d['fecha'],
                 ':descripcion' => $d['descripcion'], ':frecuencia' => $d['frecuencia'], ':id' => $id, ':u' => $uid]);
    return $id;
}

/** Elimina un ingreso del usuario. */
function eliminar_ingreso(int $uid, int $id): void
{
    global $pdo;

    $q = $pdo->prepare('DELETE FROM ingresos WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
}


/* ==================================================================
   5. GASTOS
   ================================================================== */

/** Valida los datos de un gasto (nombre, categoría, monto, fecha, descripción, tipo de pago). */
function validar_gasto(array $d): array
{
    $datos = [
        'nombre'      => texto($d, 'nombre'),
        'categoria'   => texto($d, 'categoria'),
        'monto'       => monto_valido($d['monto'] ?? ''),
        'fecha'       => texto($d, 'fecha'),
        'descripcion' => texto($d, 'descripcion'),
        'tipo_pago'   => texto($d, 'tipo_pago') ?: 'Efectivo',   // si no lo mandan, se asume efectivo
    ];
    $errores = [];

    if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 60) {
        $errores[] = 'El nombre es obligatorio (máximo 60 caracteres).';
    }
    if (!in_array($datos['categoria'], CATEGORIAS, true)) {
        $errores[] = 'Elige una categoría de la lista.';
    }
    if ($datos['monto'] === false) {
        $errores[] = 'El monto debe ser un número mayor que cero.';
    }
    if (!fecha_valida($datos['fecha'])) {
        $errores[] = 'La fecha no es válida (usa el formato AAAA-MM-DD).';
    }
    if (mb_strlen($datos['descripcion']) > 200) {
        $errores[] = 'La descripción es muy larga (máximo 200 caracteres).';
    }
    if (!in_array($datos['tipo_pago'], TIPOS_PAGO_GASTO, true)) {
        $errores[] = 'Elige un tipo de pago válido (Débito, Crédito, Efectivo o Transferencia).';
    }

    return ['errores' => $errores, 'datos' => $datos];
}

/**
 * Todos los gastos del usuario, del más reciente al más antiguo.
 * Cada gasto incluye "comprobante_id": el id de su foto (o NULL si no tiene).
 */
function gastos_de(int $uid): array
{
    global $pdo;

    $q = $pdo->prepare(
        'SELECT g.*, (SELECT MAX(c.id) FROM comprobantes c WHERE c.gasto_id = g.id) AS comprobante_id
           FROM gastos g
          WHERE g.usuario_id = :u
          ORDER BY g.fecha DESC, g.id DESC'
    );
    $q->execute([':u' => $uid]);
    return $q->fetchAll();
}

/** Un gasto del usuario (null si no existe o es de otra persona). */
function gasto_por_id(int $uid, int $id): ?array
{
    global $pdo;

    $q = $pdo->prepare(
        'SELECT g.*, (SELECT MAX(c.id) FROM comprobantes c WHERE c.gasto_id = g.id) AS comprobante_id
           FROM gastos g WHERE g.id = :id AND g.usuario_id = :u'
    );
    $q->execute([':id' => $id, ':u' => $uid]);
    return $q->fetch() ?: null;
}

/** Agrega (id = 0) o edita (id > 0) un gasto. Devuelve el id. */
function guardar_gasto(int $uid, array $d, int $id = 0): int
{
    global $pdo;

    if ($id === 0) {
        $q = $pdo->prepare(
            'INSERT INTO gastos (usuario_id, nombre, categoria, monto, fecha, descripcion, tipo_pago)
             VALUES (:u, :nombre, :categoria, :monto, :fecha, :descripcion, :tipo_pago)'
        );
        $q->execute([':u' => $uid, ':nombre' => $d['nombre'], ':categoria' => $d['categoria'],
                     ':monto' => $d['monto'], ':fecha' => $d['fecha'], ':descripcion' => $d['descripcion'],
                     ':tipo_pago' => $d['tipo_pago']]);
        return (int)$pdo->lastInsertId();
    }

    $q = $pdo->prepare(
        'UPDATE gastos SET nombre = :nombre, categoria = :categoria, monto = :monto,
                           fecha = :fecha, descripcion = :descripcion, tipo_pago = :tipo_pago
         WHERE id = :id AND usuario_id = :u'
    );
    $q->execute([':nombre' => $d['nombre'], ':categoria' => $d['categoria'], ':monto' => $d['monto'],
                 ':fecha' => $d['fecha'], ':descripcion' => $d['descripcion'], ':tipo_pago' => $d['tipo_pago'],
                 ':id' => $id, ':u' => $uid]);
    return $id;
}

/** Elimina un gasto del usuario (y las fotos de su comprobante). */
function eliminar_gasto(int $uid, int $id): void
{
    global $pdo;

    borrar_comprobantes($uid, $id);   // primero los archivos .jpg, para no dejar basura en el servidor

    $q = $pdo->prepare('DELETE FROM gastos WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
}


/* ==================================================================
   6. RECURRENTES (pagos semanales, quincenales o mensuales)
   ================================================================== */

/** Valida los datos de un pago recurrente. */
function validar_recurrente(array $d): array
{
    $datos = [
        'nombre'        => texto($d, 'nombre'),
        'frecuencia'    => texto($d, 'frecuencia'),
        'monto'         => monto_valido($d['monto'] ?? ''),
        'proxima_fecha' => texto($d, 'proxima_fecha'),
        'categoria'     => texto($d, 'categoria') ?: 'Servicios',   // "tipo de gasto"
        // Si no mandan el campo, el recordatorio queda activo. Acepta 1/0, true/false, "on".
        'recordatorio'  => array_key_exists('recordatorio', $d)
                           ? (int)filter_var($d['recordatorio'], FILTER_VALIDATE_BOOLEAN) : 1,
    ];
    $errores = [];

    if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 60) {
        $errores[] = 'El nombre es obligatorio (máximo 60 caracteres).';
    }
    if (!in_array($datos['frecuencia'], FRECUENCIAS_PAGO, true)) {
        $errores[] = 'Elige si el pago es semanal, quincenal o mensual.';
    }
    if ($datos['monto'] === false) {
        $errores[] = 'El monto debe ser un número mayor que cero.';
    }
    if (!fecha_valida($datos['proxima_fecha'])) {
        $errores[] = 'La próxima fecha de pago no es válida.';
    }
    if (!in_array($datos['categoria'], CATEGORIAS, true)) {
        $errores[] = 'Elige un tipo de gasto (categoría) de la lista.';
    }

    return ['errores' => $errores, 'datos' => $datos];
}

/** Pagos recurrentes del usuario, el más próximo primero. */
function recurrentes_de(int $uid, int $limite = 0): array
{
    global $pdo;

    $sql = 'SELECT * FROM recurrentes WHERE usuario_id = :u ORDER BY proxima_fecha, id';
    if ($limite > 0) {
        $sql .= ' LIMIT ' . (int)$limite;
    }
    $q = $pdo->prepare($sql);
    $q->execute([':u' => $uid]);
    return $q->fetchAll();
}

/** Un pago recurrente del usuario. */
function recurrente_por_id(int $uid, int $id): ?array
{
    global $pdo;

    $q = $pdo->prepare('SELECT * FROM recurrentes WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
    return $q->fetch() ?: null;
}

/** Agrega (id = 0) o edita (id > 0) un pago recurrente. Devuelve el id. */
function guardar_recurrente(int $uid, array $d, int $id = 0): int
{
    global $pdo;

    if ($id === 0) {
        $q = $pdo->prepare(
            'INSERT INTO recurrentes (usuario_id, nombre, frecuencia, monto, proxima_fecha, categoria, recordatorio)
             VALUES (:u, :nombre, :frecuencia, :monto, :fecha, :categoria, :recordatorio)'
        );
        $q->execute([':u' => $uid, ':nombre' => $d['nombre'], ':frecuencia' => $d['frecuencia'],
                     ':monto' => $d['monto'], ':fecha' => $d['proxima_fecha'],
                     ':categoria' => $d['categoria'], ':recordatorio' => $d['recordatorio']]);
        return (int)$pdo->lastInsertId();
    }

    $q = $pdo->prepare(
        'UPDATE recurrentes SET nombre = :nombre, frecuencia = :frecuencia, monto = :monto,
                                proxima_fecha = :fecha, categoria = :categoria, recordatorio = :recordatorio
         WHERE id = :id AND usuario_id = :u'
    );
    $q->execute([':nombre' => $d['nombre'], ':frecuencia' => $d['frecuencia'], ':monto' => $d['monto'],
                 ':fecha' => $d['proxima_fecha'], ':categoria' => $d['categoria'],
                 ':recordatorio' => $d['recordatorio'], ':id' => $id, ':u' => $uid]);
    return $id;
}

/** Elimina un pago recurrente. */
function eliminar_recurrente(int $uid, int $id): void
{
    global $pdo;

    $q = $pdo->prepare('DELETE FROM recurrentes WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
}

/**
 * Fecha del siguiente pago:
 *   Semanal +7 días, Quincenal +15 días, Mensual +1 mes.
 * En mensual, si el mes siguiente es más corto se usa su último día
 * (31 de enero -> 28 de febrero).
 */
function siguiente_fecha(string $fecha, string $frecuencia): string
{
    $d = new DateTime($fecha);

    if ($frecuencia === 'Semanal') {
        return $d->modify('+7 days')->format('Y-m-d');
    }
    if ($frecuencia === 'Quincenal') {
        return $d->modify('+15 days')->format('Y-m-d');
    }

    $dia = (int)$d->format('j');
    $d->modify('first day of next month');
    $d->setDate((int)$d->format('Y'), (int)$d->format('n'), min($dia, (int)$d->format('t')));
    return $d->format('Y-m-d');
}

/**
 * "Marcar como pagado": registra un GASTO de hoy con el monto y la
 * categoría del pago, y mueve la próxima fecha de pago.
 * Las dos cosas se hacen juntas (transacción): o se guardan las dos o ninguna.
 */
function pagar_recurrente(int $uid, int $id): bool
{
    global $pdo;

    $r = recurrente_por_id($uid, $id);
    if (!$r) {
        return false;
    }

    $pdo->beginTransaction();
    try {
        guardar_gasto($uid, [
            'nombre'      => $r['nombre'],
            'categoria'   => $r['categoria'],
            'monto'       => $r['monto'],
            'fecha'       => date('Y-m-d'),
            'descripcion' => 'Pago recurrente (' . strtolower($r['frecuencia']) . ')',
            'tipo_pago'   => 'Efectivo',
        ]);

        $q = $pdo->prepare('UPDATE recurrentes SET proxima_fecha = :f WHERE id = :id AND usuario_id = :u');
        $q->execute([':f' => siguiente_fecha($r['proxima_fecha'], $r['frecuencia']), ':id' => $id, ':u' => $uid]);

        $pdo->commit();
        return true;
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/**
 * Fechas en que cae un pago recurrente dentro de un rango, contando
 * desde su próxima fecha de pago hacia adelante.
 * Devuelve un arreglo de fechas 'AAAA-MM-DD'.
 */
function fechas_de_pago(array $pago, string $desde, string $hasta): array
{
    $fechas = [];
    $inicio = new DateTime($pago['proxima_fecha']);
    $min    = new DateTime($desde);
    $max    = new DateTime($hasta);

    if ($pago['frecuencia'] === 'Semanal' || $pago['frecuencia'] === 'Quincenal') {
        $paso   = $pago['frecuencia'] === 'Semanal' ? '+7 days' : '+15 days';
        $actual = clone $inicio;
        while ($actual <= $max) {
            if ($actual >= $min) {
                $fechas[] = $actual->format('Y-m-d');
            }
            $actual->modify($paso);
        }
        return $fechas;
    }

    // Mensual: el mismo día de cada mes (ajustado en meses más cortos)
    $dia = (int)$inicio->format('j');
    $mes = new DateTime($inicio->format('Y-m-01'));

    while ($mes <= $max) {
        $dia_real = min($dia, (int)$mes->format('t'));
        $fecha    = new DateTime($mes->format('Y-m-') . sprintf('%02d', $dia_real));

        if ($fecha >= $inicio && $fecha >= $min && $fecha <= $max) {
            $fechas[] = $fecha->format('Y-m-d');
        }
        $mes->modify('+1 month');
    }
    return $fechas;
}


/* ==================================================================
   6B. TARJETAS
   ================================================================== */

/** Valida los datos de una tarjeta. Solo se guardan los ÚLTIMOS 4 dígitos. */
function validar_tarjeta(array $d): array
{
    $datos = [
        'nombre_tarjeta'  => texto($d, 'nombre_tarjeta'),
        'banco'           => texto($d, 'banco'),
        'tipo'            => texto($d, 'tipo'),
        'ultimos_digitos' => texto($d, 'ultimos_digitos'),
        'fecha_corte'     => null,
        'fecha_pago'      => null,
        'color'           => strtoupper(texto($d, 'color')) ?: '#4F46E5',
    ];
    $errores = [];

    if ($datos['nombre_tarjeta'] === '' || mb_strlen($datos['nombre_tarjeta']) > 40) {
        $errores[] = 'El nombre de la tarjeta es obligatorio (máximo 40 caracteres).';
    }
    if ($datos['banco'] === '' || mb_strlen($datos['banco']) > 40) {
        $errores[] = 'El banco es obligatorio (máximo 40 caracteres).';
    }
    if (!in_array($datos['tipo'], TIPOS_TARJETA, true)) {
        $errores[] = 'El tipo de tarjeta debe ser Crédito o Débito.';
    }
    if (!preg_match('/^\d{4}$/', $datos['ultimos_digitos'])) {
        $errores[] = 'Escribe exactamente los últimos 4 dígitos de la tarjeta.';
    }
    if (!preg_match('/^#[0-9A-F]{6}$/', $datos['color'])) {
        $errores[] = 'El color debe tener el formato #RRGGBB.';
    }

    // Las fechas de corte y de pago solo aplican a las tarjetas de crédito
    if ($datos['tipo'] === 'Crédito') {
        foreach (['fecha_corte' => 'de corte', 'fecha_pago' => 'límite de pago'] as $campo => $texto_campo) {
            $valor = texto($d, $campo);
            if (!ctype_digit($valor) || (int)$valor < 1 || (int)$valor > 31) {
                $errores[] = "El día $texto_campo debe ser un número del 1 al 31.";
            } else {
                $datos[$campo] = (int)$valor;
            }
        }
    }

    return ['errores' => $errores, 'datos' => $datos];
}

/** Tarjetas del usuario. */
function tarjetas_de(int $uid): array
{
    global $pdo;

    $q = $pdo->prepare('SELECT * FROM tarjetas WHERE usuario_id = :u ORDER BY nombre_tarjeta, id');
    $q->execute([':u' => $uid]);
    return $q->fetchAll();
}

/** Una tarjeta del usuario. */
function tarjeta_por_id(int $uid, int $id): ?array
{
    global $pdo;

    $q = $pdo->prepare('SELECT * FROM tarjetas WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
    return $q->fetch() ?: null;
}

/** Agrega (id = 0) o edita (id > 0) una tarjeta. Devuelve el id. */
function guardar_tarjeta(int $uid, array $d, int $id = 0): int
{
    global $pdo;

    $params = [':nombre' => $d['nombre_tarjeta'], ':banco' => $d['banco'], ':tipo' => $d['tipo'],
               ':digitos' => $d['ultimos_digitos'], ':corte' => $d['fecha_corte'],
               ':pago' => $d['fecha_pago'], ':color' => $d['color']];

    if ($id === 0) {
        $q = $pdo->prepare(
            'INSERT INTO tarjetas (usuario_id, nombre_tarjeta, banco, tipo, ultimos_digitos, fecha_corte, fecha_pago, color)
             VALUES (:u, :nombre, :banco, :tipo, :digitos, :corte, :pago, :color)'
        );
        $q->execute($params + [':u' => $uid]);
        return (int)$pdo->lastInsertId();
    }

    $q = $pdo->prepare(
        'UPDATE tarjetas SET nombre_tarjeta = :nombre, banco = :banco, tipo = :tipo, ultimos_digitos = :digitos,
                             fecha_corte = :corte, fecha_pago = :pago, color = :color
         WHERE id = :id AND usuario_id = :u'
    );
    $q->execute($params + [':id' => $id, ':u' => $uid]);
    return $id;
}

/** Elimina una tarjeta del usuario. */
function eliminar_tarjeta(int $uid, int $id): void
{
    global $pdo;

    $q = $pdo->prepare('DELETE FROM tarjetas WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
}

/** Fecha 'AAAA-MM-DD' de un día del mes dentro de un mes 'AAAA-MM' (31 en abril -> 30). */
function dia_en_mes(int $dia, string $anio_mes): string
{
    $ultimo = (int)date('t', strtotime($anio_mes . '-01'));
    return sprintf('%s-%02d', $anio_mes, min($dia, $ultimo));
}

/** Próxima vez (hoy o después) que cae un día del mes. */
function proxima_ocurrencia_dia(int $dia, ?string $desde = null): string
{
    $desde = $desde ?? date('Y-m-d');
    $fecha = dia_en_mes($dia, substr($desde, 0, 7));

    if ($fecha < $desde) {   // ya pasó este mes: vamos al siguiente
        $fecha = dia_en_mes($dia, date('Y-m', strtotime(substr($desde, 0, 7) . '-01 +1 month')));
    }
    return $fecha;
}


/* ==================================================================
   6C. COMPROBANTES (fotos de tickets y facturas)
   La imagen se guarda como archivo .jpg en uploads/comprobantes/ y
   en MySQL solo se guarda su ruta.
   ================================================================== */

define('RUTA_COMPROBANTES', __DIR__ . '/../uploads/comprobantes/');
const TAMANO_MAXIMO_IMAGEN = 5 * 1024 * 1024;   // 5 MB

/** Un comprobante del usuario (null si no existe o es de otra persona). */
function comprobante_por_id(int $uid, int $id): ?array
{
    global $pdo;

    $q = $pdo->prepare('SELECT * FROM comprobantes WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
    return $q->fetch() ?: null;
}

/** Borra los comprobantes de un gasto: sus archivos y sus filas. */
function borrar_comprobantes(int $uid, int $gasto_id): void
{
    global $pdo;

    $q = $pdo->prepare('SELECT ruta_imagen FROM comprobantes WHERE gasto_id = :g AND usuario_id = :u');
    $q->execute([':g' => $gasto_id, ':u' => $uid]);

    foreach ($q->fetchAll() as $fila) {
        // basename() evita que una ruta rara en la BD apunte fuera de la carpeta
        $archivo = RUTA_COMPROBANTES . basename($fila['ruta_imagen']);
        if (is_file($archivo)) {
            unlink($archivo);
        }
    }

    $q = $pdo->prepare('DELETE FROM comprobantes WHERE gasto_id = :g AND usuario_id = :u');
    $q->execute([':g' => $gasto_id, ':u' => $uid]);
}

/**
 * Guarda la foto de un gasto (reemplaza la anterior, si había).
 * $archivo es el elemento de $_FILES. Solo acepta imágenes JPG
 * (la app Android las convierte a JPG antes de enviarlas).
 * Devuelve ['errores' => [...], 'id' => id del comprobante].
 */
function guardar_comprobante(int $uid, int $gasto_id, array $archivo): array
{
    global $pdo;

    $errores = [];
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['errores' => ['No se recibió la imagen o es demasiado grande.'], 'id' => 0];
    }
    if ($archivo['size'] > TAMANO_MAXIMO_IMAGEN) {
        return ['errores' => ['La imagen pesa más de 5 MB.'], 'id' => 0];
    }

    // No confiamos en la extensión ni en lo que dice el cliente: leemos la imagen de verdad
    $info = @getimagesize($archivo['tmp_name']);
    if (!$info || $info[2] !== IMAGETYPE_JPEG) {
        return ['errores' => ['Solo se aceptan imágenes en formato JPG.'], 'id' => 0];
    }

    if (!is_dir(RUTA_COMPROBANTES)) {
        mkdir(RUTA_COMPROBANTES, 0755, true);
    }

    // Nombre aleatorio: nadie puede adivinar la ruta de otra persona
    $nombre  = $uid . '_' . $gasto_id . '_' . bin2hex(random_bytes(8)) . '.jpg';
    $destino = RUTA_COMPROBANTES . $nombre;

    // Si GD está activo, la imagen se vuelve a guardar: elimina datos ocultos (EXIF, código escondido)
    $guardada = false;
    if (function_exists('imagecreatefromjpeg')) {
        $img = @imagecreatefromjpeg($archivo['tmp_name']);
        if ($img) {
            $guardada = imagejpeg($img, $destino, 85);
            imagedestroy($img);
        }
    } else {
        $guardada = copy($archivo['tmp_name'], $destino);
    }
    if (!$guardada) {
        return ['errores' => ['No se pudo guardar la imagen.'], 'id' => 0];
    }

    borrar_comprobantes($uid, $gasto_id);   // un solo comprobante por gasto

    $q = $pdo->prepare('INSERT INTO comprobantes (usuario_id, gasto_id, ruta_imagen) VALUES (:u, :g, :r)');
    $q->execute([':u' => $uid, ':g' => $gasto_id, ':r' => 'uploads/comprobantes/' . $nombre]);

    return ['errores' => $errores, 'id' => (int)$pdo->lastInsertId()];
}

/** Envía la imagen de un comprobante al navegador o a la app. */
function enviar_comprobante(array $comprobante): void
{
    $archivo = RUTA_COMPROBANTES . basename($comprobante['ruta_imagen']);

    if (!is_file($archivo)) {
        http_response_code(404);
        exit('La imagen ya no existe.');
    }

    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($archivo));
    header('Cache-Control: private, max-age=3600');
    readfile($archivo);
    exit;
}


/* ==================================================================
   7. TOTALES, REPORTES Y CALENDARIO
   ================================================================== */

/**
 * Suma los montos de 'ingresos' o 'gastos' del usuario.
 * Opcionalmente solo entre dos fechas (para "este mes").
 */
function total_de(string $tabla, int $uid, ?string $desde = null, ?string $hasta = null): float
{
    global $pdo;

    // El nombre de la tabla no puede ir como parámetro, así que solo permitimos estos dos
    if (!in_array($tabla, ['ingresos', 'gastos'], true)) {
        throw new InvalidArgumentException('Tabla no permitida');
    }

    $sql    = "SELECT COALESCE(SUM(monto), 0) FROM $tabla WHERE usuario_id = :u";
    $params = [':u' => $uid];

    if ($desde !== null && $hasta !== null) {
        $sql .= ' AND fecha BETWEEN :desde AND :hasta';
        $params[':desde'] = $desde;
        $params[':hasta'] = $hasta;
    }

    $q = $pdo->prepare($sql);
    $q->execute($params);
    return (float)$q->fetchColumn();
}

/** Total gastado por categoría. Incluye todas las categorías (aunque estén en 0). */
function gastos_por_categoria(int $uid): array
{
    global $pdo;

    $resultado = array_fill_keys(CATEGORIAS, 0.0);

    $q = $pdo->prepare('SELECT categoria, SUM(monto) AS total FROM gastos WHERE usuario_id = :u GROUP BY categoria');
    $q->execute([':u' => $uid]);

    foreach ($q->fetchAll() as $fila) {
        $cat = array_key_exists($fila['categoria'], $resultado) ? $fila['categoria'] : 'Otros';
        $resultado[$cat] += (float)$fila['total'];
    }
    return $resultado;
}

/**
 * Historial de movimientos: ingresos y gastos juntos, del más reciente al más antiguo.
 * Los tres filtros del buscador son opcionales:
 *   $q = parte del nombre, $categoria = categoría exacta ('Ingreso' para ingresos), $fecha = día exacto.
 */
function movimientos(int $uid, string $q = '', string $categoria = '', string $fecha = '', int $limite = 0): array
{
    global $pdo;

    // UNION ALL pega las filas de las dos tablas en una sola lista
    $sql = "SELECT * FROM (
                SELECT id, 'Ingreso' AS tipo, nombre, 'Ingreso' AS categoria, monto, fecha
                  FROM ingresos WHERE usuario_id = :u1
                UNION ALL
                SELECT id, 'Gasto', nombre, categoria, monto, fecha
                  FROM gastos WHERE usuario_id = :u2
            ) AS m WHERE 1 = 1";
    $params = [':u1' => $uid, ':u2' => $uid];

    if ($q !== '') {
        $sql .= ' AND nombre LIKE :q';
        $params[':q'] = '%' . addcslashes($q, '%_\\') . '%';
    }
    if ($categoria !== '') {
        $sql .= ' AND categoria = :categoria';
        $params[':categoria'] = $categoria;
    }
    if ($fecha !== '') {
        $sql .= ' AND fecha = :fecha';
        $params[':fecha'] = $fecha;
    }

    $sql .= ' ORDER BY fecha DESC, tipo, id DESC';
    if ($limite > 0) {
        $sql .= ' LIMIT ' . (int)$limite;
    }

    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/**
 * Todos los eventos de un mes para el calendario, agrupados por fecha:
 *   ['2026-11-17' => [ ['tipo' => 'gasto', 'nombre' => ..., 'monto' => ..., 'detalle' => ..., 'pendiente' => false], ... ]]
 * Tipos: ingreso, gasto, recurrente, tarjeta (corte y pago).
 * Los recurrentes y las tarjetas son pagos "pendientes" (todavía no son gastos).
 */
function eventos_del_mes(int $uid, string $mes): array
{
    global $pdo;

    $desde   = $mes . '-01';
    $hasta   = date('Y-m-t', strtotime($desde));
    $eventos = [];

    $q = $pdo->prepare('SELECT nombre, monto, fecha, frecuencia FROM ingresos WHERE usuario_id = :u AND fecha BETWEEN :d AND :h');
    $q->execute([':u' => $uid, ':d' => $desde, ':h' => $hasta]);
    foreach ($q->fetchAll() as $i) {
        $eventos[$i['fecha']][] = ['tipo' => 'ingreso', 'nombre' => $i['nombre'], 'monto' => (float)$i['monto'],
                                   'detalle' => 'Ingreso · ' . $i['frecuencia'], 'pendiente' => false];
    }

    $q = $pdo->prepare('SELECT nombre, categoria, tipo_pago, monto, fecha FROM gastos WHERE usuario_id = :u AND fecha BETWEEN :d AND :h');
    $q->execute([':u' => $uid, ':d' => $desde, ':h' => $hasta]);
    foreach ($q->fetchAll() as $g) {
        $eventos[$g['fecha']][] = ['tipo' => 'gasto', 'nombre' => $g['nombre'], 'monto' => (float)$g['monto'],
                                   'detalle' => $g['categoria'] . ' · ' . $g['tipo_pago'], 'pendiente' => false];
    }

    // Un pago recurrente puede caer varias veces en el mismo mes
    foreach (recurrentes_de($uid) as $r) {
        foreach (fechas_de_pago($r, $desde, $hasta) as $fecha) {
            $eventos[$fecha][] = ['tipo' => 'recurrente', 'nombre' => $r['nombre'], 'monto' => (float)$r['monto'],
                                  'detalle' => 'Pago ' . strtolower($r['frecuencia']), 'pendiente' => true];
        }
    }

    // Tarjetas de crédito: día de corte y día límite de pago de cada mes
    foreach (tarjetas_de($uid) as $t) {
        if ($t['tipo'] !== 'Crédito') {
            continue;
        }
        if ($t['fecha_corte']) {
            $eventos[dia_en_mes((int)$t['fecha_corte'], $mes)][] = [
                'tipo' => 'tarjeta', 'nombre' => 'Corte: ' . $t['nombre_tarjeta'], 'monto' => 0.0,
                'detalle' => 'Fecha de corte · ' . $t['banco'], 'pendiente' => false];
        }
        if ($t['fecha_pago']) {
            $eventos[dia_en_mes((int)$t['fecha_pago'], $mes)][] = [
                'tipo' => 'tarjeta', 'nombre' => 'Pago: ' . $t['nombre_tarjeta'], 'monto' => 0.0,
                'detalle' => 'Fecha límite de pago · ' . $t['banco'], 'pendiente' => true];
        }
    }

    return $eventos;
}


/* ==================================================================
   7B. REPORTES Y ALERTAS
   ================================================================== */

// Un gasto "hormiga" es una compra pequeña (hasta este monto) que se repite
const GASTO_HORMIGA_MAX       = 100;
const GASTO_HORMIGA_MIN_VECES = 3;

/** Ingresos y gastos de los últimos 12 meses: [ ['mes' => '2026-11', 'ingresos' => 0, 'gastos' => 0], ... ] */
function historial_mensual(int $uid): array
{
    global $pdo;

    $meses = [];
    for ($i = 11; $i >= 0; $i--) {
        $mes         = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
        $meses[$mes] = ['mes' => $mes, 'ingresos' => 0.0, 'gastos' => 0.0];
    }
    $desde = array_key_first($meses) . '-01';

    foreach (['ingresos', 'gastos'] as $tabla) {   // nombres fijos: no vienen del usuario
        $q = $pdo->prepare("SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes, SUM(monto) AS total
                              FROM $tabla WHERE usuario_id = :u AND fecha >= :d GROUP BY mes");
        $q->execute([':u' => $uid, ':d' => $desde]);
        foreach ($q->fetchAll() as $fila) {
            if (isset($meses[$fila['mes']])) {
                $meses[$fila['mes']][$tabla] = (float)$fila['total'];
            }
        }
    }
    return array_values($meses);
}

/** Ingresos y gastos de cada año con movimientos: [ ['anio' => 2026, 'ingresos' => ..., 'gastos' => ...], ... ] */
function historial_anual(int $uid): array
{
    global $pdo;

    $anios = [];
    foreach (['ingresos', 'gastos'] as $tabla) {
        $q = $pdo->prepare("SELECT YEAR(fecha) AS anio, SUM(monto) AS total FROM $tabla WHERE usuario_id = :u GROUP BY anio");
        $q->execute([':u' => $uid]);
        foreach ($q->fetchAll() as $fila) {
            $a = (int)$fila['anio'];
            $anios[$a] = $anios[$a] ?? ['anio' => $a, 'ingresos' => 0.0, 'gastos' => 0.0];
            $anios[$a][$tabla] = (float)$fila['total'];
        }
    }
    ksort($anios);
    return array_values($anios);
}

/**
 * Alertas y advertencias del usuario:
 *  - sobreendeudamiento: los gastos superan a los ingresos
 *  - poco dinero:        el saldo es menos del 20% de los ingresos
 *  - presupuesto:        los gastos del mes llegan al 90% de los ingresos del mes
 *  - gastos hormiga:     varias compras pequeñas en el mes
 * Cada alerta: ['tipo' => ..., 'nivel' => 'peligro' | 'aviso', 'mensaje' => ...]
 */
function alertas_de(int $uid): array
{
    global $pdo;

    $alertas        = [];
    $total_ingresos = total_de('ingresos', $uid);
    $total_gastos   = total_de('gastos', $uid);
    $saldo          = $total_ingresos - $total_gastos;

    // 1. Sobreendeudamiento
    if ($total_gastos > $total_ingresos) {
        $alertas[] = ['tipo' => 'sobreendeudamiento', 'nivel' => 'peligro',
                      'mensaje' => 'Tus gastos actuales superan tus ingresos.'];
    } elseif ($total_ingresos > 0 && $saldo < $total_ingresos * 0.20) {
        // 2. Poco dinero (solo si no hay deuda: ya se avisó arriba)
        $alertas[] = ['tipo' => 'poco_dinero', 'nivel' => 'aviso',
                      'mensaje' => 'Tu saldo disponible es menor al 20% de tus ingresos.'];
    }

    // 3. Presupuesto del mes = lo que ingresó este mes
    $desde = date('Y-m-01');
    $hasta = date('Y-m-t');
    $ingresos_mes = total_de('ingresos', $uid, $desde, $hasta);
    $gastos_mes   = total_de('gastos', $uid, $desde, $hasta);

    if ($ingresos_mes > 0 && $gastos_mes >= $ingresos_mes * 0.90) {
        $porcentaje = (int)round($gastos_mes / $ingresos_mes * 100);
        $alertas[]  = ['tipo' => 'presupuesto', 'nivel' => $porcentaje >= 100 ? 'peligro' : 'aviso',
                       'mensaje' => $porcentaje >= 100
                           ? "Has superado tu presupuesto mensual ($porcentaje%)."
                           : "Has utilizado el $porcentaje% de tu presupuesto mensual."];
    }

    // 4. Gastos hormiga: compras de hasta $100, tres o más veces en el mes
    $q = $pdo->prepare('SELECT COUNT(*) AS veces, COALESCE(SUM(monto), 0) AS total
                          FROM gastos WHERE usuario_id = :u AND fecha BETWEEN :d AND :h AND monto <= :max');
    $q->execute([':u' => $uid, ':d' => $desde, ':h' => $hasta, ':max' => GASTO_HORMIGA_MAX]);
    $hormiga = $q->fetch();

    if ((int)$hormiga['veces'] >= GASTO_HORMIGA_MIN_VECES) {
        $alertas[] = ['tipo' => 'gastos_hormiga', 'nivel' => 'aviso',
                      'mensaje' => 'Detectamos posibles gastos hormiga por un total de '
                                   . dinero($hormiga['total']) . ' este mes.'];
    }

    return $alertas;
}

/** Todo lo que necesitan el dashboard y los reportes (de la app y de la web). */
function reporte_completo(int $uid): array
{
    $ingresos = total_de('ingresos', $uid);
    $gastos   = total_de('gastos', $uid);

    return [
        'total_ingresos' => $ingresos,
        'total_gastos'   => $gastos,
        'balance'        => $ingresos - $gastos,
        // Porcentaje de lo ingresado que NO se ha gastado (puede ser negativo)
        'ahorro_pct'     => $ingresos > 0 ? round(($ingresos - $gastos) / $ingresos * 100, 1) : 0.0,
        'por_categoria'  => gastos_por_categoria($uid),
        'mensual'        => historial_mensual($uid),
        'anual'          => historial_anual($uid),
        'ultimos'        => normalizar(movimientos($uid, '', '', '', 5)),
        'proximos'       => normalizar(recurrentes_de($uid, 5)),
        'alertas'        => alertas_de($uid),
    ];
}


/* ==================================================================
   8. AYUDAS PARA LA API (Android)
   ------------------------------------------------------------------
   Cómo funciona la sesión en la API:
    1. La app llama a api/login.php con usuario y contraseña.
    2. PHP crea una sesión y responde con un "token" (el id de esa sesión).
    3. En las demás peticiones la app manda ese token en el encabezado
         Authorization: Bearer <token>
       y PHP recupera la sesión con él. Así la app no necesita manejar cookies.
   ================================================================== */

/**
 * Primera línea de cada endpoint: fija el método permitido (GET o POST)
 * y asegura que CUALQUIER error inesperado se responda en JSON
 * (sin mostrar detalles técnicos al exterior).
 */
function api_iniciar(string $metodo): void
{
    ini_set('display_errors', '0');

    set_exception_handler(function (Throwable $ex) {
        error_log('API: ' . $ex->getMessage());   // el detalle queda solo en el log del servidor
        api_responder(500, false, 'Error interno del servidor.');
    });

    api_requerir_metodo($metodo);
}

/** Envía una respuesta JSON y termina. Siempre lleva "ok" y "mensaje". */
function api_responder(int $codigo, bool $ok, string $mensaje, array $extra = []): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok, 'mensaje' => $mensaje] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Cada endpoint declara qué método HTTP acepta (GET o POST). */
function api_requerir_metodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        header('Allow: ' . $metodo);
        api_responder(405, false, "Este endpoint solo acepta $metodo.");
    }
}

/** Datos que manda la app: acepta JSON en el cuerpo o un formulario normal. */
function api_entrada(): array
{
    $json = json_decode((string)file_get_contents('php://input'), true);
    return array_merge($_GET, $_POST, is_array($json) ? $json : []);
}

/** Configura PHP para que la sesión viaje por token y no por cookie. */
function api_configurar_sesion(): void
{
    ini_set('session.use_cookies', '0');          // no usamos cookies
    ini_set('session.use_strict_mode', '1');      // rechaza ids de sesión inventados
    ini_set('session.gc_maxlifetime', '604800');  // la sesión dura 7 días sin usarse
}

/** Crea una sesión nueva para el usuario y devuelve su token. */
function api_iniciar_sesion(array $usuario): string
{
    api_configurar_sesion();
    session_start();
    $_SESSION['usuario_id'] = (int)$usuario['id'];
    return session_id();
}

/**
 * Exige que la petición traiga un token válido.
 * Devuelve el id del usuario; si no, responde 401 y termina.
 */
function api_requerir_sesion(): int
{
    $token = '';
    if (preg_match('/^Bearer\s+(\S+)$/i', $_SERVER['HTTP_AUTHORIZATION'] ?? '', $m)) {
        $token = $m[1];
    }

    if (!preg_match('/^[A-Za-z0-9,-]{20,128}$/', $token)) {
        api_responder(401, false, 'Falta el token. Inicia sesión primero.');
    }

    api_configurar_sesion();
    session_id($token);
    session_start();

    if (empty($_SESSION['usuario_id'])) {
        session_unset();
        session_destroy();
        api_responder(401, false, 'Sesión no válida o expirada. Inicia sesión de nuevo.');
    }
    return (int)$_SESSION['usuario_id'];
}
