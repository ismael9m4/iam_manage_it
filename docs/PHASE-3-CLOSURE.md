# PHASE-3-CLOSURE — Equipos (Fase 3)

Estado: **COMPLETO (PASS)** · Workspace `D:\code\iam-manage-it` · Fecha: 2026-08-29

> Objetivo restringido: dominio Equipment — ficha de equipo, atributos dinámicos tipados, identidad QR
> persistente, código interno EQ- inmutable, historial técnico append-only, ubicación descriptiva,
> transferencia de propietario, máquina de estados del equipo y granularidad RBAC de retiro.
> **NO** se inicia Fase 4 (Servicios/Agenda). Decisión de cierre: **AUTORIZADO por el usuario** con
> implementación completa de Fase 3 (no se detuvo a pedir autorización por bloque).

---

## 1. Resumen ejecutivo

Se implementó el dominio Equipment completo sobre el monolito modular Laravel 12 (PostgreSQL) conforme
a `DECISIONS.md` (D007/D017/D018/D020/D021/D024), `STATE-MACHINES.md`, `PHASE-3-EQUIPMENT-DESIGN-REVIEW.md`,
`DOMAIN.md`, `DATABASE.md`, `MODULES.md`, `ARCHITECTURE.md`, `SECURITY.md` y `TESTING.md`, reutilizando
infraestructura existente (RBAC, Policies, `AuditLogger`, `DocumentSequence`, Anterior Módulos `equipment`,
FormRequests y patrones de UI/etiquetas).

- **Suite default (SQLite): 152 passed (314 assertions)** — incluye los 42 tests nuevos de Equipment.
- **Suite de integración PostgreSQL: 17 passed (19 assertions)** — incluye `PostgresEquipmentSchemaTest`
  (UNIQUE equipment+definition, UNIQUE qr, NOT NULL origen del historial, FK).
- **`php artisan migrate:fresh --seed`** sobre `iam_manage_it` (PostgreSQL): OK, sin errores, con
  `EquipmentPermissionSeeder` ejecutándose.
- **Pint: PASS (212 archivos)**; sin phpstan/larastan/psalm instalado (ver §15).
- Módulo `equipment` habilitado; permisos `equipment.view/create/update/delete` (preexistentes) +
  `equipment.retire` (nuevo) otorgados a super_admin/admin/manager.

---

## 2. Entregables por bloque

| Bloque | Entregable | Estado |
|---|---|---|
| 1 | Migraciones (attribute defs/options, equipment + values, history/snapshots, qr_identities) | ✅ |
| 2 | Código interno EQ- inmutable vía `DocumentSequence::generateFor('EQ')` (D017) | ✅ |
| 3 | Enums `EquipmentStatus`/`EquipmentCondition`/`AttributeDataType` | ✅ |
| 4 | Models del dominio (+ relaciones, casts, soft deletes, ULID para URLs públicas) | ✅ |
| 5 | `EquipmentService` (create/update/changeStatus/changeLocation/transferOwnership/remove/restore/syncAttributes) | ✅ |
| 6 | `EquipmentQrService` (ensure/rotate, token opaco 43, rotación auditable) | ✅ |
| 7 | Máquina de estados `equipment.status` (STATE-MACHINES.md) | ✅ |
| 8 | RBAC/Policies (`equipment.*`, retire) + FormRequests | ✅ |
| 9 | Controller + rutas (binding por ULID) + vistas UI (index/create/edit/show) | ✅ |
| 10 | Seeders (`EquipmentPermissionSeeder`) + Gate `equipment.retire` | ✅ |
| 11 | Tests (CRUD, estado, QR, historial, propietario/ubicación, RBAC/IDOR, PG schema) | ✅ |

---

## 3. Detalle de código

### Migraciones (`database/migrations/2026_08_29_0000xx`)
- `equipment_attribute_definitions` (UNIQUE equipment_type_id+key) y `equipment_attribute_options`
  (UNIQUE definition_id+value).
- `equipment` (internal_code **UNIQUE**, ULID para binding público, equipment_type_id restrict, FK a
  clients/affiliations nullOnDelete, `location_description` descriptiva D020, `status` D021, `condition`,
  softDeletes) y `equipment_attribute_values` (**UNIQUE** equipment_id+definition_id, columnas tipadas
  value_text/decimal/date/boolean).
- `equipment_history` (append-only, `source_type`/`source_id` OBLIGATORIOS D018, jsonb metadatos) y
  `equipment_snapshots` (jsonb snapshot, tabla D018 lista para el flujo de relevamiento de Fase 4).
- `qr_identities` (equipment_id **UNIQUE** 1—1, public_token CHAR(43) **UNIQUE**, previous_token,
  rotated_at, revoked_at).

### Código
- **Enums string-backed**: `EquipmentStatus` (active/in_maintenance/in_laboratory/out_of_service/retired/
  sold/lost/other + `canTransitionTo`/`isTerminal`), `EquipmentCondition`, `AttributeDataType`.
- **Models**: `Equipment` (HasFactory/HasUlid/SoftDeletes, `scopeSearch`, `isTerminal`, relaciones),
  `EquipmentAttributeDefinition/Option/Value` (valor tipado por data_type), `EquipmentHistory`
  (append-only: update/delete/forceDelete lanzan `LogicException`), `EquipmentSnapshot`, `QrIdentity`,
  + scope `active()` en `EquipmentType` y relación `attributeDefinitions`.
- **Services**:
  - `EquipmentService` — create (EQ- atómico + QR + historial + auditoría), update, changeStatus
    (máquina de estados + motivo en retiros/reversión), changeLocation, transferOwnership, remove
    (soft-delete) y restore; `syncAttributes` mapea cada atributo a su columna tipada.
  - `EquipmentQrService` — token base64url de 32 bytes (43 chars), `ensure` idempotente (1—1),
    `rotate` conserva `previous_token` + `rotated_at` y audita/historiza.
- **Policies**: `EquipmentPolicy` (`equipment.view/create/update/delete/retire`, restore vía update);
  las rutas de estado/ubicación/propietario/QR combinan `permission:` y FormRequest `authorize()`.
- **Controllers**: `EquipmentController` (index/create/store/show/edit/update/changeStatus/
  changeLocation/transferOwnership/rotateQr/destroy/restore) con `$this->authorize(...)`.
- **Rutas**: `routes/modules/equipment.php` (`equipment.index` conservado para el sidebar; binding
  `{equipment:ulid}`; `->withTrashed()` para restore; middlewares module.active + permission).
- **Vistas** Blade: `equipment/{index,create,edit,show}` (atributos dinámicos por tipo vía Alpine,
  historial, QR, acciones de dominio).
- **Seeders**: `EquipmentPermissionSeeder` (crea `equipment.retire` y lo otorga a super_admin/admin/
  manager); `EquipmentPermissionSeeder` agregado a `DatabaseSeeder`. Gate `equipment.retire` añadido en
  `AppServiceProvider`.

---

## 4. Reglas de negocio implementadas y verificadas

1. **Código interno permanente (D017)** — `EQ-00000001` se genera con `DocumentSequence` (FOR UPDATE,
   nunca `SELECT MAX+1`) y **jamás** cambia por cliente, ubicación, marca, modelo o estado.
2. **Identidad QR persistente (D007/D017)** — 1—1 por equipo; el token es opaco (32 bytes base64url,
   nunca código interno/DNI/secretos); la identidad del equipo no cambia; solo se rota/revoca el token
   (acción administrativa auditable).
3. **Historial append-only (D018)** — `equipment_history` con `source_type/source_id` obligatorios;
   UPDATE/DELETE bloqueados a nivel de modelo (y NOT NULL a nivel BD en PG).
4. **Máquina de estados (STATE-MACHINES.md)** — transiciones operativas entre
   active/in_maintenance/in_laboratory/out_of_service/other con `equipment.update`; entradas/salidas de
   `retired|sold|lost` requieren `equipment.retire` **y** motivo; `terminal→terminal` es inválido.
5. **Ubicación descriptiva (D020)** — no existe `equipment_locations` en V1; ubicación = string +
   historial; dimensión separada del propietario (D024).
6. **Atributos tipados** — los valores se guardan en columnas tipadas según `data_type`; UNIQUE por
   (equipment, definition); se elimina y re-siembra en update (patrón aceptado para datos transitivos).
7. **RBAC/IDOR** — solo operaciones autorizadas; retiro de derechos vía `permission:equipment.retire`.

---

## 5. Tests

| Suite | Archivo | Estado |
|---|---|---|
| Feature | `tests/Feature/Equipment/EquipmentCrudTest.php` | ✅ |
| Feature | `tests/Feature/Equipment/EquipmentStateMachineTest.php` | ✅ |
| Feature | `tests/Feature/Equipment/EquipmentQrTest.php` | ✅ |
| Feature | `tests/Feature/Equipment/EquipmentHistoryTest.php` | ✅ |
| Feature | `tests/Feature/Equipment/EquipmentOwnershipLocationTest.php` | ✅ |
| Feature | `tests/Feature/Equipment/EquipmentRbacTest.php` | ✅ |
| **Integración PostgreSQL** | `tests/Integration/PostgresEquipmentSchemaTest.php` | ✅ |

Comandos:
- Suite default (SQLite): `php artisan test` → **152 passed (314 assertions)**.
- Suite de integración (PostgreSQL `iam_manage_it_test`):
  `php artisan test --configuration phpunit.integration.xml` → **17 passed (19 assertions)**.

---

## 6. Verificaciones (mandatos)

1. **Inmutabilidad del historial (D018)** — `PASS` — `EquipmentHistoryTest` (update/delete bloqueados) +
   PG (NOT NULL source).
2. **Máquina de estados** — `PASS` — transiciones operativas/terminales, motivo obligatorio,
   reversión controlada (`EquipmentStateMachineTest`).
3. **QR / identidad** — `PASS` — token 43, opaco, 1—1, rotación auditable (`EquipmentQrTest` +
   PG UNIQUE).
4. **RBAC/IDOR por HTTP** — `PASS` — `EquipmentRbacTest` (403 sin permiso; retire y reversión exigen
   `equipment.retire`; destroy sin delete; IDOR show).
5. **Atributos dinámicos** — `PASS` — filiación typed y UNIQUE por (equipment,definition) en PG.
6. **Constraints PostgreSQL** — `PASS` — `PostgresEquipmentSchemaTest` (UNIQUE internal_code,
   UNIQUE equipment+definition, UNIQUE qr por equipo y por token, FK attribute value, NOT NULL historial).
7. **`migrate:fresh --seed`** — `PASS` sobre `iam_manage_it` (PG), sin errores.
8. **Pint** — `PASS` (212 archivos); estilo corregido en los archivos de Fase 3.
9. **Auditoría** — `PASS` — `AuditLogger` en todas las operaciones de dominio (create/update/estado/
   ubicación/propietario/QR/delete/restore); `AuditLogger::filterSensitive` nunca recibe tokens.
10. **Estática** — **NO DISPONIBLE** (phpstan/larastan/psalm no instalados; ver §15).

---

## 7. Estado de datos y módulo

- Módulo `equipment`: `enabled=true` (preexistente, minimización).
- Permisos: `equipment.view/create/update/delete` (preexistentes) + `equipment.retire` (nuevo) otorgado
  a `super_admin`, `admin` y `manager` (no a operator/viewer).
- Super admin de respaldo: `admin@iam-manage-it.local` / `password`.

---

## 8. Decisiones de alcance (documentadas, ver PHASE-3-EQUIPMENT-DESIGN-REVIEW.md)

1. **Multi-tenancy (§17)** — V1 es single-tenant (D009/D017); NO se agrega `organization_id` a
   `equipment`/`clients` (contradiría `DATABASE.md`). Se cubre con tests RBAC/IDOR en lugar de
   filtración por organización.
2. **Garantías (guarantees, §13)** — el ciclo de garantía (creación al cierre de servicio + sticker)
   pertenece a Services (Fase 6). NO se crea la tabla `guarantees` ni flujo en Fase 3 (no hay consumidor;
   evita inventar comportamiento). TRACEABILITY fila 36 mapea garantías a Fase 6.
3. **`equipment_locations` (D020)** — NO existe en V1; ubicación descriptiva + historial.
4. **Snapshots (`equipment_snapshots`)** — tabla creada (D018); el flujo de relevamiento/encuesta es de
   Fase 4 (`#30` TRACEABILITY).

---

## 15. Limitaciones y deuda técnica reconocida

- **Estática no disponible** — no existe phpstan/larastan/psalm en `vendor/bin` ni `composer.json`.
  Decisión: no instalar software global; no se reportan resultados inexistentes.
- **Fase 1 flake pre-existente** — `PlanCrudTest` (colisión `equipment_types.slug` de Faker) puede fallar
  de forma **pre-existente y NO relacionada con Fase 3**. Decisión del usuario: no tocar Fase 1. Los
  tests de Fase 3 evitan crear 2+ `EquipmentType` en el mismo test para no re-dispararlo.
- **Concurrencia de `EQ-`** — `DocumentSequence` usa FOR UPDATE; no se forzó contención paralela real
  (misma limitación que Fase 2, ver PHASE-2-CLOSURE).
- **Concurrencia en `changeStatus`/`transferOwnership`** — son transacciones; no hubo validación de
  contención paralela, no se afirma.

---

## 17. Decisión de cierre

**PASS** — se implementa el dominio Equipment completo con las limitaciones documentadas en §15/§8
(estática no disponible, multi-tenancy y garantías diferidos por diseño). No hay asuntos bloqueantes.

**Próximo paso:** NO se inicia Fase 4 (Servicios/Agenda). Se espera autorización explícita.
