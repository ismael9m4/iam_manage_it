# ERD — Modelo de datos (acotado a Fase 7)

> **Alcance y limitación.** Se crea como cierre de la Fase 7. No existía `docs/architecture/ERD.md`
> ni `docs/ERD.md` con el modelo completo; la referencia canónica es `docs/DATABASE.md`. Este
> documento describe con precisión las entidades añadidas/modificadas en la Fase 7 y sus
> relaciones, y referencia explícitamente los puntos de integración con el modelo previo.

## 1. Entidades Fase 7

### 1.1 `label_templates` (plantillas de etiqueta)

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint PK | |
| ulid | char(26) | UNIQUE (binding de ruta `{template:ulid}`) |
| name | string | |
| kind | string | `inventory|survey|maintenance_review|warranty` (LabelKind) |
| layout_config | jsonb nullable | |
| active | boolean | default true |
| created_at / updated_at | timestamps | |

### 1.2 `label_generations` (generación de etiquetas — append-only)

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint PK | |
| ulid | char(26) | UNIQUE (binding `{generation:ulid}`, `HasUlid`) |
| template_id | bigint FK nullable | → label_templates.id (nullable) |
| kind | string | LabelKind |
| requested_by | bigint FK | → users.id |
| criteria | jsonb nullable | |
| copies | int | 1..99 |
| size_preset | string | LabelSizePreset |
| output_format | string | `svg|png|pdf` (LabelOutputFormat) |
| created_at | timestamp | UPDATED_AT = null; sin update/delete (LogicException) |

### 1.3 `label_generation_items` (líneas por operación)

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint PK | |
| generation_id | bigint FK | → label_generations.id, **ON DELETE CASCADE** |
| equipment_id | bigint FK nullable | → equipment.id |
| service_id | bigint FK nullable | → services.id |
| created_at | timestamp | |

Relación: `label_generations 1───n label_generation_items` (al menos 1; XOR parcial equipment/service).

### 1.4 `guarantees` (garantías de servicio)

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint PK | |
| ulid | char(26) | UNIQUE (binding `{guarantee:ulid}`, `HasUlid`) |
| service_id | bigint FK | → services.id (restrict) |
| equipment_id | bigint FK | → equipment.id |
| client_id | bigint FK | → clients.id |
| start_date | date | = finished_at del servicio (o hoy) |
| period_value | unsigned int | CHECK (PG) `period_value > 0` |
| period_unit | string | `days|months|years`; CHECK (PG) IN |
| end_date | date | CALCULADO y almacenado; CHECK (PG) `end_date >= start_date` |
| status | string | `active|annulled`; CHECK (PG) IN; expiring/expired DERIVADOS |
| annulled_at | timestamp nullable | al anular |
| annulled_reason | string nullable | obligatorio en anulación |
| annulled_by | bigint FK nullable | → users.id, nullOnDelete |
| sticker_generated_at | timestamp nullable | huella del sticker de garantía |
| created_at / updated_at | timestamps | |

## 2. Integración con el modelo previo (sin cambios estructurales)

```text
clients 1───n equipment (owner_client_id)      equipment 1───1 qr_identities (Fase 3)
clients 1───n services                          equipment n───n services (service_equipment, Fase 4)
services 1───n guarantees ──→ equipment
services 1───n label_generation_items (nullable)
users   1───n label_generations (requested_by)
users   1───n guarantees (annulled_by, nullable)
```

- `equipment.attachments` → `attachments` (morphable, D026; entidad pre-existente, ver §3).
- `organization` (Branding): se LEE `trade_name`, `legal_text_warranty`, `logo_path`,
  `qr_public_contact` para stickers/certificados; sin cambios de esquema en Fase 7.

## 3. `attachments` (D026, pre-existente, usada por Fase 7)

```text
attachments id, attachable_type (whitelist D026), attachable_id, disk, path (nombre random),
            original_name (nunca se usa en disco), mime (MIME real), size, uploaded_by,
            timestamps
```

Polimórfica; en Fase 7 se consume desde `equipment.show` (upload/download/delete). Disco `local`
privado. Índices: (attachable_type, attachable_id).

## 4. Nota sobre el mapa completo

Las tablas base/dominio de fases 0–6 (organizations, users, RBAC, modules, settings, audit_logs,
clients, plans, affiliations, equipment + types + attribute defs/values + qr_identities +
equipment_history, services + service_equipment + service_events + appointments+assignments +
technical_actions, cases, laboratory, budgets/budget_items/budget_status_histories, spare_parts,
suppliers, financial_*, payment_methods) se documentan en `docs/DATABASE.md`; este ERD es
complementario y acotado, no reemplaza ese documento.

## 5. Fase 9-E y 9-F (aditivo, D052/D054)

```text
users 1───n agenda_visibility_grants (grantor_user_id)      users 1───n agenda_visibility_grants (grantee_user_id)
users 1───n agenda_visibility_grants (created_by)
equipment n───1 equipment (parent_id, self-FK ON DELETE SET NULL)
```

- `agenda_visibility_grants`: UNIQUE(grantor_user_id, grantee_user_id), índice `grantee_user_id`,
  FKs `users` `cascadeOnDelete` (grantor/grantee) y `restrictOnDelete` (created_by), CHECK de
  PostgreSQL `grantor_user_id <> grantee_user_id`. Única relación reflexiva-de-usuarios de la agenda
  (nada de ver agenda ajena sin fila aquí). Full esquema en DATABASE.md.
- `equipment.parent_id → equipment.id`: self-FK nullable, CHECK de PostgreSQL
  `parent_id IS NULL OR parent_id <> id`, índice `(parent_id)`. Un pedido de red tolera jerarquías
  multi-nivel; los ciclos se bloquean en `EquipmentTopologyService` (D054).

## 6. POST-F9 (aditivo, D056/D058/D059)

```text
budget_items n───1 equipment (equipment_id NULL nullable; NULL = concepto genérico sin equipo)
specialists: first_name NOT NULL + CHECK PG specialists_contact_check (phone|mobile)
```

- `budget_items.equipment_id`: FK `equipment` `nullOnDelete`, `NULL` habilita presupuestos con
  conceptos distintos de equipos; `currency` CHAR(3) NULL (hereda la moneda del presupuesto),
  `scheduled_date` NULL y `duration_minutes` NULL (CHECK PG `>= 0`) — POST-F9 #1 (D057, ver
  DATABASE.md §Presupuestos).
- `specialists`: `first_name` NOT NULL (migración `2026_09_28_000002`, backfill `'Sin nombre'`) y
  CHECK de PostgreSQL `specialists_contact_check` — `NULLIF(phone,'')`/`NULLIF(mobile,'')` al menos
  uno presente — POST-F9 #6 (D058).