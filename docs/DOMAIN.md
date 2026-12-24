# Modelo de dominio

## Entidades principales

### Organization

Empresa/prestadora que utiliza el sistema (branding, numeración, documentos). Exclusiva del lado prestador; los clientes-empresa son `clients` de tipo `company` (D024).

### Client

Persona, empresa u organización que recibe servicios y/o contrata afiliaciones. Estado contractual (`status`) separado del estado financiero cacheado (`financial_status`, recalculable).

### Plan / PlanItem

Plan de afiliación configurable y sus límites por tipo de equipo.

```text
Plan -> PlanItem -> EquipmentType (quantity)
```

Nada hardcodeado (#9/#10). Cambiar el precio actual del plan no toca afiliaciones existentes (#11).

### Affiliation

Contrato histórico entre Client y Plan. Almacena monto mensual HISTÓRICO congelado, frecuencia y modo de cobro. Solo estados contractuales: active/suspended/cancelled/finished — la morosidad vive en la dimensión financiera (D022, #80).

### EquipmentType

Tipo configurable de activo, con definiciones de atributos dinámicos tipados.

### Equipment

Activo con identidad permanente: `internal_code` (EQ-0000001) jamás cambia por cliente, empresa, ubicación, marca, modelo o estado. Tiene propietario/cliente, ubicación descriptiva, estado, condición y atributos dinámicos (D020).

### EquipmentAttributeDefinition / EquipmentAttributeValue

Campo dinámico por tipo de equipo con tipo de dato declarativo; valores almacenados en columnas tipadas.

### Specialist

Profesional/técnico vinculado opcionalmente a un usuario del sistema.

### Service

Orden/intervención técnica (`OS-000001`). Afecta uno o varios equipos (`service_equipment`). El especialista vigente se resuelve desde `service_assignments` (append-only; D019), no desde una columna duplicada.

### ServiceAssignment / ServiceEvent / TechnicalAction / ServiceAction

Historial de asignaciones de especialista; historial de cambios del servicio (#19); catálogo de acciones técnicas estandarizadas (#97) y su selección por servicio (+acciones personalizadas).

### Appointment

Programación temporal de un servicio, con reprogramación trazable.

### Case

Contenedor de seguimiento de un problema técnico (`CAS-000001`). Un caso agrupa uno o varios servicios; puede concernir varios equipos. Los eventos del caso quedan en `case_events`.

### LaboratoryEntry / LaboratoryEntryEquipment / LaboratoryEntryItem

Ingreso físico al laboratorio (`LAB-000001`) para uno o VARIOS equipos (D011):

```text
LaboratoryEntry
    ├── laboratory_entry_equipment  (1..N equipos; condición física in/out por equipo)
    │       └── laboratory_entry_items  (accesorios entregados con ese equipo)
    ├── fotografías (attachments)
    ├── observaciones / problema informado
    ├── credenciales → laboratory_credentials (por EQUIPO, cifradas)
    └── egreso (fechas, técnico, diagnóstico, trabajo, estado final)
```

Los accesorios se verifican por equipo al momento del egreso. La credencial pertenece a la identidad del equipo, no al ingreso.

### Budget / BudgetItem

Presupuesto versionado/histórico (`PRE-000001`); items con valores snapshot inmutables. Asociable a cliente, equipo, servicio e ingreso de laboratorio. No muta retroactivamente (#27/#29).

### SparePart / Supplier

Catálogo simple de repuestos con stock básico (sin movimientos de inventario en V1, Pendientes #19).

### Guarantee

Garantía asociada a servicio + equipo + cliente. `end_date = fin del servicio + período` (días/meses/años). Estados almacenados: active | annulled; "próxima a vencer"/"vencida" son derivados de fecha (D021).

### FinancialMovement

Movimiento inmutable de cuenta corriente (D012/D013):

```text
charge (+) · debit (+) · payment (− asignado) · credit (−) · refund ejecutado (+) · adjustment (±)
```

- Saldo del cliente = SUM(amount). Reconstruible siempre (#88).
- Correcciones: nuevo movimiento vinculado vía `corrects_movement_id` + `correction_kind`; JAMÁS update/delete.
- Idempotencia: `idempotency_key` UNIQUE; cuotas protegidas por índice único parcial.
- Moneda: columna prevista; single-currency asumida hasta decisión humana.

### PaymentAllocation

Aplicación append-only de un movimiento fuente (payment/credit) contra un charge, con monto parcial. Soporta pagos parciales, un pago→varios cargos, varios pagos→un cargo (#73/#83/#89).

### Refund

Reintegro con flujo pendiente→aprobado→realizado (o rechazo/cancelación). AL EJECUTARSE crea su movimiento financiero vinculado (signo +, consume saldo a favor). Permisos diferenciados create/approve/execute (#76/#77).

### FinancialStateHistory

Historial de cambios del estado financiero del cliente con motivo y actor (sistema o usuario) (#81).

### AuditLog

Registro append-only de acciones sensibles (modelo y taxonomía en D016 y DATABASE.md).

### Attachment

Archivo polimórfico en disco privado con descarga autorizada (D026).

### QRIdentity

Identidad QR persistente 1—1 con el equipo: token opaco rotable auditablemente; la identidad NUNCA cambia (D007/D017).

### LabelTemplate / LabelGeneration

Plantillas de etiquetas/stickers y registro append-only de cada solicitud de generación (#65). Sin máquina de estados.

### EquipmentHistory / EquipmentSnapshot

Materialización de lectura del historial (fila SIEMPRE con referencia source_type/source_id al registro real) y capturas puntuales de atributos técnicos en cambios importantes/relevamientos (D018).

## Relaciones esenciales

```text
Client 1---N Equipment
Client 1---N Affiliation
Plan 1---N PlanItem
EquipmentType 1---N PlanItem

Equipment 1---1 QRIdentity
Equipment 1---N LaboratoryEntryEquipment N---1 LaboratoryEntry
LaboratoryEntryEquipment 1---N LaboratoryEntryItem
LaboratoryEntryEquipment 1---N Attachment(condición/fotos)

Client 1---N Service ; Service N---N Equipment (service_equipment)
Case 1---N Service ; Case N---N Equipment (case_equipment)
Service 1---N ServiceAssignment N---1 Specialist   (append-only)
Service 1---N ServiceAction N---1 TechnicalAction
Service 1---N Appointment ; Appointment reprograma→Appointment
Service 1---N Guarantee ; Guarantee N---1 Equipment
Service/Budget: Budget N---1 Service (opcional)

Client 1---N FinancialMovement ; Affiliation 1---N FinancialMovement(charges)
FinancialMovement(source) 1---N PaymentAllocation N---1 FinancialMovement(charge)
FinancialMovement 1---N self (corrects_movement_id)
Refund 1---0..1 FinancialMovement
Client 1---N FinancialStateHistory

Equipment 1---N EquipmentHistory (con origen obligatorio)
Equipment 1---N EquipmentSnapshot
Equipment 1---N LaboratoryCredential
```

## Fase 10 — dominio operativo

### Ticket, ServiceRequest y ChangeRequest

`Ticket` es la entrada de mesa de ayuda: número `TKT-`, `subject`, `description`, prioridad, estado
de **proceso**, SLA y origen. No es un servicio: cuando se convierte en mantenimiento se vincula a
un `Service` ya existente por `tickets.service_id` (D084); la conversión crea una orden correctiva o
preventiva con `ServiceService` y deja el evento `service_linked` (D096). Su responsable vigente se
deriva de `ticket_assignments` (`unassigned_at IS NULL`); `ticket_events` conserva cada transición y
cada comentario y es inmutable. Un ticket cerrado o cancelado no admite ediciones, comentarios ni
asignaciones (D091). Los comentarios `internal = true` no se muestran al técnico.

`TechnicalCase` (módulo `cases`) es el contenedor de seguimiento que agrupa tickets del mismo
cliente (y sus órdenes de servicio) mediante `case_tickets`; sólo se cierra cuando todos sus tickets
están cerrados (D097).

`ServiceRequest` (`REQ-`, tipos alta/cambio/responsable/acceso, D101) y `ChangeRequest` (`CHG-`) modelan solicitudes y cambios con aprobación
auditada. El rechazo siempre lleva motivo; los cambios de riesgo alto sólo los aprueba un rol
`admin`/`super_admin` exacto (D085). Ninguna decisión reescribe el registro anterior: se actualiza
el estado y se audita la acción, conservando `approved_by`, `approved_at` y `rejection_reason`.

### Site e inventario operativo

`Site` identifica la sede física y se asocia opcionalmente a `equipment`, `services`, tickets,
detecciones y baselines (D086). Es una dimensión separada de `location_description` (texto libre
histórico) y de `services.visit_address`.

Definiciones formales (D079/D092):

- **Detectado** = fila en `inventory_detections`.
- **Identificado** = detección con `equipment_id` no nulo (se identifica una sola vez).
- **Con responsable** = el equipo tiene una fila vigente en `equipment_responsibilities`.
- **Cobertura %** = detecciones identificadas con responsable vigente / detecciones del período × 100. Objetivo: 100 %.

Cambiar la sede o el responsable de un activo siempre queda auditado y puede referenciar un cambio
`CHG-` aprobado (D100).

`InventoryDetection` captura avistamientos con `equipment_id` nullable: detectado ≠ identificado.
`EquipmentResponsibility` guarda responsables por activo en filas append-only; la vigente es la que
no tiene `unassigned_at` (D078). La cobertura es `detecciones con equipo identificado y responsable
vigente / total de detecciones` (D079). `InventoryBaseline` congela un snapshot mensual por sede,
es idempotente por `(month, site_key)` y nunca se reescribe (D093). El inventario mensual es una
foto al cierre de cada mes reconstruida desde el historial (D094). `Dependency` mapea relaciones entre equipo, sede,
servicio y ticket mediante alias de morphMap estables (D081).

### ChatIdentity y ChatMessage

`ChatIdentity` vincula al usuario externo de Google Chat con un `User` y, si va a crear tickets, con
un `Client`. `ChatMessage` guarda cada `google_message_id` recibido para garantizar idempotencia. El
bot tiene capacidades acotadas: consultar/crear/cerrar tickets **propios** y consultar la cobertura
agregada de inventario (D083, D089).

## Relaciones esenciales añadidas

```text
Client 1---N Site ; Site 1---N Equipment ; Site 1---N Service
Client 1---N Ticket ; Equipment 1---N Ticket ; Site 1---N Ticket ; Service 0..1---N Ticket
Ticket 1---N TicketAssignment (append-only, una vigente) ; Ticket 1---N TicketEvent ; Ticket 1---N TicketComment
Ticket 0..1---N ServiceRequest ; Ticket 0..1---N ChangeRequest
Equipment 1---N EquipmentResponsibility (append-only, una vigente)
Equipment 1---N InventoryDetection ; Site 1---N InventoryDetection
InventoryBaseline 1---N InventoryBaselineEquipment (snapshot)
Dependency(source) → Equipment|Site|Service|Ticket ; Dependency(target) → Equipment|Site|Service|Ticket
ChatIdentity N---1 User ; ChatIdentity N---1 Client ; ChatIdentity 1---N ChatMessage
```

## Identificadores (D017)

| Entidad | Interno | Público | Código legible |
|---|---|---|---|
| Equipment | BIGSERIAL | ULID | EQ-0000001 (permanente) |
| Service | BIGSERIAL | ULID | OS-000001 |
| Case | BIGSERIAL | ULID | CAS-000001 |
| Budget | BIGSERIAL | ULID | PRE-000001 |
| LaboratoryEntry | BIGSERIAL | ULID | LAB-000001 |
| Payment receipt | BIGSERIAL | ULID | PAY-000001 |
| QR | — | token opaco base64url | URL `/e/{token}` |

Secuencias vía `document_sequences` (incremento transaccional). Numeración global en V1; por organización diferida.

## Estados

Separar SIEMPRE cuatro dimensiones (no mezclar):

```text
Contractual:  affiliations.status        = active
Financiero:   clients.financial_status   = delinquent (cache recalculable)
Operativo:    equipment.status           = in_laboratory
Proceso:      services.status            = waiting_parts
```

Máquinas completas en `architecture/STATE-MACHINES.md`.
