# POST-F9 CORRECTIONS — PASS

**Proyecto:** iam-manage-it · **Fecha:** 2026-09-29
**Alcance:** 10 correcciones post-Fase 9 (bloque POST-F9 según detección del review).
**Estado global:** **POST-F9 CORRECTIONS — PASS**
**Regla cumplida:** NO comienza Fase 10; el proyecto permanece en el cierre de Fase 9.

---

## 1. Tabla de estado por corrección

| # | Corrección | Evidencia de implementación | Tests | Estado |
|---|---|---|---|---|
| 1 | Presupuestos con conceptos que no sean equipos (cantidad, precio, moneda, fecha/duración) | Migración `2026_09_28_000001`; `BudgetService::syncItems` / `createServiceFromBudget` (attach+dedup); SNAPSHOT inmutable | `BudgetGenericConceptsTest` (9) + `PostgresBudgetSchemaTest` (incl. preferencias genéricas en PG) | **PASS** |
| 2 | CRUD completo de Planes | `Plan::deleting` guard; store/update/destroy transaccionales; route+views plan CRUD | `PlanCrudTest` (6) + `PlanCorrectionTest` (6) | **PASS** |
| 3 | Editar y dar de baja Afiliaciones | `AffiliationService::update` (congelados: client/plan/monthly_amount/status) y `destroy` (baja lógica `cancelled`, terminal); `AffiliationStatus::isTerminal`; botones Ver/Editar/Dar de baja | `AffiliationCorrectionTest` (11) | **PASS** |
| 4 | Módulo Organizations determinado e implementado | `OrganizationPolicy` + `OrganizationService` (single-active, destroy con usuarios, auditoría) + CRUD `organizations.*` fuera del scaffold; admin obtiene `organizations.create/update/delete` (D056 SUPERSEDE alcance F9-A de D039) | `OrganizationCorrectionTest` (14) + `F9A/OrganizationsRegistrationTest` (5, alineado) | **PASS** |
| 5 | CRUD de Tipos de Equipo | Guarda de `destroy` vs plan_items/equipment/attribute_definitions con error amigable; `EquipmentType::equipment()` | `EquipmentTypeCorrectionTest` (9) | **PASS** |
| 6 | Nombre y teléfono/móvil obligatorios para Técnicos | Migración `2026_09_28_000002` (`first_name` NOT NULL + backfill; CHECK PG `specialists_contact_check`); requests `after()` (error `contact`); `SpecialistService::assertContact` | `SpecialistCorrectionTest` (8) + `SpecialistMobilityTest` (9, payloads alineados) + `PostgresSpecialistSchemaTest` (4) | **PASS** |
| 7 | Servicios: equipos SOLO del cliente seleccionado | Filtro Alpine en `services/create|edit` (visibleEquipment); validación por fila `equipment_ids[*]` en `Store/UpdateServiceRequest::after()` | `ServiceEquipmentCorrectionTest` (7) + `ServiceCrudTest` (1, alineado) | **PASS** |
| 8 | Bug: rechazo erróneo de equipos que sí pertenecen al cliente | Raíz: `!==` estricto string-HTTP vs int-BD en `syncEquipment` (services y laboratory). Fix: casts `(int)`; repro por test con `(string) client_id` | `ServiceEquipmentCorrectionTest` + `PostgresServicesSchemaTest` (2 nuevos, aceptación de string en PG) | **PASS** |
| 9 | Técnico en reportes | `ReportService::services` eager-loads `currentAssignment.specialist` (D019); columna Técnico al FINAL (índice 8) preservando `$row[5]` Estado | `ReportTechnicianCorrectionTest` (3) + smoke HTTP (`<th>Técnico</th>` en `reports?report=services`) | **PASS** |
| 10 | Menú lateral agrupado por categorías y colapsable | `sidebar.blade.php`: 6 grupos, acordeón Alpine, filtro por `{module}.view`, grupos vacíos ocultos, grupo actual abierto | `SidebarNavigationCorrectionTest` (4) + smoke HTTP (grupos renderizados) | **PASS** |

**10 de 10 correcciones: PASS.**

---

## 2. Validación final (comandos de cierre)

| Validación | Comando | Resultado |
|---|---|---|
| Suite completa SQLite | `docker exec iam-manage-it-app php artisan test` | **600 tests / 1561 assertions PASS** |
| Integración PostgreSQL | `CI=true vendor/bin/phpunit -c phpunit.integration.xml` | **OK (78 tests, 118 assertions)** |
| BD PostgreSQL + seeders | `php artisan migrate:fresh --seed --force` | **OK** (migraciones + seeders en PG) |
| Estilo | `vendor/bin/pint --test` | **PASS (525 files)** — 25 ajustes de estilo aplicados en el cierre |
| Sintaxis | `php -l` (app, routes, database, tests) | **OK (0 errores)** |
| Smoke HTTP real (nginx→PostgreSQL, login admin) | curl a `http://localhost:8080` | **PASS** |
| Ruteo | `php artisan route:list` | Sin duplicados; `organizations.php` fuera del scaffold |

**Smoke HTTP verificado:** login admin → `/dashboard` 200 · `/affiliations` 200 · `/affiliations/plans`
200 · `/affiliations/equipment-types` 200 · `/organizations` 200 · `/organizations/create` 200
(formulario) · `/specialists` 200 (cabecera Nombre) · `/services/create` 200 (filtro Alpine
`visibleEquipment`) · `/reports?report=services` 200 (columna **Técnico**). Usuario anónimo →
`/dashboard` 302 (redirect a login).

---

## 3. Notas de transparencia

- **No hubo rollbacks ni reimplementaciones de trabajo previo:** las 10 correcciones se sumaron al
  código existente de F0–F9; se reutilizaron permisos, políticas, `ServicePermissionSeeder` y la
  convención de servicios/requests/views ya vigente.
- **3 tests heredados rotos se alinearon a comportamiento NUEVO intencionado** (no debilitación):
  `F9A/OrganizationsRegistrationTest` (admin ahora SÍ tiene `organizations.delete`, D056),
  `Phase9/SpecialistMobilityTest` (payloads con `first_name` + contacto, #6) y
  `Services/ServiceCrudTest` (error por fila `equipment_ids.0`, #7/#8).
- **Documentación actualizada:** DECISIONS (D056–D062), TRACEABILITY (filas 73–81), DATABASE,
  SECURITY, TESTING, ARCHITECTURE, MODULES, ERD, STATE-MACHINES, `tasks/ROADMAP.md`, y cierre en
  `docs/POST-F9-CORRECTIONS-CLOSURE.md` (15 secciones).

---

## 4. Resultado

**`POST-F9 CORRECTIONS — PASS`** — las 10 correcciones solicitadas están implementadas y validadas
(SQLite + PostgreSQL + seed + Pint + lint + smoke HTTP real). Fase 9 queda cerrada; **no comienza
Fase 10**.