# PHASE-8-DESIGN-REVIEW — Dashboard / Reports / Global Search / Notifications / API v1 / Endurecimiento

Fecha: 2026-09-21. Fase según `tasks/ROADMAP.md` (Fase 8 — Reportes y endurecimiento).
Fuentes normativas: `Requerimientos.txt` (#31–#38, #87), `docs/DOMAIN.md`, `docs/DATABASE.md`,
`docs/MODULES.md`, `docs/DECISIONS.md`, `docs/ARCHITECTURE.md`, `docs/SECURITY.md`, `docs/TESTING.md`,
`docs/API.md` (contrato preliminar), `docs/TRACEABILITY.md` (filas 37–41), cierre Fase 7.

## 1. Alcance (qué se implementa y qué queda FUERA)

| Bloque | Requerimiento | Traceability | Incluido |
|---|---|---|---|
| Dashboard (métricas + panel) | #31, #87 | fila 37 | ✅ |
| Reportes con filtros y export | #32 | fila 38 | ✅ (CSV + PDF) |
| Búsqueda global | #35 | fila 39 | ✅ |
| Notificaciones internas/email | #36 | fila 40 | ✅ (database + email configurable) |
| API v1 autenticada | #38 | fila 41 | ✅ (Sanctum) |
| Auditoría transversal ampliada | D016 | filas 4 | ✅ (exports + API) |
| Performance (índices de reportes/búsqueda) | AGENTS §6 | — | ✅ migración índices |
| Seguridad (rate limiting API, errores JSON) | SECURITY.md | fila 41 | ✅ |
| Backup/restore + documentación operativa | ROADMAP 08 | — | ✅ (documentación `docs/OPS.md`) |
| XLSX en reportes | #15/#32 | — | FUERA (documentado, D031) |
| WhatsApp real | #36 nota | Pendientes #15 | FUERA (interfaz abstracta, D030) |
| Escaneo QR móvil / CSV import | #51/#63/#64/#15 | fila 22/23 | FUERA (desde Fase 7, pendiente humana) |

## 2. Decisiones de diseño registradas (nuevas; se agregan a DECISIONS.md)

### D029 — Autenticación de API v1: Laravel Sanctum (token) — CERRADA
La API es un entregable explícito de Fase 8 (ROADMAP: "API v1"; TRACEABILITY fila 41: "sanctum/routes
api/v1"). Sanctum es el mecanismo de tokens estándar de primer partido de Laravel (mantenido,
token hash en reposo, revocación por token). Se incorpora como dependencia del proyecto
(`composer require laravel/sanctum`) — no es una instalación global; Composer existe dentro del
contenedor (mismo patrón que bacon-qr-code/dompdf en Fase 7, D028). No se implementa un guard token
propio: es reimplementar Sanctum con mayor superficie y menor mantenimiento (AGENTS §3).
Impacto: tabla `personal_access_tokens` (migración publicada de Sanctum v4), trait `HasApiTokens` en
`User`, middleware `auth:sanctum` para `routes/api.php`. Reversible sin costo de dominio.

### D030 — Notificaciones: Laravel Notifications nativo, canal database + email opt-in — CERRADA
#36 pide notificaciones internas y email. La tabla `notifications` ya existe (migración base 0001_01_01_100010)
y `User` ya usa el trait `Notifiable`. Se usan las notificaciones nativas de Laravel:
- Canal `database` SIEMPRE (centro de notificaciones en la app).
- Canal `mail` SOLO si el setting `notifications.email_enabled` = true (Pendientes #14: proveedor SMTP
  productivo; mailpit en dev). Default: off.
- WhatsApp futuro: declarado fuera de alcance (Pendientes #15); no se agrega canal.
- Eventos iniciales acotados para evitar ruido: (1) asignación/reasignación de especialista →
  usuario del especialista (si existe); (2) cierre o cancelación de servicio → creador del servicio;
  (3) decisión de presupuesto (aprobado/rechazado/convertido) → creador del presupuesto.
- El despacho se hace dentro del service de dominio respectivo (ServiceService/BudgetService), tras
  la transición, dentro de su transacción: coherencia con los datos reales.

### D031 — Formatos de exportación de reportes: CSV + PDF (XLSX diferido) — CERRADA
#32 y #15 mencionan CSV/XLSX/PDF. Análisis: el proyecto ya tiene Dompdf (Fase 7, D028). CSV se genera
con PHP nativo (stream, sin dependencia). XLSX requiere openspout (candidato D028) que NO está
instalado; agregarlo no aporta valor crítico en esta fase y la regla "cada decision de exportación
debe satisfacer un uso real" lo difiere hasta que haya al menos un consumidor. Por tanto: **CSV + PDF**.
Documentado como deuda técnica reversible (D028 la habilita sin costo estructural).

### D032 — Búsqueda global: coincidencia simple, autorizada por módulo — CERRADA
#35 pide búsqueda global sobre DNI/email/códigos/serie/números. Se implementa con `LIKE` sobre
información indexada (btree), paginada, y **autorizada por resultado**: solo se buscan módulos cuyo
permiso `{module}.view` tenga el usuario. No se introduce motor de búsqueda externo (Elastic/Searchable)
— N+0, índice btree, sin servicio residente (AGENTS §7). Permiso propio: `reports.search`
(convención `{module}.{action}` sobre el módulo reports). Trigram/gin se difiere (incompatible con la
suite SQLite de tests que usa `like`).

### D033 — Backup/restore por documentación operativa (sin comando en la app) — CERRADA
El contenedor `iam-manage-it-app` NO dispone de `pg_dump`/`psql` (verificado; herramienta ausente →
se documenta según regla de la fase). El contenedor `iam-manage-it-postgres` sí los tiene. Se entrega
`docs/OPS.md` con procedimiento real de backup/restore vía `docker compose exec postgres pg_dump/psql`
+ respaldo SQLite (dev) + notas de SMTP/queue/cron. No se inventa un comando Artisan que dependa de
binarios inexistentes.

## 3. Bloque 1 — Dashboard (#31/#87)

### Servicio
`App\Services\Dashboard\MetricsService` (fuente de verdad de métricas; sin N+1). API:

- `operational(User $user): array` — conteos por módulo que el usuario puede ver:
  - clients: clientes activos + total.
  - affiliations: afiliaciones activas.
  - equipment: activos, en_laboratorio, out_of_service.
  - services: abiertos (no terminales), terminados últimos 30 días.
  - cases: abiertos.
  - laboratory: entradas abiertas.
  - budgets: `sent` (pendientes de aprobación).
  - guarantees: activas, próximas a vencer (+30d), vencidas.
- `financial(string|array $range=null, ?Client $client=null): array` — indicadores #87
  - totalFacturado (Σ charges del rango), totalCobrado (Σ |payment| del rango),
    deudaPendiente (Σ pendingAmount de cargos abiertos), morosos, saldoAFavor,
    reintegrosPendientes (count + amount), cuotasProximasAVencer (+30d).
  - rango: today | week | month | year | custom(from,to) (día/semana/mes/año/rango personalizado).
- `deudaPendiente(): float` — agregado con una consulta: Σ(charges.amount) − Σ(allocations activas).
- Conteos por `GROUP BY`/`SUM` en una consulta por tarjeta; listas cortas (5) paginadas.

### Controlador / rutas / vista
- `DashboardController::__invoke` (existente) se reescribe: inyecta `MetricsService`; por cada métrica
  comprueba `$user->hasPermissionTo('{module}.view')`. Mantiene la grilla de módulos y agrega KPIs
  por módulo + panel financiero (solo `financial.view`).
- Rutas: se mantiene `GET /dashboard` (web.php). Sin cambios de permiso (`dashboard.view` ya existe;
  viewer ya lo posee).
- Vista `resources/views/dashboard.blade.php`: tarjetas + listas cortas (cargos próximos, servicios
  abiertos, garáticas por vencer). Sin librería de gráficos (Tailwind). Accesos rápidos existentes.

## 4. Bloque 2 — Reportes (#32)

### Modelo de datos
Sin tablas de reporte (DATABASE.md §Reportes). Consultas eficientes + scopes + sumarizaciones.

### Filtro compartido
`App\Services\Reports\ReportFilter` (value object construido desde `Request`):
`range` (null|last_30_days|this_month|this_year|custom), `from`, `to`, `status`, `type`,
`client` (ULID), `specialist_id`, `payment_method_id`, `format` (html|csv|pdf).

### Servicios
- `App\Services\Reports\ReportService` — un método por reporte. Cada uno devuelve
  `ReportResult { title, columns: array<{key,label}>, rows: Collection|LengthAwarePaginator, summary: array }`:
  - `financial(ReportFilter)`: movimientos en rango (type, concept, client, método, reference,
    amount con signo) + resumen {ingresos, egresos, neto}.
  - `clients(ReportFilter)`: clientes con saldo/deudaReal/estado financiero (filtro texto/estado) +
    resumen {totalDeuda, count}.
  - `equipment(ReportFilter)`: por tipo/estado/condición/cliente + resumen por estado.
  - `services(ReportFilter)`: rango + estado + tipo + especialista + resumen {abiertos, terminados,
    cancelados, total}.
  - `laboratory(ReportFilter)`: rango + estado + resumen.
  - `budgets(ReportFilter)`: rango + estado + resumen {total, enviados, aprobados, convertidos,
    expirados}.
  - `guarantees(ReportFilter)`: estado (activas/próximas/vencidas/anuladas) + resumen.
- `App\Services\Reports\ReportExporter`:
  - `csv(ReportResult): Response` — stream nativo PHP (no depende de nada).
  - `pdf(ReportResult, string $title): Response` — Dompdf (ya instalado, D028), vista `reports/pdf`,
    con branding de `Organization` (`App\Support\Branding`).

### Rutas / controlador / vistas
- `routes/modules/reports.php` (dedicado; se elimina el placeholder del loop). Middlewares
  `web/auth/module.active:reports/permission:reports.view`; export con `permission:reports.export`:
  - `GET /reports` → índice con preset y enlaces.
  - `GET /reports/{report}` → vista del reporte (rutas por reporte explícitas + `.export`).
  - `GET /reports/{report}/export?format=csv|pdf`.
- `ReportController` (index + show con switch por reporte) y `ReportExportController`.
- `ReportPolicy` (viewAny→reports.view, export→reports.export).
- Vistas: `reports/index`, `reports/_filters`, `reports/_table`, `reports/show` genérica, `reports/pdf`.
- Reemplaza `resources/views/reports/index.blade.php` (placeholder Fase 0).

## 5. Bloque 3 — Búsqueda global (#35)

- `App\Services\GlobalSearchService::search(User $user, string $q, int $perPage): array` devuelve por
  entidad un paginador cuando el usuario tiene `{module}.view`:
  - clients: name/dni/cuit/trade_name (scope `search` existente),
  - equipment: internal_code/brand/model/serial,
  - services: number/problem_description,
  - budgets: number,
  - laboratory_entries: number,
  - cases: number/title.
- `GlobalSearchController@index` (`GET /search`, `permission:reports.search`), vista `search/index`.
- Permiso nuevo `reports.search` (seed Fase 8); roles: admin, manager, technician, operator, viewer.

## 6. Bloque 4 — Notificaciones (#36)

- Modelo `DatabaseNotification` de Laravel (tabla ya migrada; `User` ya usa `Notifiable`).
- Clases `App\Notifications\*` (con `toArray` para database y `toMail` con URL al registro):
  - `ServiceAssignedNotification(Service $service)` → user del especialista al asignar/reasignar.
  - `ServiceClosedNotification(Service $service)` → creador del servicio al cerrar/cancelar.
  - `BudgetDecidedNotification(Budget $budget, string $decision)` → creador al aprobar/rechazar/convertir.
- `via(): ['database']` + `['mail']` si `Setting::get('notifications.email_enabled')` es true.
- Despacho dentro de `ServiceService::assign/reassign/changeStatus(finished|cancelled)` y
  `BudgetService::approve/reject/convert` (solo cuando el destinatario existe y difiere del actor).
- Centro: `NotificationController` (index/markRead/markAllRead) + `routes/modules/notifications.php`
  (module.active:notifications + permission:notifications.view). Consulta siempre acotada a notificaciones
  del propio usuario (sín IDOR; las de otros → 404).
- Vistas: `notifications/index` (lista, marcar leída/todas, borrar leídas).
- Badge: contador `unreadNotifications` en `components/sidebar.blade.php`.
- Permisos: se agrega `notifications.view` a todos los roles operativos (las notificaciones son
  personales: admin, manager, technician, operator, viewer).

## 7. Bloque 5 — API v1 (#38, docs/API.md)

### Base
- Instalar `laravel/sanctum` (D029): publicar config + migración `personal_access_tokens`; `User`
  gana `HasApiTokens`; registro de rutas `api` en `bootstrap/app.php` (`apiPrefix: 'api'`).
- `routes/api.php` con grupo `/v1` + `auth:sanctum`; envelope de errores JSON consistente
  (`{ message, errors? }`) agregando callbacks `render` en `withExceptions` para peticiones `is('api/*')`
  (ValidationException, AuthorizationException, ModelNotFoundException→404, ThrottleRequests→429).
- Rate limiting: `throttle:60,1` en el grupo; `throttle:5,1` en login.
- Recursos: `App\Http\Resources\*` (Client, Affiliation, Plan, Equipment, Service, Case,
  LaboratoryEntry, Budget, Movement, Notification). Sin PK internas; ULID + datos de negocio.
- Autorización: middleware `module.active:X` + `permission:X.view` por recurso + `$this->authorize()`
  reutilizando las Policies existentes; binding por ULID (404).
- Paginación: `paginate(25)` + `{ data, meta, links }`.

### Endpoints
```
POST   /api/v1/auth/login            {email,password,device_name?} -> {token,user}   (throttle:5,1)
POST   /api/v1/auth/logout                                        (revoca token actual)
GET    /api/v1/auth/me
GET    /api/v1/clients                     (?q, type, page)   [clients.view]
GET    /api/v1/clients/{ulid}
GET    /api/v1/clients/{ulid}/statement    [financial.view]  (cuenta corriente paginada)
GET    /api/v1/clients/{ulid}/summary      [financial.view]  (saldo/deuda/credito)
GET    /api/v1/plans                       (?active)          [affiliations.view]
GET    /api/v1/affiliations                (?client, status)  [affiliations.view]
GET    /api/v1/affiliations/{ulid}
GET    /api/v1/equipment                   (?type, status, q) [equipment.view]
GET    /api/v1/equipment/{ulid}
GET    /api/v1/services                    (?status, type)    [services.view]
GET    /api/v1/services/{ulid}
GET    /api/v1/cases                       (?status)          [cases.view]
GET    /api/v1/cases/{ulid}
GET    /api/v1/laboratory                  (?status)          [laboratory.view]
GET    /api/v1/laboratory/{ulid}
GET    /api/v1/budgets                     (?status)          [budgets.view]
GET    /api/v1/budgets/{ulid}
GET    /api/v1/financial/movements         (?client_ulid, from, to)  [financial.view]
POST   /api/v1/financial/charges     {client_ulid, amount, concept, due_date?, period*, idempotency_key}  [financial.charges.create]
POST   /api/v1/financial/payments    {client_ulid, amount, concept, payment_method_id?, allocations[], idempotency_key} [financial.payments.create]
POST   /api/v1/financial/refunds     {client_ulid, amount, reason_category, reason, idempotency_key} [financial.refunds.create]
GET    /api/v1/reports/financial           (?from, to)        [reports.view]
GET    /api/v1/notifications                                       (propias, paginadas)
POST   /api/v1/notifications/{id}/read
POST   /api/v1/notifications/read-all
```
- Idempotencia financiera (docs/API.md §Idempotencia, D013): las escrituras financieras exigen
  `idempotency_key` (uuid). `FinancialLedger::create` ya devuelve el movimiento existente si la key
  se repite → respuesta 200 con el recurso + header `X-Idempotency-Replay: true`. Reusado tal cual.
- Validación: Form Requests específicos (`Api\Auth\LoginRequest`, `Api\Financial\StoreChargeRequest`,
  etc.), errores `422` con `errors`.

### Documentación
`docs/API.md` se reescribe con la lista anterior (suficientemente estable) + ejemplos de request/
response y notas de rate limiting/idempotencia. OpenAPI completo se difiere hasta V1.1 (poco valor hoy).

## 8. Bloque 6 — Endurecimiento

### Índices (migración nueva `2026_09_21_000001_add_fase8_reporting_indexes.php`)
- `financial_movements`: `(type)`, `(due_date)`, `(occurred_at)`.
- `services`: `(service_type)`, `(finished_at)`.
- `budgets`: `(issue_date)`, `(valid_until)`.
- `equipment`: `(owner_client_id, equipment_type_id)`.
- `cases`: `(status)`, `(opened_at)`.
- `laboratory_entries`: `(entry_datetime)`.
- `clients`: `(status)`, `(financial_status)` (para registros de morosidad).
Solo `dropIfExists` reflejo en `down()` (índices, no columnas).

### Auditoría ampliada (D016)
- `reports.exported` por cada exportación de reporte (sujeto: `{entity}+filters`, reason = ruta + formato).
- `api.login` / `api.logout` (controlador de autenticación API).
- El resto de eventos sensibles ya cubierto por las fases previas.

### Seguridad
- Rate limiting en API (arriba). Errores JSON consistentes. Sin IDOR: statements/statement y
  notificaciones acotadas al recurso del propio usuario o cliente con permiso.
- Exportación de reportes: jamás incluye credenciales de laboratorio ni tokens QR (columnas elegidas).
- Smoke HTTP final sobre `http://localhost:8080`.

### Backup/restore y operación
- `docs/OPS.md`: topología Docker, cron del scheduler (`php artisan schedule:run` cada minuto),
  cola (`QUEUE_CONNECTION=database`), correo (mailpit dev / SMTP prod), backup/restore PostgreSQL
  (`docker compose exec postgres pg_dump/psql` con valores reales y procedure), respaldo de
  `storage/app`, y checklist de upgrade.

## 9. Seeders / permisos / settings

- `EnablePhase8ModulesSeeder`: habilita `reports` (30) y `notifications` (32) — `enabled=true`
  (idempotente `firstOrCreate`/update). app: Fase 8.
- `Fase8PermissionSeeder` (aditivo, `syncWithoutDetaching`):
  - agrega `reports.search` y distribuye: super_admin=all; admin y manager→reports.search +
    notifications.view; technician/operator/viewer→reports.search + notifications.view.
  - `notifications.view` para admin/manager/technician/operator/viewer.
  - Reuso de permisos de escritura financiera ya existentes para la API.
- `SettingSeeder` (edición aditiva): `notifications.email_enabled=false` (grupo notifications).
- `DemoPhase8Seeder` (idempotente, patrón F6/F7, NO en DatabaseSeeder): cliente con datos financieros
  (cargos + pagos parciales + saldo a favor + reintegro pendiente), servicio abierto y cerrado con
  asignación para probar notificaciones, presupuesto sent, equipo en laboratorio, garantía próxima a
  vencer. Prerequisito: cliente/equipo/servicio existentes (reusa `DocumentSequence`).
- `DatabaseSeeder`: se agregan `EnablePhase8ModulesSeeder` y `Fase8PermissionSeeder`.

## 10. Estrategia de pruebas (docs/TESTING.md se actualizará)

| Archivo | Cubre |
|---|---|
| `tests/Feature/Dashboard/DashboardTest.php` | KPIs operativos + financieros con permisos; sin N+1 (assertQueryCount limitado); rango custom. |
| `tests/Feature/Reports/ReportTest.php` | filtros fecha/estado; resúmenes; CSV (header + filas) y PDF (`application/pdf`); RBAC (403 export sin permiso). |
| `tests/Feature/Search/GlobalSearchTest.php` | búsqueda por código interno/serie/DNI/número; solo módulos con permiso; paginación. |
| `tests/Feature/Notifications/NotificationTest.php` | notificación al asignar/cerrar/aprobar; solo destinatario; marcar leída; email off/on (Mail::fake); RBAC. |
| `tests/Feature/Api/AuthApiTest.php` | login→token; me; logout revoca; throttle; errores JSON. |
| `tests/Feature/Api/ResourceApiTest.php` | listado/show con ULID 404; paginación; RBAC 403; sin IDOR en statement. |
| `tests/Feature/Api/FinancialApiTest.php` | cargos/pagos/reintegros con idempotency_key (replay → mismo recurso + header); validación 422. |
| `tests/Feature/Api/NotificationApiTest.php` | notificaciones propias + marcar leída vía API. |
| `tests/Integration/PostgresFase8SchemaTest.php` | índices creados; tabla `personal_access_tokens` (Sanctum); migraciones frescas en PG. |

No se modifica la factory de Fase 1 (flake `equipment_types.slug` documentado; no es regresión).
Suite completa esperada: 350 (F7) + nuevos. PG: 45 + nuevos.

## 11. Riesgos y mitigaciones

1. Sanctum requiere red/composer → validar `composer require` en el contenedor; si fallara la red,
   decisión D029 con fallback a sesión web para la API (documentado, modelo no cambia).
2. SQLite vs PG en agregados con `SUM` de decimales → usar `(float)` y aritmética de Eloquent; los
   tests de integración PG cubren los índices y las migraciones, no la aritmética.
3. Notificaciones en transacciones de servicios → se insertan dentro de la misma transacción; si
   falla el cierre no quedan notificaciones huérfanas.
4. No romper fases 0–7: sin cambios a migraciones aplicadas, personas de dominio, ni routes previas.
5. Time spent: reportes PDF con Dompdf (misma limitación de fuentes que F7, no funcional).

## 12. Criterios de cierre (FASE 8 — PASS)

1. Tests Fase 8 verdes (filter) + suite completa sin regresión (350+).
2. PostgreSQL: `phpunit.integration.xml` sin fallos (45 + nuevos).
3. `php artisan migrate:fresh --seed` (incluye seeders Fase 8) + `DemoPhase8Seeder` OK.
4. `vendor/bin/pint --test` PASS.
5. `php -l` sin errores en los archivos nuevos/alterados.
6. Smoke HTTP en http://localhost:8080: login, dashboard con KPIs, reporte CSV/PDF, búsqueda,
   notificación marcada leída, API login + recurso + payment idempotente.
7. `docs/PHASE-8-CLOSURE.md` + actualización de TRACEABILITY/ROADMAP/MODULES/SECURITY/DATABASE/
   ARCHITECTURE/TESTING/DECISIONS/DOMAIN.