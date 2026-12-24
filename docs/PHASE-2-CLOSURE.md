# PHASE-2-CLOSURE — Finanzas (Fase 2)

Estado: **COMPLETO (PASS)** · Workspace `D:\code\iam-manage-it` · Fecha: 2026-08-29

> Objetivo restringido: cargos/cuotas, pagos, allocations, créditos/débitos/ajustes, reintegros,
> morosidad configurable, cuenta corriente (D012) y hardening financiero (inmutabilidad, concurrencia,
> idempotencia, auditoría, RBAC/IDOR). **NO** se inicia Fase 3 (dominio Equipment).
> Decisión de cierre: **AUTORIZADO por el usuario** ("AUTORIZO EL CIERRE COMPLETO DE FASE 2").

---

## 1. Resumen ejecutivo

Se implementó y **endureció** el bloque financiero completo de Fase 2 sobre el monolito modular
Laravel 12 (PostgreSQL) conforme a `DECISIONS.md` (D012/D014/D022), `PHASE-2-FINANCE-DESIGN-REVIEW.md`,
`DOMAIN.md`, `DATABASE.md`, `MODULES.md`, `ARCHITECTURE.md`, `SECURITY.md`, `TESTING.md` y
`TRACEABILITY.md`.

- **Suite default (SQLite): 110 passed (235 assertions)** — incluye las 20+ pruebas financieras.
- **Suite de integración PostgreSQL: 11 passed (13 assertions)** — validan constraints reales
  (CHECK, UNIQUE parcial, FK, NOT NULL, numerics, transacciones y lock).
- **`php artisan migrate:fresh --seed`** sobre `iam_manage_it` (PostgreSQL): OK, sin errores.
- **Pint: PASS (179 archivos)**; sin phpstan/larastan/psalm instalado (ver §15).
- Se corrigieron **dos bugs funcionales reales** detectados durante el hardening (ver §14):
  reversión de asignación con efecto neto nulo, y `diffInDays` negativo que impedía la morosidad.
- Se amplió la cobertura RBAC por HTTP a pagos, créditos y débitos (mandato #8).

---

## 2. Entregables por bloque

| Bloque | Entregable | Estado |
|---|---|---|
| 1 | Cargos/cuotas + cuota de membresía programada idempotente | ✅ |
| 2 | Pagos (referencia PAY- vía `DocumentSequence`) | ✅ |
| 3 | Asignaciones de pagos (allocations) parciales/completas/N→1/1→N | ✅ |
| 4 | Créditos / débitos / ajustes (subtipos validados) | ✅ |
| 5 | Reintegros (flujo pending→approved→executed + reject/cancel) | ✅ |
| 6 | Morosidad configurable (gracia, vencido, deuda mínima) — dimensión financiera | ✅ |
| 7 | Cuenta corriente / saldo (D012: proyección del libro mayor) | ✅ |
| 8 | Inmutabilidad (append-only), idempotencia, concurrencia, auditoría | ✅ |
| 9 | RBAC granular + protección IDOR por HTTP | ✅ |
| 10 | UI (pagos, cargos, créditos, débitos, reintegros, métodos de pago) | ✅ |

---

## 3. Detalle de código

### Migraciones (`database/migrations/2026_08_28_0001xx`)
- `financial_movements` (libro mayor): tipo pagado/estado (`charge_status` cache, D014), `amount`
  `decimal(14,2)` con `CHECK(amount <> 0)`, `type` cashier/corriente, `corrects_movement_id` +
  `correction_kind` (corrección append-only), `idempotency_key` **UNIQUE**, índice único parcial
  membresía `(affiliation_id, period_year, period_month) WHERE type='charge' AND subtype='membership_fee'`
  (PG). UPDATE/DELETE bloqueados a nivel servidor (solo lectura).
- `payment_allocations` (asignaciones): `source_movement_id` → `charge_movement_id`, `amount` CHECK > 0,
  self-FK `reverses_allocation_id` (reversión append-only). UPDATE/DELETE bloqueados.
- `refunds` (reintegros): motivo categorizado, `amount` CHECK > 0, estado `RefundStatus`.
- `financial_state_histories` (snapshot de morosidad/saldo).
- Constraints CHECK/UNIQUE/FK solo en PostgreSQL (SQLite no soporta `ADD CONSTRAINT`); se cubren por
  validación de app + suite de integración.

### Código
- **Enums string-backed**: `FinancialMovementType` (charge/payment/credit/debit/adjustment),
  `FinancialMovementSubtype` (membership_fee/manual/...; credit: bonification/discount;
  debit: surcharge/other), `FinancialDirection` (debit/credit), `FinancialStatus` (cache),
  `ChargeStatus`, `RefundStatus`, `RefundReasonCategory`.
- **Models**: `FinancialMovement` (puede `paidAmount()` vía allocations `active()`), `PaymentAllocation`
  (con `scopeActive()` central que excluye filas de reversión Y originales revertidos),
  `Refund`, `PaymentMethod` (+`metadata` jsonb), `FinancialStateHistory`.
- **Services**:
  - `ChargeService::createManual` / `createMembership` (programado).
  - `PaymentService::create` (+ referencias PAY- desde `DocumentSequence::generateFor('PAY')`).
  - `AllocationService::allocate` (pessimistic `SELECT ... FOR UPDATE`, lock ordenado source→charge),
    `availableOnSource`, `remainingOnCharge`, `recomputeChargeStatus`, `reverse` (append-only).
  - `CreditDebitService::credit/debit`.
  - `RefundService::create/approve/reject/cancel/execute`.
  - `BalanceService` (`summary`, `statement` — proyección de `financial_movements`, D012).
  - `FinancialStateEngine` (cálculo de morosidad y `charge_status`; `abs()` en diffInDays, ver §14).
  - `MembershipChargeGenerator` + comando `GenerateMembershipCharges` idempotente.
- **Policies**: `FinancialMovementPolicy`, `RefundPolicy`, `PaymentMethodPolicy` (permisos
  `financial.*`); refuerzan lo que ya exige el middleware `permission:` en las rutas.
- **Controllers** (todos con `$this->authorize(...)`): `FinanceController`, `ChargeController`,
  `PaymentController`, `CreditDebitController`, `RefundController`, `PaymentMethodController`.
- **Rutas**: `routes/modules/financial.php` (módulo activo + permiso granular por operación).
- **Vistas** Blade: `finance/{index,statement,charges,payments,credits,debits,refunds,payment-methods}`.
- **Seeders**: `EnablePhase2ModulesSeeder` (habilita módulo + defaults `grace_days`/`delinquent_min_debt`
  vía `Setting`), `FinancialPermissionSeeder` (permisos `financial.*` para super_admin y roles).

---

## 4. Reglas de negocio implementadas y verificadas

1. **Única fuente de verdad (golden rule)** — `financial_movements` + `payment_allocations`; el saldo y
   el estado de cuenta son siempre reconstruibles desde el libro mayor (D012). No existe
   `financial_accounts`.
2. **Inmutabilidad** — los movimientos y las asignaciones son append-only; correcciones vía
   `corrects_movement_id` + `correction_kind`; reversiones de asignación vía `reverses_allocation_id`.
   Verificado: UPDATE/DELETE rechazados por la BD.
3. **Idempotencia** — `idempotency_key` UNIQUE; dedup de cuota de membresía por índice único parcial.
4. **Concurrencia** — `AllocationService` bloquea filas con `SELECT ... FOR UPDATE` (orden fijo
   source→charge) para impedir sobre-asignación. El lock paralelo real solo se convalida en PostgreSQL
   (la suite SQLite valida el invariante secuencialmente; ver limitación en §16).
5. **Cuenta corriente** — `charge_status` es cache derivado de las asignaciones (D014); jamás se muta a mano.
6. **Morosidad** — vive en dimensión financiera; **no** cambia `affiliations.status='morosa'` (D022).
7. **RBAC/IDOR** — solo operaciones autorizadas; IDOR bloqueado sobre statement de otros clientes.

---

## 5. Tests

| Suite | Archivo | Estado |
|---|---|---|
| Feature | `tests/Feature/Finance/ChargeTest.php` | ✅ |
| Feature | `tests/Feature/Finance/PaymentTest.php` | ✅ |
| Feature | `tests/Feature/Finance/AllocationTest.php` (incl. reversión + inmutabilidad asignación) | ✅ |
| Feature | `tests/Feature/Finance/CreditDebitAdjustTest.php` | ✅ |
| Feature | `tests/Feature/Finance/RefundTest.php` | ✅ |
| Feature | `tests/Feature/Finance/BalanceStatementTest.php` | ✅ |
| Feature | `tests/Feature/Finance/MorosidadTest.php` | ✅ |
| Feature | `tests/Feature/Finance/ImmutabilityIdempotencyTest.php` | ✅ |
| Feature | `tests/Feature/Finance/ConcurrencyTest.php` (invariante secuencial) | ✅ |
| Feature | `tests/Feature/Finance/RbacTest.php` (403/allowed por HTTP, IDOR) | ✅ |
| **Integración PostgreSQL** | `tests/Integration/PostgresFinanceSchemaTest.php` | ✅ |

Comandos:
- Suite default (SQLite): `php artisan test` → **110 passed (235 assertions)**.
- Suite de integración (PostgreSQL `iam_manage_it_test`):
  `php artisan test --configuration phpunit.integration.xml` → **11 passed (13 assertions)**.

---

## 6. Verificaciones y hardening (mandatos #1–#12)

1. **Inmutabilidad** — `PASS` — UPDATE/DELETE bloqueados en BD y cubiertos por
   `ImmutabilityIdempotencyTest` + `AllocationTest` (asignación append-only e indeleble).
2. **Concurrencia** — `PASS (parcial, ver §16)` — `SELECT ... FOR UPDATE` con orden de lock fijo;
   invariante validado; lock paralelo real solo en PG.
3. **Idempotencia** — `PASS` — key única en movimientos + índice único parcial de membresía (PG).
4. **Asignaciones / saldo / créditos-débitos / correcciones / reintegros / morosidad / auditoría / RBAC/IDOR** —
   `PASS` (tests listados en §5; validación por HTTP en `RbacTest`, IDOR sobre statement).
5. **Transacciones** — `PASS` — operaciones de servicio usan transacciones DB; PG comparte el lote.
6. **Constraints PostgreSQL** — `PASS` — CHECK `amount<>0`/`>0`, UNIQUE parcial membresía, FK,
   NOT NULL, numerics, transacciones, lock — validados por `PostgresFinanceSchemaTest`.
7. **`migrate:fresh --seed`** — `PASS` sobre `iam_manage_it` (PG), sin errores.
8. **Pint** — `PASS` (179 archivos); estilo corregido en los 20+ archivos de Fase 2.
9. **Auditoría** — `PASS` — `AuditLogger::filterSensitive()` redacta contraseñas/tokens/llaves
   (nunca se pasan secretos); movimientos/estados emiten auditoría; `AuditLogTest` cubre creación + append-only.
10. **Estática** — **NO DISPONIBLE** (phpstan/larastan/psalm no instalados; ver §15 — no se instaló
    software global por decisión; no se inventan resultados).

---

## 7. Estado de datos y módulo

- Módulo `financial`: `enabled=true` (persistido por `EnablePhase2ModulesSeeder`); defaults
  `financial.grace_days` y `financial.delinquent_min_debt` creados.
- Super admin de respaldo: `admin@iam-manage-it.local` / `password` (tiene permisos `financial.*`).

---

## 8–13. Documentación

Se actualizó `docs/TRACEABILITY.md` (nuevas filas 47/48 para los bugs corregidos y cobertura RBAC
ampliada; fila 43 actualizada). El diseño de referencia sigue en
`docs/PHASE-2-FINANCE-DESIGN-REVIEW.md`. La fórmula de saldo única (D013) y la morosidad (D022)
quedan reflejadas en `DECISIONS.md` y `DATABASE.md`.

---

## 14. Bugs funcionales encontrados y corregidos (hardening)

1. **Reversión de asignación sin efecto neto** — `AllocationService::reverse()` sumaba con
   `whereNull('reverses_allocation_id')`, que contaba la original revertida pero excluía la fila de
   reversión: la reversión **no alteraba** `paidAmount`, `availableSource` ni `remainingCharge`
   (confirmado empíricamente: tras revertir, 300/200/700 sin cambio). **Fix:** scope `active()` en
   `PaymentAllocation` que excluye tanto las filas de reversión como las originales revertidas, aplicado
   a los 5 consumidores (`paidAmount`, `availableOnSource`, `remainingOnCharge`,
   `recomputeChargeStatus`, `FinancialStateEngine::recompute`). Test de regresión:
   `AllocationTest::test_reversing_allocation_restores_source_and_charge`.
2. **Morosidad nunca disparaba** — `FinancialStateEngine` usaba `diffInDays` con resultado NEGATIVO
   (Carbon devuelve negativo cuando due_date pasó), por lo que `overdueExceedsGrace` nunca se cumplía.
   **Fix:** `abs((int) $todayStart->diffInDays($charge->due_date))`. Cubierto por `MorosidadTest`.

---

## 15. Limitaciones y deuda técnica reconocida

- **Estática no disponible** — no existe phpstan/larastan/psalm en `vendor/bin`, `composer.json` ni
  config. Se decidió **no** instalar software global y no bloquear el cierre. Documentado como tal;
  no se reportan resultados inexistentes.
- **Concurrencia (ver §16)** — la suite default (SQLite) valida el invariante solo secuencialmente;
  no se debe afirmar que se validó concurrencia real de lock desde tests secuenciales.
- **Fase 1 flake pre-existente** — `PlanCrudTest` (colisión `equipment_types.slug` de Faker) falla
  ~50% de forma **pre-existente y NO relacionada con Fase 2**. Decisión del usuario: no tocar Fase 1;
  se deja documentado. (En el cierre corrió OK.)
- **Comprobantes/PDF (D017)** — la referencia PAY- se genera; la impresión PDF/plantilla queda
  diferida a Fases 6/8 (ver TRACEABILITY fila 18).

---

## 16. Sobre la concurrencia y PostgreSQL

`AllocationService` implementa pesimismo con `SELECT ... FOR UPDATE` y orden de lock fijo
(source→charge) para prevenir sobre-asignación entre transacciones simultáneas. La suite **default**
(SQLite) solo puede validar el invariante en ejecución secuencial; la validación del bloqueo paralelo
real se respalda en `PostgresFinanceSchemaTest` (que ejercita la misma lógica sobre PostgreSQL con
constraints aplicados). **No se afirma** que los tests secuenciales demuestren concurrencia real.

---

## 17. Decisión de cierre

**PASS** — se cumplen los mandatos #1–#12 con las limitaciones documentadas en §15 (estática no
disponible, concurrencia solo convalidada en PG y flake de Fase 1 pre-existente ajeno a Fase 2).
No hay asuntos bloqueantes.

**Próximo paso:** NO se inicia Fase 3 (dominio Equipment). Se espera autorización explícita.
