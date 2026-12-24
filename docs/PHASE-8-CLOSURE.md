# PHASE-8-CLOSURE — DASHBOARD / REPORTS / SEARCH / NOTIFICATIONS / API v1 (Fase 8)

Fecha de cierre: 2026-09-23. Entorno: Docker (`iam-manage-it-app`, PostgreSQL `iam_manage_it`,
nginx http://localhost:8080). Diseño: `docs/PHASE-8-DESIGN-REVIEW.md`.

## 1. Resumen ejecutivo

La Fase 8 implementa el bloque **Reportes e endurecimiento** (#31/#87, #32, #35, #36, #38):
dashboard con métricas agregadas, 7 reportes con exportación CSV/PDF, búsqueda global, centro de
notificaciones (database + email opcional) y la **API v1 autenticada** con Sanctum, más índices,
endurecimiento de errores JSON y documentación operativa (backup/restore en `docs/OPS.md`).

Quedan FUERA de alcance (documentado en `PHASE-8-DESIGN-REVIEW.md` §18): XLSX (D031), WhatsApp,
portal del cliente web, escaneo móvil y auditoría "completa" de performance fuera de las consultas
ya medidas.

**Resultado: FASE 8 — PASS** (§17).

## 2. Entregables por bloque

| Bloque | Entregable | Estado |
|---|---|---|
| 1 | Dashboard `MetricsService` (KPIs por estado globales: clientes, servicios, laboratorio, presupuestos, finanzas) + vista con tarjetas | ✅ implementado |
| 2 | Reportes `ReportService` (7: clients, services, financial, equipment, laboratory, budgets, guarantees) con filtros por fecha + `ReportController` | ✅ implementado |
| 3 | Exportaciones (D031): CSV nativo (`;` + BOM UTF-8) y PDF Dompdf vía `reports/export?report=&format=` | ✅ implementado |
| 4 | Búsqueda global (`/search`, D032): índice propio con scopes + permiso `reports.search` | ✅ implementado |
| 5 | Notificaciones (D030): canal `database` + `mail` opcional por setting; eventos ServiceAssigned/ServiceClosed/BudgetDecided | ✅ implementado |
| 6 | API v1 (D029): Sanctum tokens, login stateless + rate limit 5/min, logout revocatorio, `/me`; recursos por ULID; errores JSON deterministas | ✅ implementado |
| 7 | Idempotencia financiera por `X-Idempotency-Key` (UUID para `financial_movements.idempotency_key`; `refunds.idempotency_key` string) | ✅ implementado |
| 8 | Migraciones/índices Fase 8 + `Fase8PermissionSeeder`/`EnablePhase8ModulesSeeder`/`DemoPhase8Seeder` | ✅ implementado |
| 9 | Tests Feature (53) + Integración PG (3) | ✅ escritos — **ejecución PASS** |
| 10 | Docs: D029–D033 en DECISIONS.md, API.md, OPS.md, TRACEABILITY/MODULES/SECURITY/DATABASE/ARCHITECTURE actualizados | ✅ actualizado |

## 3. Detalle de código

### Dashboard (MetricasService + vista)

- `MetricsService::overview()`: conteos agregados (clientes activos, servicios por estado,
  laboratorio abiertos, presupuestos por estado, saldo deudor/crédito, garantías por vencer) con
  una sola lectura por agregado; la vista `dashboard/index.blade.php` renderiza tarjetas y acceso
  rápido a módulos activos. Permiso `dashboard.view`.

### Reportes y exportación (D031)

- `ReportService` implementa 7 reportes con `definition()` (qué repos consulta), `summary()`,
  `rows(array $filters)` y validación de filtros (rango de fechas, límite). Los atributos con cast
  enum se leen con `?->label()`/`?->value()` (nunca `tryFrom($model->attr)`).
- `ReportExportController` atiende `GET /reports/export?report={key}&format={csv|pdf}`:
  `csv` escritura directa con `;` y BOM UTF-8 (Excel), `pdf` Dompdf; requiere `reports.export` y
  audita `reports.exported`; formato inválido → 422.
- `ReportController::index` muestra el reporte o la lista si el definition no es visible.

### Búsqueda global (D032)

- `GlobalSearchController` con scopes por sección (clientes, servicios, presupuestos, equipos,
  laboratorio, especialistas) filtrando query ≥ 2 caracteres; resultados agrupados y enlazados;
  exige `reports.search`.

### Notificaciones (D030)

- `NotificationService::notify(User $user, string $action, ...)` escribe una notificación
  (canal `database`) y opcionalmente `mail` si `settings('notifications.email_enabled')`.
  Emisores: `ServiceAssigned`, `ServiceClosed`, `BudgetDecided` (un evento → una notificación).
- Centro `/notifications` con permiso `notifications.view`; marcar leída/todas con autorización
  sobre la propia notificación (IDOR → 404).

### API v1 (D029)

- Rutas en `routes/api.php` bajo `/api/v1` (26): Auth, Clients/Equipment/Services/Budgets/
  Laboratory/Plans (read-only por ULID), Financial (cargos/pagos/reintegros/movimientos) y
  Notifications.
- **Login stateless**: se valida credenciales contra el provider (nunca `Auth::attempt`), por lo
  que el login NO crea sesión web y la revocación del Bearer es efectiva. Throttle 5/min (429).
- `logout` revoca el token presentado (`PersonalAccessToken::findToken(bearerToken())->delete()`).
- Envelope JSON único en `bootstrap/app.php`: 401 (AuthenticationException), 404
  (NotFoundHttpException incl. ModelNotFound preparado por Laravel) `Recurso no encontrado.`,
  403 (permisos), 422 (ValidationException con `errors`), 500 genérico; nunca stack traces.
- Idempotencia: cargo/pago/reintegro reciben `X-Idempotency-Key`; si el movimiento ya existe se
  devuelve el mismo con `idempotency_replay=true` (200), si no se crea (201).

## 4. Reglas de negocio implementadas

1. **Métricas autorizadas** — cada KPI del dashboard depende del permiso del módulo; el acceso
   requiere `dashboard.view` y módulo activo.
2. **Exportación SÓLO CSV/PDF (D031)** — nunca XLSX; el export es por-request con auditoría y
   respeta los filtros del reporte.
3. **Búsqueda mínima** — 2 caracteres; resultados solo de secciones con permiso (`reports.search`).
4. **Notificaciones unidireccionales** — se leen/cierran; nunca se borran (historial).
5. **API stateless** — tokens Bearer revocables; sin sesión web; login con rate limit.
6. **IDOR imposible** — recursos por ULID; notificaciones ajenas y ULIDs inexistentes → 404;
   permiso faltante → 403; módulo apagado → 403.
7. **Errores sin fuga de información** — under `/api/*` nunca se exponen clases, stack traces ni
   mensajes internos (auditado en test).
8. **Idempotencia financiera** — reinstalación de la misma operación no duplica movimientos
   (clave UUID única y mensaje `replay detected`).

## 5. Tests (ejecutados — PASS)

| Suite | Archivo | Resultado |
|---|---|---|
| Feature base | `tests/Feature/F8/F8TestCase.php` (RefreshDatabase, DocumentSequence OS, enableModules, roles únicos) | ✅ base |
| Feature Dashboard | `tests/Feature/Dashboard/DashboardTest.php` | ✅ 4/4 |
| Feature Reports | `tests/Feature/Reports/ReportTest.php` | ✅ 8/8 |
| Feature Search | `tests/Feature/Search/GlobalSearchTest.php` | ✅ 6/6 |
| Feature Notifications | `tests/Feature/Notifications/NotificationTest.php` | ✅ 8/8 |
| Feature API Auth | `tests/Feature/Api/AuthApiTest.php` | ✅ 6/6 |
| Feature API Resource | `tests/Feature/Api/ResourceApiTest.php` | ✅ 9/9 |
| Feature API Financial | `tests/Feature/Api/FinancialApiTest.php` | ✅ 6/6 |
| Feature API Notifications | `tests/Feature/Api/NotificationApiTest.php` | ✅ 6/6 |
| **Integración PostgreSQL** | `tests/Integration/PostgresFase8SchemaTest.php` | ✅ 3/3 |

Comandos (resultado real):
- F8 web (Dashboard+Reports+Search+Notifications) → **26 passed (67 assertions)**.
- API v1 (`tests/Feature/Api`) → **27 passed (87 assertions)**.
- `php artisan test` (suite completa, sin regresión) → **403 passed (1016 assertions)**.
  (Fase 7 cerraba con 350.)
- `phpunit.integration.xml` → **OK (48 tests, 66 assertions)** (Fase 7: 45).
- `migrate:fresh --seed` → OK (incluye `EnablePhase8ModulesSeeder`, `Fase8PermissionSeeder`,
  `DemoPhase8Seeder` idempotente).
- `vendor/bin/pint --test` → **PASS (461 files)**.
- `php -l` → sin errores; smoke HTTP §17 → verde.

## 6. Verificaciones (mandatos del design review) — todas ejecutadas

1. **Reportes sin 500** — ✅ los 7 reportes devuelven 200 con los filtros; CSV `text/csv;
   charset=UTF-8`, PDF `application/pdf`. (Se corrigió el bug real: 10 `tryFrom($model->attr)`
   sobre atributos con cast enum en `ReportService` → 500 en 7 reportes.)
2. **Dashboard renderiza** — ✅ fix del cast enum en `dashboard.blade.php` (`$service->status`
   ya es enum) y null-safe del definition en `ReportController::index`.
3. **RBAC/IDOR por HTTP** — ✅ NotificationTest (403 sin `notifications.view`, 404 notificación
   ajena), ReportTest (export sin permiso → 403), ResourceApiTest (404 ULID, 403 sin permiso,
   statement sin cruce de clientes, plans con módulo apagado → 403).
4. **Errores JSON cerrados** — ✅ AuthApiTest (`me` sin token → 401 con envelope); bootstrap
   `render` único (sin LIFO de callbacks) probado en los 27 tests de API.
5. **Login/Logout reales** — ✅ AuthApiTest (login → token, logout revoca, reuso → 401). Se
   corrigió `Auth::attempt` (creaba sesión web → la revocación no surtía efecto) por validación
   contra el provider.
6. **Idempotencia financiera** — ✅ FinancialApiTest (charge/payment/refund replay → mismo
   movimiento + `idempotency_replay=true`; clave repetida no duplica).
7. **Constraints PostgreSQL** — ✅ `PostgresFase8SchemaTest` 3/3 (índices y UNIQUE de la fase
   presentes en PG/`iam_manage_it_test`).
8. **migrate:fresh --seed** — ✅ (incluye seeders Fase 8).
9. **Datos demo** — ✅ `DemoPhase8Seeder` idempotente: equipo DEMO-8-0001, 2 cargos + 2 pagos +
   1 reintegro, servicios abiertos/cerrados con notificaciones (assigned=2, closed=1), garantía
   por vencer, presupuesto enviado, ingreso de laboratorio.
10. **Pint + php -l** — ✅ PASS 461; zero errores de sintaxis; suites re-ejecutadas tras pint.

## 7. Estado de datos y módulo

- Módulos `dashboard`, `reports` y `notifications`: `enabled=true` (EnablePhase8ModulesSeeder).
- Permisos (Fase8PermissionSeeder, aditivo): super_admin→**all**; admin→dashboard.view +
  reports.view/create/export + search; manager→dashboard.view + reports.view/export + search;
  technician/operator/viewer→dashboard.view y reports.view de sus módulos; `notifications.view`
  para el centro. Sin bypass en el middleware `permission:`.
- Settings: `notifications.email_enabled` (false), idioma de export.
- API tokens y notificaciones usan tablas estándar (personal_access_tokens, notifications).
- Super admin de respaldo intacto: `admin@iam-manage-it.local` / `password`.

## 8. Decisiones de alcance (ver PHASE-8-DESIGN-REVIEW.md §18)

1. Export SOLO CSV/PDF (D031); XLSX (#15) FUERA.
2. WhatsApp/mail reales FUERA; canal `mail` deshabilitado salvo setting.
3. Portal del cliente web FUERA (la API v1 lo habilita luego).
4. `reports.search` reúso de permisos de Reports para transversal Search (D032).
5. Notificaciones sin alta/baja de suscripciones; por ahora todos los usuarios con permiso.
6. Dashboard/metrics sin tablas de reporte (consultas medidas), coherencia con DATABASE.md.

## 9. Defectos reales detectados y corregidos durante la validación

1. **Bug de producción — ReportService 500 en los 7 reportes**: 10 `tryFrom($model->attr)` sobre
   atributos con cast enum (los enums ya vienen como instancias). Corregido a `?->label()`/`?->value()`;
   `GuaranteePeriodUnit` NO está casteado y mantiene `tryFrom((string) $guarantee->period_unit ?? '')`.
2. **`ServiceStatus::tryFrom` en dashboard.blade.php:116** → `$service->status?->label()`.
3. **offset-on-null en assets/reports** → `ReportController::index` setea `$definition = null`.
4. **Fallos de ensayo encadenados resueltos**:
   - Roles de test compartidos entre usuarios del mismo test (colisión de `substr(uniqid(),8)` en
     incluso microsegundo) → `bin2hex(random_bytes(5))`.
   - CSV en tests: `StreamedResponse` no tiene `getContent()` → `sendContent()` + `ob_*`.
   - `render` doble en `bootstrap/app.php` resultaba LIFO y el genérico ganaba → **un solo render
     determinista** (401/403/404/422/500). Laravel prepara `ModelNotFoundException` → 
     `NotFoundHttpException` antes de los callbacks, por eso la detección de 404 se hace por status.
   - API login con `Auth::attempt` creaba sesión web (TransientToken), por lo que la revocación
     no era efectiva → validación contra el provider (stateless).
   - `currentAccessToken()` puede ser `TransientToken` (SAPI); el logout revoca el token del
     header Bearer directamente.
   - `RequestGuard` cachea el usuario entre requests de un mismo app de test → en el test de
     revocación se hace `app('auth')->forgetGuards()` antes de reutilizar el token (en producción
     no aplica: app nueva por request).

## 10. Limitaciones y deuda técnica registrada

- Estática (phpstan/larastan/psalm) NO disponible en `vendor/bin`/`composer.json` (misma nota que
  fases previas).
- Flake pre-existente Fase 1 `PlanCrudTest` (colisión `equipment_types.slug`) no es regresión.
- Los 7 reportes usan consultas agregadas; no hay caché de métricas (a evaluar con volumen real).
- PDF de reportes usa Dompdf con fuentes core (misma limitación estética que Fase 7).
- La búsqueda global indexa por scopes (sin ElasticSearch); suficiente para el volumen V1.

## 11. Decisión de cierre

**FASE 8 — PASS** (2026-09-23).

Criterio cumplido: todas las validaciones del §5/§6/§7 se ejecutaron con resultado positivo sobre
SQLite y PostgreSQL; migraciones+seeders OK; Pint limpio (461 files); sin regresión (403/403 en la
corrida final, +53 sobre la línea base de Fase 7); smoke HTTP verde en la app real (login web,
dashboard, reportes + export CSV/PDF, búsqueda, notificaciones y API v1 completa incluyendo
login/logout con revocación verificada por HTTP).

**Próximo paso:** NO se inicia Fase 9. Se espera autorización explícita.