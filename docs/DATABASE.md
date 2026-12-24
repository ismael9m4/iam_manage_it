# Diseño de base de datos

## Convenciones

- PostgreSQL.
- PK técnica BIGSERIAL interna. Columna `ulid` CHAR(26) para exposición pública en raíces de agregado (D017). Nunca exponer PK secuencial en URLs públicas.
- FK con índice siempre.
- `created_at` y `updated_at`.
- Soft delete solo donde el dominio lo permita; **prohibido en movimientos financieros y registros históricos append-only**.
- Money: `numeric(14,2)` con signo cuando represente movimiento. Nunca float.
- Fechas: storage UTC; TZ de aplicación `America/Argentina/Buenos_Aires` (supuesto reversible, Pendientes #6).
- Enums de estados: strings legibles (`active`, `waiting_parts`) respaldados por enums PHP; sin IDs mágicos.
- Unicidad e integridad garantizadas EN BASE DE DATOS además de en aplicación.

## Tablas base

```text
organizations        id, ulid?, name, trade_name, tax_id?, logo_path?, address fields,
                     contact fields, institutional texts, qr_public_contact, active
users                id, name, email UNIQUE, password, specialist_id? NO —
                     la relación vive en specialists.user_id (ver Servicios)
roles                id, name UNIQUE
permissions          id, name UNIQUE  (convención "{module}.{action}")
role_user            user_id, role_id  PK compuesta
permission_role      permission_id, role_id  PK compuesta
modules              id, key UNIQUE, name, enabled bool, sort_order
module_settings      module_id, key, value  UNIQUE(module_id, key)
settings             key UNIQUE, value jsonb, group
document_sequences   prefix UNIQUE, next_number bigint  (D017)
audit_logs           id, user_id NULL, actor_type(user|system), action, module,
                     subject_type/subject_id NULL polimórfico,
                     values_before jsonb NULL, values_after jsonb NULL,
                     reason NULL, ip NULL, user_agent NULL, created_at  — APPEND-ONLY
attachments          id, attachable_type, attachable_id, disk, path, original_name,
                     mime, size, uploaded_by, created_at  (D026)
notifications        esquema estándar Laravel (canal database); email vía mail configurable
```

RBAC propio (D015): verificación por Gates `{module}.{action}` + Policies; middleware de módulo activo + permiso.

## Clientes

```text
clients              id, ulid, type(person|company),
                     first_name?, last_name?, company_name?, trade_name?,
                     dni?, cuit?, birthdate?,
                     email?, phone?, mobile?,
                     address_street?, address_city?, address_province?,
                     address_postal_code?, address_country? (nullable, DEFAULT 'AR',
                       catálogo `countries.code` validado en FormRequests, sin FK físico — D034),
                     status(active|inactive|suspended),
                     financial_status CACHE recalculable (al_day|pending|partial|
                       overdue|delinquent|in_favor) — nunca fuente de verdad,
                     notes, timestamps, soft deletes
client_contacts      id, client_id FK, name, role?, email?, phone?, is_primary
countries            id, code CHAR(2) UNIQUE (ISO 3166-1 alpha-2), name, active,
                     timestamps — catálogo (D034)
```

Una sola entidad cliente persona/empresa (D024). Dirección principal en V1 sobre el cliente; direcciones múltiples diferidas (si se requieren: migración nueva). Índices: dni, email, cuit, company_name (trigram/btree según búsqueda).

## Afiliaciones

```text
plans                id, ulid, name UNIQUE, description?, monthly_price numeric(14,2),
                     active, timestamps
plan_items           plan_id FK, equipment_type_id FK, quantity int CHECK(>0),
                     UNIQUE(plan_id, equipment_type_id)
affiliations         id, ulid, client_id FK, plan_id FK,
                     start_date, end_date NULL,
                     status(active|suspended|cancelled|finished),      -- D022: sin "morosa"
                     monthly_amount numeric(14,2) NOT NULL             -- HISTÓRICO congelado
                     billing_frequency(monthly|quarterly|semiannual|annual),
                     charging_mode(advance|due), billing_day smallint,
                     early_payment_discount_pct NULL, late_surcharge_pct NULL,  -- informativos V1 (D023)
                     affiliation_number?,                             -- F9-C: documento SÍNCRONO del titular (D043)
                     document_type NULL(dni|cuit)                     -- elección D05 (PG: NOT NULL + CHECK, D042/D050)
                     notes, timestamps
affiliation_status_histories  affiliation_id FK, from_status, to_status,
                     reason, user_id NULL(system), created_at
```

Regla crítica: cambiar `plans.monthly_price` JAMÁS modifica `affiliations.monthly_amount` (#11).

Clasificación de la afiliación (Auditoría D064): **NO existe entidad "tipo de afiliación"**; el clasificador
es el `plan` al que apunta `affiliations.plan_id` (plan con nombre, precio e items por tipo de equipo).
No agregar tablas/columnas de tipo de afiliación.

## Equipos

```text
equipment_types      id, name UNIQUE, slug UNIQUE, active
equipment_attribute_definitions  id, equipment_type_id FK, key, label,
                     data_type(string|text|integer|decimal|date|boolean|enum),
                     unit?, required bool, sort_order, active
equipment_attribute_options      definition_id FK, value, UNIQUE(definition_id, value)
equipment            id, ulid, internal_code UNIQUE (EQ-0000001 vía document_sequences),
                     equipment_type_id FK, category?, brand?, model?, serial_number?,
                     year?, acquired_at?,
                     owner_client_id FK clients NULL,
                     current_affiliation_id FK affiliations NULL,
location_description?,                          -- D020 (sin tabla locations en V1)
                      parent_id FK equipment NULL,                  -- F9-F jerarquía de red (D054)
                      status(active|in_maintenance|in_laboratory|out_of_service|
                            retired|sold|lost|other),
                     condition(excellent|good|fair|bad|non_functional)?,
                     notes, timestamps, soft deletes
equipment_attribute_values  equipment_id FK, definition_id FK,
                     value_text?, value_decimal?, value_date?, value_boolean?,
                     UNIQUE(equipment_id, definition_id)
                     -- columnas tipadas según data_type; no todo-texto
equipment_snapshots  id, equipment_id FK, source_type/source_id NULL,
                     snapshot jsonb, taken_by user NULL, created_at
equipment_history    id, equipment_id FK, occurred_at, event_type,
                     title, summary?, source_type+source_id OBLIGATORIOS,
                     actor_user_id NULL, metadata jsonb  — APPEND-ONLY (D018)
```

Índices: internal_code UNIQUE, serial_number, owner_client_id, status, parent_id.

Constraint PostgreSQL: `equipment_parent_id_check CHECK (parent_id IS NULL OR parent_id <> id)` (D054).
FK `equipment.parent_id → equipment.id ON DELETE SET NULL`.

## Especialistas y servicios

```text
specialists          id, ulid, first_name NOT NULL (POST-F9 #6; backfill 'Sin nombre'),
                     last_name, dni?, email?, phone?, mobile?,
                     -- (POST-F9 #6) CHECK PG specialists_contact_check:
                     --   (phone IS NOT NULL AND NULLIF(phone,'') IS NOT NULL)
                     --   OR (mobile IS NOT NULL AND NULLIF(mobile,'') IS NOT NULL)
                     address?, specialty?, professional_type(technician|engineer|
                       medical|installer|remote_support|other), status,
                     has_mobility boolean DEFAULT false (D036; campo de movilidad,
                       NO reutiliza `mobile` que es teléfono celular),
                     user_id FK users NULL UNIQUE,     -- vínculo opcional a usuario
                     notes, timestamps
services             id, ulid, number UNIQUE (OS-000001), client_id FK,
                     affiliation_id FK NULL, case_id FK cases NULL,   -- caso agrupa (opcional al crear)
                     service_type(home|remote|laboratory|internal|preventive|
                       corrective|installation|survey|other),
                     priority(low|normal|high|urgent),
                     status(pending|scheduled|assigned|in_progress|waiting_parts|
                            finished|cancelled),
                     requested_at, scheduled_date?, scheduled_time?,
                     problem_description, diagnosis?, work_performed?,
                     time_spent_minutes?, finished_at?,
                     remote_tool?, remote_id?, remote_duration_minutes?,   -- #20
                     visit_address?,                        -- domicilio puntual del servicio
                     summary_for_history?,                  -- resumen editable (#96/#98)
                     final_condition?, observations?,
                     created_by FK users, updated_by FK users, timestamps
service_equipment    service_id FK, equipment_id FK, UNIQUE(service_id, equipment_id)
service_assignments  id, service_id FK, specialist_id FK, assigned_by FK users,
                     assigned_at, unassigned_at NULL, reason?
                     — APPEND-ONLY, fuente de verdad del especialista (D019);
                       índice parcial (service_id) WHERE unassigned_at IS NULL
service_events       id, service_id FK, event_type, from_value?, to_value?,
                     user_id NULL, data jsonb, created_at   -- historial de cambios #19
technical_actions    id, category(software|hardware|maintenance|network|survey|other),
                     name, active    -- catálogo #97, seed inicial
service_actions      id, service_id FK, technical_action_id FK NULL,
                     custom_label NULL CHECK(technical_action_id IS NOT NULL OR custom_label IS NOT NULL),
                     notes?
appointments         id, service_id FK, starts_at, ends_at NULL,
                      status(scheduled|done|cancelled|rescheduled),
                      rescheduled_from_id FK appointments NULL, created_by, timestamps
agenda_visibility_grants  id, grantor_user_id FK users CASCADE,   -- F9-E delegación (D052)
                      grantee_user_id FK users CASCADE,
                      created_by FK users RESTRICT,               -- quién otorgó
                      timestamps,
                      UNIQUE(grantor_user_id, grantee_user_id),
                      índice grantee_user_id,
                      CHECK PG grantor_user_id <> grantee_user_id
```

Índices: services.number UNIQUE, services(client_id), services(status), services(scheduled_date), appointments(starts_at).

## Casos

```text
cases                id, ulid, number UNIQUE (CAS-000001), client_id FK,
                     title, description, status(open|analyzing|in_progress|
                       waiting_client|waiting_parts|paused|resolved|closed|cancelled),
                     priority?, opened_by FK users, opened_at, closed_at NULL,
                     resolution_summary?, timestamps
case_equipment       case_id FK, equipment_id FK, UNIQUE(case_id, equipment_id)
case_events          id, case_id FK, event_type, from_status?, to_status?,
                     body?, user_id NULL, created_at
```

## Laboratorio

```text
laboratory_entries   id, ulid, number UNIQUE (LAB-000001), client_id FK,
                     status(open|in_progress|ready_for_pickup|closed|cancelled),
                     problem_report, intake_notes?,
                     entry_datetime, received_by FK users,
                     exit_datetime NULL, exit_technician FK specialists/users NULL,
                     diagnosis?, work_performed?, final_condition?, exit_notes?,
                     receipt_printed_at NULL, timestamps
laboratory_entry_equipment   id, laboratory_entry_id FK, equipment_id FK,
                     condition_in text, condition_out NULL,
                     photos → attachments, observations?,
                     UNIQUE(laboratory_entry_id, equipment_id)
laboratory_entry_items       id, laboratory_entry_equipment_id FK,
                     name, quantity int CHECK(>0), condition?, returned_at NULL
laboratory_entry_status_history  entry_id FK, from_status, to_status,
                     reason?, user_id NULL, created_at
laboratory_credentials       id, equipment_id FK,
                     label, username_encrypted?, secret_encrypted, notes_encrypted?,
                     created_by, updated_by, timestamps
                     -- CIFRADO obligatorio (Laravel encrypted cast).
                     -- NUNCA en logs, QR, listados, exportaciones ni API pública.
                     -- Revelación requiere permiso específico y audita (audit_logs).
```

Un ingreso admite uno o varios equipos (D011); accesorios ligados al equipo que acompañan; egreso cierra la entrada con condiciones de salida por equipo. Índices: laboratory_entries(client_id), laboratory_entries(status), laboratory_entry_equipment(equipment_id).

## Presupuestos, repuestos y garantías

```text
budgets              id, ulid, number UNIQUE (PRE-000001), client_id FK,
                     equipment_id NULL, service_id NULL, laboratory_entry_id NULL,
                     issue_date, valid_until, status(draft|sent|approved|
                       rejected|expired|converted),
                     currency CHAR(3) NULL DEFAULT config,   -- moneda pendiente humana
                     subtotal, discount_total, tax_rate pct configurable NULL,
                     tax_amount, total, notes?,
                     created_by, approved_by NULL, approved_at NULL,
                     converted_service_id NULL, timestamps
budget_items         id, budget_id FK,
                     -- (POST-F9 #1) item genérico: concepto libre, sin equipo obligatorio
                     kind(product|spare_part|labor|service), spare_part_id NULL,
                     equipment_id NULL FK equipment nullOnDelete,  -- opcional (POST-F9 #1)
                     description, quantity CHECK(>0), unit_price,
                     currency CHAR(3) NULL (= hereda moneda del presupuesto) (POST-F9 #1),
                     scheduled_date NULL, duration_minutes NULL unsigned
                       CHECK PG (>=0) (POST-F9 #1),
                     discount_pct, line_total    -- SNAPSHOT histórico inmutable (#27/#29)
budget_status_histories  budget_id FK, from_status, to_status, reason?, user_id, created_at
spare_parts          id, code UNIQUE, name, category?, compatible_brand?,
                     cost, price, stock int NULL, min_stock int NULL,
                     supplier_id FK suppliers NULL, active, timestamps
suppliers            id, name, tax_id?, contact?, phone?, email?, notes?
guarantees           id, ulid, service_id FK, equipment_id FK, client_id FK,
                     start_date, period_value int CHECK(>0),
                     period_unit(days|months|years), end_date  -- calculado y almacenado
                     status(active|annulled),                  -- expiring/expired DERIVADOS (D021)
                     annulled_reason?, annulled_by NULL, sticker_generated_at NULL, timestamps
```

Los valores monetarios de `budget_item` son snapshots históricos; jamás se re-calculan retroactivamente.

## Finanzas

Sin `financial_accounts` en V1 (D012): la cuenta corriente es la proyección de movimientos del cliente.

```text
payment_methods      id, name UNIQUE, active, extra_fields_schema jsonb,   -- D025
                     timestamps   -- nunca borrar métodos con pagos históricos
financial_movements  id, ulid, client_id FK,
                     type(charge|payment|credit|debit|refund|adjustment),
                     subtype NULL(bonification|discount|surcharge|correction|...),
                     amount numeric(14,2) SIGNED CHECK(amount <> 0),   -- signo según D013
                     currency CHAR(3) NULL DEFAULT config,   -- moneda pendiente humana
                     occurred_at, concept, reference?,
                     affiliation_id FK NULL,                 -- origen del cargo
                     period_year NULL, period_month NULL,    -- cuotas
                     due_date NULL,
                     payment_method_id FK NULL, payment_metadata jsonb NULL,
                     corrects_movement_id FK self NULL, correction_kind NULL(reversal|adjustment),
                     refund_id FK refunds NULL,
                     idempotency_key uuid NULL UNIQUE,       -- API/scheduler (D013)
                     created_by FK users NULL(system), created_at   -- INMUTABLE:
                     -- sin UPDATE ni DELETE jamás; correcciones = nuevo movimiento vinculado
payment_allocations  id, charge_movement_id FK, source_movement_id FK,
                     amount numeric(14,2) CHECK(amount > 0),
                     allocated_by FK users, allocated_at, notes?
                     -- APPEND-ONLY; invariantes: Σ allocations ≤ charge.amount (servicio+tests);
                     -- índices: charge_movement_id, source_movement_id
refunds              id, ulid, client_id FK, amount CHECK(>0),
                     reason_category(duplicate_payment|incorrect_charge|
                       service_cancellation|credit_balance|admin_error|other),
                     reason, status(pending|approved|executed|rejected|cancelled),
                     payment_method_id NULL, reference?,
                     requested_by, approved_by/at NULL, executed_by/at NULL,
                     rejected_reason?, cancelled_reason?,
                     movement_id FK financial_movements NULL,  -- creado AL ejecutar
                     timestamps
financial_state_histories  client_id FK, from_status?, to_status,
                     reason, actor_user NULL(system), created_at   -- #81
```

Idempotencia de generación de cuotas: índice único PARCIAL sobre financial_movements `(affiliation_id, period_year, period_month) WHERE type='charge' AND subtype='membership_fee'`. El scheduler puede reejecutarse sin duplicar (#86).

Fórmula y signos: ver **D013** en DECISIONS.md (fuente normativa).

## QR y etiquetas

```text
qr_identities        id, equipment_id FK UNIQUE,
                     public_token CHAR(43) base64url UNIQUE,   -- opaco, aleatorio (D017)
                     url_path, previous_token NULL, rotated_at NULL, revoked_at NULL,
                     created_at   -- identidad 1—1 con equipo; rotación auditable (D007)
label_templates      id, ulid UNIQUE, name, kind(inventory|survey|maintenance_review|warranty),
                     layout_config jsonb, active, timestamps
label_generations    id, ulid UNIQUE, template_id NULL, kind, requested_by FK users,
                     criteria jsonb, copies int, size_preset, output_format(svg|png|pdf),
                     created_at   -- APPEND-ONLY: registra cada solicitud (#65); sin updates/deletes
label_generation_items  generation_id FK CASCADE, equipment_id NULL, service_id NULL,
                     created_at
guarantees           id, ulid UNIQUE, service_id FK, equipment_id FK, client_id FK,
                     start_date, period_value (CHECK>0), period_unit(days|months|years),
                     end_date (CHECK end_date>=start_date), status(active|annulled),
                     annulled_at NULL, annulled_reason NULL, annulled_by FK users,
                     sticker_generated_at NULL, timestamps
                     -- end_date CALCULADO (fin servicio + período) y almacenado;
                     -- expiring/expired son DERIVADOS de la fecha (NUNCA se almacenan)
                     -- CHECKs period_value>0 / period_unit IN / end_date>=start_date / status IN
```

Las tablas de Fase 7 se crean en `2026_09_18_000001_create_qr_labels_tables.php`
(label_templates, label_generations, label_generation_items, guarantees + CHECKs PostgreSQL).

## Reportes

No crear tablas de reporte duplicadas en V1. Consultas eficientes + scopes; vistas SQL solo si están justificadas con medición.

**Fase 8:** Dashboard (`MetricsService`) y los 7 reportes (`ReportService`) son consultas agregadas
sobre las tablas de dominio (nunca tablas de reporte); la exportación CSV/PDF (D031) regenera desde
los mismos servicios con los filtros indicados. El centro de notificaciones se apoya en la tabla
`notifications` estándar (canal database, D030) sin tablas propias.

## Índices prioritarios

- `clients.dni`, `clients.email`, `clients.cuit`
- `equipment.internal_code` UNIQUE, `equipment.serial_number`
- `services.number` UNIQUE, `budgets.number` UNIQUE, `laboratory_entries.number` UNIQUE
- fechas: `services.scheduled_date`, `appointments.starts_at`
- estados consultados: `services.status`, `laboratory_entries.status`, `equipment.status`
- todas las FK
- `financial_movements(client_id, occurred_at)`
- `financial_movements` parcial de cuotas (idempotencia)
- `payment_allocations.charge_movement_id`, `payment_allocations.source_movement_id`
- `qr_identities.public_token` UNIQUE
- `equipment_history(equipment_id, occurred_at)`
- Fase 7: `label_templates.ulid` UNIQUE, `label_generations.ulid` UNIQUE, `guarantees.ulid`
  UNIQUE, `guarantees(end_date)`, `guarantees(status)`, `label_generation_items(generation_id)`
- Fase 8:
  - `financial_movements.idempotency_key` UNIQUE parcial en PG (NULLABLE) + `refunds.idempotency_key`
    (string(64) UNIQUE, API/scheduler D029)
  - `notifications(id)` estándar Laravel — índices `notifications(user_id)`, `(user_id, read_at)`
  - `personal_access_tokens(tokenable_id, tokenable_type)` (Sanctum, Fase 8)
  - búsqueda global: índices sobre texto ya cubiertos por fases previas (dni/cuit/email/serial/number)

## Integridad financiera

Normativa completa en **D013** (DECISIONS.md):

```text
saldo = SUM(financial_movements.amount por cliente)
deuda real      = MAX(saldo, 0) bajo reglas configurables de morosidad
crédito disp.   = |MIN(saldo, 0)| − reintegros aprobados no ejecutados
estado cargo    = derivado de allocations (caché recalculada, D014)
```

Reglas estructurales:
1. Movimientos y allocations: solo INSERT. Corrección = nuevo movimiento con `corrects_movement_id`.
2. Asignación dentro de transacción con `SELECT … FOR UPDATE` sobre el cargo.
3. Idempotencia por `idempotency_key` + único parcial de cuotas.
4. Estado financiero cacheado en `clients.financial_status` SIEMPRE reconstruible; test de reconstrucción obligatorio.

## Migraciones

Orden: base (organizations/users/RBAC/modules/settings/sequences/audit/attachments) → dominio (clients→plans→affiliations→equipment→services/cases→laboratory→budgets/spare/guarantees→finanzas→QR) → constraints/índices adicionales. Nunca depender del orden accidental de seeders. No modificar migraciones aplicadas: siempre migraciones nuevas.

**Fase 9-A:** sin migraciones nuevas — reutiliza `organizations/users/roles/permissions/modules/settings`
existentes; solo registros de módulo (ModuleSeeder: organizations sort 3, administration sort 50) y
seeders de permisos aditivos (`Fase9APermissionSeeder`, `settings`/`administration` ya existían en
`RolePermissionSeeder`). La tabla `settings` (key UNIQUE, value jsonb, group) sigue siendo la única
fuente; las keys editables están fijadas por whitelist en `SettingsCatalog` (D040), no por esquema.
`.env` jamás se edita desde la UI.

**Fase 9-C:** migración aditiva `2026_09_24_000001_add_document_type_to_affiliations_table` —
`affiliations.document_type` (dni|cuit, nullable en esquema compartido SQLite); en **PostgreSQL** el
`up()` aplica además `SET NOT NULL` + `CHECK (document_type IN ('dni','cuit'))` + índice
`(client_id, document_type)`. Válido en BD vacía (sin backfill); con datos reales usar `down()`/
intervención manual según PHASE-9-C-CLOSURE §15. `affiliation_number` conserva su columna; cambia su
semántica a documento SÍNCRONO del titular (D043). Sin índices únicos nuevos (multi-afiliación, D047).

**Fase 9-E:** migración aditiva `2026_09_25_000001_create_agenda_visibility_grants_table` — crea
`agenda_visibility_grants` (D052): FKs cascada/restricción, UNIQUE(grantor,grantee), índice grantee;
en PostgreSQL además CHECK `agenda_visibility_grants_not_self_check (grantor_user_id <> grantee_user_id)`.
Nuevo permiso `appointments.manage` (D053) vía seeder aditivo (no migración).

**Fase 9-F:** migración aditiva `2026_09_25_000002_add_parent_id_to_equipment_table` — `equipment.parent_id`
nullable self-FK `ON DELETE SET NULL` + índice `(parent_id)`; en PostgreSQL además CHECK
`equipment_parent_id_check (parent_id IS NULL OR parent_id <> id)`. Ambas Fase 9-E/F validadas con
`php artisan migrate:fresh --seed` sobre PostgreSQL y la suite de integración `phpunit.integration.xml`.

**Fase 10:** migraciones aditivas `2026_12_19_000001` … `2026_12_19_000007` (en este orden):

| Migración | Contenido |
|---|---|
| `000001_create_sites_and_cases_tables` | `sites` (ULID, `code` UNIQUE, `client_id`, `active`) y `cases` operativo |
| `000002_create_tickets_tables` | `tickets` (`number`, `client_id`, `equipment_id`, `site_id`, `case_id`, `service_id`, `priority`, `status`, SLA), `ticket_assignments` (append-only), `ticket_events`, `ticket_comments` |
| `000003_create_requests_and_changes_tables` | `service_requests` y `change_requests` con `number`, estados, `rejection_reason`, aprobador/implementador |
| `000004_add_site_id_to_equipment_and_services` | `equipment.site_id` y `services.site_id` nullable + FK `SET NULL` + índice; `services.visit_address` se conserva |
| `000005_create_inventory_tables` | `inventory_detections`, `equipment_responsibilities`, `inventory_baselines`, `inventory_baseline_equipment`, `dependencies` |
| `000006_create_chat_tables` | `chat_identities` (UNIQUE `provider` + `external_user_id`) y `chat_messages` (UNIQUE `google_message_id`); nunca token ni payload crudo |
| `000007_add_helpdesk_constraints` | CHECKs de estados/prioridades/riesgo, unicidad parcial de responsable vigente (`unassigned_at IS NULL`) y de dependencia, con `down()` que revierte los objetos PG |

Índices prioritarios nuevos: `tickets(client_id, status)`, `tickets(site_id)`, `tickets(equipment_id)`,
`ticket_assignments(ticket_id, unassigned_at)`, `equipment_responsibilities(equipment_id, unassigned_at)`,
`inventory_detections(detected_at)`, `(site_id)`, `(client_id)`, `(equipment_id)`,
`inventory_baselines(month, site_key)` UNIQUE (`global` o `site_{id}`), `dependencies(source_type, source_id)` y
`(target_type, target_id)`, `chat_identities(provider, external_user_id)` UNIQUE y
`chat_messages(google_message_id)` UNIQUE.

`document_sequences` gana los prefijos `TKT`, `REQ`, `CHG` y `SIT` (seeders), con 6 dígitos
(`TKT-000001`, D099); las tablas de historial de Fase 10 son append-only: se corrige cerrando la fila
vigente y abriendo otra, nunca con `UPDATE`/`DELETE` destructivos.

**Fase 10 — endurecimiento** `2026_12_21_000001_harden_phase10_helpdesk_inventory`:

- `ulid` (UNIQUE, con backfill) en `inventory_detections`, `dependencies` y `chat_identities` (D095).
- Índices: `tickets(status, created_at)`, `inventory_detections(site_id, detected_at)` y
  `(client_id, detected_at)`, `services(site_id, requested_at)`,
  `equipment_responsibilities(user_id, unassigned_at)`.
- CHECK `service_requests.type IN ('new_asset','change','responsible','access')` `NOT VALID` (D101).
- Triggers PostgreSQL (D091/D092): `ticket_events` e `inventory_baseline_equipment` sin
  UPDATE/DELETE; `inventory_detections` sólo admite identificar una vez; `ticket_assignments` y
  `equipment_responsibilities` sólo admiten cerrar la fila vigente. Los borrados en cascada por FK
  se permiten (`pg_trigger_depth() > 1`). `down()` revierte todo. Las FK de auditoría usan `nullOnDelete()` para no
perder el registro cuando se elimina un actor.
