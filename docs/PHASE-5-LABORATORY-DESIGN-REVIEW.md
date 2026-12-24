# Fase 5 — Laboratorio: Diseño de la Revisión

> Estado: DISEÑO (previo a implementación).
> Autoridades citadas: `DECISIONS.md` (D008/D011/D015/D016/D017/D018/D021/D024/D026),
> `DOMAIN.md` (§LaboratoryEntry), `DATABASE.md` (§Laboratorio), `MODULES.md`,
> `SECURITY.md` (§Credenciales), `architecture/STATE-MACHINES.md` (§LaboratoryEntry),
> `architecture/ERD.md`, `docs/TESTING.md`, `docs/TRACEABILITY.md` (filas 31–33),
> `INITIAL-AUDIT.md` (I1/D011, riesgo credenciales). Fase 4 (Services/Agenda) queda CERRADA y
> NO se modifica salvo regresión estrictamente necesaria.

---

## 1. Alcance (SOLO lo documentado)

Implementar el módulo Laboratory (Ingresos de laboratorio) según **D011 (CERRADA)**:

| Entidad | Rol |
|---|---|
| `laboratory_entries` | Orden de ingreso `LAB-000001` (D017), cliente, fechas, estado de PROCESO, problema informado, egreso. |
| `laboratory_entry_equipment` | Puente entrada↔equipo (N:M controlada): condición física de ingreso por equipo, condición de egreso, observaciones, fotos vía `attachments` (D026). `UNIQUE(entry_id, equipment_id)`. |
| `laboratory_entry_items` | Accesorios entregados, ligados a la fila de equipo concreta (`laboratory_entry_equipment_id`); `quantity > 0` (CHECK), `condition`, `returned_at` (verificación de egreso, #26). |
| `laboratory_entry_status_history` | Historial de estados del ingreso, APPEND-ONLY (D016). |
| `laboratory_credentials` | Credenciales POR EQUIPO (D011), cifradas en reposo (Laravel `encrypted` cast), revelación con permiso específico + auditoría. |

**Dependencias:** Laboratory → Clients, Equipment (MODULES.md). Los equipos DEBEN existir antes
del ingreso (vínculo `equipment_id` FK, no alta inline). El ingreso puede ser de equipos cuyo
`owner_client_id` NO coincida con el cliente del ingreso? NO: se replica la regla de coherencia
(no inventada, ver §7 de este documento, D024). En V3 se documenta brecha de "alta inline"
(INITIAL-AUDIT I1: "permitir alta inline durante el ingreso") como decisión a confirmar con el
usuario **NO implementada** (no está en D011 CERRADA).

## 2. Entidades y relaciones

```text
Client 1---N LaboratoryEntry
LaboratoryEntry 1---N LaboratoryEntryEquipment
Equipment 1---N LaboratoryEntryEquipment
LaboratoryEntryEquipment 1---N LaboratoryEntryItem    (accesorio ligado a EQUIPO específico)
LaboratoryEntryEquipment 1---N Attachment              (fotos/condición, polymorphic D026)
LaboratoryEntry 1---N LaboratoryEntryStatusHistory     (append-only, D016)
Equipment 1---N LaboratoryCredential                   (por EQUIPO, no por ingreso — D011)
LaboratoryEntry equipment-income/exit -> sincroniza Equipment.status = in_laboratory (D018)
```

Fuente primaria de historial: `laboratory_entries` (D018). El ingreso/egreso alimenta
`equipment_history` con `source_type = LaboratoryEntry::class` y `source_id = id` obligatorios.

## 3. Migraciones (2026_08_29_000008_create_laboratory_tables.php)

Patrón: PK técnica `id()` BIGSERIAL; `ulid` CHAR(26) nullable unique (HasUlid, D017) en
`laboratory_entries` (raíz de agregado). NO exponer PK en URLs (binding `{entry:ulid}`).

### laboratory_entries
- `id`, `ulid` CHAR(26) UNIQUE, `number` STRING UNIQUE (`LAB-000001`, vía `document_sequences` D017).
- `client_id` FK→clients `restrictOnDelete`.
- `status` STRING DEFAULT `'open'` (open|in_progress|ready_for_pickup|closed|cancelled).
- `problem_report` TEXT, `intake_notes` TEXT NULL (DATABASE.md `intake_notes?`).
- `entry_datetime` DATETIME, `received_by` FK→users NULL `nullOnDelete`.
- `exit_datetime` DATETIME NULL, `exit_technician` FK→specialists NULL `nullOnDelete` (técnico responsable del egreso).
- `diagnosis` TEXT NULL, `work_performed` TEXT NULL, `final_condition` TEXT NULL, `exit_notes` TEXT NULL.
- `receipt_printed_at` DATETIME NULL (#25: comprobante imprimible en estado ≥ open; impresión PDF diferida a Fases 6/8 según D028 — ver §10).
- `created_by`/`updated_by` FK→users NULL (patrón services), `timestamps`.
- Índices: `client_id`, `status` (DATABASE.md §Laboratorio).

### laboratory_entry_equipment
- `id`, `laboratory_entry_id` FK→laboratory_entries `cascadeOnDelete`, `equipment_id` FK→equipment `restrictOnDelete`.
- `condition_in` TEXT, `condition_out` TEXT NULL, `observations` TEXT NULL.
- `UNIQUE(laboratory_entry_id, equipment_id)`; índice `equipment_id` (DATABASE.md).

### laboratory_entry_items
- `id`, `laboratory_entry_equipment_id` FK→laboratory_entry_equipment `cascadeOnDelete`.
- `name` STRING, `quantity` INT `unsignedInteger` (CHECK `quantity > 0` en PG), `condition` STRING NULL, `returned_at` DATETIME NULL.
- Índice `laboratory_entry_equipment_id`.

### laboratory_entry_status_history
- `id`, `entry_id` FK→laboratory_entries `cascadeOnDelete`.
- `from_status`, `to_status` STRING, `reason` TEXT NULL, `user_id` FK→users NULL `nullOnDelete`.
- `created_at` useCurrent (sin timestamps automáticos).
- Índice `entry_id`; APPEND-ONLY (modelo con `update`/`delete` bloqueados, patrón `EquipmentHistory`).

### laboratory_credentials
- `id`, `equipment_id` FK→equipment `cascadeOnDelete` (credential es del equipo).
- `label` STRING, `username_encrypted` TEXT NULL, `secret_encrypted` TEXT, `notes_encrypted` TEXT NULL.
  Las columnas `*_encrypted` se cifran con cast Laravel `encrypted` (SECURITY.md, DATABASE.md §188).
- `created_by`/`updated_by` FK→users NULL, `timestamps`.
- Índice `equipment_id`.

### Constraint a nivel BD (solo pgsql, patrón services migration §136–140)
- `laboratory_entry_items_quantity_check CHECK (quantity > 0)`.
- No hay índice UNIQUE parcial aquí (no aplica; no hay "vigencia" como assignments).
- Integridad de estado/transiciones: en app (enum) + tests; no en BD (patrón servicios).

## 4. Estados y transiciones (architecture/STATE-MACHINES.md §LaboratoryEntry, D021)

Estados: `open | in_progress | ready_for_pickup | closed | cancelled`

```text
open             -> in_progress       laboratory.update
in_progress      -> ready_for_pickup  laboratory.update        AUDIT
ready_for_pickup -> closed            laboratory.close_egress  AUDIT
in_progress      -> closed            laboratory.close_egress  AUDIT
open/in_progress/ready_for_pickup -> cancelled  laboratory.cancel  AUDIT (motivo OBLIGATORIO)
```

- `closed` = EGRESO registrado (#26): `exit_datetime`, `exit_technician_id`, `diagnosis`,
  `work_performed`, `final_condition`, `exit_notes`, condiciones de salida POR EQUIPO
  (`laboratory_entry_equipment.condition_out`) y verificación de accesorios devueltos
  (`laboratory_entry_items.returned_at`). **Irreversible**: cualquier transición hacia `closed`
  se rechaza; `closed` y `cancelled` son terminales.
- Enum `LaboratoryEntryStatus` con `values()`, `label()`, `allowedTransitions()`,
  `canTransitionTo()`, `actionFor()` (patrón `ServiceStatus`) y `isTerminal()`.
- Comprobante imprimible (`receipt_printed_at`) para cualquier estado ≥ open (#25) — la impresión
  como PDF queda DIFERIDA (ver §10), la columna se deja lista.

## 5. Reglas de negocio

1. Número `LAB-` permanente vía `DocumentSequence::generateFor('LAB')` (D017), nunca reutilizado, UNIQUE en BD.
2. Un ingreso admite 1..N equipos (D011) sin duplicados ({entry,equipment} UNIQUE).
3. Los accesorios (`items`) se verifican POR EQUIPO en el egreso: `returned_at` se fija sólo al
   cerrar; accesorio inexistente no bloquea el egreso (ausencia no es dato), pero si existe un
   item sin devolución el egreso queda con verificación pendiente → el servicio NO lo reporta como
   error blocado; se registra en `final_condition`/`exit_notes`? NO — se decide: el egreso exige
   que **cada item tenga returned_at o se marque `not_returned`**. **DECISIÓN V1:** no se inventa
   `not_returned`. Se implementa: al egreso, si hay items sin `returned_at`, el egreso se rechaza
   con mensaje ("accesorios pendientes de devolución: <nombres>"). Esta es la interpretación
   operativa de "verificación de accesorios devueltos (#26)" — reversibilidad ante UX (ver §10).
4. La credencial pertenece al EQUIPO (no al ingreso): CRUD independiente del ciclo de ingreso.
5. Coherencia propietario (D024, patrón `ServiceService::syncEquipment`): un equipo con
   `owner_client_id` NO coincidente con el cliente del ingreso se rechaza en la creación.
6. `in_laboratory` del equipo: al crear un ingreso open con equipos, los equipos pasan a
   `status = in_laboratory` (si estaban operativos `active/in_maintenance/out_of_service/other`);
   al EGRESO (closed), los equipos pasan a `active`. Ambas transiciones alimentan
   `equipment_history` (D018) y se auditan (AUDIT hacia/desde in_laboratory, STATE-MACHINES
   Equipment.status). Equipos que NO están operativos (terminales retired/sold/lost) no pueden
   ingresar (se rechazan).

## 6. Integración con Clients / Equipment / Services-Agenda

- **Clients:** `laboratory_entries.client_id` (FK). Selector en forma de ingreso. D024 coherencia con equipos.
- **Equipment:** `equipment_id` en `laboratory_entry_equipment`; `equipment.status` = `in_laboratory`
  durante el ingreso; sincronización y `equipment_history` (D018). Los equipos vienen desde
  `Equipment` (no hay alta inline en V3).
- **Services/Agenda:** NO se tocan en Fase 5. Un ingreso de laboratorio NO crea servicio ni turno
  automáticamente (no está documentado). El historial técnico consolidado es Fase 6+
  (PHASE-4-SERVICE-DESIGN-REVIEW: "laboratory_* dominio de Fase 5").

## 7. RBAC (SECURITY.md, MODULES.md, D015)

Permisos del módulo:

```text
laboratory.view
laboratory.create
laboratory.update
laboratory.delete
laboratory.close_egress      (egreso #26)
laboratory.cancel            (cancelación con motivo, AUDIT)
laboratory.credentials.reveal (revelar credencial, auditoría obligatoria)
```

- Middleware `permission:` usa `hasPermissionTo()` sin bypass de super_admin → el seeder otorga
  `super_admin => 'all'` (patrón `ServicePermissionSeeder`).
- Matriz V1 (MODULES.md §matriz, rol Técnico/Ingeniero = "Laboratory (operación)"):
  `admin` completo; `technician` view/create/update/close_egress; `operator`
  view/create/update; `viewer` view; `secretary` view. `laboratory.credentials.reveal` SOLO
  `super_admin` y `admin` (acceso sensible MAXIMIZADO — riesgo de credenciales, INITIAL-AUDIT).
- Policies `LaboratoryEntryPolicy`/`LaboratoryCredentialPolicy` con métodos por permiso
  (viewAny/view/create/update/delete/closeEgress/cancel/reveal). `Gate::before` bypass existe en
  una política base (verificar) — auditar.

## 8. Auditoría y seguridad (D016, SECURITY.md)

- `AuditLogger` en: alta, actualización, cada transición de estado (action
  `laboratory.update/laboratory.close_egress/laboratory.cancel`), CRUD de credenciales y
  REVELACIÓN de cada credencial (`laboratory.credentials.reveal`, se audita SIEMPRE — "auditoría
  de cada consulta", SECURITY.md).
- `laboratory_entry_status_history` es APPEND-ONLY (modelo bloquea update/delete).
- Credenciales: cast `encrypted` en `username_encrypted/secret_encrypted/notes_encrypted`.
  NUNCA se muestran en listados, exports, QR, API pública ni logs. El reveal solo expone los
  valores descifrados en la vista `show` con el permiso correspondiente y registra auditoría.
  `values_before/after` de AuditLogger filtrarán los campos `*_encrypted` (patrón `secret` en
  `$sensitivePatterns` — verificar que `secret_encrypted` matchea "secret" → sí).
- IDOR: binding por `ulid`; el acceso depende SOLO del permiso RBAC (mono-tenant V1, patrón
  Fase 4: sin noción de "solo sus ingresos"). Un usuario sin `laboratory.view` recibe 403, y una
  ULID inexistente 404.

## 9. UI (patrones de Fases 1–4, sin DB en Blade)

- `laboratory/index.blade.php`: tabla con filtros por estado y cliente; paginación.
- `create`/`edit`: formulario con cliente, problema, notas, fecha de ingreso, equipos
  (multi-select), por equipo condición_in + accesorios dinámicos (filas JS). CSRF, `old()`,
  errores de validación, flash `success`/`error`.
- `show`: detalle del ingreso, equipos con condición in/out, accesorios con `returned_at`,
  historial de estados, acciones según estado y `@can` (transiciones). Egreso en la misma vista
  (form) SOLO si `can('closeEgress')` y estado es in_progress/ready_for_pickup.
- Credenciales: vistas index (por equipo; sin valores), create/edit, show con reveal (botón
  que llama al endpoint revelando y auditando). `@can('reveal', LaboratoryCredential::class)`.
- El controlador entrega todos los datos; ningún `\App\Models\...::query()` en Blade.

## 10. Decisiones en espera / pendientes humanas (documentadas, NO implementadas)

1. **Comprobante PDF (#25)**: la columna `receipt_printed_at` existe y se marca al "imprimir"
   (acción manual en show con permiso `laboratory.update`), pero el PDF real se DIFIERE a la
   fase de PDF (Fase 6/8, D028) igual que PAY-/OS- en fases previas.
2. **Fotografías/adenda de adjuntos**: `attachments` polimórfico ya existe (D026) y permite
   `laboratory_entries`; el flujo de carga en esta fase NO se implementa (módulo Attachments se
   mantiene como está; se documenta). La columna `photos → attachments` queda cubierta por la
   infraestructura actual.
3. **Alta inline de equipo durante el ingreso**: INITIAL-AUDIT I1 lo proponía; NO está en D011
   CERRADA → SOLO equipos ya registrados.
4. **Verificación de accesorios al egreso**: interpretación V1 = egreso rechazado si hay items
   sin `returned_at`. Alternativa ("marcar como no devuelto") es pendiente humana — NO se inventa.
5. **"Recibido por" / "técnico de egreso"** pueden ser users no especialistas: en V1 `received_by`
   = usuario autenticado que registra el ingreso; `exit_technician` = especialista (select).
6. **Política de visibilidad de credenciales en listado**: solo se ven `label` y existencia;
   jamás valores.

## 11. Estrategia de pruebas (docs/TESTING.md §Laboratorio)

- Feature (SQLite, `tests/Feature/Laboratory/`, base `LaboratoryTestCase` como `ServiceTestCase`):
  1. `LaboratoryCrudTest`: alta (LAB- via secuencia, N equipos, accesorios), edición, lectura, validaciones.
  2. `LaboratoryStateMachineTest`: transiciones válidas, inválidas rechazadas, cancelación con
     motivo obligatorio, terminales irreversibles (D021), historial de estados append-only.
  3. `LaboratoryEgressTest`: egreso desde in_progress y ready_for_pickup, exige diagnóstico/
     trabajo/condiciones por equipo; rechaza si accesorios sin devolución; `closed` irreversibles;
     equipos vuelven a `active`; `equipment_history` alimentado (D018).
  4. `LaboratoryCredentialsTest`: cifrado en reposo (valor en BD != plano), reveal exige
     `laboratory.credentials.reveal` + audita, sin reveal NO se expone, nunca en listados.
  5. `LaboratoryRbacIdorTest`: 403 sin permiso por HTTP (view/create/update/close_egress/cancel/
     reveal), ULIDs inexistentes → 404, acceso por RBAC no por dueño.
  6. `LaboratoryHistoryTest`: historia append-only (update/delete bloqueados).
  7. `LaboratoryViewsRenderTest`: index/create/show/edit + credentials views renderizan con datos.
  8. Identificadores: `LAB-000001` correlativo, UNIQUE (D017).
- Integración PG (`tests/Integration/PostgresLaboratorySchemaTest.php`): FK, UNIQUE(number y
  {entry,equipment}), CHECK(quantity>0), índices, NOT NULL de columnas cifradas, migración limpia.
- Regresión: suite por defecto completa + `migrate:fresh --seed` en PG dev `iam_manage_it` +
  Pint. La flake pre-existente de `PlanCrudTest` (UNIQUE equipment_types.slug) queda documentada,
  NO se toca.

## 12. Trazabilidad (docs/TRACEABILITY.md)

| Fila | Req | Cubre |
|---|---|---|
| 60 (nueva) | #22–#26 ingreso multi-equipo/accesorios/comprobante | Crud + Estado + Vistas |
| 61 (nueva) | #24 credenciales cifradas/auditadas (reveal) | Credentials + RBAC/IDOR |
| 62 (nueva) | #26 egreso con verificación e irreversibilidad | Egress + History |

## 13. Cierre

- Al finalizar: `docs/PHASE-5-CLOSURE.md` con resumen, archivos, pruebas, limitaciones, deuda
  técnica (deferidos §10), resultado de validación y estado. NO se inicia Fase 6.