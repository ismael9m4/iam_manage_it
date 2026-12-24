# Estrategia de pruebas

## Niveles

### Unit

Reglas puras:

- cálculo de cobertura;
- aplicación de pagos;
- cálculo de saldo;
- morosidad;
- vencimiento de garantías;
- generación de códigos;
- reglas de permisos aisladas.

### Feature

Flujos HTTP/Livewire:

- login;
- clientes;
- afiliaciones;
- equipos;
- servicios;
- laboratorio;
- presupuestos;
- pagos;
- QR;
- dashboards (`tests/Feature/Dashboard/DashboardTest.php`);
- reportes + export CSV/PDF (`tests/Feature/Reports/ReportTest.php`);
- búsqueda global (`tests/Feature/Search/GlobalSearchTest.php`);
- notificaciones (`tests/Feature/Notifications/NotificationTest.php`);
- API v1 (`tests/Feature/Api/*`: Auth, Resource, Financial, NotificationApi);
- F9-A administration/usuarios/settings (`tests/Feature/F9A/*`: UserAdminTest 24, SettingsAdminTest 8, AdministrationModuleTest 7, OrganizationsRegistrationTest 5);
- F9-E visibilidad de agenda (`tests/Feature/Services/AgendaVisibilityTest.php`, 13);
- F9-F topología de equipos (`tests/Feature/Equipment/EquipmentTopologyTest.php`, 13).

> Estado al cierre de F9-E/F: suite completa **529 tests / 1366 aserciones** (`php artisan test`),
> integración PostgreSQL **69 tests / 109 aserciones** (`CI=true vendor/bin/phpunit -c phpunit.integration.xml`),
> Pint limpio en 505 archivos, `migrate:fresh --seed` sobre PG OK, lint `php -l` OK.

### Integración

- PostgreSQL;
- almacenamiento;
- generación de PDF;
- scheduler;
- importaciones.

## Casos críticos

### Finanzas

Probar:

1. cargo completo;
2. pago completo;
3. pago parcial;
4. varios pagos para un cargo;
5. un pago para varios cargos;
6. pago adelantado;
7. crédito a favor;
8. aplicación automática;
9. aplicación manual;
10. reintegro;
11. anulación;
12. reversión;
13. nota de crédito;
14. descuento;
15. recargo;
16. período de gracia;
17. morosidad por cantidad de cuotas;
18. morosidad por días;
19. deuda mínima;
20. reconstrucción del saldo desde movimientos.

### Afiliaciones

- precio histórico;
- cambio posterior de plan;
- límites configurables;
- equipos excedentes;
- afiliación suspendida/cancelada.
- **F9-C (D042–D051):** número de afiliado = documento del titular (persona→DNI, empresa→CUIT),
  normalización (DNI 7-8 dígitos; CUIT 11 dígitos plano sin checksum AFIP), persona con DNI+CUIT
  eligiendo documento, multi-afiliación permitida (sin UNIQUE), bloqueo si falta el documento,
  sincronización automática transaccional y auditada al modificar dni/cuit (solo afiliaciones de la
  dimensión tocada), máscara en UI/API sin fuga del documento completo, `[REDACTED]` en `audit_logs`,
  PG con `document_type` NOT NULL + CHECK e índice `(client_id, document_type)`. Cobertura:
  `tests/Unit/DocumentNormalizerTest.php`, `tests/Feature/Phase1/AffiliationDocumentTest.php`,
  `tests/Feature/Api/ApiDocumentMaskingTest.php`, `tests/Feature/Search/GlobalSearchTest.php`,
  `tests/Integration/PostgresFase9CSchemaTest.php`.

### Equipos

- código único;
- QR persistente;
- atributos dinámicos;
- snapshots;
- historial.

### Laboratorio

- ingreso;
- accesorios;
- fotografías;
- credenciales cifradas;
- egreso;
- comprobante.

### Presupuestos/Repuestos

- alta con número PRE- secuencial e items snapshot;
- totalización (line_total, subtotal, discount_total, tax_rate, total);
- máquina de estados (draft→sent congela items; sent→approved/rejected; approved→converted crea
  OS- sin mutar el presupuesto; expired por scheduler);
- expiración de sent vencidos (comando idempotente, AUDIT system);
- borrado SOLO en draft;
- conversión controlada (#29): Service + equipment_history (D018), códigos de repuesto en
  service_events.data;
- repuestos/suppliers: code UNIQUE, baja lógica active, borrado bloqueado si referenciado;
- RBAC/IDOR por HTTP por cada transición y binding ULID;
- PostgreSQL: UNIQUE number/code, CHECKs vitales, FKs.

### Fase 9-E — Visibilidad y delegación de agenda (DR §9)

`tests/Feature/Services/AgendaVisibilityTest.php` (13):

- 403 sin `appointments.view`;
- especialista ve solo su agenda (D019);
- usuario con `view` pero sin propiedad ve solo sus creaciones (anti-IDOR);
- `appointments.manage` → agenda global;
- grant otorga visibilidad y revoke la quita;
- delegado con `appointments.update` puede gestionar la agenda delegada (cancelar);
- otro especialista NO puede gestionar turnos ajenos (IDOR vía policy);
- reschedule autorizado a nivel policy;
- self-grant rechazado (LogicException);
- grant duplicado idempotente;
- `agenda.granted`/`agenda.revoked` auditados;
- grants solo para `appointments.manage` (403);
- grant store/destroy por HTTP.

`tests/Integration/PostgresAgendaVisibilitySchemaTest.php` (3): CHECK `grantor_user_id <> grantee_user_id`,
UNIQUE(grantor,grantee), pares distintos coexistentes.

### Fase 9-F — Topología de equipos (DR §10)

`tests/Feature/Equipment/EquipmentTopologyTest.php` (13):

- setParent vincula y audita (`equipment.parent_changed`);
- removeParent desvincula;
- move re-enraíza subárbol (alias de setParent);
- self-parent rechazado;
- ciclo directo e indirecto rechazados;
- descendantIds devuelve todo el subárbol;
- getTree construye la jerarquía;
- padre no puede estar en estado terminal ni trashed;
- RBAC: assign/remove exigen `equipment.update` (403 sin él);
- vista tree renderiza (requiere `equipment.view`);
- rechazo de ciclo también por HTTP.

`tests/Integration/PostgresTopologySchemaTest.php` (3): CHECK `parent_id IS NULL OR parent_id <> id`
(probado con `UPDATE equipment SET parent_id = id` para que la FK no enmascare el CHECK), FK a
`equipment` enforced, múltiples hijos de un padre.

Escenarios cerrados (sin negocio nuevo): conectividad física fuera de V1 (D054). Smoke real sobre
nginx→PostgreSQL en el cierre: delegation grant/revoke y topología set/remove/ciclo.

### Correcciones POST-F9 (D056–D062)

Suites dedicadas en `tests/Feature/Phase1/` (bloque de correcciones post-F9):

| Corrección | Feature tests | PG integration |
|---|---|---|
| #1 Presupuestos genéricos | `tests/Feature/Budget/BudgetGenericConceptsTest.php` (9) | `tests/Integration/PostgresBudgetSchemaTest.php` |
| #2 Planes CRUD | `PlanCrudTest.php` (6) + `PlanCorrectionTest.php` (6) | — |
| #3 Afiliaciones editar/baja | `AffiliationCorrectionTest.php` (11) | — |
| #4 Organizations CRUD | `OrganizationCorrectionTest.php` (14) + `F9A/OrganizationsRegistrationTest.php` (5) | — |
| #5 Tipos de equipo | `EquipmentTypeCorrectionTest.php` (9) | — |
| #6 Técnicos requeridos | `SpecialistCorrectionTest.php` (8) + `Phase9/SpecialistMobilityTest.php` (9) | `PostgresSpecialistSchemaTest.php` (4) |
| #7/#8 Equipos por cliente | `ServiceEquipmentCorrectionTest.php` (7) + `Services/ServiceCrudTest.php` (1) | `PostgresServicesSchemaTest.php` (2 nuevos) |
| #9 Técnico en reportes | `ReportTechnicianCorrectionTest.php` (3) | — |
| #10 Menú agrupado | `SidebarNavigationCorrectionTest.php` (4) | — |

Regresión detectada en el cierre (8 tests rotos por comportamiento NUEVO intencional) y resuelta
alineando tests heredados: `F9A/OrganizationsRegistrationTest` (admin pasa a tener `organizations.delete`
por D056), `Phase9/SpecialistMobilityTest` (payloads con `first_name` + contacto obligatorio por #6) y
`Services/ServiceCrudTest` (rechazo por fila `equipment_ids.0` en lugar de flash del servicio por #7/#8).

### Auditoría Clientes / Tipos de Afiliación (D063–D065)

Bloque posterior a las correcciones POST-F9 (ver `docs/CLIENT-AFFILIATION-TYPES-AUDIT.md`):

- **Parte A (feedback de validación de clientes):** `tests/Feature/Phase1/ClientFormValidationTest.php` (6 /
  37 assertions):
  - Regresión del reporte "alta que falla silenciosamente": empresa sin CUIT → `errors('cuit')` + `old('type')='company'`
    + la vista re-renderizada muestra resumen, mensaje, `value=` preservado y ancla `id="field-cuit"`.
  - Persona sin documento → error visible; email inválido → error + input preservado.
  - Duplicado de DNI permitido por diseño (sin UNIQUE) documentado por test.
  - Error interno controlado (`Client::creating` lanza): flash seguro, input preservado, sin `SQLSTATE`/detalle.
  - Edit conserva la pestaña Empresa y muestra el error de CUIT.
- **Parte B (navegación catálogos):** `tests/Feature/Phase1/SidebarNavigationCorrectionTest.php` (+2): enlaces
  Planes / Tipos de equipo visibles en sidebar y cabecera de `affiliations.index` con `affiliations.view`, y
  ocultos sin ese permiso.

### Fase 10 — mesa de ayuda, inventario y Google Chat (verificada 2026-12-21)

Base común `tests/Feature/Phase10/Phase10TestCase.php` (módulos, secuencias, usuarios con permisos
por test). Suites:

| Suite | Escenarios cubiertos |
|---|---|
| `Helpdesk/TicketTest.php` | alta `TKT-000001` con ULID, evento y auditoría; validaciones (asunto, equipo/sede de otro cliente); asignación append-only con un único vigente; flujo de estados completo e inválido; cierre con permiso exacto; comentarios públicos/internos (técnico no ve internos); eventos inmutables; ticket cerrado no reescribe su historia; permisos 403; módulo apagado 403 sin borrar datos; ULID inexistente, PK numérica y ticket ajeno → 404; conversión trazable a orden de mantenimiento |
| `Helpdesk/RequestChangeTest.php` | `REQ-000001` aprobada e implementada con auditoría; catálogo cerrado de tipos; rechazo exige motivo y es terminal; permisos approve/reject; `CHG-000001` bajo riesgo con auditoría; rechazo de cambio exige motivo; riesgo alto requiere admin (manager 403, sin auditoría); riesgo alto sin actor rechazado; módulos apagados |
| `Helpdesk/CaseTest.php` | alta de caso con FormRequest, evento y auditoría; agrupa tickets (al crear y por número), rechaza otro cliente y duplicados; cierre sólo con todos los tickets cerrados; caso cerrado no admite vínculos |
| `Helpdesk/PermissionMatrixTest.php` | matriz por rol (operator sin cierres/auditoría, technician sin aprobaciones, manager con assign, viewer sólo view, chat sólo admin); seeders idempotentes que revocan lo no listado sin tocar otros módulos |
| `Inventory/InventoryCoverageTest.php` | 0/1 → 0 %; identificado sin responsable no cubre; 1/2 → 50 %; 2/2 → 100 %; retirar responsable recalcula y conserva historial; reasignación con un único vigente; filtro de período; detección identificada una sola vez e inmutable; flujo web por código interno y ULID; filtros sede/responsable y CSV con BOM; módulo apagado bloquea rutas y reportes; permiso `inventory.update` |
| `Inventory/SiteDependencyBaselineTest.php` | CRUD de sedes (`SIT-000001`, código inmutable, desactivación sin romper relaciones); cambio de sede auditado con CHG aprobado; baseline idempotente y congelado; mes inválido; comando `inventory:baseline` idempotente (`--site`, `all`, global); dependencias por código, sin auto-referencias ni duplicados; filtros por sede/activo y árbol jerárquico; ciclos marcados; **sin N+1** (consultas constantes con 2 vs 17 aristas) |
| `Inventory/InventoryMonthlyReportTest.php` | foto al cierre de mes desde historial append-only; filtros `month`/sede/cliente y saneo; rango inválido y tope de 36 meses; CSV con BOM y `;` + PDF; permisos de vista/exportación |
| `Chat/GoogleChatTest.php` | 401 sin token / basura / otra clave / vencido / otra audiencia / otro emisor / kid desconocido / `alg: none`; 401 antes que 422; JWT de proyecto válido y certificados cacheados; ID token OIDC (email y `email_verified`; complemento de Workspace); modo relay en claro y `sha256:`; audiencia vacía falla cerrado; módulo apagado; `ayuda` y eventos de espacio; mensaje sin id → 422; remitente no mapeado o inactivo; `mis tickets` sólo propios; `ticket estado` sin fuga; alta de ticket e **idempotencia** (mismo id no duplica); permisos/cliente/asunto; cierre con permiso y evento; cobertura sólo agregada; `argumentText`; comandos prohibidos con respuesta acotada sin fugas; token y payload nunca persistidos; sin trazas en errores |
| `Integration/PostgresPhase10SchemaTest.php` | tablas y columnas; índices exigidos; `google_message_id` UNIQUE; un responsable vigente por equipo; CHECK de riesgo y de tipo de solicitud; triggers que impiden reescribir eventos, asignaciones cerradas, detecciones identificadas y baselines; cascada por FK permitida |

Resultado ejecutado el 2026-12-21 (PHP 8.4.30, PostgreSQL 16):

```text
vendor/bin/phpunit -c phpunit.xml              OK (819 tests, 2723 assertions)
vendor/bin/phpunit -c phpunit.integration.xml  OK (82 tests, 171 assertions)
vendor/bin/pint --test                         passed
php artisan migrate:fresh --seed               OK (PostgreSQL)
```

## Criterio

Una tarea crítica no se considera terminada sin pruebas que cubran sus reglas de negocio principales.
