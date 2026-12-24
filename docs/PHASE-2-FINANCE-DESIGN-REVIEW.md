# PHASE-2-FINANCE-DESIGN-REVIEW — Diseño financiero (Fase 2)

Estado: **REVISIÓN TÉCNICA** · Workspace `D:\code\iam-manage-it` · Fecha: 2026-08-28

> Este documento fija el diseño ANTES de implementar operaciones financieras (BLOQUE 0).
> Sus decisiones se basan EXCLUSIVAMENTE en la documentación vigente:
> `DECISIONS.md` (D012/D013/D014/D017/D022/D025), `DOMAIN.md`, `DATABASE.md` (§ Finanzas),
> `ARCHITECTURE.md`, `SECURITY.md`, `TESTING.md`, `architecture/ERD.md`,
> `architecture/STATE-MACHINES.md` y `UX.md` (§ Finanzas).
>
> Donde la documentación deja espacio de interpretación se marca **INTERPRETACIÓN** y se
> justifica; **no se inventan reglas de negocio** (regla de DECISIONS.md al pie).

---

## 1. Principio rector

**No existe una columna `client.balance` como fuente de verdad.** La fuente de verdad es el
ledger `financial_movements` + `payment_allocations` y sus relaciones. El saldo se reconstruye
siempre (D012/D013). El estado financiero cacheado (`clients.financial_status`) y el estado de
cargo cacheado (`financial_movements.charge_status`) son **cachés recalculables**, nunca
autoridad (D013/D014/D022).

Toda operación preserva: **trazabilidad, integridad, atomicidad, auditabilidad, reversibilidad.**

---

## 2. Entidades financieras (D012 → sin `financial_accounts`)

La cuenta corriente de un cliente ES la proyección de sus movimientos. **No existe
`financial_accounts` en V1.**

| Tabla | Rol |
|---|---|
| `payment_methods` | Catálogo de métodos de pago con `extra_fields_schema` JSONB (D025). Nunca se borra un método con pagos históricos. |
| `financial_movements` | **Ledger inmutable** (solo INSERT). Cada fila = un movimiento con signo (D013). |
| `payment_allocations` | Aplicación append-only de un movimiento fuente (payment/credit) contra un cargo. Fuente de verdad “qué parte de un pago pagó qué cargo” (D019 aplicado a finanzas). |
| `refunds` | Reintegro con flujo pendiente→aprobado→realizado. Al ejecutarse crea su movimiento financiero. |
| `financial_state_histories` | Historial de cambios del estado financiero cacheado del cliente (#81). |

`financial_movements` (de DATABASE.md):
`id, ulid, client_id, type, subtype?, amount numeric(14,2) SIGNED CHECK(≠0),
currency?, occurred_at, concept, reference?, affiliation_id?, period_year?, period_month?,
due_date?, payment_method_id?, payment_metadata jsonb?, corrects_movement_id?, correction_kind?,
refund_id?, idempotency_key uuid? UNIQUE, created_by?, created_at`.

### Signos (D013 — normativa)

| type | Signo | Efecto en saldo |
|---|---|---|
| charge | + | aumenta deuda |
| debit | + | aumenta deuda |
| payment | − | disminuye deuda en la parte ASIGNADA; remanente no asignado = saldo a favor |
| credit | − | disminuye deuda |
| adjustment | ± | según corrección, siempre vinculado a otro movimiento |
| refund (ejecutado) | + | consume saldo a favor |

```text
saldo(cliente) = SUM(financial_movements.amount)
```

---

## 3. Relaciones

```text
Client 1---N FinancialMovement
Affiliation 1---N FinancialMovement (origen de cargos: affiliation_id)
PaymentMethod 1---N FinancialMovement (payment_metadata)
FinancialMovement(source) 1---N PaymentAllocation N---1 FinancialMovement(charge)
FinancialMovement 1---N self (corrects_movement_id)
Refund 1---0..1 FinancialMovement (movement_id al ejecutar)
Client 1---N FinancialStateHistory
Client 1---N Refund
```

- `payment_allocations.charge_movement_id` → movimiento `type=charge`.
- `payment_allocations.source_movement_id` → movimiento `type ∈ {payment, credit}` (dinero entrante).
- `financial_movements.corrects_movement_id` → movimiento al que se corrige (reversión/ajuste).

---

## 4. Flujo de dinero

```text
[Charge +]  → movimiento type=charge (deuda). Estado derivado pending.
[Debit +]   → movimiento type=debit (deuda autorizada).
[Payment −] → movimiento type=payment (caja). Monto total recibido con signo −.
     └── Allocation(s) → cargos: fuente de verdad “qué pagó qué”.
          · caudal aplicado por cargo = Σ allocations(charge)
          · remanente del pago sin asignar = crédito a favor (saldo negativo).
[Credit −]  → movimiento type=credit (bonificación) o se asigna a cargos como pago canjeado.
[Refund ejecutado +] → crea movimiento type=refund (+): consume saldo a favor.
[Adjustment/reversal] → movimiento correctivo ± vinculado al original.
```

El **saldo del cliente** depende SOLO del signo del `amount` de cada movimiento (D013). Las
allocations no alteran el saldo: solo determinan el estado derivado del cargo y qué pago cubrió
qué concepto.

---

## 5. Estado del cargo (D014 — derivado, cache)

`charges` son movimientos `type=charge`. Su estado visible:

```text
paid_amount  = Σ(payment_allocations.amount where charge_movement_id = cargo)
estado       = paid? paid==amount → 'paid'
             : paid>0            → 'partial'
             : de lo contrario   → 'pending'
vencido      = due_date < hoy AND paid_amount < amount   (DERIVADO, no se almacena)
```

- `charge_status` (`pending|partial|paid`) es **caché recursilable** en `financial_movements`,
  recalculada transaccionalmente tras cada cambio de asignaciones (D014). **Nunca editable a mano.**
- Anulación/corrección del cargo → nuevo movimiento correctivo vinculado (D016); el original jamás
  se muta ni elimina.

> **INTERPRETACIÓN (documentada):** se añade la columna `charge_status` a `financial_movements`
> (nullable, solo poblada en filas `type=charge`) para la caché de D014. Es una columna de caché que
> se recalcula desde allocations y cumple exactamente D014 ("Estado almacenado SOLO como caché
> recalculada transaccionalmente").

---

## 6. Fórmulas y reconstrucción (D013)

```text
saldo            = SUM(amount) por (client_id)
deuda real       = MAX(saldo, 0) bajo gracia/config (#78/#79)     // ver §7 (morosidad)
crédito disp.    = |MIN(saldo, 0)| − Σ(reintegros aprobados no ejecutados)
estado del cargo = §5
estado financiero cliente = §8 (cache recalculable)
```

**Reconstrucción obligatoria:** ordenar por `(client_id, occurred_at, id)`; el saldo cacheado y el
`financial_status` deben coincidir con recorrer los movimientos. Test obligatorio.

---

## 7. Morosidad (D022 — NO contamina Affiliation)

- La morosidad vive en la **dimensión financiera** (`clients.financial_status` cache +
  `financial_state_histories`), nunca en `affiliations.status`.
- `affiliations.status` solo contractual: `active|suspended|cancelled|finished`. Un cliente puede
  tener afiliación Activa y estado financiero Moroso a la vez (#80).
- **Configuración de morosidad** (`#78/#79/#81/#82`): los parámetros (período de gracia, cuotas
  vencidas, deuda mínima) se leen de `settings` (grupo `financial`). Ningún parámetro sin definir
  se inventa: `FinancialStateEngine` usa solo parámetros presentes en settings con defaults
  documentados; si un parámetro requiere decisión humana pendiente, queda registrado como
  **pendiente** y no se automatiza (Pendientes #5 redondeos/recargos).

Estados del `financial_status` (cache): `al_day | pending | partial | overdue | delinquent | in_favor`
(GATE reutiliza `FinancialStatus` enum de Fase 1). Recálculo tras cada operación o por scheduler;
cada cambio a `to_status` se registra en `financial_state_histories` (#81).

> **INTERPRETACIÓN (documentada) — regla concreta de recálculo V1:** se implementa una regla
> determinista y revisable en `FinancialStateEngine::recompute(Client)`:
> - `saldo < 0` (a favor) y sin deudas pendientes → `in_favor`.
> - `saldo == 0` (o positivo sin vencidos) → `al_day`.
> - existe deuda (saldo > 0) con cuotas pendientes no vencidas → `pending`/`partial` (según haya
>   parte paga).
> - existe al menos un cargo vencido (due_date < hoy y pendiente) dentro del plazo de gracia → `overdue`.
> - vencidos que superan gracia/deuda mínima → `delinquent`.
> Los umbrales (gracia en días, deuda mínima) provienen de settings opcionales; el motor no aplica
> automatismos de recargo/descuento (Pendiente #5). Esta regla es la interpretación V1 documentada;
> se aísla en un único servicio para facilitar su revisión humana.

**Suspensión automática por morosidad (#82):** configurable y NO se activa por defecto; nunca
elimina datos. Se expone como ajuste manual de la afiliación (Fase 1) si el humano lo decide.

---

## 8. Reversión / anulación (§14, D013, STATE-MACHINES)

- **Movimientos:** NUNCA UPDATE/DELETE. Corrección = **nuevo movimiento** con
  `corrects_movement_id = original` y `correction_kind ∈ {reversal, adjustment}`; a diferencia del
  fin del `correction_kind`·`impacto`.
- Un **reversal** de un movimiento es el mismo movimiento con signo opuesto y
  `correction_kind='reversal'`, siempre vinculado a su original. El histórico queda intacto.
- **PaymentAllocation:** append-only. Corrección de una asignación errónea:
  > **INTERPRETACIÓN (documentada):** como `payment_allocations` es append-only con `CHECK(amount>0)`
  > y DATABASE.md no define columna de reversión, se añade `reverses_allocation_id` (self-FK nullable).
  > Una asignación de reversión (positiva) referencia a la original; el "efectivo" de un cargo =
  > `Σ(amount)` de sus allocations no revertidas. La original se conserva. La reversión requiere
  > `financial.adjustments.create` + motivo + AUDIT (alineado con STATE-MACHINES "movimiento
  > correctivo que revierte el efecto y nueva asignación correcta"). Documentado en §13 (deuda).
- **Refund:** no modifica el pago original; es una operación/movimiento correctivo propio que
  conserva el histórico (STATE-MACHINES Refund).

---

## 9. Concurrencia (D013, §9)

Estrategia: **bloqueo pesimista** `SELECT … FOR UPDATE` dentro de transacción.

Al asignar un pago (o crédito) a un cargo:

1. `DB::transaction`.
2. Bloquer el **movimiento fuente** (`source`) `FOR UPDATE`.
3. Bloquear el **cargo** (`charge`) `FOR UPDATE`.
4. Validar invariantes (§10) leyendo las allocations actuales dentro de la misma transacción
   (los locks serializan).
5. Insertar la allocation. Recalcular `charge_status` del cargo + cache del cliente + `financial_status`
   en la misma transacción. Auditar.

**Orden de locks fijo** (fuente → cargo) para evitar deadlocks (todos los flujos respetan el mismo
orden; se documenta como invariante de implementación).

El ejemplo crítico: pago $100, dos requests intentan aplicar $70 → el primero bloquea la fila fuente
y el cargo; tras su commit, el segundo re-evalúa el remanente y falla (no pueden sumar $140).

> **Nota SQLite:** la suite default (SQLite :memory:) no realiza locking real entre conexiones; la
> validación lógica (recalcular remanente dentro de la transacción) sí se testea. La protección real
> de `FOR UPDATE` se valida en **PostgreSQL** (suite `phpunit.integration.xml` + test de integración).
> Este límite se declara con honestidad en Closure (no afirmar concurrencia real en SQLite).

---

## 10. Invariantes (integridad en BD + app)

1. `financial_movements.amount <> 0` (CHECK en PG).
2. `payment_allocations.amount > 0` (CHECK en PG).
3. `Σ allocations ≤ charge.amount` (servicio + tests; `charge_movement_id` indexado).
4. `Σ allocations(source) ≤ |source.amount|` (no sobre-asignar un pago).
5. `financial_movements.idempotency_key` UNIQUE NULLable.
6. Índice único parcial de cuotas: `(affiliation_id, period_year, period_month) WHERE
   type='charge' AND subtype='membership_fee'` (idempotencia scheduler, #86).
7. Movimientos y allocations: solo INSERT (se refuerza en modelo: `update`/`delete` lanzan
   `LogicException` como `AuditLog`).
8. `refunds.amount > 0`; FK a movimiento al ejecutar.
9. Todos los FK indexados; money `numeric(14,2)` (nunca float).

---

## 11. Idempotencia (D013, §10)

- `financial_movements.idempotency_key` UNIQUE NULLable: los controladores HTTP envían una key
  (campo oculto por request) y el servicio la persiste; si se repite por doble-click/retry, el
  INSERT choca con UNIQUE y se devuelve el movimiento ya existente (o se aborta limpio).
- Cuotas: exactamente un cargo por `(affiliation_id, period_year, period_month)` vía índice único
  parcial; el comando scheduler puede reejecutarse sin duplicar (#86).
- Datos del pago: un comprobante PAY- por movimiento de pago (secuencia `document_sequences`).

---

## 12. Auditoría (D016 reforzada)

Registrar como mínimo (eventos `financial.*`):
- `financial.charge.created` (cargo/manual o cuota)
- `financial.payment.created` (pago + comprobante PAY-)
- `financial.allocation.created` / `financial.allocation.reversed`
- `financial.credit.created` / `financial.debit.created`
- `financial.adjustment.created` (incluye reversal)
- `financial.refund.created|approved|rejected|cancelled|executed`
- `financial.status_changed` (cambio de `financial_status` cacheado del cliente → #81)
- `financial.payment_method.updated` (toggle/edición sensible)

Nunca registrar: passwords, APP_KEY, tokens, CVV, secretos (filtrado ya garantizado por
`AuditLogger::filterSensitive`).

---

## 13. Casos límite y riesgos

| Caso / riesgo | Manejo |
|---|---|
| Pago parcial $40 / cargo $100 → pendiente $60 | allocations + estado `partial` (no se toca el amount del cargo) |
| Segundo pago $60 → cargo pagado | allocations → `paid`, pendiente 0 |
| Pago adelantado / saldo a favor | payment con remanente sin asignar → saldo negativo; `in_favor` |
| Doble click en pago/cargo | `idempotency_key` UNIQUE |
| Dos requests asignan mismo pago | locks FOR UPDATE fuente+cargo; segundo falla con ValidationException |
| Reintegro de pago | movimiento `refund` (+) vinculado; el pago original intacto |
| Anular cargo | movimiento `adjustment` (reversal) `correction_kind='reversal'` con signo opuesto, vinculado; original intacto |
| Reversión de allocation | allocation de reversión self-FK; `effective` ignored la revertida; audited |
| `financial_status` recomputado | siempre recalculable; `financial_state_histories` registra cada cambio |
| Concurrencia en SQLite | lógica testeada; locking real validado en PostgreSQL (limitación declarada) |
| Sobre-asignar un pago | invariante §10.4 (barrera) |
| Cargo vencido | derivado de `due_date`; no estado |
| Recargos/descuentos automáticos | NO automatizados (Pendiente humana #5); solo ajustes manuales autorizados (D023) |
| Multi-moneda | supuesto reversible: moneda única (Pendiente #4); columna `currency` prevista sin conversión |
| IVA/fiscalidad | NO implementada (Pendiente #1/#2/#3); modelo preparado; no bloquea |

**Riesgo principal:** doble escritura/sobre-asignación → mitigado por FOR UPDATE + invariantes BD.
**Riesgo de rendimiento:** cuenta corriente con muchas filas → paginación, índices
`financial_movements(client_id, occurred_at)`, `payment_allocations.charge_movement_id` y
`source_movement_id`; sin N+1 (eager-load) y sin cargar todo en memoria (UX.md).

---

## 14. Permisos granulares (RBAC, §23/24)

Permisos `financial.*` específicos (aditivos a los `financial.{action}` ya sembrados):
`financial.charges.view|create|update`, `financial.payments.view|create|allocate`,
`financial.credits.create`, `financial.debits.create`,
`financial.refunds.create|approve|execute|reject|cancel`, `financial.adjustments.create`.

Toda operación pasa por Policy/Permiso en backend (middleware `permission:` + Policies); no se
confía en ocultar botones. Se testea acceso HTTP directo (403) para cada acción no autorizada.

---

## 15. Alcance / no-alcance de Fase 2

**Incluye:** cargos, pagos, allocations, créditos, débitos, reintegros, ajustes,
anulaciones/reversiones, cuenta corriente, saldo/reconstrucción, morosidad configurable,
métodos de pago, cuotas por scheduler idempotente, permises granulares, UI, tests (incl.
concurrencia + idempotencia + PostgreSQL).

**Excluye (no avanzar):** equipos, servicios, laboratorio, inventario, QR, garantías, IVA/fiscalidad,
procesamiento de tarjetas, multi-moneda. No se comienza Fase 3 sin autorización.

**Pendientes humanos que NO se automatizan:** redondeos/recargos/descuentos automáticos (Pendiente
#5), fiscalidad (Pendientes #1–#3), moneda (Pendiente #4).
