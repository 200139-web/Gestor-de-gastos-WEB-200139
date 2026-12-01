# Contrato de la API — Gestor de Gastos (v2)

Hoja que une la **app Android** con la **página web**. Los dos usan el mismo servicio y la misma base de datos MySQL: lo que se guarda en uno se ve en el otro.

## 1. Servicio elegido y por qué

**API REST propia en PHP + MySQL** (carpeta `api/`). Reutiliza las mismas funciones que la web (`includes/funciones.php`), así que las reglas de validación se escriben una sola vez. No necesita cuentas externas (Firebase, Supabase): solo XAMPP.

## 2. Reglas generales

| Tema | Regla |
|---|---|
| URL base | `http://<servidor>/gestor-gastos/api/` (emulador Android: `http://10.0.2.2/gestor-gastos/api/`) |
| Formato | Se envía **JSON** (`Content-Type: application/json`) y se responde JSON UTF-8. También se acepta un formulario normal. |
| Sesión | `login.php` devuelve un **token** (id de una sesión PHP). En las demás peticiones: `Authorization: Bearer <token>`. Ante un **401** la app debe borrar el token y volver al login. |
| Respuesta | Siempre trae `"ok"` (true/false) y `"mensaje"`. |
| Errores de validación | HTTP 400 con la lista `"errores"`: `{"ok":false,"mensaje":"Hay datos no válidos.","errores":["..."]}` |
| Otros códigos | 401 sin sesión · 404 no existe (o no es del usuario) · 405 método incorrecto · 500 error interno (sin detalles técnicos) |
| Fechas / dinero | `AAAA-MM-DD` · número mayor que 0 con hasta 2 decimales |

## 3. Endpoints (30)

`POST` recibe JSON en el cuerpo; `GET` no lleva cuerpo. Todos exigen token salvo `login.php` y `registro.php`.

### Cuenta
| Endpoint | Método | Recibe | Responde |
|---|---|---|---|
| `registro.php` | POST | `nombre`, `usuario` (3-20: letras, números, `_`), `correo`, `password` (6-72) | 201 `{usuario}` |
| `login.php` | POST | `usuario` (**usuario o correo**), `password` | 200 `{token, usuario:{id,nombre,usuario,correo}}` |
| `editar_perfil.php` | POST | `nombre`, `usuario` (el correo se ignora) | 200 `{usuario}` |
| `cambiar_password.php` | POST | `password_actual`, `password_nueva` | 200 |

### Ingresos
| Endpoint | Método | Recibe | Responde |
|---|---|---|---|
| `obtener_ingresos.php` | GET | — | `{total, frecuencias, ingresos:[{id,nombre,monto,fecha,descripcion,frecuencia}]}` |
| `agregar_ingreso.php` | POST | `nombre`, `monto`, `fecha`, `descripcion`?, `frecuencia` (Único, Semanal, Quincenal, Mensual) | 201 |
| `editar_ingreso.php` | POST | lo mismo + `id` | 200 / 404 |
| `eliminar_ingreso.php` | POST | `id` | 200 / 404 |

### Gastos
| Endpoint | Método | Recibe | Responde |
|---|---|---|---|
| `obtener_gastos.php` | GET | — | `{total, categorias, tipos_pago, gastos:[{id,nombre,categoria,monto,fecha,descripcion,tipo_pago,comprobante_id}]}` |
| `agregar_gasto.php` | POST | `nombre`, `categoria`, `monto`, `fecha`, `descripcion`?, `tipo_pago` (Débito, Crédito, Efectivo, Transferencia) | 201 |
| `editar_gasto.php` | POST | lo mismo + `id` | 200 / 404 |
| `eliminar_gasto.php` | POST | `id` (borra también su foto) | 200 / 404 |

Categorías (8): Alimentación, Transporte, Servicios, Entretenimiento, Educación, Salud, Hogar, Otros.

### Pagos recurrentes
| Endpoint | Método | Recibe | Responde |
|---|---|---|---|
| `obtener_recurrentes.php` | GET | — | `{frecuencias, recurrentes:[{id,nombre,frecuencia,monto,proxima_fecha,categoria,recordatorio}]}` |
| `agregar_recurrente.php` | POST | `nombre`, `frecuencia` (Semanal, Quincenal, Mensual), `monto`, `proxima_fecha`, `categoria`, `recordatorio` (bool) | 201 |
| `editar_recurrente.php` | POST | lo mismo + `id` | 200 / 404 |
| `eliminar_recurrente.php` | POST | `id` | 200 / 404 |
| `pagar_recurrente.php` | POST | `id` | Crea un gasto de hoy y mueve la próxima fecha (+7 días, +15 días o +1 mes). 200 `{recurrente}` |

### Tarjetas
| Endpoint | Método | Recibe | Responde |
|---|---|---|---|
| `obtener_tarjetas.php` | GET | — | `{tarjetas:[{id,nombre_tarjeta,banco,tipo,ultimos_digitos,fecha_corte,fecha_pago,color}]}` |
| `agregar_tarjeta.php` | POST | `nombre_tarjeta`, `banco`, `tipo` (Crédito/Débito), `ultimos_digitos` (4), `fecha_corte` y `fecha_pago` (día 1-31, solo crédito), `color` (`#RRGGBB`) | 201 |
| `editar_tarjeta.php` | POST | lo mismo + `id` | 200 / 404 |
| `eliminar_tarjeta.php` | POST | `id` | 200 / 404 |

Solo se guardan los **últimos 4 dígitos**, nunca el número completo.

### Fotos (comprobantes)
| Endpoint | Método | Recibe | Responde |
|---|---|---|---|
| `subir_imagen.php` | POST multipart | `gasto_id`, `imagen` (JPG, máx. 5 MB) | 201 `{comprobante_id}`. Un comprobante por gasto (se reemplaza). En MySQL solo se guarda la **ruta**. |
| `ver_imagen.php?id=7` | GET | token | `image/jpeg`. Solo el dueño puede verla; los archivos no son accesibles directamente. |

### Reportes y calendario
| Endpoint | Método | Responde |
|---|---|---|
| `obtener_reportes.php` | GET | `{total_ingresos, total_gastos, balance, ahorro_pct, por_categoria:{...}, mensual:[{mes,ingresos,gastos}] (12 meses), anual:[{anio,ingresos,gastos}], ultimos:[{id,tipo,nombre,categoria,monto,fecha}], proximos:[recurrentes], alertas:[{tipo,nivel,mensaje}]}` |
| `obtener_calendario.php?mes=2026-11` | GET | `{mes, eventos:{"2026-11-18":[{tipo,nombre,monto,detalle,pendiente}]}}`. `tipo`: ingreso, gasto, recurrente, tarjeta. |

**Alertas** (`tipo`): `sobreendeudamiento` (gastos > ingresos), `poco_dinero` (saldo < 20 % de los ingresos), `presupuesto` (gastos del mes ≥ 90 % de los ingresos del mes; el presupuesto es lo que ingresó ese mes), `gastos_hormiga` (3 o más compras de hasta $100 en el mes). `nivel`: `aviso` o `peligro`.

## 4. Prueba rápida con curl

```bash
curl -X POST http://localhost/gestor-gastos/api/login.php \
     -H "Content-Type: application/json" -d '{"usuario":"demo","password":"demo1234"}'

curl http://localhost/gestor-gastos/api/obtener_reportes.php -H "Authorization: Bearer PEGA_EL_TOKEN"
```

(El usuario `demo` existe si importaste `database/datos_demo.sql`.)

## 5. Notas para la app Android

- **Permiso:** `INTERNET`. Android bloquea `http` sin cifrar: el proyecto lo permite con `network_security_config.xml` **solo para pruebas locales**; en producción usa **https**.
- **Dirección del servidor:** `strings.xml` (`api_base_url`) o el botón "Configurar servidor" del login. Emulador: `10.0.2.2`; celular real: la IP de la PC en la misma red wifi.
- **Token:** se guarda en SharedPreferences. Con cualquier 401 se borra y se vuelve al login.
- **Validación:** la app valida campos vacíos y monto > 0 antes de enviar; el servidor siempre valida de nuevo.
- Las peticiones POST no se reintentan automáticamente (para no duplicar registros).


---

## Módulo de gamificación (v3): árbol "Pesoberto", logros y metas

Requiere importar `database/actualizar_v3_gamificacion.sql` (tablas `tabla_arbol`, `tabla_logros`,
`tabla_usuario_logros`, `tabla_metas`). Todos usan `Authorization: Bearer <token>`. El servidor recalcula
logros, salud, puntos y niveles en cada consulta, por eso web y app siempre coinciden.

| Endpoint | Método | Qué hace |
| --- | --- | --- |
| `obtener_arbol.php` | GET | `arbol` (nivel, salud, estado, mensaje, motivos, puntos, nivel_financiero, siguiente_nivel), `meta_activa`, `proximo_logro`, `nuevos_logros` |
| `obtener_logros.php` | GET | `logros[]` (desbloqueado, fecha_desbloqueo, progreso 0-100), `puntos`, `desbloqueados`, `total` |
| `obtener_metas.php` | GET | `metas[]` (monto_objetivo, monto_actual, tipo, fecha_limite, completada, progreso) y `tipos` |
| `agregar_meta.php` | POST | `{nombre, descripcion, monto_objetivo, tipo, fecha_limite}` → 201 con `meta` |
| `editar_meta.php` | POST | igual que agregar, más `id`; conserva lo ya ahorrado |
| `eliminar_meta.php` | POST | `{id}` |
| `aportar_meta.php` | POST | `{id, monto}` → `meta`, `celebracion` (solo si este abono la completó), `nuevos_logros`, `arbol` |

Reglas: ahorro = ingresos − gastos; árbol nivel 1-6 con $0 / 500 / 1,500 / 5,000 / 10,000 / 20,000;
salud 0-100 (base 70) según gastos vs ingresos, gastos hormiga (≤ $100), pagos recurrentes atrasados,
días sin registrar y metas completadas; cada meta completada da 100 puntos; tipos de meta: Semanal, Quincenal, Mensual.
