# PHASE-5-CLOSURE — Laboratory (Fase 5)

Estado: **FASE 5 — PASS** ·
Workspace `D:\code\iam-manage-it` · Fecha cierre: 2026-09-17

> Cierre declarado tras **ejecución real** de la validación completa (§16): todas las suites en verde,
> sin regresión en Fases 0–4, migraciones/seeders PostgreSQL verificados contra `iam_manage_it` y Pint
> limpio. Los defectos reales encontrados durante la validación se corrigieron con causa raíz (registro
> completo en §18) y se re-validó.

> Objetivo restringido: dominio Laboratory — ingreso físico multi-equipo (LAB-), accesorios por equipo,
> máquina de estados del ingreso, egreso con verificación (#26), credenciales cifradas por EQUIPO (#24),
> comprobante imprimible (#25), sincronización de `Equipment.status = in_laboratory` y `equipment_history`
> (D018), coherencia D024, RBAC/IDOR, UI, integración PostgreSQL y cierre documental.
> **NO** se inicia Fase 6 (Budgets/SpareParts).

**Nota de cierre:** la fase se implementó COMPLETA, las suites se escribieron y la validación se
**ejecutó y pasó** (2026-09-17). Durante ella se detectaron y corrigieron defectos reales (ver §18).

---

## 1. Resumen ejecutivo

Se implementó el dominio Laboratory completo sobre el monolito modular Laravel 12 conforme a
`DECISIONS.md` (D011/D016/D017/D018/D021/D024/D026/D028), `PHASE-5-LABORATORY-DESIGN-REVIEW.md`,
`DOMAIN.md`, `DATABASE.md`, `MODULES.md`, `ARCHITECTURE.md`, `SECURITY.md` y `TESTING.md`,
reutilizando la infraestructura existente (RBAC, Policies, `AuditLogger`, `DocumentSequence`,
módulo `laboratory`, FormRequests y patrones de UI de Fase 4).

**Resultados reales (validación ejecutada 2026-09-17 en `docker exec iam-manage-it-app`):**

- **`php artisan test --filter Laboratory`** — **51 passed (151 assertions)** ✅
- **`php artisan test`** (suite default completa, Phases 0–5) — **254 passed (598 assertions)** ✅
  (incl. `PlanCrudTest` sin colisión; sin regresión en Fases 0–4)
- **`php artisan test --configuration phpunit.integration.xml`** (PostgreSQL `iam_manage_it_test`) —
  **31 passed (36 assertions)** ✅
- **`php artisan migrate:fresh --seed`** sobre PostgreSQL `iam_manage_it` — **OK**: 27 migraciones
  aplicadas y todos los seeders DONE (incl. `EnablePhase5ModulesSeeder` y `LaboratoryPermissionSeeder`).
  Constraints verificados contra la BD vía `pg_constraint` (FKs client_id/created_by/received_by/
  updated_by/exit_technician, equipment_id, laboratory_entry_id, laboratory_entry_equipment_id;
  UNIQUE `number` y `ulid`, UNIQUE par `(entry_id, equipment_id)`, CHECK `quantity > 0`, PKs).
  Módulo `laboratory.enabled = true`; los 7 permisos de la fase creados y otorgados por matriz.
- **`vendor/bin/pint`** — se corrigieron 35 issues de estilo en 35 archivos de la fase (auto-fix);
  re-ejecutado `pint --test --dirty` → **PASS (304 files)**. Sin cambios en Fases 0–4.

---

## 2. Entregables por bloque

| Bloque | Entregable | Estado |
|---|---|---|
| 1 | Migración `2026_08_29_000008_create_laboratory_tables.php` (5 tablas + CHECK cantidad PG) | ✅ implementado |
| 2 | Número `LAB-000001` inmutable vía `DocumentSequence::generateFor('LAB')` (D017) | ✅ implementado |
| 3 | Enum `LaboratoryEntryStatus` (open/in_progress/ready_for_pickup/closed/cancelled + `canTransitionTo`/`isTerminal`/`actionFor`) | ✅ implementado |
| 4 | Models (LaboratoryEntry, LaboratoryEntryEquipment, LaboratoryEntryItem, LaboratoryEntryStatusHistory append-only, LaboratoryCredential cifrada) + 4 factories | ✅ implementado |
| 5 | `LaboratoryEntryService` (create/update/changeStatus/advance/closeEgress/cancel/printReceipt + syncEquipment/syncItems/egressFields/markReturnedItems + feedEquipHistory) | ✅ implementado |
| 6 | `LaboratoryCredentialService` (CRUD + reveal con auditoría) | ✅ implementado |
| 7 | Máquina de estados del ingreso (STATE-MACHINES D021) + historial append-only (D016) | ✅ implementado |
| 8 | RBAC/Policies (`laboratory.*`, `laboratory.credentials.reveal`) + 7 FormRequests | ✅ implementado |
| 9 | Controllers + rutas (binding `{entry:ulid}`) + vistas UI (index/create/show/edit + credentials index/create/show/edit/reveal) | ✅ implementado |
| 10 | Seeders (`EnablePhase5ModulesSeeder`, `LaboratoryPermissionSeeder`) | ✅ implementado |
| 11 | Tests (CRUD, máquina de estados, credenciales, RBAC/IDOR, vistas, secuencia, PG schema) | ✅ escritos — **ejecución PASS (51 + 254 + 31)** |

---

## 3. Detalle de código

### Migración
- `laboratory_entries` (id, `ulid` CHAR(26) UNIQUE, `number` UNIQUE, client_id FK restrict,
  `status` default open, problem_report/intake_notes, entry_datetime, received_by FK users,
  exit_datetime, exit_technician FK specialists, diagnosis/work_performed/final_condition/exit_notes,
  `receipt_printed_at` (#25), created_by/updated_by FK users, timestamps; índices client_id/status).
- `laboratory_entry_equipment` (laboratory_entry_id FK cascade, equipment_id FK restrict,
  condition_in/condition_out/observations, **UNIQUE(entry_id, equipment_id)**, índice equipment_id).
- `laboratory_entry_items` (laboratory_entry_equipment_id FK cascade, name, quantity CHECK(>0) en PG,
  condition, returned_at; índice fk).
- `laboratory_entry_status_history` (entry_id FK cascade, from_status, to_status, reason, user_id FK,
  created_at; índice entry_id y to_status). APPEND-ONLY.
- `laboratory_credentials` (equipment_id FK cascade, label, username_encrypted?, secret_encrypted,
  notes_encrypted?, created_by/updated_by FK users; índice equipment_id). Cifrado vía cast `encrypted`.
- `down()` ordenado (credenciales → histórico → items → puente → entries).

### Código
- **Enum** `LaboratoryEntryStatus` string-backed: valores, `label()`, `allowedTransitions()` (open→
  in_progress|cancelled; in_progress→ready_for_pickup|closed|cancelled; ready_for_pickup→closed|
  cancelled; closed/cancelled terminales), `canTransitionTo()`, `isTerminal()`, `actionFor()` mapea
  transición→permiso (`closed`→`laboratory.close_egress`, `cancelled`→`laboratory.cancel`, resto→
  `laboratory.update`).
- **Models** — `LaboratoryEntry` (HasUlid, casts status/datetime, relaciones client/equipment
  (pivot con condition_in/out/observations), entryEquipment, items **hasManyThrough via puente**,
  statusHistory append-only, receivedBy/exitTechnician/createdBy/updatedBy, scopes status/forClient/
  search(number)); `LaboratoryEntryEquipment` (sin timestamps); `LaboratoryEntryItem` (timestamps
  false, casts returned_at datetime, quantity int); `LaboratoryEntryStatusHistory` (timestamps false
  con created_at default; update/delete/forceDelete lanzan LogicException); `LaboratoryCredential`
  (casts `encrypted` sobre *_encrypted).
- **Services** — `LaboratoryEntryService::create` (LAB- atómico, syncEquipment, historial
  open→open + auditoría, equipos a in_laboratory), `update` (bloquea terminales), `changeStatus`
  (valida transición, campos de egreso, markReturnedItems, historial + auditoría, restaura equipos
  activos en closed/cancelled), `advance`, `closeEgress` (#26), `cancel` (motivo obligatorio),
  `printReceipt` (#25). Reglas internas: D024 (owner_client_id ≠ client_id → error), equipos
  terminales rechazados, egressFields exige condition_out POR EQUIPO, markReturnedItems exige
  returned_at de todos los accesorios, `feedEquipmentHistory` registra `source_type =
  LaboratoryEntry::class` + `source_id = entry`. Idempotente sobre UNIQUE(entry,equipment).
- `LaboratoryCredentialService::create/update/reveal` — secretos NUNCA en auditoría (solo
  equipment_id/label); `reveal` fuerza descifrado y audita `laboratory.credentials.reveal`.
- **Policies** — `LaboratoryEntryPolicy` (viewAny/view/create/update/delete/closeEgress/cancel),
  `LaboratoryCredentialPolicy` (viewAny/view/create/update/delete/reveal).
- **FormRequests** — Store/UpdateLaboratoryEntryRequest (equipment min:1, distinct, exists; items),
  ChangeLaboratoryStatusRequest (authorize con `actionFor`), CloseLaboratoryEgressRequest (exige
  in_progress/ready_for_pickup + permiso de egreso; equipment_conditions/returned_items),
  CancelLaboratoryEntryRequest (motivo obligatorio), Store/UpdateLaboratoryCredentialRequest.
- **Controllers** — `LaboratoryController` (index/create/store/show/edit/update/changeStatus/
  closeEgress/cancel/printReceipt; `availableEquipment()` excluye terminales),
  `LaboratoryCredentialController` (index/create/store/show/edit/update/destroy/reveal con
  `authorize('reveal')`).
- **Rutas** — `routes/modules/laboratory.php`: prefix `laboratory`, middlewares
  module.active:laboratory + permission (status/egress/cancel/receipt con `laboratory.update` base;
  reveal con `laboratory.credentials.reveal`); binding `{entry:ulid}`, `{credential}` por id (no hay
  columna ulid en laboratory_credentials). `routes/modules/index.php`: `require` añadido y
  `laboratory` sacado del loop genérico.
- **Vistas** Blade — `laboratory/{index,create,show,edit}` (sin queries en Blade; show con formularios
  de avanzar/egreso/cancelación/comprobante condicionados por `@can` y partial `partials/egress-form`
  con condition_out por equipo + checkbox devoluciones) y
  `laboratory/credentials/{index,create,show,edit,reveal}` (index/show/edit jamás renderizan secretos;
  reveal es la única vista que muestra valores descifrados).
- **Seeders** — `EnablePhase5ModulesSeeder` (habilita `laboratory`) y `LaboratoryPermissionSeeder`
  (7 permisos; matriz: super_admin→all, admin→all+reveal, secretary/viewer→view,
  technician→view/create/update/close_egress, operator→view/create/update); `DatabaseSeeder` ampliado.

---

## 4. Reglas de negocio implementadas

1. **Número permanente LAB- (D017)** — `DocumentSequence::generateFor('LAB')`, FOR UPDATE, único,
   nunca reutilizado.
2. **Ingreso multi-equipo (D011)** — puente N:M con condition_in/out por equipo y UNIQUE
   (entry,equipment); accesorios ligados al EQUIPO concreto; coherencia D024 (equipo debe pertenecer
   al cliente del ingreso); equipos en estado terminal no ingresan.
3. **Máquina de estados (D021)** — open→in_progress (laboratory.update); in_progress→ready_for_pickup
   (update, AUDIT); in_progress|ready_for_pickup→closed (laboratory.close_egress, AUDIT, irreversible);
   open|in_progress|ready_for_pickup→cancelled (laboratory.cancel, motivo OBLIGATORIO, AUDIT).
   `closed|cancelled` terminales. Historial append-only por transición (D016).
4. **Egreso (#26)** — exige exit_technician + condition_out POR EQUIPO y la devolución verificada de
   todos los accesorios (`returned_items` → `returned_at`); equipos restaurados a `active` con
   `equipment_history` cuyo origen es el ingreso (D018).
5. **Sincronización Equipment.status (D018)** — intake → `in_laboratory`; egreso/cancelación → `active`;
   historial + Auditoría en cada cambio (AUDIT hacia/desde in_laboratory).
6. **Credenciales (#24, SECURITY.md)** — cifrado en reposo (cast encrypted); la fila cruda jamás
   contiene el secreto; revelación exige `laboratory.credentials.reveal` (middleware + policy) y audita
   cada consulta; datos sensibles excluidos de la auditoría; no se muestran en listados/export/QR/API.
7. **Comprobante (#25)** — `receipt_printed_at` marcable en cualquier estado ≥ open (PDF diferido, D028).
8. **RBAC/IDOR** — middleware `permission:` sin bypass de super_admin (a super_admin se le otorga todo
   por seeder); `actionFor()` exige el permiso exacto por transición; binding ULID (404 en inexistente);
   módulo deshabilitado → 403.

---

## 5. Tests (ejecutados — PASS)

| Suite | Archivo | Resultado |
|---|---|---|
| Feature | `tests/Feature/Laboratory/LaboratoryTestCase.php` (base) | ✅ |
| Feature | `tests/Feature/Laboratory/LaboratoryCrudTest.php` | ✅ 13/13 |
| Feature | `tests/Feature/Laboratory/LaboratoryStateMachineTest.php` | ✅ 15/15 |
| Feature | `tests/Feature/Laboratory/LaboratoryCredentialTest.php` | ✅ 9/9 |
| Feature | `tests/Feature/Laboratory/LaboratoryRbacIdorTest.php` | ✅ 8/8 |
| Feature | `tests/Feature/Laboratory/LaboratoryViewsRenderTest.php` | ✅ 5/5 |
| Feature | `tests/Feature/Laboratory/LaboratoryIdentifierSequenceTest.php` | ✅ 1/1 |
| **Integración PostgreSQL** | `tests/Integration/PostgresLaboratorySchemaTest.php` | ✅ 8/8 |

Comandos ejecutados (resultado real):
- Suite default (SQLite): `php artisan test` → **254 passed (598 assertions)**.
- Fase 5 aislada: `php artisan test --filter Laboratory` → **51 passed (151 assertions)**.
- Integración (PostgreSQL `iam_manage_it_test`): `php artisan test --configuration phpunit.integration.xml`
  → **31 passed (36 assertions)**; Laboratory aporta 8/8 (UNIQUE number, UNIQUE par, CHECK cantidad,
  FKs válidas, credenciales cifradas en fila cruda).

---

## 6. Verificaciones (mandatos) — todas ejecutadas

1. **Máquina de estados** — ✅ PASS — `LaboratoryStateMachineTest` 15/15 (open→in_progress→
   ready_for_pickup→closed; cancelación con motivo desde no terminales; terminales finales; egreso sin
   saltos; permisos close_egress/cancel; historial append-only).
2. **Egreso #26 / restauración equipos** — ✅ PASS — condition_out por equipo obligatorio,
   devoluciones verificadas, `equipment_history` con origen=ingreso (D018).
3. **Cifrado de credenciales** — ✅ PASS — `LaboratoryCredentialTest` 9/9 + PG (fila cruda sin secreto;
   reveal con permiso + auditoría; listados sin secretos).
4. **D024 / equipos terminales** — ✅ PASS — rechazo por owner y por estado terminal.
5. **Identificador LAB-** — ✅ PASS — secuencial, único, no reutilizado.
6. **RBAC/IDOR por HTTP** — ✅ PASS — `LaboratoryRbacIdorTest` 8/8 (403 sin permiso; acceso por RBAC y
   no por dueño; binding ULID 404; módulo deshabilitado).
7. **Vistas renderizan** — ✅ PASS — `LaboratoryViewsRenderTest` 5/5 (7 vistas con datos reales; secretos
   solo tras reveal).
8. **Constraints PostgreSQL** — ✅ PASS — `PostgresLaboratorySchemaTest` 8/8 + `pg_constraint` directo.
9. **`migrate:fresh --seed`** — ✅ PASS — 27 migraciones + seeders sobre `iam_manage_it`.
10. **Pint** — ✅ PASS — `pint --dirty` corrigió 35 issues de la fase; `pint --test --dirty` → PASS
    (304 files); estática (phpstan/larastan/psalm) NO disponible (§15).

---

## 7. Estado de datos y módulo

- Módulo `laboratory`: `enabled=true` (persistido por `EnablePhase5ModulesSeeder`).
- Permisos otorgados por `LaboratoryPermissionSeeder`: super_admin→**all** (indispensable: middleware
  `permission:` usa `hasPermissionTo()` sin bypass); admin→todos + reveal; secretary/viewer→view;
  technician→view/create/update/close_egress; operator→view/create/update.
- Super admin de respaldo: `admin@iam-manage-it.local` / `password`.

---

## 8. Decisiones de alcance (ver PHASE-5-LABORATORY-DESIGN-REVIEW.md §10)

1. **Comprobante PDF (#25)** — solo `receipt_printed_at`; la impresión/PDF queda DIFERIDA (D028, Fase de
   documentos). No se inventa un motor de PDF en esta fase.
2. **Fotos / attachments (D026)** — se documentan las cardinalidades, pero NO se implementa el flujo de
   carga en esta fase (sin consumidor de archivos aún; la tabla `attachments` ya soporta
   laboratory_entries como attachable).
3. **Alta inline de equipos** — "permitir ingreso de equipo aún-no-registrado" (audit I1) NO se
   implementa: los equipos deben existir antes (dependencia Laboratory→Equipment); el selector de
   `availableEquipment()` excluye terminales.
4. **Accesorios "no devueltos"** — no se modela alternativa: el egreso EXIGE devolución verificada;
   si el accesorio no vuelve, la cancelación administrativa del ingreso es el camino auditable (#26).
5. **Permisos de egreso/cancelación como permisos dedicados** — `laboratory.close_egress` y
   `laboratory.cancel` separados de `laboratory.update` (matriz V1: technician egresa pero no cancela;
   solo admin/super_admin cancelan).
6. **`laboratory.credentials.reveal` solo super_admin/admin** — acceso sensible MAXIMIZADO (riesgo de
   credenciales, INITIAL-AUDIT).
7. **Cancelación restaura equipos a `active`** — misma dinámica que egreso (equipos fuera de
   laboratorio sin estado residual).
8. **`ChangeLaboratoryStatusRequest`** valida por `actionFor` (permiso exacto por transición) con el
   middleware base `laboratory.update`; el formulario de "avance" en show se pinta con
   `allowedTransitions()`.

---

## 15. Limitaciones y deuda técnica reconocida

- **Estática no disponible** — sin phpstan/larastan/psalm en `vendor/bin` ni `composer.json`. No se
  instala software global; no se reportan resultados inexistentes.
- **Fase 1 flake pre-existente** — `PlanCrudTest`/factory `equipment_types.slug` (colisión de nombres
  de Faker). NO es regresión de Fase 5; no se toca la factory de Fase 1. La suite pasó 254/254 en la
  corrida final de cierre; el helper de Fase 5 (`LaboratoryTestCase::equipment()`) genera slug único
  para evitar el disparador en tests que crean dos tipos (§18.5).
- **Concurrencia LAB-** — `DocumentSequence` usa FOR UPDATE; no se fuerza contención paralela real
  (misma limitación que Fases 2/3/4).
- **Revelación en view sin TTL/registro de expiración** — la vista reveal muestra los valores en la
  pantalla; la protección se mantiene por RBAC + auditoría; un TTL/cerrado automático se difiere.

---

## 16. Validación ejecutada (2026-09-17, entorno Docker disponible)

| # | Comando | Resultado real |
|---|---|---|
| 1 | `php artisan test --filter Laboratory` | ✅ **51 passed (151 assertions)** |
| 2 | `php artisan test` | ✅ **254 passed (598 assertions)** |
| 3 | `php artisan test --configuration phpunit.integration.xml` | ✅ **31 passed (36 assertions)** |
| 4 | `php artisan migrate:fresh --seed` (PostgreSQL `iam_manage_it`) | ✅ **OK** (27 migraciones + seeders) |
| 5 | `vendor/bin/pint` (`--dirty` + `--test`) | ✅ **35 issues corregidos; luego PASS (304 files)** |

Nota de la corrida inicial: `php artisan test --filter Laboratory` mostró fallos por defectos reales
(§18); tras corregir la causa raíz se re-ejecutaron TODAS las suites y quedaron en verde. No se
deshabilitó ningún test ni se debilitó aserción alguna.

---

## 17. Decisión de cierre

**FASE 5 — PASS** (2026-09-17).

Criterio cumplido: todas las validaciones del §16 se ejecutaron con resultado positivo sobre SQLite y
PostgreSQL, migraciones+seeders OK, Pint limpio, sin regresión en Fases 0–4 (254/254 incl. `PlanCrudTest`).

**Próximo paso:** NO se inicia Fase 6 (Budgets/SpareParts). Se espera autorización explícita.

---

## 18. Defectos reales detectados y corregidos durante la validación

1. **Route shadowing `GET /laboratory/credentials` → 404 (producción)** — `routes/modules/laboratory.php`:
   la ruta literal `/credentials` (credentials.index) se registraba DESPUÉS de `/{entry:ulid}` (show); el
   binding ULID capturaba `/credentials` y daba 404. Corregido ordenando las rutas literales de
   credenciales ANTES de las parametrizadas con binding. Impacto: el índice de credenciales respondía
   404 en la app real.
2. **TypeError del helper de tests** — `LaboratoryTestCase::equipment()` declaraba
   `int $status = EquipmentStatus::Active->value`; el valor de un enum-backed es un string
   (`'active'`), provocando `TypeError` en 20+ tests. Corregido a `string`.
3. **Relación inexistente `Equipment::histories()`** — en los tests se usaba `histories()`, pero la
   relación del modelo es `history()` (existente desde Fase 2). Se corrigieron las dos llamadas en
   `LaboratoryCrudTest` y `LaboratoryStateMachineTest` a `history()`.
4. **Aserción incorrecta de cast enum** — `assertEquals(EquipmentStatus::InLaboratory->value,
   $equipment->fresh()->status)` comparaba string con el valor ya casteado a enum. Corregido a
   `assertSame(EquipmentStatus::InLaboratory, ...)`.
5. **Colisión `equipment_types.slug` (flake conocido de Fase 1)** — la factory de Phase 1 elige entre
   6 nombres fijos; al crear dos tipos en un mismo test (helper `equipment()` llamado dos veces) el
   slug colisionaba. Se documentó en §15; se resolvió en el helper de Fase 5 generando nombre/slug
   únicos por tipo (NO se tocó la factory de Fase 1 ni `PlanCrudTest`).
6. **`PostgresLaboratorySchemaTest::test_entry_equipment_pair_is_unique_in_postgres`** — faltaba
   declarar la excepción esperada (`expectException(QueryException::class)`); la UNIQUE constraint
   SÍ se disparaba (23505). Corregida la declaración de expectativa del test de integración.

## 19. Limitaciones y deuda técnica registrada

Ver también §15 (estática no disponible, concurrencia LAB-, revelación sin TTL, flake de Fase 1).
Además, durante el cierre se registró:

- **Permisos legacy de `RolePermissionSeeder`** (Fase 0) — la matriz genérica crea nombres extra
  pre-existentes (`laboratory.assign`, `laboratory.close`, `laboratory.approve`, `laboratory.export`,
  `laboratory.import`, `laboratory.reject`, `laboratory.reopen`, `laboratory.restore`,
  `laboratory.reveal`, `laboratory.execute`). Son artefactos de la matriz de Fase 0, NO se usan en la
  Fase 5 (que define `laboratory.close_egress`, `laboratory.cancel`, `laboratory.credentials.reveal`).
  No se modificaron por estar fuera de alcance de Fase 5.
- **`laboratory.credentials.reveal` en la matriz** — el seeder de la fase otorga reveal solo a
  super_admin/admin (SECURITY.md); el revelado nunca queda en listados/export/QR/API.