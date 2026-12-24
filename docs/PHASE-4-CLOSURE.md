# PHASE-4-CLOSURE — Servicios / Agenda (Fase 4)

Estado: **COMPLETO (PASS)** · Workspace `D:\code\iam-manage-it` · Fecha: 2026-09-10

> Objetivo restringido: dominio Services — orden de servicio (OS-), máquina de estados del servicio,
> asignaciones append-only de especialistas (D019), especialistas, agenda (turnos), detección de
> conflictos de solapamiento, historial/eventos append-only, acciones técnicas estandarizadas (#97),
> integración con Client/Affiliation/Equipment, RBAC/IDOR, UI, validación PostgreSQL y cierre
> documental. **NO** se inicia Fase 5 (Laboratory).

---

## 1. Resumen ejecutivo

Se implementó el dominio Services/Agenda completo sobre el monolito modular Laravel 12 (PostgreSQL)
conforme a `DECISIONS.md` (D008/D009/D016/D017/D018/D019/D021/D024), `architecture/STATE-MACHINES.md`,
`PHASE-4-SERVICE-DESIGN-REVIEW.md`, `DOMAIN.md`, `DATABASE.md`, `MODULES.md`, `ARCHITECTURE.md`,
`SECURITY.md` y `TESTING.md`, reutilizando infraestructura existente (RBAC, Policies, `AuditLogger`,
`DocumentSequence`, módulos `services`/`specialists`/`appointments`, FormRequests y patrones de UI).

- **Suite default (SQLite): 203 passed (447 assertions)** — incluye los 51 tests nuevos de Fase 4.
- **Suite de integración PostgreSQL: 23 passed (25 assertions)** — incluye `PostgresServicesSchemaTest`
  (UNIQUE `services.number`, UNIQUE parcial de asignación vigente, CHECK `service_actions`, FK, SIN
  columna `specialist_id` en `services`).
- **`php artisan migrate:fresh --seed`** sobre `iam_manage_it` (PostgreSQL): OK, sin errores; los 3
  seeders de Fase 4 (`EnablePhase4ModulesSeeder`, `TechnicalActionSeeder`, `ServicePermissionSeeder`)
  corren y son idempotentes (verificado con doble ejecución).
- **Pint: PASS (210 archivos)**; sin phpstan/larastan/psalm instalado (ver §15).
- Módulos `services`/`specialists`/`appointments` habilitados; permisos `services.*`, `specialists.*`,
  `appointments.*` otorgados según matriz V1 (super_admin recibe todo porque el middleware `permission:`
  no hace bypass).

---

## 2. Entregables por bloque

| Bloque | Entregable | Estado |
|---|---|---|
| 1 | Migraciones (specialists, services, service_equipment, service_assignments, service_events, technical_actions, service_actions, appointments) | ✅ |
| 2 | Número `OS-000001` inmutable vía `DocumentSequence::generateFor('OS')` (D017) | ✅ |
| 3 | Enums `ServiceStatus`/`ServiceType`/`ServicePriority`/`AppointmentStatus`/`SpecialistProfessionalType` | ✅ |
| 4 | Models del dominio (Service, ServiceEquipment, ServiceAssignment, ServiceEvent, TechnicalAction, ServiceAction, Appointment, Specialist) | ✅ |
| 5 | `ServiceService` (create/update/schedule/assign/reassign/changeStatus) | ✅ |
| 6 | `ServiceAssignment` append-only (D019): asignar/reasignar sin UPDATE/DELETE destructivo | ✅ |
| 7 | `AgendaService` (schedule/reschedule/cancel/done + detección de solapamiento `[start,end)` con FOR UPDATE) | ✅ |
| 8 | Máquina de estados `services.status` (architecture/STATE-MACHINES.md) + `ServiceEvent` append-only | ✅ |
| 9 | RBAC/Policies (`services.*`/`specialists.*`/`appointments.*`) + FormRequests | ✅ |
| 10 | Controllers + rutas (binding por ULID) + vistas UI | ✅ |
| 11 | Seeders (`EnablePhase4ModulesSeeder`, `TechnicalActionSeeder`, `ServicePermissionSeeder`) | ✅ |
| 12 | Tests (CRUD, máquina de estados, D019, agenda/conflicto, RBAC/IDOR, vistas, PG schema) | ✅ |

---

## 3. Detalle de código

### Migraciones (`database/migrations/2026_08_29_000005..000007`)
- `specialists` (user_id UNIQUE opcional → users, professional_type, status).
- `services` (number **UNIQUE** OS- vía document_sequences, client_id FK restrict, affiliation_id FK
  nullable nullOnDelete, service_type/priority/status, scheduled_date/scheduled_time, campos remotos,
  problem_description/diagnosis/work_performed, time_spent_minutes, visit_address, summary_for_history,
  final_condition, observations, `created_by` **nullable** nullOnDelete, `updated_by`). `case_id` NO se
  crea (decisión §18: sin consumidor en Fase 4).
- `service_equipment` (**UNIQUE** service_id+equipment_id), `service_assignments`
  (append-only; `unassigned_at` NULL = vigente; índice UNIQUE parcial en PG), `service_events`
  (append-only), `technical_actions` (catálogo `(category,name)` UNIQUE + seed), `service_actions`
  (CHECK catálogo-o-custom en PG), `appointments` (service_id FK, starts_at/ends_at, status,
  rescheduled_from_id self FK, `created_by` **NOT NULL** → users).

### Código
- **Enums string-backed**: `ServiceStatus` (pending/scheduled/assigned/in_progress/waiting_parts/
  finished/cancelled + `canTransitionTo`/`isTerminal` + `actionFor()` para mapear transición→permiso),
  `ServiceType`, `ServicePriority`, `AppointmentStatus`, `SpecialistProfessionalType`.
- **Models**: `Service` (ULID, `scopeSearch`, relaciones equipment/assignments/events/actions/
  appointments, `isTerminal`), `ServiceEquipment` (`$timestamps=false`), `ServiceAssignment`
  (`$timestamps=false`, append-only: update/delete/forceDelete bloqueados), `ServiceEvent` (append-only)
  , `TechnicalAction`/`ServiceAction`, `Appointment` (ULID, `scopeActive`), `Specialist` (ULID,
  `scopeActive`/`scopeSearch`, `displayName`).
- **Services**:
  - `ServiceService` — create (OS- atómico + equipos validados por coherencia cliente + evento +
    auditoría + feed `equipment_history`), update, schedule (pending→scheduled), assign (D019,
    services.assign; scheduled→assigned), reassign (cierra fila vigente y abre nueva), changeStatus
    (máquina de estados + permiso dinámico + `summary_for_history` OBLIGATORIO al cerrar + evento).
  - `AgendaService` — schedule/reschedule/cancel/done con solapamiento `[starts_at, ends_at)` del mismo
    servicio Y del mismo especialista vigente (bloqueo pesimista `FOR UPDATE`), `rescheduled_from_id`,
    AUDIT `appointments.*`.
  - `SpecialistService` — create/update + AUDIT `specialists.*`.
- **Policies**: `ServicePolicy` (`services.view/create/update/delete/assign/close/cancel`),
  `SpecialistPolicy`, `AppointmentPolicy` (`appointments.view/create/update/delete`).
- **Controllers**: `ServiceController` (index/create/store/show/edit/update/schedule/assign/reassign/
  changeStatus), `SpecialistController` (index/create/store/show/edit/update),
  `AppointmentController` (index/create/store/reschedule/cancel/done); todos con
  `$this->authorize(...)` + FormRequest `authorize()`.
- **Rutas**: `routes/modules/services.php`, `specialists.php`, `appointments.php` (binding por ULID,
  middlewares module.active + permission + auditoría).
- **Vistas** Blade: `services/{index,create,show,edit}`, `specialists/{index,create,show,edit}`,
  `appointments/{index,create}` (filtros, historial de eventos, formularios de programación/
  asignación/estado).
- **Seeders**: `EnablePhase4ModulesSeeder` (habilita módulo `appointments`), `TechnicalActionSeeder`
  (16 acciones en 6 categorías), `ServicePermissionSeeder` (RBAC granular Fase 4).

---

## 4. Reglas de negocio implementadas y verificadas

1. **Número permanente OS- (D017)** — `OS-000001` se genera con `DocumentSequence` (FOR UPDATE, nunca
   `SELECT MAX+1`) y es único/inmutable.
2. **Máquina de estados Servicio** — `pending→scheduled→assigned→in_progress→finished` y
   `waiting_parts` reversible; `finished|cancelled` son terminales; `salto pending→assigned` inválido;
   el **cierre** (`close`) exige `summary_for_history` (#96/#98) y permiso `services.close`; la
   cancelación exige `services.cancel`.
3. **Asignaciones append-only (D019)** — `service_assignments` es la fuente de verdad; el vigente es la
   fila con `unassigned_at IS NULL`; reasignar cierra la vieja y abre una nueva; UPDATE/DELETE
   destructivo bloqueado a nivel de modelo; `services` NO tiene columna `specialist_id` (verificado).
4. **Agenda** — reprogramar marca el turno `rescheduled` y crea uno nuevo con `rescheduled_from_id`
   (trazabilidad #21); `created_by` NOT NULL (creador autenticado).
5. **Detección de conflicto (defensivo, #7/#8 sin decidir)** — solo solapamiento `[starts_at, ends_at)`
   del mismo servicio o del mismo especialista vigente; cancelación administrativa auditada, sin reglas
   de horarios/feriados inventadas (documentado §18).
6. **Coherencia organizacional equipo↔cliente (D024)** — un servicio de cliente A no admite equipos con
   `owner_client_id` de B (LogicException → redirect con error).
7. **Acciones técnicas (legacy #97)** — `service_actions` exige catálogo O custom_label (CHECK PG);
   catálogo `technical_actions` sembrado.
8. **RBAC/IDOR** — middleware `permission:` sin bypass de super_admin; Policies; FormRequests;
   binding por ULID (404 en inexistente).

---

## 5. Tests

| Suite | Archivo | Estado |
|---|---|---|
| Feature | `tests/Feature/Services/ServiceCrudTest.php` | ✅ |
| Feature | `tests/Feature/Services/ServiceStateMachineTest.php` | ✅ |
| Feature | `tests/Feature/Services/AssignmentD019Test.php` | ✅ |
| Feature | `tests/Feature/Services/AgendaConflictTest.php` | ✅ |
| Feature | `tests/Feature/Services/RbacIdorTest.php` | ✅ |
| Feature | `tests/Feature/Services/ServiceViewsRenderTest.php` | ✅ |
| Feature | `tests/Feature/Services/ServiceTestCase.php` | ✅ |
| **Integración PostgreSQL** | `tests/Integration/PostgresServicesSchemaTest.php` | ✅ |

Comandos:
- Suite default (SQLite): `php artisan test` → **203 passed (447 assertions)**.
- Suite de integración (PostgreSQL `iam_manage_it_test`):
  `php artisan test --configuration phpunit.integration.xml` → **23 passed (25 assertions)**.
- Fase 4 aislada: `php artisan test --filter Services` → **51 passed (133 assertions)**.

---

## 6. Verificaciones (mandatos)

1. **Máquina de estados** — `PASS` — `ServiceStateMachineTest` (todas las transiciones válidas, saltos
   inválidos, terminales finales, cierre exige resumen, permisos `close`/`cancel`, evento por transición).
2. **Asignaciones D019** — `PASS` — `AssignmentD019Test` + PG (índice UNIQUE parcial; sin columna
   specialist_id; append-only).
3. **Agenda / conflicto** — `PASS` — `AgendaConflictTest` (programar/reprogramar/cancelar/done;
   solapamiento rechazado; rescheduled_from_id).
4. **RBAC/IDOR por HTTP** — `PASS` — `RbacIdorTest` (403 sin permiso; acceso por RBAC y no por dueño
   de registro; binding ULID 404; permisos exactos por transición).
5. **Vistas renderizan** — `PASS` — `ServiceViewsRenderTest` (index/create/edit/show de los 3 módulos
   con datos reales y acciones, sin N+1 ni variables faltantes).
6. **Constraints PostgreSQL** — `PASS` — `PostgresServicesSchemaTest` (UNIQUE number, UNIQUE parcial
   asignación, CHECK service_actions, FK, SIN specialist_id).
7. **`migrate:fresh --seed`** — `PASS` sobre `iam_manage_it` (PG), sin errores; idempotencia de seeders
   verificada.
8. **Pint** — `PASS` (210 archivos).
9. **Auditoría** — `PASS` — `AuditLogger` en create/update/schedule/assign/reassign/close/cancel de
   servicios, create/update de especialistas y schedule/reschedule/cancel/done de turnos
   (`appointments.*`).
10. **Estática** — **NO DISPONIBLE** (phpstan/larastan/psalm no instalados; ver §15).

---

## 7. Estado de datos y módulo

- Módulos `services`, `specialists`, `appointments`: `enabled=true`.
- Permisos Fase 4 otorgados por `ServicePermissionSeeder`: super_admin → **all** (indispensable: el
  middleware `permission:` usa `hasPermissionTo()` y NO aplica el bypass de `Gate::before`); admin →
  todos; secretary → create/schedule/assign + appointments create/update; technician → update/close +
  appointments update; operator → create/view; viewer → solo view.
- Super admin de respaldo: `admin@iam-manage-it.local` / `password`.

---

## 8. Decisiones de alcance (documentadas, ver PHASE-4-SERVICE-DESIGN-REVIEW.md)

1. **Permisos de agenda: `appointments.*` (NO `agenda.*`)** — decisión BLOQUE 1 aplicada en Policy,
   rutas, `AgendaService` (AUDIT) y `ServicePermissionSeeder`. Módulo registrado como `appointments`.
2. **Multi-tenancy (§16/§17)** — V1 single-tenant (D009/D017); no `organization_id` en
   services/appointments/specialists; aislamiento vía RBAC/IDOR (tests).
3. **Cases/casos (#28)** — NO se crean en Fase 4 (`cases`/`case_equipment`/`case_events` ni
   `services.case_id`) por "no inventar": sin consumidor real en esta fase. Diferido a la fase de Cases.
4. **Políticas de cancelación de agenda / horarios / feriados (#7/#8)** — pendiente humana; solo
   protección técnica de solapamiento + cancelación administrativa auditada; convención `[start, end)`
   reversible.
5. **Garantías (#36)** — Fase 6; no se crea la tabla.
6. **`summary_for_history`/`final_condition`** — se implementan en `services` al cierre (#96/#98);
   corrección posterior = nuevo servicio (requiere Cases, diferido).

---

## 15. Limitaciones y deuda técnica reconocida

- **Estática no disponible** — no existe phpstan/larastan/psalm en `vendor/bin` ni `composer.json`.
  Decisión: no instalar software global; no se reportan resultados inexistentes.
- **Fase 1 flake pre-existente** — `PlanCrudTest` (colisión `equipment_types.slug` de Faker) puede
  fallar de forma **pre-existente y NO relacionada con Fase 4** (mandato del usuario: no tocarla). En
  la corrida final de validación pasó; no se atribuye a Fase 4 ni se "arregla".
- **Concurrencia de `OS-`** — `DocumentSequence` usa FOR UPDATE; no se forzó contención paralela real
  (misma limitación que Fase 2/3).
- **Agenda FOR UPDATE** — la detección de solapamiento se valida con tests de feature; no hay test de
  contención paralela real entre dos transacciones simultáneas (limitación igual a Fases 2/3).

---

## 17. Decisión de cierre

**PASS** — se implementa el dominio Services/Agenda completo con las limitaciones documentadas en
§15/§8 (estática no disponible, multi-tenancy, Cases y garantías diferidos por diseño). No hay asuntos
bloqueantes.

**Próximo paso:** NO se inicia Fase 5 (Laboratory). Se espera autorización explícita.