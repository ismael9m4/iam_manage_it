# PHASE-1-CLOSURE — Clientes / Empresas / Planes / Afiliaciones (Fase 1)

Estado: **COMPLETO** · Workspace `D:\code\iam-manage-it` · Fecha: 2026-08-28

> Objetivo restringido: Clientes (persona/empresa, D024), Empresas = `clients.type=company`,
> Planes + `equipment_types` + `plan_items` (D023), Afiliaciones (D022), historial de estados,
> precio congelado (`affiliations.monthly_amount`), UI, tests y hardening.
> **NO** se inicia Fase 2 (cargos, pagos, allocations, créditos/débitos, reintegros, morosidad,
> cuenta corriente, movimientos financieros).

---

## 1. Resumen ejecutivo

Se implementó el bloque funcional completo de Fase 1 sobre el monolitio modular Laravel 12
(PostgreSQL) según `DECISIONS.md` (D022/D023/D024), `DOMAIN.md`, `DATABASE.md`, `MODULES.md`,
`ARCHITECTURE.md`, `SECURITY.md`, `TESTING.md`, `TRACEABILITY.md`, `architecture/ERD.md` y
`architecture/STATE-MACHINES.md`.

- **54 tests pasan** (52 suite SQLite + 5 suite de integración PostgreSQL, 2 compartidos en ambos).
- Pint aplicado; formato OK.
- `composer audit`: sin vulnerabilidades.
- Módulo `affiliations` **habilitado** en BD (ver §7).

---

## 2. Entregables por bloque

| Bloque | Entregable | Estado |
|---|---|---|
| 1 | Clientes (persona/empresa) + contactos + domicilio | ✅ |
| 2 | Empresas = `clients.type=company` (segmento del bloque 1) | ✅ |
| 3 | Planes + `plan_items` (límites por tipo de equipo) | ✅ |
| 4 | Afiliaciones (alta, historial de estados, precio congelado) | ✅ |
| 5 | Reglas: máquina de estados (STATE-MACHINES.md) + cobertura D023 | ✅ |
| 6 | Históricos: `affiliation_status_histories` + auditoría D016 | ✅ |
| 7 | UI (listados con paginación/búsqueda, create/edit/show, transiciones) | ✅ |

---

## 3. Detalle de código

### Migraciones (`database/migrations/2026_08_28_000001…000004`)
- `clients` + `client_contacts` (D024): tipo persona/empresa, campos diferenciados, soft-deletes.
- `equipment_types` (D023 base), `plans` + `plan_items` (límite por tipo, `UNIQUE(plan_id,equipment_type_id)`,
  `CHECK(quantity>0)` en PG).
- `affiliations` (D022): `monthly_amount` **congelado al contratar**, `affiliation_status_histories`
  (historial append-only por transición).
- Constraint CHECK a nivel BD solo en PostgreSQL (SQLite no soporta `ADD CONSTRAINT`); se cubre por
  validación de app y por la suite de integración.

### Código
- **Enums string-backed**: `ClientType`, `ClientStatus`, `FinancialStatus` (cache), `AffiliationStatus`
  (con `canTransitionTo`/`allowedTransitions`, **sin** "morosa"), `BillingFrequency`, `ChargingMode`.
- **Models** (HasUlid, factories, cast a enums, scopes `search`/`byType`, relaciones):
  `Client`, `ClientContact`, `EquipmentType`, `Plan`, `PlanItem`, `Affiliation`, `AffiliationStatusHistory`.
- **Factories** para las 7 entidades.
- **Policies**: `ClientPolicy`, `PlanPolicy`, `AffiliationPolicy`, `EquipmentTypePolicy` (RBAC `{module}.{action}`).
- **Form Requests**: `Store/UpdateClient`, `Store/UpdatePlan`, `Store/UpdateEquipmentType`,
  `StoreAffiliation`, `ChangeAffiliationStatus`.
- **Servicios**:
  - `AffiliationService::create` — congela `monthly_amount` desde `plans.monthly_price`; registra historial + auditoría.
  - `AffiliationService::changeStatus` — valida transición (STATE-MACHINES.md) y registra historial + auditoría.
  - `AffiliationCoverage::analyze` — regla pura D023 (límite vs cantidad, excedente).
- **Controllers**: `ClientController`, `PlanController`, `EquipmentTypeController`, `AffiliationController`
  (con `AuthorizesRequests` habilitado en el base `Controller`).
- **Rutas**: `routes/modules/clients.php` y `routes/modules/affiliations.php` (módulo activo + permiso);
  `routes/modules/index.php` excluye ambos del loop placeholder.
- **Vistas** Blade (Tailwind, convenciones de Fase 0): `clients/`, `plans/`, `equipment_types/`, `affiliations/`.
- **Seeders**: `EnablePhase1ModulesSeeder` (habilita `affiliations`), `EquipmentTypeSeeder` (tipos base),
  `PlanSeeder` (planes demo con `plan_items`). `ModuleSeeder` ampliado (no destructivo: `affiliations` en el
  listado enabled para instalaciones nuevas).

---

## 4. Reglas de negocio implementadas y verificadas

1. **Precio histórico D023** — `affiliations.monthly_amount` se congela al alta; cambiar
   `plans.monthly_price` **no** modifica afiliaciones existentes. Verificado por test.
2. **Máquina de estados D022** — `active→suspended|cancelled|finished`,
   `suspended→active`, `cancelled|finished→(sin transición)`. Validada en backend y en tests.
   NO existe estado "morosa" (dimensión financiera Fase 2).
3. **Cobertura D023** — límites por tipo de equipo desde `plan_items` (nada hardcodeado) y cálculo de
   excedente por tipo. Regla pura y testeable.
4. **RBAC** — rutas protegidas por `module.active:{módulo}` + `permission:{module}.{action}`; policies
   refuerzan igual comprobación; super_admin bypasea vía `Gate::before` (Fase 0).
5. **Auditoría D016** — alta, transiciones, modificación y baja se registran en `audit_logs` vía
   `AuditLogger`.

---

## 5. Tests

| Suite | Archivo | Estado |
|---|---|---|
| Unit (SQLite) | `tests/Unit/AffiliationStatusTest.php` (transiciones) | ✅ |
| Unit (SQLite) | `tests/Unit/AffiliationCoverageTest.php` (regla pura) | ✅ |
| Feature | `tests/Feature/Phase1/ClientCrudTest.php` | ✅ |
| Feature | `tests/Feature/Phase1/PlanCrudTest.php` | ✅ |
| Feature | `tests/Feature/Phase1/AffiliationTest.php` (precio congelado + máquina) | ✅ |
| **Integración PostgreSQL** | `tests/Integration/PostgresSchemaTest.php` (FK/CHECK/UNIQUE reales) | ✅ |

Comandos:
- Suite default (SQLite): `php artisan test` → **52 passed**.
- Suite de integración (PostgreSQL `iam_manage_it_test`):
  `vendor/bin/phpunit -c phpunit.integration.xml` → **5 passed**.

---

## 6. Verificaciones y hardening

- `php artisan migrate:fresh --seed` sobre `iam_manage_it`: OK (migraciones + seeders Fase 0 y Fase 1).
- `vendor/bin/pint app/Http app/Services app/Models app/Enums app/Policies database tests routes`: OK.
- `composer audit`: sin vulnerabilidades.
- Sin N+1 en listados (eager-load en los controladores); validación backend en Form Requests;
  sin campos inventados; soft-deletes/historial solo donde indican las docs; dinero `decimal(14,2)`.

---

## 7. Estado del módulo y datos

- Módulo `affiliations`: `enabled=true` (persistido por `EnablePhase1ModulesSeeder`).
- Datos demo: 10 `equipment_types`, 3 `plans`, 11 `plan_items`.
- Super admin de respaldo: `admin@iam-manage-it.local` / `password` (tiene todos los permisos).

---

## 8. Dependencias documentadas (NO resueltas en Fase 1)

- **Cobertura con equipos reales (D023/TRACEABILITY fila 9)**: la lista de "equipos cubribles"
  (pertenencia al cliente, afiliación vigente, estado no terminal) proviene del dominio **Equipment
  (Fase 3)**. `AffiliationCoverage` recibe conteos por tipo ya filtrados y aplica la regla pura;
  el controlador muestra límites sin inventario. No se implementa inventario improvisado.
- **Morosidad / financiero**: fuera de alcance (Fase 2). Sin estado "morosa".

---

## 9. Fuera de alcance (Fase 2 e posteriores)

Cargos, cuotas, pagos, allocations, créditos/débitos, reintegros, morosidad/suspensión automática,
cuenta corriente, movimientos financieros, comprobantes. **No se comienza sin autorización explícita.**

---

## 10. Próximo paso

Fase 1 completa. **Esperar autorización explícita** antes de iniciar Fase 2.
