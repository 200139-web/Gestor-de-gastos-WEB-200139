<?php
/**
 * api/obtener_reportes.php   (GET)
 * Todo lo que necesitan el Dashboard, los Reportes y las Gráficas de la app.
 *
 * Responde: { "ok": true,
 *   "total_ingresos": 19950, "total_gastos": 3879.5, "balance": 16070.5,
 *   "ahorro_pct": 80.6,
 *   "por_categoria": { "Alimentación": 1430.5, "Transporte": 690, ... },
 *   "mensual": [ { "mes": "2026-11", "ingresos": 0, "gastos": 0 }, ... 12 meses ],
 *   "anual":   [ { "anio": 2026, "ingresos": 0, "gastos": 0 }, ... ],
 *   "ultimos": [ 5 movimientos recientes ],
 *   "proximos": [ 5 pagos recurrentes próximos ],
 *   "alertas": [ { "tipo": "gastos_hormiga", "nivel": "aviso", "mensaje": "..." }, ... ] }
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('GET');
$uid = api_requerir_sesion();

api_responder(200, true, 'Reportes obtenidos.', reporte_completo($uid));
