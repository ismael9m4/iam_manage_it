# PHASE-3-EQUIPMENT-DESIGN-REVIEW — Dominio Equipment

Workspace `D:\code\iam-manage-it` · Fecha: 2026-08-29

> Análisis previo a la implementación de Fase 3, conforme a DOMAIN.md, DATABASE.md, DECISIONS.md,
> MODULES.md, SECURITY.md, TESTING.md, TRACEABILITY.md, architecture/ERD.md y
> architecture/STATE-MACHINES.md. **No inventar reglas de negocio.**

---

## 1. Entidades

Según `DATABASE.md` §Equipos y §QR:

| Entidad | Tabla | Notas |
|---|---|---|
| Tipo de equipo | `equipment_types` | YA EXISTE (Fase 1): id, name UNIQUE, slug UNIQUE, active, timestamps |
| Definición de atributo | `equipment_attribute_definitions` | nueva: por tipo, con `data_type` declarativo (string/text/integer/decimal/date/boolean/enum) |
| Opción de atributo | `equipment_attribute_options` | nueva: value; `UNIQUE(definition_id, value)` para tipo enum |
| Equipo | `equipment` | nueva: identidad permanente con `internal_code` EQ- |
| Valor de atributo | `equipment_attribute_values` | nueva: columnas TIPADAS; `UNIQUE(equipment_id, definition_id)` |
| Historial | `equipment_history` | nueva: APPEND-ONLY, `source_type/source_id` OBLIGATORIOS (D018) |
| Snapshot | `equipment_snapshots` | nueva: capturas jsonb |
| QR | `qr_identities` | nueva: 1—1 con equipo, token opaco (D007/D017) |

**NO se crea en Fase 3:**
- `equipment_locations` → D020 CERRADA: NO existe en V1 (ubicación descriptiva + historial).
- `guarantees` → el ciclo de vida (creación al cerrar servicio, sticker) depende del dominio
  **Services (Fase 4/6)**. Se difiere; ver §Decisiones pendientes.

---

## 2. Relaciones

```text
EquipmentType 1---N EquipmentAttributeDefinition
EquipmentAttributeDefinition 1---N EquipmentAttributeOption
EquipmentType 1---N Equipment                       (classifies)
Client 1---N Equipment                             (owner_client_id, D024)
Affiliation 1---N Equipment                        (current_affiliation_id)
Equipment 1---1 QrIdentity                          (D007)
Equipment 1---N EquipmentHistory                    (origen obligatorio, D018)
Equipment 1---N EquipmentSnapshot
Equipment 1---N EquipmentAttributeValue  N---1 EquipmentAttributeDefinition
```

Dimensiones SEPARADAS (requerimiento §12): propietario (`owner_client_id`), afiliación
(`current_affiliation_id`), ubicación (`location_description` + historial), relación de servicio
(Fase 4, `service_equipment`).

---

## 3. Ciclo de vida / Estados (STATE-MACHINES.md)

`Equipment.status`: `active | in_maintenance | in_laboratory | out_of_service | retired | sold | lost | other`

```text
operativas (active/in_maintenance/in_laboratory/out_of_service):
    <->  equipment.update
    AUDIT solo hacia/desde in_laboratory
terminales:
    * -> retired | sold | lost    equipment.retire + motivo    AUDIT
reversión admin: retired/sold/lost -> operativo   equipment.retire + motivo    AUDIT
```

Permisos: transiciones operativas con `equipment.update`; terminales/reversión con `equipment.retire`
(SECURITY.md + STATE-MACHINES). `other` es estado válido sin transiciones especiales (nodo operativo
por defecto entre los operativos).

---

## 4. Identificadores (D017)

- PK técnica BIGSERIAL; `ulid` CHAR(26) público (HasUlid) para URLs.
- `internal_code` legible único `EQ-0000001` generado por `document_sequences` (`DocumentSequence::generateFor('EQ')`),
  incremento transaccional con `FOR UPDATE`. **Permanente**: jamás cambia por cliente/ubicación/marca/estado.
  No se reutiliza.
- Antes de generar el código en SQLite default suite, se necesita fila `EQ` en `document_sequences`
  (igual patrón que `PAY` en Fase 2). Se resuelve en el servicio con `firstOrCreate` por idempotencia,
  o se crea en el test setup. Decisión: el servicio resuelve/garantiza la secuencia `EQ` de forma
  idempotente (`DocumentSequence::firstOrCreate`) para no depender de seeders en pruebas.

---

## 5. Ubicación (D020)

- `equipment.location_description` (texto descriptivo libre V1).
- Cada cambio de ubicación relevante se registra en `equipment_history` (location anterior→nueva).
- No hay tabla `equipment_locations`.

---

## 6. Historial (D018 / requerimiento §10)

`equipment_history`: `equipment_id`, `occurred_at`, `event_type`, `title`, `summary?`,
`source_type`+`source_id` OBLIGATORIOS, `actor_user_id?`, `metadata jsonb`. APPEND-ONLY.
Permite reconstruir: qué, cuándo, origen, actor, estado anterior/nuevo, ubicación anterior/nueva,
cliente anterior/nuevo (en `metadata`).

**Alcance en Fase 3:** las fuentes primarias de historial son Services/Cases/Laboratory (Fases 4–5).
En Fase 3 el historial se alimenta desde las operaciones propias de Equipment:
- creación (`equipment.registered`);
- cambio de estado (`equipment.status_changed`);
- cambio de ubicación (`equipment.location_changed`);
- transferencia de propietario/cliente (`equipment.owner_changed`);
- baja/restauración (`equipment.deleted` / `equipment.restored`);
- rotación de QR (`equipment.qr.rotated`).

`source_type/source_id` en Fase 3 = el propio movimiento de dominio (se usa un modelo
`EquipmentHistorySource` inexistente → se materializa con `App\Models\Equipment` como origen cuando
no hay entidad externa; D018 exige origen obligatorio, se usa el equipment como origen de las
operaciones autónomas. Esto se documenta: cuando Services/Laboratory alimenten historia, apuntarán a
sus registros reales).

---

## 7. Propiedad / asignación / cliente (D024)

- `owner_client_id` → `clients` (propietario/es custodio).
- `current_affiliation_id` → `affiliations` (afiliación actual).
- Ambos opcionales nullable; cambios registrados en historial con anterior→nuevo.
- No se confunde con ubicación ni con relación de servicio.

---

## 8. QR (D007/D017, requerimiento §8)

- Tabla `qr_identities`: `equipment_id` UNIQUE (1—1), `public_token` CHAR(43) base64url UNIQUE
  (opaco, 32 bytes), `url_path`, `previous_token?`, `rotated_at?`, `revoked_at?`, `created_at`.
- El QR identifica; NO autoriza (la autorización sigue por RBAC/Policies).
- Regeneración = rotación de token (nuevo token, `previous_token` guardado, `rotated_at`), auditable;
  la identidad del equipo no cambia. Revocación soportada (campo previsto).
- URL pública `/e/{token}`: consulta solo campos autorizados (SECURITY.md QR público).

---

## 9. Garantías (§13)

La garantía se crea al cerrar un servicio (`services.close`) y genera sticker — dominio **Services
(Fase 4/6)**. En Fase 3 NO se implementa su ciclo de vida ni se crea la tabla (evita inventar
comportamiento sin consumidor). Se documenta como limitación/decision pendiente.

---

## 10. Attachments (§14 / D026)

Se reutiliza la infraestructura `attachments` polimórfica existente (disco privado, descarga
autorizada). `equipment` es tipo de attachable permitido según D026. NO se duplica almacenamiento.
Acceso por ruta autorizada con Policy; testeo IDOR. En Fase 3 se expone la descarga/subescanza en el
detalle del equipo con permisos `equipment.*`.

> Nota: en Fase 3 la UI de attachments sobre equipment se construye sobre el mecanismo existente;
> si la infraestructura de descarga autorizada aún no está cableada como ruta genérica, se expone solo
> el alta (gated por `equipment.update`) sin inventar una API de archivos paralela.

---

## 11. Auditoría (D016, requerimiento §15)

Se auditan: creación, actualización, cambio de estado (especialmente in_laboratory y terminales),
cambio de ubicación, transferencia de propietario, rotación/revocación QR, alta/baja de atributos,
baja/restauración. Vía `AuditLogger` (redacta secretos). Sin secretos.

---

## 12. Autorización / RBAC (SECURITY.md, MODULES.md, requerimiento §16)

Convención `equipment.{action}`. Permisos:
- `equipment.view` (existe), `equipment.create`, `equipment.update`, `equipment.delete` (existen).
- `equipment.retire` (SECURITY.md) — **NO existe** → se agrega (Gate + seeder + grants).
- Transiciones operativas → `equipment.update`; terminales/reversión → `equipment.retire`.
- Adjuntos/ubicación → `equipment.update` (convención existente; no se inventan permisos nuevos).

Toda autorización en backend (Policies + middleware `permission:`); nunca por botones ocultos.

---

## 13. Estados / invariantes

- `internal_code` UNIQUE, perpetuo.
- `equipment_attribute_values(equipment_id, definition_id)` UNIQUE.
- Solo una `qr_identity` por equipo; `public_token` UNIQUE.
- Historial APPEND-ONLY (sin UPDATE/DELETE).
- CHECK en PG: `condition` en conjunto válido (si se fuerza), `period` en garantías (no aplica Fase 3),
  columna `year` razonable (>= 1900) y `serial_number` no vacío si aplica. Se definen solo los CHECK
  documentados; no inventar constraints.
- Money/estado: enums string-backed.

---

## 14. Concurrencia

- `internal_code` y `public_token`: generación atómica vía `FOR UPDATE` de `document_sequences` /
  colisión UNIQUE (se reintenta o se captura excepción). El código EQ usa `DocumentSequence` con lock.
- Rotación QR: operación atómica en transacción.
- No se inventa locking adicional innecesario sobre lecturas.

---

## 15. Índices

`internal_code` UNIQUE, `serial_number`, `owner_client_id`, `equipment_type_id`, `status`,
`equipment_history(equipment_id, occurred_at)`, `equipment_attribute_values(equipment_id)`,
`qr_identities.public_token` UNIQUE, `qr_identities.equipment_id` UNIQUE, FKs.

---

## 16. Multi-tenancy / organización (§17, D009)

El esquema documentado NO incluye `organization_id` en `equipment` ni en `clients`; V1 es de una única
prestadora (D009: "inicialmente una organización principal"; D017: numeración por organización
diferida). **No** se agrega `organization_id` a equipment (contradeciría DATABASE.md). El aislamiento
verificable en V1 es por autorización/IDOR (usuario sin permiso → 403; acceso a equipo de otro cliente
sin policy → denegado), cubierto por tests RBAC estilo Fase 2. La multi-organización real queda
documentada como decisión pendiente.

---

## 17. Riesgos

- Scope amplio; riesgo de sobre-ingeniería → se limita a lo documentado.
- Dependencias de Services/Laboratory para historial/garantías → se documenta, no se inventa.
- QR sin generación de imagen (Fase 7 QR/Labels) → en Fase 3 se generan token/URL y registros; la
  imagen/sticker es Fase 7 (depende de decisión de librería D028).
- Reconciliation con Fase 1: `EquipmentType` ya existe y usa permisos `affiliations.*` → no se reabre.

---

## 18. Decisiones pendientes (a documentar, no bloquear)

- Garantías: ciclo de vida ligado a Services (Fase 4/6).
- Historial proveniente de Services/Cases/Laboratory (Fases 4–5) que alimenten `equipment_history`.
- Generación de imagen QR/sticker (D028, Fase 7).
- Multi-organización real sobre `equipment` (D009/D017 diferido).
- Atributos dinámicos: se implementan definiciones+valores almacenados (columna tipada) conforme a
  DATABASE.md; la UI CRUD de definiciones se limita a lo esencial.

---

## 19. Plan de implementación (bloques)

1. Equipment Types (ya existe; no duplicar) + verificar atributos de definición no duplicados.
2. Equipment (migración + modelo + servicio + policy + requests + controller + rutas).
3. Identificadores / QR.
4. Locations (historial de ubicación).
5. Equipment History.
6. Ownership / Client.
7. Garantías → documentar limitación (no tabla).
8. Attachments (reuso; IDOR).
9. UI.
10. RBAC / Security hardening.
11. PostgreSQL validation.
12. Final hardening + docs + TRACEABILITY + PHASE-3-CLOSURE.
