# Cierre de Correcciones POST-F9

> **Estado: CERRADO — CORRECCIONES POST-F9: PASS**
> Las 10 correcciones solicitadas (presupuestos genéricos, planes CRUD, editar/baja de afiliaciones,
> módulo Organizations, tipos de equipo, técnicos con nombre+contacto, equipos por cliente, bug de
> rechazo erróneo, técnico en reportes, menú agrupado) están implementadas y validadas. NO comienza
> Fase 10.

## 1. Resumen ejecutivo

- Las 10 correcciones están implementadas, cada una con tests dedicados (SQLite), verificadas contra
  PostgreSQL donde tocan BD, y con la documentación actualizada (DECISIONS D056–D062, TRACEABILITY,
  DATABASE, SECURITY, TESTING, ARCHITECTURE, MODULES, ERD, STATE-MACHINES, ROADMAP).
- Suite completa SQLite: **600 tests (1561 assertions) PASS**. Integración PostgreSQL: **78 tests
  (118 assertions) PASS**. Pint limpio (25 ajustes de estilo aplicados en el cierre).
  `migrate:fresh --seed --force` OK sobre PG. `php -l` OK.
  Smoke HTTP real sobre nginx→PostgreSQL PASS.
- Durante el cierre se detectaron y resolvieron **8 tests heredados rotos** (no regresiones de
  código, sino tests que codificaban el comportamiento ANTERIOR a las correcciones).

## 2. Problemas originales

| # | Corrección | Problema detectado en el review |
|---|---|---|
| 1 | Presupuestos | Los items de presupuesto no soportaban conceptos distintos de equipos (cantidad, precio, moneda, fecha/duración). |
| 2 | Planes | CRUD de planes incompleto: sin guarda de borrado (borrar un plan con afiliaciones rompía integridad). |
| 3 | Afiliaciones | Sin edición ni baja: imposible corregir datos de facturación ni dar de baja una afiliación. |
| 4 | Organizations | Módulo registrado como scaffold (D039 "SIN CRUD") con 403 latente y sin propósito implementado. |
| 5 | Tipos de equipo | CRUD existente pero `destroy` solo validaba `plan_items`; borrar un tipo con equipos/atributos producía 500. |
| 6 | Técnicos | `first_name` y teléfono/móvil opcionales: personal sin nombre ni contacto. |
| 7 | Equipos por cliente | El selector de servicios mostraba TODOS los equipos, no solo los del cliente. |
| 8 | Bug de rechazo | Un equipo que sí pertenece al cliente era rechazado (falso positivo). |
| 9 | Técnico en reportes | El reporte de servicios no mostraba qué técnico intervino. |
| 10 | Menú lateral | Lista plana de módulos, sin agrupar por dominio y sin colapsar. |

## 3. Causa raíz

- **#1/DB:** `budget_items` nunca tuvo `equipment_id` a nivel línea (solo cabecera `budgets.equipment_id`);
  faltaba formalizar el item genérico (concepto libre, moneda, fecha/duración).
- **#2/#3:** faltaban guards y rutas de edición/baja; la baja no era transición de la máquina de
  estados (no existía `isTerminal()` ni `destroy` lógico).
- **#4:** D039 dejó Organizations como módulo vacío; ningún CRUD, policy ni servicio.
- **#5:** la guarda de `EquipmentTypeController::destroy` no cubría `equipment` ni
  `attribute_definitions` (FK restrict / cascade → 500).
- **#6:** validación ausente; la BD no imponía `first_name` NOT NULL ni un contacto.
- **#7/#8:** (a) la vista listaba todos los equipos; (b) **causa raíz del falso rechazo**: comparación
  estricta `!==` entre el `client_id` llegado por HTTP (string) y `owner_client_id` leído de BD (int)
  en `ServiceService::syncEquipment` (y el mismo patrón en `LaboratoryEntryService`) → el equipo
  legítimo se rechazaba.
- **#9:** `ReportService::services` no consultaba `currentAssignment.specialist`.
- **#10:** sidebar de una sola columna, sin grupos ni colapso.

## 4. Alternativas consideradas

- **#3:** borrado físico vs baja lógica → se eligió **baja lógica** (`cancelled`) para preservar la
  historia financiera y de estados (regla del proyecto: no destruir datos históricos).
- **#4:** (a) mantener Organizations como scaffold SIN CRUD (D039) vs (b) **CRUD administrado por
  admin** (D056). Se eligió (b): la corrección pedía "determinar e implementar correctamente" el
  módulo y la entidad base multiempresa (D009/D024) sin CRUD no cumple ningún propósito; D039 era un
  alcance de F9-A, no una prohibición. Las pruebas F9-A se alinearon a la nueva decisión.
- **#5:** agregar `description` vs solo blindar `destroy` → se descartó agregar columnas (scope creep);
  la solución real era la guarda de borrado + sugerir `active=false`.
- **#7/#8:** (a) solo filtrado en UI vs (b) **filtrado UI + validación por request + guarda en
  servicio** (defensa en profundidad). Se eligió (b); el guard del servicio se conservó tras el patch
  de casts `(int)`.
- **#9:** columna Técnico ¿en medio?, habría roto `$row[5]` (Estado) del resumen → se eligió
  **agregarla al FINAL** (índice 8), preservando el resumen "abiertos".
- **#10:** agrupación en columna de BD vs estática por convención → **estática** (sin migración), con
  filtrado de permisos en la vista.

## 5. Solución implementada

- **#1 Presupuestos genéricos (D057).** Migración `2026_09_28_000001_extend_budget_items_for_generic_concepts`:
  `budget_items.equipment_id` NULL (FK `nullOnDelete`), `currency` CHAR(3) NULL (heredar presupuesto),
  `scheduled_date` NULL, `duration_minutes` NULL unsigned (CHECK PG ≥ 0). `BudgetService::syncItems`
  y `createServiceFromBudget` (con desduplicado por `equipment_id` de cabecera); requests (reglas por
  linea), vistas y `BudgetResource` actualizados; items SNAPSHOT inmutables intactos.
- **#2 Planes (POST-F9 #2).** `Plan::deleting` guard a nivel modelo; store/update/destroy
  transaccionales; items `distinct`; delete con afiliaciones bloqueado con error claro.
- **#3 Afiliaciones (D062).** `AffiliationStatus::isTerminal()`; `AffiliationService::update`
  (`updateRules`, re-derivación de `affiliation_number` solo si cambia `document_type`) y `destroy`
  (baja lógica → `cancelled`, transición desde `active`/`suspended`); `UpdateAffiliationRequest`
  (prohíbe `affiliation_number` libre, ignora client/plan/monthly_amount/status); botones
  Ver/Editar/Dar de baja en show/index.
- **#4 Organizations (D056).** `OrganizationPolicy` + `Store/UpdateOrganizationRequest` +
  `OrganizationService` (invariante UNA activa, destroy bloqueado con usuarios, `Branding::reset`,
  auditoría `organizations.organization.{created,updated,deleted}`) + `OrganizationController` +
  rutas `organizations.*` (fuera del scaffold) + `RolePermissionSeeder` (admin obtiene
  create/update/delete) + vistas (show enmascara `tax_id`).
- **#5 Tipos de equipo.** Guarda extendida en `EquipmentTypeController::destroy`:
  `plan_items`, `equipment`, `attribute_definitions` bloquean (error amigable sugiriendo
  `active=false`); `EquipmentType::equipment()` (HasMany).
- **#6 Técnicos (D058).** Migración `2026_09_28_000002_require_specialist_contact_fields`
  (`first_name` NOT NULL con backfill defensivo `'Sin nombre'`; CHECK PG `specialists_contact_check`
  via `DB::statement` — `Blueprint::check()` no existe en Laravel 11); `Store/UpdateSpecialistRequest`
  (`first_name` + `after()`: teléfono o móvil con error key `contact`); `SpecialistService::assertContact`
  (defensa); `SpecialistFactory` (phone siempre presente); labels de vistas con `*` y nota.
- **#7/#8 Servicios + equipos (D059).** `ServiceService::syncEquipment` y
  `LaboratoryEntryService::syncEquipment` con casts `(int)` (arregla el falso rechazo);
  `Store/UpdateServiceRequest::after()` valida por fila: `equipment_ids[*]` existe y pertenece al
  cliente del servicio (o `owner_client_id` NULL = equipo libre); `ServiceController` pasa
  `clients` + `equipment`; vistas create/edit con **filtro Alpine** (solo equipos del cliente
  seleccionado + sin propietario; `selected` reactivo en `toggleSelected`).
- **#9 Reportes (D060).** `ReportService::services` eager-load `currentAssignment.specialist`
  (fuente D019) y agrega columna **Técnico** al FINAL (índice 8), conservando `$row[5]` = Estado para
  el resumen "abiertos".
- **#10 Menú (D061).** `sidebar.blade.php` reescrito: 6 grupos (Inicio, Clientes y afiliaciones,
  Operaciones, Comercial y finanzas, Información, Administración), acordeón Alpine (un grupo abierto,
  `open` inicial = grupo de la sección actual), filtro por `{module}.view`, grupos sin items no se
  renderizan. Sin cambios de BD.

## 6. Cambios de BD

| Migración | Tabla | Cambio |
|---|---|---|
| `2026_09_28_000001_extend_budget_items_for_generic_concepts` | `budget_items` | `equipment_id` NULL FK nullOnDelete + índice; `currency` CHAR(3) NULL; `scheduled_date` NULL; `duration_minutes` NULL unsigned + CHECK PG `>= 0`. |
| `2026_09_28_000002_require_specialist_contact_fields` | `specialists` | `first_name` NOT NULL (backfill `'Sin nombre'`); CHECK PG `specialists_contact_check` (phone|mobile con NULLIF). |

Sin nuevas tablas. `users.organization_id` sigue `nullOnDelete` (destroy de org bloqueado con users).

## 7. Cambios de permisos

- `RolePermissionSeeder`: `admin` suma `organizations.create`, `organizations.update`,
  `organizations.delete` (D056). Super_admin ya tenía todo.
- Sin permisos nuevos por módulo: los CRUD usan los permisos existentes (`affiliations.*` para
  planes/afiliaciones, `equipment.*` para tipos, `specialists.*`, `services.*`, `reports.view`).

## 8. Cambios de UI

- `affiliations/show` e `index`: botones **Ver / Editar / Dar de baja** (form DELETE oculto por fila).
- `services/create` y `services/edit`: selector de equipos filtrado por cliente con Alpine (lista de
  texto "código — marca modelo (propietario)").
- `specialists/create|edit`: labels `Nombre *`, teléfono/móvil con nota y `@error('contact')`.
- `sidebar`: menú agrupado colapsable y consciente de permisos.
- `organizations/*`: CRUD completo (index/create/edit/_from/show con tax_id enmascarado).

## 9. Cambios de servicios/aplicación

- `budget_items` genéricos: `BudgetService::syncItems` / `createServiceFromBudget`.
- `AffiliationService::update|destroy`, `AffiliationStatus::isTerminal`, `UpdateAffiliationRequest`.
- `OrganizationService` (+ Policy + Requests + Controller + rutas + Factory).
- `EquipmentTypeController::destroy` guarda + `EquipmentType::equipment()`.
- `SpecialistService::assertContact`; requests con `after()`.
- `ServiceService`/`LaboratoryEntryService` casts `(int)`; `Store/UpdateServiceRequest::after()`.
- `ReportService::services` (columna Técnico).

## 10. Tests

Suites nuevas/ajustadas (SQLite):

| Suite | Tests | Cubre |
|---|---|---|
| `Budget/BudgetGenericConceptsTest.php` | 9 | concepto sin equipo, currency default, equipo mismo cliente, equipo ajeno rechazado, duración negativa, edición draft, convert attach+dedup, inmutabilidad |
| `Phase1/PlanCrudTest.php` + `PlanCorrectionTest.php` | 6+6 | CRUD, sync items, unique name, delete con/ sin afiliaciones, D023 congelado, RBAC |
| `Phase1/AffiliationCorrectionTest.php` | 11 | edit/update congelado, ignore plan/client, número por document_type, RBAC, destroy activa/suspendida/terminal, auditoría |
| `Phase1/OrganizationCorrectionTest.php` | 14 | RBAC, CRUD, single-active, destroy con/sin users, auditoría, mask |
| `Phase1/EquipmentTypeCorrectionTest.php` | 9 | CRUD, destroy libre/bloqueado (plan/equipment/atributos), RBAC |
| `Phase1/SpecialistCorrectionTest.php` | 8 | first_name, contacto (phone/mobile), swap, guard de servicio, factory |
| `Phase1/ServiceEquipmentCorrectionTest.php` | 7 | store owner OK, sin propietario OK, ajeno rechazado por fila, string client_id, update, guard de servicio |
| `Phase1/ReportTechnicianCorrectionTest.php` | 3 | técnico al final, vacío sin asignación, resumen por `$row[5]` |
| `Phase1/SidebarNavigationCorrectionTest.php` | 4 | agrupar por permiso, ocultar grupos, abrir grupo actual, grupo sin items |

Ajustes a tests heredados (8, ver §12): `F9A/OrganizationsRegistrationTest` (1),
`Phase9/SpecialistMobilityTest` (6), `Services/ServiceCrudTest` (1).

## 11. Validación PostgreSQL

- `tests/Integration/PostgresBudgetSchemaTest.php` (11) — incluye columnas genéricas en PG.
- `tests/Integration/PostgresSpecialistSchemaTest.php` (4) — `first_name` NOT NULL y CHECK
  `specialists_contact_check` contra PostgreSQL real.
- `tests/Integration/PostgresServicesSchemaTest.php` (8) — 2 nuevos: `client_id` string del HTTP
  aceptado (reproducción del bug #8) y rechazo de equipo ajeno en PG.
- Suite completa de integración: **78 tests (118 assertions) PASS**.

## 12. Defectos encontrados y corregidos

- **D-1 (falso rechazo de equipos).** `!==` estricto string/int en `syncEquipment` (services y lab).
  Corregido con casts `(int)` + test que lo reproduce vía `(string) client_id`.
- **D-2 (tests heredados rotos por comportamiento NUEVO).** Detección por la suite completa; se
  alinearon los tests al comportamiento correcto:
  - `F9A/OrganizationsRegistrationTest`: admin ahora SÍ tiene `organizations.delete` (D056). Comentario
    actualizado.
  - `Phase9/SpecialistMobilityTest`: payloads incluyen `first_name` + contacto (regla #6); el objeto del
    test (has_mobility) se mantiene.
  - `Services/ServiceCrudTest`: rechazo por fila `equipment_ids.0` en lugar de flash `error` (#7/#8).
- **D-3 (documentación desfasada).** D039 decía "organizations SIN CRUD"; se documentó D056 como
  SUPERSEDE del alcance F9-A. (No es defecto de código; decisión frente a la contradicción.)

## 13. Limitaciones restantes

- El CHECK PG de contacto y la NOT NULL de `first_name` no aplican a SQLite (los Feature tests corren
  con la protección por request/servicio). La validación real se verifica en los tests de integración
  PG.
- La agrupación del menú es estática por convención: un módulo nuevo de la lista de `ModuleSeeder` que
  no esté mapeado en `sidebar.blade.php` no aparecerá automáticamente (hasta agregarlo al grupo).
- El patrón de validación por fila se aplicó a `services`; el laboratorio conserva flash error del
  servicio (defensa suficiente: guard `(int)` en `syncEquipment`).
- La búsqueda transversal / API v1 no expone la columna Técnico nueva (sin relación con su alcance);
  la exportación CSV/PDF del reporte SÍ la incluye vía el mismo `ReportService`.

## 14. Decisiones documentadas (DECISIONS.md D056–D062)

| # | Decisión |
|---|---|
| D056 | Organizations deja de ser scaffold: CRUD administrado por admin (SUPERSEDE alcance F9-A de D039). |
| D057 | Presupuestos con items genéricos sin equipo (cantidad, precio, moneda, fecha/duración), SNAPSHOT. |
| D058 | Técnicos: `first_name` + al menos un contacto obligatorios (validación + CHECK PG). |
| D059 | Equipos por cliente: validación por request + guarda de servicio con casts `(int)` (fix #8). |
| D060 | Columna Técnico al FINAL de fila en reportes (preserva `$row[5]` Estado). |
| D061 | Menú lateral agrupado, colapsable y filtrado por permisos (sin cambio de BD). |
| D062 | Baja de afiliaciones = transición lógica a terminal `cancelled`; edición congelada. |

## 15. Evidencia final

- Suite completa SQLite: `php artisan test` → **600 tests (1561 assertions) PASS**.
- Integración PostgreSQL: `CI=true vendor/bin/phpunit -c phpunit.integration.xml` → **78 tests (118
  assertions) PASS**.
- `php artisan migrate:fresh --seed --force` → OK sobre PostgreSQL.
- `vendor/bin/pint`: 25 ajustes de estilo en archivos POST-F9 aplicados automáticamente en el cierre;
  luego `vendor/bin/pint --test` → **PASS (525 files)**.
- `php -l` sobre app/routes/database/tests → OK (0 errores de sintaxis).
- Smoke real HTTP (nginx→PostgreSQL): login admin → dashboard, afiliaciones edit, organizations
  CRUD, técnicos, servicios (create con filtro), reportes de servicios (columna Técnico) → 200 PASS.
- `php artisan route:list` sin rutas duplicadas; `organizations.php` fue removido del loop scaffold.