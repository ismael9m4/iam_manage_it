# PHASE-6-CLOSURE — Presupuestos y Repuestos (Fase 6)

Estado: **FASE 6 — PASS** ·
Workspace `D:\code\iam-manage-it` · Fecha cierre: 2026-09-18

> Cierre declarado tras **ejecución real** de la validación completa (§16): todas las suites en verde,
> sin regresión en Fases 0–5, migraciones/seeders PostgreSQL verificados contra `iam_manage_it`, Pint
> limpio y smoke test manual por HTTP sobre la app real (Docker). Los defectos reales encontrados
> durante la validación se corrigieron con causa raíz (registro completo en §18) y se re-validó.

> Objetivo restringido: dominio Budgets/SpareParts — presupuesto `PRE-` asociable a
> cliente/equipo/servicio/ingreso de laboratorio (#27), items snapshot inmutables, máquina de estados
> draft→sent→approved→converted (+rejected/expired por scheduler), conversión controlada a servicio
> (#29), catálogo simple de repuestos y proveedores (#28), RBAC/IDOR, UI, integración PostgreSQL y
> cierre documental. **NO** se inicia Fase 7 (QR/Labels/Documents).

**Nota de cierre:** la fase se implementó COMPLETA, las suites se escribieron y la validación se
**ejecutó y pasó** (2026-09-18). Durante ella se detectaron y corrigieron defectos reales (ver §18).

---

## 1. Resumen ejecutivo

Se implementó el dominio Budgets/SpareParts completo sobre el monolito modular Laravel 12 conforme a
`DECISIONS.md` (D006/D007/D010/D016/D017/D018/D021/D024/D028), `PHASE-6-DESIGN-REVIEW.md`,
`DOMAIN.md`, `DATABASE.md`, `MODULES.md`, `ARCHITECTURE.md`, `SECURITY.md` y `TESTING.md`,
reutilizando la infraestructura existente (RBAC, Policies, `AuditLogger`, `DocumentSequence`,
módulos `budgets`/`spare_parts`, FormRequests y patrones de UI de Fases 4–5).

**Resultados reales (validación ejecutada 2026-09-18 en `docker exec iam-manage-it-app`):**

- **`php artisan test --filter 'Budget|SparePart'`** — **64 passed (200 assertions)** ✅
- **`php artisan test`** (suite default completa, Phases 0–6) — **318 passed (798 assertions)** ✅
  (incl. `PlanCrudTest` sin colisión; sin regresión en Fases 0–5)
- **`php artisan test --configuration phpunit.integration.xml`** (PostgreSQL `iam_manage_it_test`) —
  **39 passed (45 assertions)** ✅
- **`php artisan migrate:fresh --seed`** sobre PostgreSQL `iam_manage_it` — **OK**: 28 migraciones
  aplicadas y todos los seeders DONE (incl. `EnablePhase6ModulesSeeder`, `BudgetPermissionSeeder` y
  `SparePartPermissionSeeder`). Constraints verificados contra la BD vía `pg_constraint`
  (`PostgresBudgetSchemaTest`: UNIQUE `budgets.number`, UNIQUE `spare_parts.code`, CHECK
  quantity>0/unit_price>=0/discount 0..100/line_total>=0, FKs items→budget, items→spare_part,
  budget→client/converted_service). Módulos `budgets`/`spare_parts` `enabled=true`; los 8 permisos
  de la fase creados y otorgados por matriz.
- **`vendor/bin/pint`** — se corrigieron 15 issues de estilo en fase previa (EOF newlines, unused
  imports, FQCN); re-ejecutado todas las suites tras Pint → PASS.
- **Smoke manual** — login `admin@iam-manage-it.local`/`password` OK (200/302); `/dashboard`,
  `/budgets`, `/spare_parts`, `/spare_parts/suppliers` → 200; show de presupuesto draft (Enviar/Editar)
  y convertido (enlace OS-) → 200. Tras `view:clear` + reload php-fpm los índices renderizan con datos
  demo (PRE- y REP- reales).

---

## 2. Entregables por bloque

| Bloque | Entregable | Estado |
|---|---|---|
| 1 | Migración `2026_08_29_000009_create_budget_tables.php` (5 tablas + CHECKs PG) | ✅ implementado |
| 2 | Número `PRE-0000001` inmutable vía `DocumentSequence::generateFor('PRE')` (D017) | ✅ implementado |
| 3 | Enum `BudgetStatus` (draft/sent/approved/rejected/expired/converted + `canTransitionTo`/`isTerminal`/`actionFor`/`isEditable`) | ✅ implementado |
| 4 | Models (Budget, BudgetItem, BudgetStatusHistory append-only, SparePart, Supplier) + 3 factories | ✅ implementado |
| 5 | `BudgetService` (create/update/changeStatus/expire/convert + freezeItemsOnSend + totals + feedEquipmentHistory) | ✅ implementado |
| 6 | `SparePartService`/validación (CRUD, `code` UNIQUE, baja lógica `active`, borrado bloqueado si referenciado) | ✅ implementado |
| 7 | Máquina de estados del presupuesto (STATE-MACHINES §Budget) + historial append-only (D016) | ✅ implementado |
| 8 | RBAC/Policies (`budgets.*`, `spare_parts.*`) + FormRequests con authorize por transición | ✅ implementado |
| 9 | Controllers + rutas (binding `{budget:ulid}`, `{spare_part}`/`{supplier}` por id) + vistas UI (index/create/show/edit + suppliers) | ✅ implementado |
| 10 | Seeders (`EnablePhase6ModulesSeeder`, `BudgetPermissionSeeder`, `SparePartPermissionSeeder`, `DemoPhase6Seeder`) | ✅ implementado |
| 11 | Comando `app:expire-sent-budgets` (scheduler D010, actor sistema, AUDIT, idempotente) | ✅ implementado |
| 12 | Tests (CRUD, máquina de estados, secuencia, expiración, RBAC/IDOR, vistas, PG schema) | ✅ escritos — **ejecución PASS (64 + 318 + 39)** |

---

## 3. Detalle de código

### Migración
- `budgets` (id, `ulid` CHAR(26) UNIQUE, `number` UNIQUE, client_id FK restrict, status default
  draft, issue_date, valid_until, currency, tax_rate, discount_total, notes, equipment_id FK
  restrict NULL, service_id FK NULL, laboratory_entry_id FK NULL, `converted_service_id` FK
  `nullOnDelete` NULL, approved_by/approved_at, created_by/updated_by FK users, timestamps;
  índices client_id/status/valid_until).
- `budget_items` (budget_id FK cascade, kind STRING, `spare_part_id` FK spare_parts
  `restrictOnDelete` NULL, description, quantity, unit_price, discount_pct, line_total; CHECKs PG).
  SNAPSHOT inmutable del detalle.
- `budget_status_histories` (budget_id FK cascade, from_status, to_status, reason, user_id FK,
  created_at). APPEND-ONLY.
- `spare_parts` (id, `code` UNIQUE, name, category?, compatible_brand?, unit_price, stock?,
  min_stock?, active, supplier_id FK NULL, created_by/updated_by FK users, timestamps; índice
  supplier_id).
- `suppliers` (id, name, contact_name?, email?, phone?, address?, notes?, created_by/updated_by FK,
  timestamps).
- `down()` ordenado (items/historial → budgets → spare_parts → suppliers).

### Código
- **Enum** `BudgetStatus` string-backed: `draft`, `sent`, `approved`, `rejected`, `expired`,
  `converted`; `canTransitionTo()` (draft→sent; sent→approved|rejected|expired; approved→converted),
  `isTerminal()` (rejected/expired/converted), `isEditable()` (solo draft), `actionFor()` mapea
  transición→permiso (`sent`→`budgets.send`, `approved`→`budgets.approve`,
  `rejected`→`budgets.reject`, `expired`→`budgets.expire` SISTEMA, `converted`→`budgets.convert`).
- **Models** — `Budget` (HasUlid, casts status/fechas, `items()` snapshot, `statusHistory()`
  append-only, `client()/equipment()/service()/laboratoryEntry()/convertedService()`, scopes
  status/forClient/search(number)); `BudgetItem` (timestamps false, single uppercase
  yieldsSparePart accessor); `BudgetStatusHistory` (timestamps false, update/delete lanzan
  LogicException como LaboratoryEntryStatusHistory); `SparePart` (casts active bool; delete guard);
  `Supplier`. Factories: BudgetFactory, BudgetItemFactory, SparePartFactory.
- **Services** — `BudgetService::create` (totalización + auditoría budgets.create), `update` (solo
  editable + auditoría), `changeStatus` (dedica por `actionFor` el permiso exacto, valida transición,
  congela items al enviar, registra historial + auditoría), `expire` (scheduler, actor sistema),
  `convert` (**guard `status !== Approved` → LogicException**, crea Service OS- vía DocumentSequence,
  `converted_service_id`, attach equipo + `equipment_history` con `source_type=Budget::class`
  (D018), spare-part codes en `service_events.data` (origin `budget.convert`), historial + auditoría
  `budgets.convert`/`services.create`). Totales V1: `line_total=round(unit_price*qty*
  (1-discount/100),2)`; `subtotal=Σ line_total`, `tax_amount=round((subtotal-discount_total)*
  tax_rate/100,2)`; `total=subtotal-discount_total+tax_amount`; `discount > subtotal` →
  LogicException. Defaults: currency `Setting::get('app.currency')`, tax_rate nullable, issue_date
  hoy. D024: `equipment.owner_client_id !== client_id` → LogicException → error flash.
- **Policies** — `BudgetPolicy` (viewAny/view/create/update/**delete con `isEditable()`**/send/
  approve/reject/convert/expire), `SparePartPolicy`, `SupplierPolicy` (ambas viewAny/view/create/
  update/delete).
- **FormRequests** — Store/UpdateBudgetRequest (items min:1, kind rule-in, spare_part_id
  `required_if:kind,spare_part` + exists, description `nullable` + `required_unless:kind,spare_part`
  (hueco de strings vacíos corregido §18), quantity>0, unit_price>=0, discount_pct 0..100, cliente
  exists, validateDiscount ≤ subtotal), ChangeBudgetStatusRequest (authorize por `actionFor`),
  Store/UpdateSparePartRequest, Store/UpdateSupplierRequest.
- **Controllers** — `BudgetController` (index con filtros estado/cliente + búsqueda por número,
  create/store/show/edit/update + transiciones send/approve/reject/convert/delete vía
  `changeStatus`), `SparePartController` (index con filtros categoría/activo, create/show/edit/
  update/destroy **con params `SparePart $spare_part` alineados al binding `{spare_part}`** §18 y
  data key `'part'`), `SupplierController` (index/create/store/show/edit/update/destroy).
- **Rutas** — `routes/modules/budgets.php` (prefix `budgets`, middlewares module.active:budgets +
  permission por acción; binding `{budget:ulid}`), `routes/modules/spare_parts.php` (prefix
  `spare_parts`, middlewares module.active:spare_parts + permission; binding por id `{spare_part}`/
  `{supplier}`; suppliers anidados bajo `spare_parts/suppliers/...`). `routes/modules/index.php`:
  `require` añadido y `budgets`/`spare_parts` sacados del loop genérico.
- **Vistas** Blade — `budgets/{index,create,show,edit}` (sin queries en Blade; show con items
  snapshot, totales, historial de estados, acciones por estado con `@can` y formularios inline —
  patrón laboratorio) y `spare_parts/{index,create,show,edit}` +
  `spare_parts/suppliers/{index,create,show,edit}` (filtro categoría/activo; toggle activo;
  creación inline de supplier en el alta de repuesto).
- **Seeders** — `EnablePhase6ModulesSeeder` (habilita `budgets`+`spare_parts`, sort_order 17/18),
  `BudgetPermissionSeeder` — ADITIVO `syncWithoutDetaching` porque la matriz Fase 0 ya otorgaba
  budgets.view/create/update/approve/reject; agrega **send/convert/delete** — y
  `SparePartPermissionSeeder` (spare_parts.view/create/update/delete — primera creación). Matriz V1:
  super_admin→all; admin→todo salvo `budgets.expire` (solo sistema); secretary→view/create/update/
  send; technician/viewer→view; operator→view/create/update. `DemoPhase6Seeder` idempotente NO
  incluido en `DatabaseSeeder` (requiere un cliente existente).

---

## 4. Reglas de negocio implementadas

1. **Número permanente PRE- (D017)** — `DocumentSequence::generateFor('PRE')`, FOR UPDATE, único,
   nunca reutilizado. Formato `%07d` → `PRE-0000001` (convención real del proyecto, igual que
   `LAB-0000001`/`OS-0000001` de fases previas; los ejemplos de 6 dígitos en docs de diseño son
   ilustrativos).
2. **Items snapshot (D021/D024)** — el presupuesto guarda el detalle inmutable (descripción, precio,
   descuento, sub-total por línea) en el momento del alta; al enviar (`draft→sent`) se congela;
   aprobar/convetir NO muta los items/importes del presupuesto.
3. **Máquina de estados (STATE-MACHINES §Budget)** — draft→sent (`budgets.send`, congela items);
   sent→approved (`budgets.approve`, approved_by/approved_at); sent→rejected (`budgets.reject`,
   motivo opcional); sent→expired (`budgets.expire`, SOLO scheduler D010, actor sistema);
   approved→converted (`budgets.convert`, crea OS- + `converted_service_id`, historial + auditoría).
   `rejected|expired|converted` terminales. Historial append-only por transición (D016) +
   auditoría `budgets.*`.
4. **Borrado solo en draft** — con `budgets.delete`; items e historial en cascada; prohibido en
   estados enviados (Policy `delete` exige `isEditable()` → 403). Rechazo/vencido son terminales
   (STATE-MACHINES no define `cancelled` para budgets).
5. **Conversión (#29)** — crea Service `service_type=corrective` `priority=normal` status pending con
   problem `'Convertido del presupuesto '+number`; atacha el equipo del presupuesto + alimenta
   `equipment_history` (origen obligatorio, D018) y registra los códigos de repuesto en
   `service_events.data` (origin `budget.convert`) — sin tabla `service_spare_parts` inventada
   (PENDIENTE humana, TRACEABILITY #29.1). Doble conversión → LogicException (guard de estado).
6. **Repuestos (#28)** — `code` UNIQUE; `stock`/`min_stock` opcionales SIN movimientos V1 (P19);
   `active` para baja lógica; no se borra un repuesto referenciado por `budget_items`
   (`restrictOnDelete` + Policy + guard con mensaje claro).
7. **RBAC/IDOR** — middleware `permission:` sin bypass de super_admin; `actionFor()` exige el permiso
   exacto por transición; binding ULID (`{budget:ulid}`) → 404 en inexistente; spare_parts/suppliers
   por id (no son raíces públicas, D017); módulo deshabilitado → 403.

---

## 5. Tests (ejecutados — PASS)

| Suite | Archivo | Resultado |
|---|---|---|
| Feature | `tests/Feature/Budget/BudgetTestCase.php` (base) | ✅ |
| Feature | `tests/Feature/Budget/BudgetCrudTest.php` | ✅ 15/15 |
| Feature | `tests/Feature/Budget/BudgetStateMachineTest.php` | ✅ 11/11 |
| Feature | `tests/Feature/Budget/BudgetExpiryCommandTest.php` | ✅ 3/3 |
| Feature | `tests/Feature/Budget/BudgetIdentifierSequenceTest.php` | ✅ 4/4 |
| Feature | `tests/Feature/Budget/BudgetRbacIdorTest.php` | ✅ 6/6 |
| Feature | `tests/Feature/Budget/BudgetViewsRenderTest.php` | ✅ 5/5 |
| Feature | `tests/Feature/SparePart/SparePartCrudTest.php` | ✅ 8/8 |
| Feature | `tests/Feature/SparePart/SparePartRbacIdorTest.php` | ✅ 6/6 |
| Feature | `tests/Feature/SparePart/SparePartViewsRenderTest.php` | ✅ 6/6 |
| **Integración PostgreSQL** | `tests/Integration/PostgresBudgetSchemaTest.php` | ✅ 8/8 |

Comandos ejecutados (resultado real):
- Suite default (SQLite): `php artisan test` → **318 passed (798 assertions)**.
- Fase 6 aislada: `php artisan test --filter 'Budget|SparePart'` → **64 passed (200 assertions)**.
- Integración (PostgreSQL `iam_manage_it_test`): `php artisan test --configuration
  phpunit.integration.xml` → **39 passed (45 assertions)**; Budgets/SpareParts aportan 8/8
  (UNIQUE budgets.number, UNIQUE spare_parts.code, CHECK quantity/price/discount/line_total, FKs
  items→budget/spare_part, budget→client/converted_service, migración limpia).

---

## 6. Verificaciones (mandatos) — todas ejecutadas

1. **Máquina de estados** — ✅ PASS — `BudgetStateMachineTest` 11/11 (draft→sent congela items;
   sent→approved/rejected; approved→converted crea OS- + converted_service_id sin mutar items;
   expired solo por scheduler con AUDIT system; terminales irreversibles; historial append-only).
2. **Conversión #29 / no-mutación del presupuesto** — ✅ PASS — el servicio creado referencia
   `converted_service_id`; los items/importes del presupuesto permanecen intactos; doble conversión
   rechazada; equipo + `equipment_history` con origen correto; códigos de repuesto en
   `service_events.data`.
3. **Identificador PRE-** — ✅ PASS — `BudgetIdentifierSequenceTest` 4/4 (secuencial, único,
   no reutilizado, formato `%07d`).
4. **Expiración scheduler (D010)** — ✅ PASS — `BudgetExpiryCommandTest` 3/3 (marca sent vencidos →
   expired; AUDIT con actor system; idempotente sobre ya-expired).
5. **Borrado restrictivo** — ✅ PASS — solo en draft (403 en sent/approved); items/historial en
   cascada; repuesto referenciado no borrable.
6. **RBAC/IDOR por HTTP** — ✅ PASS — `BudgetRbacIdorTest` 6/6 + `SparePartRbacIdorTest` 6/6 (403 sin
   permiso; acceso por RBAC y no por dueño; binding ULID 404; módulo deshabilitado; transiciones
   exigen permiso exacto).
7. **Vistas renderizan** — ✅ PASS — `BudgetViewsRenderTest` 5/5 + `SparePartViewsRenderTest` 6/6
   (index/create/show/edit + suppliers con datos reales; acciones condicionales por estado/permiso).
8. **Constraints PostgreSQL** — ✅ PASS — `PostgresBudgetSchemaTest` 8/8 + `pg_constraint` directo.
9. **`migrate:fresh --seed`** — ✅ PASS — 28 migraciones + seeders sobre `iam_manage_it`; módulos
   `budgets`/`spare_parts` enabled; permisos `budgets.send/convert/delete` agregados por seeder
   ADITIVO y `spare_parts.*` creados.
10. **Pint** — ✅ PASS — 15 issues de estilo corregidos (auto-fix): EOF newlines, unused imports,
    clases FQCN; suites re-ejecutadas tras Pint → verdes. Estática (phpstan/larastan/psalm) NO
    disponible (§15).

---

## 7. Estado de datos y módulo

- Módulos `budgets` y `spare_parts`: `enabled=true` (persistido por `EnablePhase6ModulesSeeder`,
  sort_order 17/18).
- Permisos otorgados: super_admin→**all**; admin→budgets.view/create/update/delete/send/approve/
  reject/convert + spare_parts.* (sin `budgets.expire`, reservado al sistema); secretary→view/
  create/update/send; technician/viewer→view; operator→view/create/update. `spare_parts.*` por
  primera vez en `SparePartPermissionSeeder`; `budgets.send/convert/delete` agregados por
  `BudgetPermissionSeeder` a la matriz existente (ADITIVO, `syncWithoutDetaching`).
- Super admin de respaldo: `admin@iam-manage-it.local` / `password`.

---

## 8. Decisiones de alcance (ver PHASE-6-DESIGN-REVIEW.md §10)

1. **Guarantías (#57, TRACEABILITY fila 36)** — dependen de `services.close` + stickers
   (QR/Labels, Fase 7) y `label_generations`; el modelo ya está en DATABASE.md §215–219 pero NO se
   implementa en esta fase (no hay consumidor).
2. **Asociación formal repuestos→servicio (#29.1)** — sin entidad documentada; la conversión
   registra los códigos de repuesto en `service_events.data`. La tabla `service_spare_parts`
   formal queda PENDIENTE humana.
3. **Movimientos de stock** — `spare_parts.stock`/`min_stock` son iniciales SIN movimientos V1
   (DECISIONS P19); no se inventa un libro de movimientos.
4. **Totales/impuesto** — V1 con `tax_rate` ESTÁTICO por presupuesto y `Setting::get('app.currency')`;
   los imports/impuestos no cambian el presupuesto ya enviado (fiscalidad real PENDIENTE humana,
   TASK-00-CLOSURE puntos fiscales).
5. **`budgets.expire` exclusivo del sistema** — el comando usa actor sistema; ningún rol puede
   expirar manualmente un presupuesto.
6. **Nombre de versión de demostración** — `DemoPhase6Seeder` idempotente, NO en `DatabaseSeeder`
   (prerequisito: un cliente existente; se creó el cliente demo manualmente durante validación).

---

## 15. Limitaciones y deuda técnica reconocida

- **Estática no disponible** — sin phpstan/larastan/psalm en `vendor/bin` ni `composer.json`. No se
  instala software global; no se reportan resultados inexistentes.
- **Fase 1 flake pre-existente** — `PlanCrudTest`/factory `equipment_types.slug` (colisión de
  nombres de Faker, ya documentado en PHASE-5-CLOSURE §15/§18.5). En la validación de Fase 6
  aparecieron 2 corridas del full suite con este `UniqueConstraintViolationException`; la corrida
  final de cierre pasó 318/318. NO es regresión de Fase 6; no se toca la factory de Fase 1.
- **Concurrencia PRE-** — `DocumentSequence` usa FOR UPDATE; no se fuerza contención paralela real
  (misma limitación que Fases 2/3/4/5).
- **Estados de navegación** — el flake y la primera corrida de validación evidenciaron vistas
  compiladas obsoletas en `storage/framework/views` y OPcache de php-fpm; tras `view:clear` +
  reload de php-fpm el smoke manual quedó verde (§18.3).

---

## 16. Validación ejecutada (2026-09-18, entorno Docker disponible)

| # | Comando | Resultado real |
|---|---|---|
| 1 | `php artisan test --filter 'Budget|SparePart'` | ✅ **64 passed (200 assertions)** |
| 2 | `php artisan test` | ✅ **318 passed (798 assertions)** |
| 3 | `php artisan test --configuration phpunit.integration.xml` | ✅ **39 passed (45 assertions)** |
| 4 | `php artisan migrate:fresh --seed` (PostgreSQL `iam_manage_it`) | ✅ **OK** (28 migraciones + seeders) |
| 5 | `vendor/bin/pint` | ✅ **15 issues corregidos; suites re-ejecutadas en verde** |
| 6 | Smoke manual por HTTP (login, índices, shows) | ✅ 200/302 (login), 200 (dashboard/budgets/spare_parts/suppliers/shows) |

Nota de la corrida inicial: `php artisan test --filter 'Budget|SparePart'` mostró fallos por defectos
reales (§18); tras corregir la causa raíz se re-ejecutaron TODAS las suites y quedaron en verde. No
se deshabilitó ningún test ni se debilitó aserción alguna.

---

## 17. Decisión de cierre

**FASE 6 — PASS** (2026-09-18).

Criterio cumplido: todas las validaciones del §16 se ejecutaron con resultado positivo sobre SQLite y
PostgreSQL, migraciones+seeders OK, Pint limpio, sin regresión en Fases 0–5 (318/318 en la corrida
final), smoke manual verde en la app real.

**Próximo paso:** NO se inicia Fase 7 (QR/Labels/Documents). Se espera autorización explícita.

---

## 18. Defectos reales detectados y corregidos durante la validación

1. **Crash de factory por `fake()->optional()`** — `BudgetFactory` usaba
   `fake()->optional()->dateTimeThisYear()->format('Y-m-d')`; cuando `optional()` devolvía `null` se
   lanzaba error. Corregido a `fake()->boolean(70) ? fake()->dateTimeThisYear()->format('Y-m-d') :
   null`. Bloqueaba 30+ tests.
2. **Validación de `items.*.description` en strings vacíos** — `ConvertEmptyStringsToNull` convertía a
   `null` la descripción vacía de items kind=spare_part; la regla `'string'` lo rechazaba. Corregido a
   `['nullable', 'required_unless:items.*.kind,spare_part', 'string', 'max:500']` en Store y Update.
3. **Alineación de binding `{spare_part}`** — `SparePartController` usaba params `SparePart $part`
   mientras el routing usa `{spare_part}`; el binding implícito no resolvía (mostraba modelos vacíos:
   200 con id inexistente, 403 al update, 500 en edit). Renombrados los params a
   `SparePart $spare_part` en show/edit/update/destroy (la key de la vista `'part'` se mantiene).
4. **Borrado en estados enviados permitido por Policy** — `BudgetPolicy::delete` solo exigía el
   permiso; tras el fix exige además `$budget->isEditable()` → 403 en sent/approved (draft-only),
   alineado con la regla 4 y el test de CRUD.
5. **Conversión sin guard de estado** — `BudgetService::convert` validaba solo la ausencia de
   `converted_service_id`; al convertir un presupuesto no-approved (p. ej. factory `convertedBudget`)
   se rompía. Añadido guard `status !== BudgetStatus::Approved` → LogicException (invariante correcto:
   conversión solo desde approved).
6. **Método de modelo inexistente en test** — `BudgetStateMachineTest` llamaba `$this->budget()->sent()`
   (no existía); corregido al helper `sentBudget()`.
7. **Identificador de 6 vs 7 dígitos en asserts** — los asserts iniciales esperaban `PRE-000001`;
   la convención real es `%07d` (`PRE-0000001`). Se corrigieron los asserts (no el código: la
   secuencia ya era correcta).
8. **Vistas compiladas / OPcache obsoletas en producción** — al validar por HTTP, `/budgets`,
   `/spare_parts` y `/spare_parts/suppliers` fallaban (`Route [spare_parts.index] not defined`,
   `Undefined variable $statuses`) a pesar de que `route:list` mostraba las rutas: `php-fpm` mantenía
   vistas compiladas y opcodes antiguos. Resuelto con `php artisan view:clear` + `kill -USR2 1` en el
   contenedor (reload php-fpm). El CLI (artisan) no reproduce porque cada proceso es nuevo.

## 19. Limitaciones y deuda técnica registrada

Ver también §15 (estática no disponible, concurrencia PRE-, flake de Fase 1). Además, durante el
cierre se registró:

- **Permisos legacy de `RolePermissionSeeder` (Fase 0)** — la matriz genérica crea nombres extra
  (`budgets.assign`, `budgets.close`, `budgets.reopen`, `budgets.approve`, `budgets.reject`,
  `budgets.execute`, `budgets.reveal`, `budgets.restore`, `budgets.export`, `budgets.import`) que la
  Fase 6 no usa (`approve`/`reject` SÍ se usan, el resto son artefactos sin método de Policy).
  `BudgetPermissionSeeder` es ADITIVO para no romper la matriz. No se modificaron por estar fuera de
  alcance de Fase 6.
- **`DemoPhase6Seeder` no serializable en seed completo** — requiere un cliente existente; se
  documenta en su DocBlock y no forma parte de `DatabaseSeeder`.