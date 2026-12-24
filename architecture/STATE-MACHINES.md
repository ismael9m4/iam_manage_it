# Estados y transiciones

Reglas generales:

1. Toda transición se valida EN BACKEND (enums PHP + servicios de dominio). El navegador nunca decide estados.
2. Las transiciones marcadas **AUDIT** generan registro en `audit_logs` (D016).
3. Los estados listados son los únicos válidos; cualquier otra combinación origen→destino está PROHIBIDA por defecto.
4. Los permisos referenciados siguen la convención `{module}.{action}` (ver MODULES.md).

---

## Affiliation (contractual)

Estados: `active | suspended | cancelled | finished`

```text
active    -> suspended    services.affiliations.update      AUDIT
suspended -> active       services.affiliations.update      AUDIT
active    -> cancelled    services.affiliations.delete      AUDIT
active    -> finished     services.affiliations.update      AUDIT
```

Inválidas: desde `cancelled` o `finished` hacia cualquier estado (contrato terminado no se reactiva; se crea nueva afiliación).
**Nota:** NO existe estado "morosa" (D022): la morosidad es dimensión financiera del cliente (#80).

## FinancialState del cliente (cache recalculable)

Estados: `al_day | pending | partial | overdue | in_favor | delinquent`

No es una máquina manual: se RECALCULA desde movimientos según reglas configurables de morosidad (#78/#79) tras cada operación financiera o por scheduler. Cada CAMBIO de estado se registra en `financial_state_histories` con motivo y actor (#81). Suspensión automática opcional según configuración (#82) — nunca elimina datos.

## Service

Estados: `pending | scheduled | assigned | in_progress | waiting_parts | finished | cancelled`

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

Inválidas: `finished`→cualquiera y `cancelled`→cualquiera (cerrar servicio genera historial inmutable #106; corrección = nuevo servicio vinculado al caso). `finished` exige resumen para historial y estado final (#96/#98).

## Budget

Estados: `draft | sent | approved | rejected | expired | converted`

```text
draft     -> sent          budgets.send                     AUDIT
sent      -> approved      budgets.approve                  AUDIT
sent      -> rejected      budgets.reject                   AUDIT
sent      -> expired       scheduler (valid_until vencido)  AUDIT(system)
approved  -> converted     budgets.convert                  AUDIT
```

Inválidas: desde `converted`, `rejected`, `expired` hacia cualquiera. Items inmutables una vez enviado (#29); aprobación NO modifica el presupuesto original.

## Case

Estados: `open | analyzing | in_progress | waiting_client | waiting_parts | paused | resolved | closed | cancelled`

```text
open            -> analyzing / in_progress / cancelled
analyzing       -> in_progress / cancelled
in_progress     -> waiting_client / waiting_parts / paused / resolved / cancelled
waiting_client  -> in_progress
waiting_parts   -> in_progress
paused          -> in_progress
resolved        -> closed          cases.close        AUDIT
```

Transiciones intermedias: `cases.update`; `resolved` requiere resolución registrada; cada cambio de estado genera `case_events` (#93). Inválidas: desde `closed`/`cancelled` hacia cualquiera (corrección auditada como nuevo evento, no mutación silenciosa).

## LaboratoryEntry (D011/D021)

Estados: `open | in_progress | ready_for_pickup | closed | cancelled`

```text
open             -> in_progress       laboratory.update
in_progress      -> ready_for_pickup  laboratory.update        AUDIT
ready_for_pickup -> closed            laboratory.close_egress  AUDIT
in_progress      -> closed            laboratory.close_egress  AUDIT
open/in_progress/ready_for_pickup -> cancelled  laboratory.cancel  AUDIT (motivo obligatorio)
```

- `closed` = EGRESO registrado: fecha, técnico responsable, diagnóstico, trabajo realizado, condiciones de salida POR EQUIPO y verificación de accesorios devueltos (#26). Irreversible.
- Comprobante de ingreso imprimible en cualquier estado ≥ open (#25).

## Guarantee (D021)

Estados almacenados: `active | annulled`
Estados DERIVADOS (no almacenados): `expiring_soon`, `expired` — calculados desde `end_date`.

```text
active -> annulled    guarantees.delete + motivo    AUDIT
```

Creación: al finalizar un servicio con garantía (`services.close`) → `start_date = fecha fin del servicio`, `end_date = start + período(días/meses/años)` (#57). Generación de sticker de garantía al crear (registrada en label_generations).

## Refund

Estados: `pending | approved | executed | rejected | cancelled`

```text
pending   -> approved    financial.refunds.approve    AUDIT
pending   -> rejected    financial.refunds.reject     AUDIT (motivo)
pending   -> cancelled   financial.refunds.cancel     AUDIT
approved  -> executed    financial.refunds.execute    AUDIT
approved  -> rejected    financial.refunds.reject     AUDIT (motivo)
```

Inválidas: desde `executed`, `rejected`, `cancelled`. La transición a `executed` es ATÓMICA con la creación del movimiento financiero tipo refund (signo +, D013) dentro de la misma transacción. Ejecución verifica crédito disponible suficiente.

## FinancialMovement

Sin máquina de estados: SOLO creación (INSERT inmutable). Nunca UPDATE ni DELETE.

Correcciones exclusivamente mediante nuevo movimiento vinculado:

```text
nuevo movimiento (adjustment/reversal) --corrects_movement_id--> original
```

Requiere `financial.adjustments.create` + motivo + AUDIT. Anulación lógica de reportes = movimiento correctivo espejo. Idempotencia por `idempotency_key`; cuotas con único parcial (DATABASE.md).

## PaymentAllocation

Append-only. Sin modificación ni borrado. Asignación errónea → movimiento correctivo que revierte el efecto y nueva asignación correcta, todo auditado.

## Equipment.status

Estados: `active | in_maintenance | in_laboratory | out_of_service | retired | sold | lost | other`

```text
Transiciones operativas entre active/in_maintenance/in_laboratory/out_of_service:
    equipment.update                        AUDIT solo hacia/desde in_laboratory
Hacia terminales:
    * -> retired   equipment.retire         AUDIT (motivo)
    * -> sold      equipment.retire         AUDIT (motivo)
    * -> lost      equipment.retire         AUDIT (motivo)
Reversión administrativa retired/sold/lost -> operativo:
    equipment.retire + motivo               AUDIT
```

El cambio de estado relevante alimenta `equipment_history`; ingreso/salida de laboratorio se sincroniza con la entrada de laboratorio asociada (mismo evento de dominio).

## PaymentMethod

```text
active <-> inactive    settings.payment_methods.manage    AUDIT
```

Nunca DELETE si existen pagos históricos asociados (los movimientos referencian el método).

## Appointment

Estados: `scheduled | done | cancelled | rescheduled`

```text
scheduled -> done / cancelled / rescheduled    agenda.update    AUDIT(reprogramación/cancelación)
```

`rescheduled` crea nuevo Appointment vinculado (`rescheduled_from_id`). Estados mínimos justificados por #21 (crear/editar/reprogramar/cancelar/reasignar); la reasignación de especialista vive en service_assignments (D019).

## LabelGeneration

NO tiene máquina de estados: es registro append-only de solicitudes de generación/impresión (#65). Cada solicitud queda con usuario, criterios, formato y fecha.

## Ticket (mesa de ayuda, Fase 10)

Estados persistentes en `tickets.status`: `new | triaged | assigned | in_progress | resolved | closed | cancelled` (`TicketStatus`). La responsabilidad es otra dimensión: `ticket_assignments` es append-only y la fila vigente es `unassigned_at IS NULL`.

```text
new         -> triaged                       tickets.update      AUDIT (evento)
new         -> assigned                      tickets.assign      AUDIT (evento)
triaged     -> assigned                      tickets.assign      AUDIT (evento)
assigned    -> in_progress                   tickets.update      AUDIT (evento)
in_progress -> resolved                      tickets.close       AUDIT (evento)
resolved    -> in_progress                   tickets.update      AUDIT (reapertura)
resolved    -> closed                        tickets.close       AUDIT (evento)
*           -> cancelled                     tickets.cancel      AUDIT (evento)
closed, cancelled -> (ninguna)                                    terminal
```

`TicketStatus::actionFor()`: `tickets.update` para triage, inicio de trabajo y reapertura (`→ in_progress`, así el técnico asignado avanza su propio ticket, D098), `tickets.assign` para asignar, `tickets.close` para resolver/cerrar y `tickets.cancel` para cancelar. Un ticket `closed`/`cancelled` no admite ediciones, comentarios, asignaciones ni vínculos (D091); `ticket_events` es inmutable (modelo + trigger PostgreSQL). `TicketService::transition()` valida la transición en backend, fija `closed_at` en estados terminales y escribe siempre `ticket_events` + `audit_logs`. Asignar, comentar, editar, vincular un `Service` y cambiar de estado generan eventos; el historial nunca se reescribe. El vínculo a mantenimiento es `tickets.service_id` (D082), no un servicio duplicado.

## ServiceRequest (solicitud de servicio, Fase 10)

Estados en `service_requests.status`: `pending | approved | rejected | implemented | cancelled` (`RequestStatus`).

```text
pending  -> approved                         requests.approve    AUDIT
pending  -> rejected                         requests.reject     AUDIT (motivo obligatorio)
approved -> implemented                      requests.update     AUDIT
rejected, implemented, cancelled -> (ninguna)                    terminal
```

`cancelled` forma parte del enum y es terminal, pero el flujo actual no expone una transición para cancelar: no se inventa una ruta sin regla de negocio definida. `RequestService::decide()` e `implement()` validan origen/destino y auditan. La autorización de `decide` la resuelve `DecideRequestRequest` según el estado destino (no un middleware fijo), para no bloquear a quien sólo tiene `requests.reject`.

## ChangeRequest (gestión de cambios, Fase 10)

Estados en `change_requests.status`: `draft | pending | approved | rejected | implemented | cancelled` (`ChangeStatus`).

```text
draft    -> pending                          changes.create      AUDIT
pending  -> approved                         changes.approve     AUDIT
pending  -> rejected                         changes.reject      AUDIT (motivo obligatorio)
approved -> implemented                      changes.implement   AUDIT
rejected, implemented, cancelled -> (ninguna)                    terminal
```

`create()` genera directamente `pending`; `draft` queda reservado para futuras propuestas sin enviar y no es producido por el flujo actual. `cancel` es terminal y tampoco tiene transición expuesta. `ChangeService::assertCanApprove()` (D085) exige `admin` o `super_admin` cuando `risk = high`; la decisión la autoriza `DecideChangeRequestRequest` según destino, y toda decisión/implementación queda auditada.

---

Las transiciones sensibles deben quedar auditadas y probadas (TESTING.md). Cualquier estado nuevo futuro exige actualizar este documento ANTES de implementarse.
