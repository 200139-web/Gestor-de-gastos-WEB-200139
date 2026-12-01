<?php
/**
 * includes/gamificacion.php
 * ------------------------------------------------------------------
 * MÓDULO DE GAMIFICACIÓN FINANCIERA ("Pesoberto", el árbol financiero).
 * Lo usan la página web Y la API de Android, así que las reglas están
 * escritas UNA sola vez y los dos muestran exactamente lo mismo.
 *
 * Idea clave: nada se calcula en el teléfono ni en el navegador.
 * Cada vez que se consulta, gam_estado() lee los ingresos, gastos,
 * recurrentes y metas de MySQL, vuelve a calcular todo, desbloquea los
 * logros que ya se cumplieron y guarda el resultado en tabla_arbol.
 * Por eso web y app siempre están sincronizadas.
 *
 * Secciones:
 *   1. Constantes (niveles, estados, textos)
 *   2. Metas de ahorro
 *   3. Cálculo del estado (logros, salud, puntos, niveles)
 *   4. Imagen del árbol (SVG para la web)
 *
 * Requiere conexion.php y funciones.php ya incluidos.
 * ------------------------------------------------------------------
 */

/* ==================================================================
   1. CONSTANTES
   ================================================================== */

// Niveles del árbol según el dinero ahorrado (ingresos - gastos): [nivel, nombre, emoji, ahorro mínimo]
const ARBOL_NIVELES = [
    [1, 'Semilla',      '🌱',   0],
    [2, 'Brote',        '🌿',   500],
    [3, 'Planta',       '🪴',   1500],
    [4, 'Árbol Joven',  '🌳',   5000],
    [5, 'Árbol Adulto', '🌳✨', 10000],
    [6, 'Árbol Dorado', '🌳🏆', 20000],
];

// Niveles financieros del usuario según su experiencia: [nivel, nombre, experiencia mínima]
const NIVELES_FINANCIEROS = [
    [1, 'Gastador',           0],
    [2, 'Organizado',         150],
    [3, 'Ahorrador',          500],
    [4, 'Planificador',       1200],
    [5, 'Experto Financiero', 2500],
    [6, 'Maestro Financiero', 4500],
];

const TIPOS_META    = ['Semanal', 'Quincenal', 'Mensual'];
const PUNTOS_META   = 100;   // puntos que da cada meta completada
const SALUD_BASE    = 70;    // salud de un usuario nuevo

/** Estado del árbol según su salud (0 a 100). */
function gam_estado_salud(int $salud): array
{
    if ($salud >= 90) return ['clave' => 'feliz',       'nombre' => 'Feliz',       'emoji' => '😄', 'imagen' => 'feliz'];
    if ($salud >= 70) return ['clave' => 'sano',        'nombre' => 'Sano',        'emoji' => '🙂', 'imagen' => 'normal'];
    if ($salud >= 50) return ['clave' => 'preocupado',  'nombre' => 'Preocupado',  'emoji' => '😟', 'imagen' => 'triste'];
    if ($salud >= 20) return ['clave' => 'enfermo',     'nombre' => 'Enfermo',     'emoji' => '🤒', 'imagen' => 'enfermo'];
    return                   ['clave' => 'marchito',    'nombre' => 'Marchito',    'emoji' => '💀', 'imagen' => 'seco'];
}

/** Mensaje motivacional según el estado del árbol. */
function gam_mensaje(string $estado, bool $gasta_de_mas): string
{
    if ($gasta_de_mas && in_array($estado, ['preocupado', 'enfermo', 'marchito'], true)) {
        return 'Has gastado más de lo recomendado. ¡Tu árbol lo siente!';
    }
    switch ($estado) {
        case 'feliz':      return '¡Excelente trabajo! Tu árbol está creciendo.';
        case 'sano':       return 'Vas bien. Sigue registrando y ahorrando.';
        case 'preocupado': return 'Tu árbol necesita más ahorro.';
        case 'enfermo':    return 'Tu árbol está enfermo. Reduce gastos y registra tus ingresos.';
        default:           return '¡Tu árbol está seco! Ahorra y cumple metas para revivirlo.';
    }
}


/* ==================================================================
   2. METAS DE AHORRO
   ================================================================== */

/** Valida los datos de una meta (nombre, descripción, objetivo, tipo y fecha límite). */
function validar_meta(array $d): array
{
    $datos = [
        'nombre'         => texto($d, 'nombre'),
        'descripcion'    => texto($d, 'descripcion'),
        'monto_objetivo' => monto_valido($d['monto_objetivo'] ?? ''),
        'tipo'           => texto($d, 'tipo'),
        'fecha_limite'   => texto($d, 'fecha_limite'),
    ];
    $errores = [];

    if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 60) {
        $errores[] = 'El nombre de la meta es obligatorio (máximo 60 caracteres).';
    }
    if (mb_strlen($datos['descripcion']) > 200) {
        $errores[] = 'La descripción es muy larga (máximo 200 caracteres).';
    }
    if ($datos['monto_objetivo'] === false) {
        $errores[] = 'El monto objetivo debe ser un número mayor que cero.';
    }
    if (!in_array($datos['tipo'], TIPOS_META, true)) {
        $errores[] = 'Elige un tipo de meta (Semanal, Quincenal o Mensual).';
    }
    if (!fecha_valida($datos['fecha_limite'])) {
        $errores[] = 'La fecha límite no es válida (usa el formato AAAA-MM-DD).';
    }

    return ['errores' => $errores, 'datos' => $datos];
}

/** Convierte tipos (ids, montos, banderas) y agrega el porcentaje de progreso. */
function metas_normalizar(array $filas): array
{
    foreach ($filas as &$m) {
        $m['id']             = (int)$m['id'];
        $m['monto_objetivo'] = (float)$m['monto_objetivo'];
        $m['monto_actual']   = (float)$m['monto_actual'];
        $m['completada']     = (bool)$m['completada'];
        $m['progreso']       = $m['monto_objetivo'] > 0
            ? (int)min(100, floor($m['monto_actual'] / $m['monto_objetivo'] * 100)) : 0;
        unset($m['usuario_id']);
    }
    return $filas;
}

/** Metas del usuario: primero las activas (la que vence antes arriba), luego las completadas. */
function metas_de(int $uid): array
{
    global $pdo;

    $q = $pdo->prepare('SELECT * FROM tabla_metas WHERE usuario_id = :u ORDER BY completada, fecha_limite, id');
    $q->execute([':u' => $uid]);
    return $q->fetchAll();
}

/** Una meta del usuario (o null si no existe o es de otro usuario). */
function meta_por_id(int $uid, int $id): ?array
{
    global $pdo;

    $q = $pdo->prepare('SELECT * FROM tabla_metas WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
    return $q->fetch() ?: null;
}

/** Agrega (id = 0) o edita (id > 0) una meta. Al editar se conserva lo ya ahorrado. */
function guardar_meta(int $uid, array $d, int $id = 0): int
{
    global $pdo;

    if ($id === 0) {
        $q = $pdo->prepare(
            'INSERT INTO tabla_metas (usuario_id, nombre, descripcion, monto_objetivo, tipo, fecha_limite)
             VALUES (:u, :nombre, :descripcion, :objetivo, :tipo, :fecha)'
        );
        $q->execute([':u' => $uid, ':nombre' => $d['nombre'], ':descripcion' => $d['descripcion'],
                     ':objetivo' => $d['monto_objetivo'], ':tipo' => $d['tipo'], ':fecha' => $d['fecha_limite']]);
        return (int)$pdo->lastInsertId();
    }

    // La meta queda completada solo si lo ahorrado ya alcanza el nuevo objetivo
    $q = $pdo->prepare(
        'UPDATE tabla_metas SET nombre = :nombre, descripcion = :descripcion, monto_objetivo = :objetivo,
                                tipo = :tipo, fecha_limite = :fecha,
                                completada = (monto_actual >= :objetivo2)
         WHERE id = :id AND usuario_id = :u'
    );
    $q->execute([':nombre' => $d['nombre'], ':descripcion' => $d['descripcion'],
                 ':objetivo' => $d['monto_objetivo'], ':objetivo2' => $d['monto_objetivo'],
                 ':tipo' => $d['tipo'], ':fecha' => $d['fecha_limite'], ':id' => $id, ':u' => $uid]);
    return $id;
}

/** Elimina una meta. */
function eliminar_meta(int $uid, int $id): void
{
    global $pdo;

    $q = $pdo->prepare('DELETE FROM tabla_metas WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);
}

/**
 * Suma un abono a la meta. Devuelve true si con este abono la meta se COMPLETÓ
 * (para mostrar la celebración una sola vez).
 */
function abonar_meta(int $uid, int $id, float $monto): bool
{
    global $pdo;

    $antes = meta_por_id($uid, $id);

    // Primero se suma el abono y luego se revisa si ya alcanzó el objetivo (dos pasos para no confundir al motor)
    $q = $pdo->prepare('UPDATE tabla_metas SET monto_actual = monto_actual + :m WHERE id = :id AND usuario_id = :u');
    $q->execute([':m' => $monto, ':id' => $id, ':u' => $uid]);

    $q = $pdo->prepare('UPDATE tabla_metas SET completada = (monto_actual >= monto_objetivo) WHERE id = :id AND usuario_id = :u');
    $q->execute([':id' => $id, ':u' => $uid]);

    $despues = meta_por_id($uid, $id);
    return $antes && $despues && !(int)$antes['completada'] && (int)$despues['completada'] === 1;
}


/* ==================================================================
   3. CÁLCULO DEL ESTADO
   ================================================================== */

/** Días entre dos fechas AAAA-MM-DD (b - a). */
function gam_dias(string $a, string $b): int
{
    return (int)round((strtotime($b) - strtotime($a)) / 86400);
}

/**
 * Junta de MySQL todos los datos que usan los logros y la salud.
 */
function gam_datos(int $uid): array
{
    global $pdo;

    $hoy = date('Y-m-d');
    $d   = [];

    $d['ingresos_total'] = total_de('ingresos', $uid);
    $d['gastos_total']   = total_de('gastos', $uid);
    $d['ahorro']         = max(0, (int)floor($d['ingresos_total'] - $d['gastos_total']));
    $d['ingresos_mes']   = total_de('ingresos', $uid, date('Y-m-01'), date('Y-m-t'));
    $d['gastos_mes']     = total_de('gastos', $uid, date('Y-m-01'), date('Y-m-t'));

    // Fechas con movimientos (ingresos o gastos), una vez cada día
    $q = $pdo->prepare('SELECT fecha FROM ingresos WHERE usuario_id = :u
                        UNION SELECT fecha FROM gastos WHERE usuario_id = :u2 ORDER BY fecha');
    $q->execute([':u' => $uid, ':u2' => $uid]);
    $fechas = $q->fetchAll(PDO::FETCH_COLUMN);

    $d['tiene_movimientos'] = !empty($fechas);
    $d['primera_fecha']     = $fechas ? $fechas[0] : null;

    // Racha más larga de días seguidos con movimientos
    $racha = 0;
    $mejor = 0;
    $previa = null;
    foreach ($fechas as $f) {
        $racha = ($previa !== null && gam_dias($previa, $f) === 1) ? $racha + 1 : 1;
        $mejor = max($mejor, $racha);
        $previa = $f;
    }
    $d['racha_max'] = $mejor;

    // Días sin registrar nada (solo cuenta si ya tiene movimientos)
    $ultima = null;
    foreach ($fechas as $f) {
        if ($f <= $hoy) $ultima = $f;
    }
    $d['dias_sin_registrar'] = $ultima !== null ? max(0, gam_dias($ultima, $hoy)) : 0;

    // Gastos hormiga: compras de hasta GASTO_HORMIGA_MAX
    $q = $pdo->prepare('SELECT COUNT(*) FROM gastos WHERE usuario_id = :u AND monto <= :max AND fecha BETWEEN :d AND :h');
    $q->execute([':u' => $uid, ':max' => GASTO_HORMIGA_MAX, ':d' => date('Y-m-d', strtotime('-29 days')), ':h' => $hoy]);
    $d['hormiga_30d'] = (int)$q->fetchColumn();

    $q = $pdo->prepare('SELECT MAX(fecha) FROM gastos WHERE usuario_id = :u AND monto <= :max AND fecha <= :h');
    $q->execute([':u' => $uid, ':max' => GASTO_HORMIGA_MAX, ':h' => $hoy]);
    $ultima_hormiga = $q->fetchColumn();

    // Días limpios: desde el último gasto hormiga (o desde el primer movimiento si nunca hubo)
    if ($ultima_hormiga) {
        $d['dias_sin_hormiga'] = max(0, gam_dias($ultima_hormiga, $hoy));
    } elseif ($d['primera_fecha']) {
        $d['dias_sin_hormiga'] = max(0, gam_dias($d['primera_fecha'], $hoy));
    } else {
        $d['dias_sin_hormiga'] = 0;
    }

    // Pagos recurrentes atrasados
    $q = $pdo->prepare('SELECT COUNT(*) FROM recurrentes WHERE usuario_id = :u AND proxima_fecha < :h');
    $q->execute([':u' => $uid, ':h' => $hoy]);
    $d['vencidos'] = (int)$q->fetchColumn();

    // Metas completadas
    $q = $pdo->prepare('SELECT tipo, COUNT(*) AS n FROM tabla_metas WHERE usuario_id = :u AND completada = 1 GROUP BY tipo');
    $q->execute([':u' => $uid]);
    $d['metas_completadas'] = 0;
    $d['semanales'] = 0;
    $d['mensuales'] = 0;
    foreach ($q->fetchAll() as $f) {
        $d['metas_completadas'] += (int)$f['n'];
        if ($f['tipo'] === 'Semanal') $d['semanales'] = (int)$f['n'];
        if ($f['tipo'] === 'Mensual') $d['mensuales'] = (int)$f['n'];
    }

    // Cliente responsable: en cada uno de los 3 meses anteriores, un gasto llamado "...tarjeta..."
    // registrado a más tardar el día de pago de la tarjeta de crédito (el día de pago más alto).
    $q = $pdo->prepare("SELECT MAX(fecha_pago) FROM tarjetas WHERE usuario_id = :u AND tipo = 'Crédito' AND fecha_pago IS NOT NULL");
    $q->execute([':u' => $uid]);
    $dia_pago = (int)$q->fetchColumn();

    $d['meses_tarjeta_ok'] = 0;
    if ($dia_pago > 0) {
        for ($i = 1; $i <= 3; $i++) {
            $inicio = date('Y-m-01', strtotime("first day of -$i month"));
            $fin    = date('Y-m-t', strtotime($inicio));
            $q = $pdo->prepare("SELECT COUNT(*) FROM gastos WHERE usuario_id = :u AND nombre LIKE '%tarjeta%'
                                AND fecha BETWEEN :d AND :h AND DAY(fecha) <= :dia");
            $q->execute([':u' => $uid, ':d' => $inicio, ':h' => $fin, ':dia' => $dia_pago]);
            if ((int)$q->fetchColumn() > 0) $d['meses_tarjeta_ok']++;
        }
    }

    return $d;
}

/**
 * Salud del árbol (0 a 100) y la lista de motivos que la subieron o bajaron.
 * Empieza en SALUD_BASE y suma/resta según los hábitos del usuario.
 */
function gam_salud(array $d): array
{
    $salud   = SALUD_BASE;
    $motivos = [];
    $sumar = function (int $puntos, string $texto) use (&$salud, &$motivos) {
        if ($puntos === 0) return;
        $salud    += $puntos;
        $motivos[] = ($puntos > 0 ? '+' : '') . $puntos . '%  ' . $texto;
    };

    if ($d['ingresos_mes'] > 0) {
        $sumar(10, 'Registraste ingresos este mes.');
        if ($d['gastos_mes'] <= $d['ingresos_mes']) {
            $sumar(15, 'Tus gastos están por debajo de tus ingresos.');
        }
    }
    if ($d['gastos_mes'] > $d['ingresos_mes']) {
        $sumar(-20, 'Tienes más gastos que ingresos este mes.');
    }
    $sumar(min(15, intdiv($d['ahorro'], 500)), 'Dinero ahorrado.');

    if ($d['hormiga_30d'] > 0) {
        $sumar(-min(20, $d['hormiga_30d'] * 4), 'Gastos hormiga en los últimos 30 días (' . $d['hormiga_30d'] . ').');
    } elseif ($d['tiene_movimientos']) {
        $sumar(5, 'Sin gastos hormiga en los últimos 30 días.');
    }
    if ($d['vencidos'] > 0) {
        $sumar(-min(16, $d['vencidos'] * 8), 'Pagos recurrentes atrasados (' . $d['vencidos'] . ').');
    }
    if ($d['tiene_movimientos'] && $d['dias_sin_registrar'] >= 3) {
        $sumar(-min(20, ($d['dias_sin_registrar'] - 2) * 3), $d['dias_sin_registrar'] . ' días sin registrar movimientos.');
    }
    $sumar(min(15, $d['metas_completadas'] * 5), 'Metas completadas.');

    return ['salud' => max(0, min(100, $salud)), 'motivos' => $motivos];
}

/**
 * Función principal. Calcula TODO el estado gamificado del usuario, desbloquea los logros
 * nuevos, guarda el árbol en tabla_arbol y devuelve un arreglo listo para JSON/HTML.
 */
function gam_estado(int $uid): array
{
    global $pdo;

    $d = gam_datos($uid);

    // --- Logros: catálogo y los ya desbloqueados ---
    $catalogo = $pdo->query('SELECT * FROM tabla_logros ORDER BY id')->fetchAll();

    $q = $pdo->prepare('SELECT logro_id, fecha_desbloqueo FROM tabla_usuario_logros WHERE usuario_id = :u');
    $q->execute([':u' => $uid]);
    $desbloqueados = [];                       // logro_id => fecha
    foreach ($q->fetchAll() as $f) {
        $desbloqueados[(int)$f['logro_id']] = $f['fecha_desbloqueo'];
    }

    // Condición y avance (0 a 100) de cada logro
    $pct = fn($valor, $meta) => (int)max(0, min(100, floor($valor / $meta * 100)));
    $reglas = [
        'primer_movimiento'   => [$d['tiene_movimientos'],              $d['tiene_movimientos'] ? 100 : 0],
        'ahorrador_novato'    => [$d['ahorro'] >= 500,                  $pct($d['ahorro'], 500)],
        'ahorrador_pro'       => [$d['ahorro'] >= 5000,                 $pct($d['ahorro'], 5000)],
        'maestro_ahorro'      => [$d['ahorro'] >= 20000,                $pct($d['ahorro'], 20000)],
        'cazador_hormiga'     => [$d['dias_sin_hormiga'] >= 30,         $pct($d['dias_sin_hormiga'], 30)],
        'organizado'          => [$d['racha_max'] >= 30,                $pct($d['racha_max'], 30)],
        'cliente_responsable' => [$d['meses_tarjeta_ok'] >= 3,          $pct($d['meses_tarjeta_ok'], 3)],
        'constante'           => [$d['semanales'] >= 4,                 $pct($d['semanales'], 4)],
        'imparable'           => [$d['mensuales'] >= 1,                 $pct($d['mensuales'], 1)],
    ];

    $nuevos = [];
    $guardar = $pdo->prepare('INSERT IGNORE INTO tabla_usuario_logros (usuario_id, logro_id) VALUES (:u, :l)');
    $desbloquear = function (array $logro) use (&$desbloqueados, &$nuevos, $guardar, $uid) {
        $guardar->execute([':u' => $uid, ':l' => (int)$logro['id']]);
        $desbloqueados[(int)$logro['id']] = date('Y-m-d H:i:s');
        $nuevos[] = ['id' => (int)$logro['id'], 'nombre' => $logro['nombre'],
                     'icono' => $logro['icono'], 'puntos' => (int)$logro['puntos']];
    };

    foreach ($catalogo as $logro) {
        if (isset($reglas[$logro['clave']]) && $reglas[$logro['clave']][0] && !isset($desbloqueados[(int)$logro['id']])) {
            $desbloquear($logro);
        }
    }

    // "Maestro Financiero": todos los demás desbloqueados
    $maestro = null;
    $otros   = 0;
    foreach ($catalogo as $logro) {
        if ($logro['clave'] === 'maestro_financiero') $maestro = $logro;
        elseif (isset($desbloqueados[(int)$logro['id']])) $otros++;
    }
    $total_otros = count($catalogo) - 1;
    if ($maestro && $total_otros > 0 && $otros >= $total_otros && !isset($desbloqueados[(int)$maestro['id']])) {
        $desbloquear($maestro);
    }

    // Lista de logros para pantalla (con avance)
    $logros = [];
    $puntos_logros = 0;
    foreach ($catalogo as $logro) {
        $id  = (int)$logro['id'];
        $si  = isset($desbloqueados[$id]);
        $avance = $logro['clave'] === 'maestro_financiero'
            ? ($total_otros > 0 ? $pct($otros, $total_otros) : 0)
            : ($reglas[$logro['clave']][1] ?? 0);
        if ($si) {
            $puntos_logros += (int)$logro['puntos'];
            $avance = 100;
        }
        $logros[] = [
            'id' => $id, 'clave' => $logro['clave'], 'nombre' => $logro['nombre'],
            'descripcion' => $logro['descripcion'], 'puntos' => (int)$logro['puntos'],
            'icono' => $logro['icono'], 'desbloqueado' => $si,
            'fecha_desbloqueo' => $si ? $desbloqueados[$id] : null, 'progreso' => $avance,
        ];
    }

    // --- Puntos, experiencia y niveles ---
    $puntos      = $puntos_logros + PUNTOS_META * $d['metas_completadas'];
    $experiencia = $puntos + intdiv($d['ahorro'], 100);

    $arbol_nivel = ARBOL_NIVELES[0];
    foreach (ARBOL_NIVELES as $n) {
        if ($d['ahorro'] >= $n[3]) $arbol_nivel = $n;
    }
    $siguiente_arbol = ARBOL_NIVELES[$arbol_nivel[0]] ?? null;     // el nivel N+1 está en la posición N

    $fin_nivel = NIVELES_FINANCIEROS[0];
    foreach (NIVELES_FINANCIEROS as $n) {
        if ($experiencia >= $n[2]) $fin_nivel = $n;
    }
    $siguiente_fin = NIVELES_FINANCIEROS[$fin_nivel[0]] ?? null;
    $progreso_fin  = $siguiente_fin
        ? (int)floor(($experiencia - $fin_nivel[2]) / ($siguiente_fin[2] - $fin_nivel[2]) * 100) : 100;

    // --- Salud ---
    $calculo = gam_salud($d);
    $salud   = $calculo['salud'];
    $estado  = gam_estado_salud($salud);
    $gasta_de_mas = $d['gastos_mes'] > $d['ingresos_mes'] && $d['gastos_mes'] > 0;

    // Guardamos el árbol (una fila por usuario)
    $q = $pdo->prepare(
        'INSERT INTO tabla_arbol (usuario_id, nivel, salud, experiencia, puntos)
         VALUES (:u, :nivel, :salud, :exp, :puntos)
         ON DUPLICATE KEY UPDATE nivel = VALUES(nivel), salud = VALUES(salud),
                                 experiencia = VALUES(experiencia), puntos = VALUES(puntos)'
    );
    $q->execute([':u' => $uid, ':nivel' => $arbol_nivel[0], ':salud' => $salud,
                 ':exp' => $experiencia, ':puntos' => $puntos]);

    // --- Meta activa y próximo logro ---
    $meta_activa = null;
    foreach (metas_normalizar(metas_de($uid)) as $m) {
        if (!$m['completada']) { $meta_activa = $m; break; }
    }

    $proximo = null;
    foreach ($logros as $l) {                       // el bloqueado con más avance (el último en empate no importa)
        if (!$l['desbloqueado'] && ($proximo === null || $l['progreso'] > $proximo['progreso'])) {
            $proximo = $l;
        }
    }

    $desbloqueados_n = count(array_filter($logros, fn($l) => $l['desbloqueado']));

    return [
        'arbol' => [
            'nivel'            => $arbol_nivel[0],
            'nombre'           => $arbol_nivel[1],
            'emoji'            => $arbol_nivel[2],
            'salud'            => $salud,
            'estado'           => $estado,
            'mensaje'          => gam_mensaje($estado['clave'], $gasta_de_mas),
            'motivos'          => $calculo['motivos'],
            'ahorro'           => $d['ahorro'],
            'siguiente_nivel'  => $siguiente_arbol
                ? ['nombre' => $siguiente_arbol[1], 'ahorro_minimo' => $siguiente_arbol[3],
                   'falta' => max(0, $siguiente_arbol[3] - $d['ahorro'])]
                : null,
            'puntos'           => $puntos,
            'experiencia'      => $experiencia,
            'nivel_financiero' => [
                'nivel' => $fin_nivel[0], 'nombre' => $fin_nivel[1], 'progreso' => $progreso_fin,
                'siguiente' => $siguiente_fin ? $siguiente_fin[1] : null,
                'experiencia_siguiente' => $siguiente_fin ? $siguiente_fin[2] : null,
            ],
            'logros_desbloqueados' => $desbloqueados_n,
            'logros_total'         => count($logros),
        ],
        'meta_activa'   => $meta_activa,
        'proximo_logro' => $proximo,
        'logros'        => $logros,
        'nuevos_logros' => $nuevos,
    ];
}


/* ==================================================================
   4. IMAGEN DEL ÁRBOL (SVG para la web)
   La app Android dibuja el mismo árbol con la clase ArbolView.
   ================================================================== */

/**
 * Devuelve el SVG del árbol según su nivel (1 a 6) y el estado de salud
 * ('feliz', 'sano', 'preocupado', 'enfermo' o 'marchito').
 */
function arbol_svg(int $nivel, string $estado, int $ancho = 200): string
{
    $colores = ['feliz' => '#22c55e', 'sano' => '#4ade80', 'preocupado' => '#a3b83a',
                'enfermo' => '#ca8a04', 'marchito' => '#a8896a'];
    $copa   = $nivel === 6 && $estado !== 'marchito' ? '#f5b301' : $colores[$estado];
    $tronco = $estado === 'marchito' ? '#6b5b45' : '#8b5a2b';

    $s  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 220" width="' . $ancho . '" role="img" '
        . 'aria-label="Árbol financiero nivel ' . $nivel . ', ' . $estado . '">';
    $s .= '<ellipse cx="100" cy="204" rx="62" ry="10" fill="#d6c7a1"/>';

    // Posición de la cara y figuras según el nivel
    $fx = 100; $fy = 130;
    if ($nivel === 1) {
        $fy = 182;
        $s .= '<line x1="100" y1="164" x2="100" y2="142" stroke="' . $tronco . '" stroke-width="4"/>';
        $s .= '<circle cx="91" cy="140" r="8" fill="' . $copa . '"/><circle cx="109" cy="140" r="8" fill="' . $copa . '"/>';
        $s .= '<circle cx="100" cy="184" r="22" fill="#b08968"/>';
    } else {
        $alto = [2 => 160, 3 => 150, 4 => 140, 5 => 130, 6 => 130][$nivel];
        $ancho_t = [2 => 8, 3 => 10, 4 => 14, 5 => 18, 6 => 18][$nivel];
        $s .= '<rect x="' . (100 - $ancho_t / 2) . '" y="' . $alto . '" width="' . $ancho_t . '" height="' . (204 - $alto) . '" rx="3" fill="' . $tronco . '"/>';
        if ($nivel === 2) {
            $s .= '<circle cx="100" cy="135" r="26" fill="' . $copa . '"/>'; $fy = 135;
        } elseif ($nivel === 3) {
            $s .= '<circle cx="100" cy="125" r="36" fill="' . $copa . '"/>'; $fy = 125;
        } elseif ($nivel === 4) {
            $s .= '<circle cx="72" cy="125" r="28" fill="' . $copa . '"/><circle cx="128" cy="125" r="28" fill="' . $copa . '"/>'
                . '<circle cx="100" cy="105" r="40" fill="' . $copa . '"/>'; $fy = 112;
        } else {
            $s .= '<circle cx="65" cy="115" r="32" fill="' . $copa . '"/><circle cx="135" cy="115" r="32" fill="' . $copa . '"/>'
                . '<circle cx="75" cy="85" r="30" fill="' . $copa . '"/><circle cx="125" cy="85" r="30" fill="' . $copa . '"/>'
                . '<circle cx="100" cy="90" r="46" fill="' . $copa . '"/>'; $fy = 100;
            if ($nivel === 5) $s .= '<text x="150" y="40" font-size="24">✨</text>';
            if ($nivel === 6) $s .= '<text x="86" y="34" font-size="28">🏆</text>';
        }
    }

    // Cara (cambia con la salud)
    $tinta = '#1f2937';
    if ($estado === 'marchito') {
        $s .= '<g stroke="' . $tinta . '" stroke-width="2.5" stroke-linecap="round">'
            . '<line x1="' . ($fx - 16) . '" y1="' . ($fy - 8) . '" x2="' . ($fx - 8) . '" y2="' . ($fy) . '"/>'
            . '<line x1="' . ($fx - 8) . '" y1="' . ($fy - 8) . '" x2="' . ($fx - 16) . '" y2="' . ($fy) . '"/>'
            . '<line x1="' . ($fx + 8) . '" y1="' . ($fy - 8) . '" x2="' . ($fx + 16) . '" y2="' . ($fy) . '"/>'
            . '<line x1="' . ($fx + 16) . '" y1="' . ($fy - 8) . '" x2="' . ($fx + 8) . '" y2="' . ($fy) . '"/></g>';
    } else {
        $s .= '<circle cx="' . ($fx - 12) . '" cy="' . ($fy - 4) . '" r="3.5" fill="' . $tinta . '"/>'
            . '<circle cx="' . ($fx + 12) . '" cy="' . ($fy - 4) . '" r="3.5" fill="' . $tinta . '"/>';
    }
    $boca = ['feliz' => 'M%d %d Q%d %d %d %d', 'sano' => 'M%d %d Q%d %d %d %d',
             'preocupado' => 'M%d %d L%d %d L%d %d', 'enfermo' => 'M%d %d Q%d %d %d %d',
             'marchito' => 'M%d %d Q%d %d %d %d'][$estado];
    $curva = ['feliz' => 22, 'sano' => 17, 'preocupado' => 13, 'enfermo' => 6, 'marchito' => 6][$estado];
    $y0 = ($estado === 'enfermo' || $estado === 'marchito') ? $fy + 16 : $fy + 8;
    if ($estado === 'preocupado') {
        $d = sprintf($boca, $fx - 9, $fy + 13, $fx, $fy + 12, $fx + 9, $fy + 13);
    } else {
        $d = sprintf($boca, $fx - 11, $y0, $fx, $fy + $curva, $fx + 11, $y0);
    }
    $s .= '<path d="' . $d . '" fill="none" stroke="' . $tinta . '" stroke-width="2.5" stroke-linecap="round"/>';

    // Hojas caídas cuando está enfermo o seco
    if ($estado === 'enfermo' || $estado === 'marchito') {
        $s .= '<circle cx="58" cy="198" r="5" fill="' . $copa . '"/><circle cx="142" cy="196" r="5" fill="' . $copa . '"/>';
    }
    return $s . '</svg>';
}
