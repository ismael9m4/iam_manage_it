# PHASE-4-SERVICE-DESIGN-REVIEW — Dominio Services / Agenda

Workspace `D:\code\iam-manage-it` · Fecha: 2026-08-29

> Análisis previo a la implementación de Fase 4, conforme a DOMAIN.md, DATABASE.md, DECISIONS.md
> (D008/D016/D017/D018/D019/D021/D024), MODULES.md, SECURITY.md, TESTING.md, TRACEABILITY.md,
> architecture/ERD.md y architecture/STATE-MACHINES.md. **No inventar reglas de negocio.**
>
> Alcance de Fase 4 (autorizado por el usuario tras cierre de Fase 3 PASS): Services, Service
> Assignments (D019), Specialists, Agenda, disponibilidad/detección de conflicto, máquina de estados,
> historial/auditoría, integración Client/Affiliation/Equipment, RBAC/IDOR, UI, validación PostgreSQL y
> cierre documental. **NO** se inicia Fase 5 (Laboratory). No se toca la flake pre-existente de
> `PlanCrudTest` (Fase 1).

---

## 1. Entidades

Según `DATABASE.md` §Especialistas y servicios, §Servicios (índices), DOMAIN.md y ERD.md:

| Entidad | Tabla | Notas |
|---|---|---|
| Especialista | `specialists` | nueva: para el módulo Specialists; `user_id` opcional UNIQUE (vínculo a usuario del sistema) |
| Servicio (orden) | `services` | nueva: `OS-000001` vía `document_sequences` (D017) |
| Equipo de servicio | `service_equipment` | nueva: puente N:M, `UNIQUE(service_id, equipment_id)` |
| Asignación de especialista | `service_assignments` | nueva: APPEND-ONLY, **fuente de verdad** del especialista (D019) |
| Evento de servicio | `service_events` | nueva: historial de cambios del servicio (#19), append-only |
| Acción técnica (catálogo) | `technical_actions` | nueva: catálogo estandarizado (#97), seed inicial |
| Acción de servicio | `service_actions` | nueva: acciones realizadas en el servicio (catálogo o personalizada) |
| Turno (appointment) | `appointments` | nueva: programación temporal del servicio, reprogramación trazable |

**NO se crea en Fase 4** (dominio de fases posteriores, sin consumidor propio en esta fase):
- `cases` / `case_equipment` / `case_events` — módulo Cases es Fase 4 per TRACEABILITY #28, pero en
  payment de scope se elimina del alcance de Fase 4 para no sobre-ampliar; el campo `services.case_id`
  queda previsto en migración pero nullable y sin FK funcional hasta Fase 5/6. **Decisión de alcance
  documentada**: ver §19, se implementa la columna en el esquema (para compatibilidad con `DATABASE.md`)
  pero sin flujo de Cases en Fase 4. _(Reevaluado abajo: la columna `case_id` NO se agrega en Fase 4 —
  ver §18.)_
- `guarantees` — ciclo de vida ligado a `services.close` + sticker; se difiere (Fase 6).
- `laboratory_*` — dominio de Fase 5.
- `budgets` — Fase 6.

> **Decisión BLOQUE 0:** siguiendo el principio "no inventar y no ampliar", en Fase 4 se implementa
> únicamente el subconjunto de las tablas de `DATABASE.md` §Especialistas y servicios que tiene
> consumidor real en esta fase: `specialists`, `services`, `service_equipment`, `service_assignments`,
> `service_events`, `technical_actions`, `service_actions`, `appointments`. **No** se crean `cases`,
> `case_equipment`, `case_events` ni `services.case_id` (la columna se omite de la migración y se
> documenta como pendiente para la fase de Cases). Esto evita crear tablas/columnas sin reglas ni
> consumidor y cumple "registrar la decisión antes de cerrar".

---

## 2. Relaciones (ERD.md + DATABASE.md)

```text
Client 1---N Service                       (services.client_id)
Service 1---N ServiceEquipment N---1 Equipment   (UNIQUE(service_id, equipment_id))
Service 1---N ServiceAssignment N---1 Specialist (append-only, D019)
Service 1---N ServiceEvent                  (historial #19)
TechnicalAction 1---N ServiceAction N---1 Service (o custom_label si no hay acción técnica)
Service 1---N Appointment                   (agenda; reprogramación trazable)
Specialist 0---1 User                       (user_id opcional UNIQUE; módulo Specialists -> Users)
```

Fuente de verdad del especialista vigente: `service_assignments` donde `unassigned_at IS NULL` (índice
parcial). `services` **NO** repite columna `specialist_id` (D019). El turno `appointments` NO duplica la
asignación: el especialista que atiende se resuelve desde `service_assignments` (D019).

---

## 3. Ciclo de vida / Estados (STATE-MACHINES.md)

`services.status`: `pending | scheduled | assigned | in_progress | waiting_parts | finished | cancelled`

```text
pending        -> scheduled        services.create/update           AUDIT(reprogramación)
scheduled      -> assigned         services.assign                  AUDIT
assigned       -> in_progress      services.update (especialista)   AUDIT
in_progress    -> waiting_parts    services.update                  AUDIT
waiting_parts  -> in_progress      services.update                  AUDIT
in_progress    -> finished         services.close                   AUDIT
waiting_parts  -> finished         services.close                   AUDIT
pending/scheduled/assigned/in_progress/waiting_parts -> cancelled   services.cancel   AUDIT
```

Inválidas: desde `finished` o `cancelled` hacia cualquier estado (corrección = nuevo servicio vinculado
al caso, que en Fase 4 no existe → se documenta sin flujo). `finished` exige resumen para historial y
estado final (#96/#98): `summary_for_history` y `final_condition`.

`appointments.status`: `scheduled | done | cancelled | rescheduled`

```text
scheduled -> done / cancelled / rescheduled    appointments.update    AUDIT(reprogramación/cancelación)
```

`rescheduled` crea un nuevo Appointment vinculado (`rescheduled_from_id`). La reasignación de
especialista vive en `service_assignments` (D019), no en el turno.

---

## 4. Identificadores (D017)

- PK técnica BIGSERIAL en todas las tablas; `ulid` CHAR(26) público en raíces de agregado (`services`;
  `specialists` expuesto con ulid opcional). Nunca exponer PK secuencial en URLs públicas.
- `services.number` legible único `OS-000001` vía `document_sequences` (`DocumentSequence::generateFor('OS')`),
  incremento transaccional `FOR UPDATE`. Garantizado de forma idempotente en el servicio
  (`DocumentSequence::firstOrCreate` para la fila `OS`, igual patrón que `EQ`/`PAY`).
- `technical_actions` es un catálogo sin código secuencial (id + name).

---

## 5. Asignaciones (D019)

`service_assignments` es append-only y la fuente de verdad del especialista vigente:

```text
service_id FK, specialist_id FK, assigned_by FK users, assigned_at, unassigned_at NULL, reason?
Índice parcial (service_id) WHERE unassigned_at IS NULL
```

- Asignación inicial: INSERT con `unassigned_at = NULL`.
- Reasignación: cerrar la fila vigente (`unassigned_at = now()`, `reason`) y abrir una nueva.
- El especialista vigente se resuelve con scope `unassigned_at IS NULL`.
- La transición `required`/validación: `services.assign` para poder asignar; la máquina de estados exige
  `scheduled -> assigned` con `services.assign`.
- Append-only: sin UPDATE/DELETE de filas ya asignadas (solo se setea `unassigned_at`/`assigned_at`
  como cierre de vigencia, no mutación del historial). Se bloquea UPDATE/DELETE destructivo a nivel de
  modelo (extender bloqueos de EquipmentHistory).

---

## 6. Agenda / Programación (Appointment)

- `appointments`: `service_id`, `starts_at`, `ends_at NULL`, `status`
  (`scheduled|done|cancelled|rescheduled`), `rescheduled_from_id`, `created_by`, timestamps.
- Reprogramar = marcar el turno actual `rescheduled` y crear uno nuevo con `rescheduled_from_id`
  apuntando al anterior (trazabilidad #21). AUDIT.
- Cancelar = `status=cancelled` con `appointments.update` y AUDIT.
- Completar = `status=done`.

### Disponibilidad / detección de conflicto (Pendiente #8)

El borrador de requisitos deja la política de cancelación de agenda a confirmación humana (Pendiente #8:
"Políticas de cancelación de servicios/agenda — decidir en Fase 4 si el negocio exige reglas"). No hay
regla documentada de horario laboral/feriados (Pendiente #7: fuera de V1). Por tanto:

1. **No se inventan** horarios laborales, feriados, zonas horarias ni reglas de negocio de
   cancelación. La cancelación es una acción administrativa con estado `cancelled` y AUDIT.
2. La **detección de conflictos** se implementa como protección técnica mínima y defensiva:
   impedir que un mismo especialista (o un mismo servicio) tenga dos turnos con intervalos
   **solapados** (`starts_at < new_end AND ends_at > new_start` para la superposición). Se marca como
   comportamiento defensivo documentable y reversible, no como regla de negocio inventada; cuando
   #7/#8 se resuelvan se ajusta.
3. Estrategia correcta en PostgreSQL: bloqueo pesimista dentro de transacción
   (`SELECT … FOR UPDATE`/`FOR UPDATE SKIP LOCKED` según conveniencia) + verificación de solapamiento
   sobre `appointments` activos (`status='scheduled'`) del especialista/servicio. Idempotencia y
   atomicidad en la misma transacción que rige el turno.
4. **Convención de inclusividad de intervalo:** no documentada → se usa el solapamiento estándar
   `[starts_at, ends_at)` (inicio inclusivo, fin exclusivo) SIN cerrar decisión de negocio; se
   documenta como supuesto técnico reversible (§18). No se inventa una regla de negocio.

---

## 7. Estados del servicio y eventos (ServiceEvents, #19)

- `service_events`: `service_id`, `event_type`, `from_value?`, `to_value?`, `user_id NULL`,
  `data jsonb`, `created_at`. Registro append-only de cambios del servicio.
- Cada transición de estado documentada (STATE-MACHINES Service) genera una fila `service_events`
  con `from_status` → `to_status` y autoría; las transiciones **AUDIT** además registran en
  `audit_logs` (D016).

---

## 8. Acciones técnicas (TechnicalAction / ServiceAction, #97)

- `technical_actions`: catálogo `(category, name, active)` con `category ∈
  software|hardware|maintenance|network|survey|other` (DATABASE.md). Seed inicial.
- `service_actions`: `service_id`, `technical_action_id NULL`, `custom_label NULL`,
  `CHECK (technical_action_id IS NOT NULL OR custom_label IS NOT NULL)`, `notes?`. Acción del catálogo
  o personalizada, nunca ambas vacías.

---

## 9. Historial técnico consolidado (D018 / TRACEABILITY #29)

- En Fase 4 los servicios alimentan `equipment_history` (fuente primaria): al crear/modificar/cerrar
  un servicio que afecta un equipo se inserta una fila `equipment_history` con
  `source_type=Service`, `source_id=service.id` (origen OBLIGATORIO). NO se mutan filas existentes.
- En Fase 4 la sincronización `services -> equipment_history` se hace de forma directa y acotada en el
  servicio de dominio al crear el servicio (y al cerrar). Timeline consolidada completa (UNION
  Services/Cases/Laboratory) es de Fase 5+; aquí solo se alimenta la fuente.

---

## 10. Integración Client / Affiliation / Equipment

- `services.client_id` FK obligatoria a `clients`.
- `services.affiliation_id` FK NULL a `affiliations` (opcional al crear).
- `services.service_equipment` asocia uno o N equipos por servicio; `UNIQUE(service_id, equipment_id)`.
- Dimensiones separadas (D024): el cliente del servicio Y los equipos asociados deben ser coherentes
  con la organización correcta (un equipo pertenece a un cliente; no se permite asociar un servicio de
  un cliente A con un equipo cuyo `owner_client_id` es B sin decisión documentada). Se valida:
  - equipo existente y no eliminado;
  - el equipo pertenece al cliente del servicio cuando tiene `owner_client_id` (regla de coherencia
    organizacional, testeable por IDOR/coherencia, no por org multi-tenant).
- `specialists.user_id` opcional: vínculo a un usuario del sistema (módulo Specialists → Users).

---

## 11. Auditoría (D016 / SECURITY.md)

Auditar vía `AuditLogger` (redacta secretos) las operaciones sensibles:
- creación/actualización de servicios;
- **asignación/reasignación** de especialista (`services.assign`) — obligatorio (SECURITY.md);
- **repogramación** de agenda y cancelación de turno (`appointments.update`);
- **cancelación** de servicio (`services.cancel`);
- **cierre** de servicio (`services.close`).
- alta/baja lógica de especialistas.

---

## 12. Autorización / RBAC (SECURITY.md, MODULES.md, TRACEABILITY filas 25–27, 53)

Convención `{module}.{action}`. Permisos relevantes para Fase 4:

```text
services.view
services.create
services.update
services.delete
services.assign        (asignación/reasignación, D019)     — nuevo
services.close         (cierre a finished)                  — nuevo (SECURITY.md)
services.cancel        (cancelación)                        — nuevo (STATE-MACHINES)
services.change_status (transiciones operativas update; helper) — decidir bajo update
specialists.view / create / update / delete
appointments.view / create / update / delete   (modulo "appointments"; NO "agenda"; cancelar/reprogramar
                                                usan appointments.update — cancelación administrativa
                                                auditable, sin permiso cancel aparte)
```

> **Decisión BLOQUE 1:** el módulo de turnos se llama `appointments` y sus permisos usan la
> convención `appointments.*` (no `agenda.*`). Consistente con el módulo `appointments` de la
> plataforma y con MODULES.md. Las rutas/responsables/convenciones de auditoría ya implementadas
> usan `appointments.*` (reschedule/cancel/done bajo `appointments.update`).

Mapa de roles (MODULES.md matriz V1):
- **Superadministrador / Administrador**: todo.
- **Secretario/a**: Services (`create/schedule/assign`), Agenda, Specialists (view).
- **Técnico/Ingeniero/Especialista**: Services propias asignadas (`update/close`), Agenda propia.
- **Operador**: altas básicas de services sin cierres.
- **Solo lectura**: view.

Toda autorización en backend: Policies + middleware `permission:` (`hasPermissionTo`, sin bypass de
super_admin para el middleware) + FormRequest `authorize()`. Denegación por defecto. Se agregan los
Gates `services.*`, `specialists.*`, `appointments.*` correspondientes en `AppServiceProvider` y un seeder
aditivo (patrón `FinancialPermissionSeeder`/`EquipmentPermissionSeeder`) incluyendo super_admin.

---

## 13. Estados / invariantes

- `services.number` UNIQUE (OS-).
- `service_equipment(service_id, equipment_id)` UNIQUE.
- `service_assignments`: append-only; a lo sumo UNA fila vigente por servicio
  (`unassigned_at IS NULL`) — índice parcial UNIQUE en PG.
- `service_actions` CHECK: `technical_action_id IS NOT NULL OR custom_label IS NOT NULL`.
- `appointments.starts_at` indexado; `rescheduled_from_id` self FK.
- `specialists.user_id` UNIQUE (0..1 usuario).
- Historial (`service_events`) append-only.
- Enums string-backed (ServiceStatus, ServiceType, ServicePriority, AppointmentStatus,
  ProfessionalType/TecnicalCategory).

---

## 14. Concurrencia

- Número `OS-`: `DocumentSequence` con `FOR UPDATE` (patrón EQ/PAY).
- Asignación D019: dentro de transacción; cierre de fila vigente + apertura de nueva en la misma
  transacción.
- Agenda/conflicto: bloqueo pesimista `FOR UPDATE` sobre filas `appointments` del especialista/servicio
  en la transacción de creación/reprogramación; verificación de solapamiento. Invariante
  "sin solapamiento del mismo especialista/servicio" protegida por servicio + tests
  (constraint adicional opcional; no forzar en V1 sin decisión #8).

---

## 15. Índices (DATABASE.md)

- `services.number` UNIQUE, `services(client_id)`, `services(status)`, `services(scheduled_date)`.
- `appointments(starts_at)`, `appointments(service_id)`, `appointments(rescheduled_from_id)`.
- `service_assignments: UNIQUE parcial (service_id) WHERE unassigned_at IS NULL`, `(specialist_id)`.
- `service_events(service_id)`, `service_actions(service_id)`.
- `specialists.user_id` UNIQUE, `equipment_history(equipment_id, occurred_at)` (preexistente).
- Todas las FKs.

---

## 16. Multi-tenancy / organización (§17, D009)

V1 single-tenant por organización/prestadora (D009). No se agrega `organization_id` a `services`/
`appointments`/`specialists` (contradeciría el esquema de DATABASE.md). Aislamiento verificable por
autorización/IDOR: usuario sin permiso → 403; acceso a servicio/turno de otro cliente/equipo → denegado
por policy. Cubierto por tests RBAC estilo Fase 2/3.

---

## 17. Riesgos

- Scope amplio; se limita a lo documentado y a tablas con consumidor real.
- "Políticas de cancelación de agenda" y "horarios laborales/feriados" sin decidir (#7/#8) → se
  implementa solo protección técnica de solapamiento (reversible) y cancelación administrativa, sin
  reglas de negocio inventadas.
- Cerrar un servicio generará historial inmutable (#106): en Fase 4 el cierre es irreversible y deja
  resumen; corrección = nuevo servicio (flujo que requiere Cases, diferido).
- Integración con `equipment_history`: se alimenta al crear/cerrar, sin consolidar timeline aún.

---

## 18. Decisiones pendientes (a documentar, no bloquear)

1. **Cases (`cases`)** — no se crean en Fase 4 (necesita módulo Cases Fase 5/6); se omite `services.case_id`.
2. **Garantías (`guarantees`)** — Fase 6; no se crea la tabla.
3. **Cancelación de agenda / horarios / feriados (#7/#8)** — pendiente humana; solo protección técnica
   de solapamiento + cancelación administrativa auditada.
4. **Convención de intervalo** — se usa `[starts_at, ends_at)` como supuesto técnico reversible.
5. **Nivel de autorización "services propias"** para técnico — se resuelve como "puede operar servicios
   donde es el especialista vigente" (vía `service_assignments`), no por nombre de rol.

---

## 19. Plan de implementación (bloques)

1. `TechnicalAction` (catálogo #97): migración + modelo + factory + seed inicial + módulo service.
2. `Specialist`: migración + modelo + factory + permisos `specialists.*`.
3. `Service` + enums (`ServiceStatus/ServiceType/ServicePriority`) + `ServiceEquipment` + migraciones +
   modelo + `ServiceService` (create con `OS-`, asociar equipos, alimentar `equipment_history`).
4. `ServiceAssignment` (D019): migración + modelo append-only + asignación/reasignación en
   `ServiceService` (transición `scheduled -> assigned` con `services.assign`).
5. `Appointment` (`appointments.*`): migración + modelo + `AgendaService` (schedule/reschedule/cancel/done) +
   detección de solapamiento con `FOR UPDATE`.
6. Máquina de estados del servicio (STATE-MACHINES) + `ServiceEvent` (append-only) sobre cada transición.
7. Historial/auditoría: `service_events` + `AuditLogger` en todas las transiciones AUDIT + feed a
   `equipment_history`.
8. Integración Client/Affiliation/Equipment: relaciones y validación de coherencia organizacional.
9. UI: vistas/controllers/rutas de Services, Specialists, Agenda (binding por `{service:ulid}`) +
   sacar `services`/`specialists`/`appointments` del loop placeholder de `routes/modules/index.php`.
10. RBAC/IDOR: policies + `ServicePermissionSeeder` + Gates `services.*`/`specialists.*`/`appointments.*`.
11. PostgreSQL: tests de esquema (UNIQUE number, UNIQUE parcial asignación, CHECK service_actions, FK).
12. Hardening + Pint + `PHASE-4-CLOSURE.md` + TRACEABILITY.
