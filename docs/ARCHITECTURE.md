# Arquitectura

## Decisión principal

Arquitectura monolítica modular sobre Laravel.

No usar microservicios, Kubernetes ni frontend SPA separado en la primera versión.

## Capas

```text
HTTP / Livewire
      |
Controllers / Livewire Actions
      |
Form Requests + Policies
      |
Application Services / Actions
      |
Domain Rules
      |
Eloquent Models
      |
PostgreSQL
```

Servicios transversales:

```text
Audit
Files
Notifications
Documents/PDF
QR
Search
Settings
Authorization
```

## Modularidad

La modularidad se implementa a nivel lógico y de autorización, no mediante microservicios.

Módulos iniciales:

1. Dashboard
2. Clients
3. Affiliations
4. Finance
5. Equipment
6. Specialists
7. Services
8. Agenda
9. Laboratory
10. Budgets
11. Spare Parts
12. Inventory/Relevamiento
13. Cases/Technical History
14. QR/Labels
15. Guarantees
16. Reports
17. Users/Roles/Permissions
18. Settings
19. Audit
20. Notifications

## Dependencias de módulos

Los módulos pueden depender de módulos base, pero no deben acoplarse circularmente.

Base:

- Settings
- Organizations
- Users/Permissions
- Audit
- Files

Dominio:

- Clients
- Equipment
- Affiliations
- Finance
- Services
- Laboratory
- Budgets
- Inventory
- Cases

Presentación transversal:

- Dashboard
- Reports
- Notifications
- Documents
- QR

## Organización sugerida

```text
app/
  Actions/
  Console/
  Enums/
  Events/
  Exceptions/
  Http/
    Controllers/
    Requests/
  Jobs/
  Livewire/
  Models/
  Notifications/
  Policies/
  Services/
  Support/

resources/
  views/
    components/
    layouts/
    livewire/
    pdf/

routes/
  web.php
  api.php
  console.php

database/
  factories/
  migrations/
  seeders/

tests/
  Feature/
  Unit/

docs/
tasks/
```

Si la aplicación crece mucho, puede evolucionar a una organización por dominio dentro de `app/Domain/`, pero no introducirla antes de que sea necesaria.

## Principios

- Una sola fuente de verdad para cada dato.
- Integridad en base de datos además de validación de aplicación.
- Historial inmutable donde corresponda.
- UUID/ULID para identificadores públicos cuando sea conveniente.
- Códigos legibles para documentos y activos.
- Estados mediante enums/configuración donde corresponda.
- Fechas y dinero tratados con precisión.
- Ningún dato sensible en URLs públicas.

## Multiempresa

Preparar desde el inicio una entidad de organización/prestadora.

Inicialmente puede existir una organización principal.

Los documentos, numeraciones, branding y etiquetas deben poder resolverse desde la organización.

## Autorización

- RBAC propio (D015): `users → roles → permissions` con convención `{module}.{action}`.
- Verificación por Policies/Gates nativos de Laravel + middleware que exige módulo activo Y permiso.
- Denegación por defecto: toda ruta nueva nace sin acceso hasta definir su policy.
- Nunca proteger por ocultamiento visual únicamente.

## Administración — Fase 9-A (D037–D041)

- **CRUD de usuarios** bajo `administration/` (`UserController` + `UserPolicy` + `UserAdminService` +
  `StoreUserRequest`/`UpdateUserRequest`) reutilizando el modelo `User` (sin soft-delete; toggle
  `active`). Asignación de roles usuario↔rol con feed de roles (`administration.roles.assign`).
- **Settings editables** gobernados por `SettingsCatalog` (whitelist de 14 keys, tipos, defaults y
  rules) con `SettingController` + `SettingPolicy` + `UpdateSettingsRequest`; toda key nueva se
  registra en el catálogo — nunca input libre. Bug-learned: `Request::only()`/`merge()`/`boolean()`
  interpretan los puntos como anidamiento (`data_get`/`data_set`); las claves con puntos se leen/escriben
  de forma literal con `getInputSource()->get/set`.
- **Hub de administración** (`AdministrationController`): índice (permisos por sección) y toggle de
  módulos con `PROTECTED_MODULES = ['administration','dashboard']` (403) y auditoría explícita
  (`AuditLogger`) vía `audit.log`, ya que los middlewares solo loguean POST.
- **Rutas propias** `routes/modules/administration.php` y `routes/modules/settings.php` fuera del
  scaffold por módulo genérico; bajo `modules.active` + middleware `permission:`.

## Agenda y topología — Fase 9-E/F

- **F9-E delegación de agenda (D052/D053).** El alcance visible de `appointments` SE RESUELVE EN la
  capa de servicio: `AgendaService::visibleQuery()` construye el scope (propio por `created_by` o
  especialista vigente D019 + union de grantors delegados; `appointments.manage` → sin filtro).
  `AgendaService::canSee($owner)` expone el mismo criterio a la policy; `grantAgenda`/`revokeGrant`
  son las únicas vías de crear/eliminar delegaciones (idempotente, anti self-grant, auditadas).
  `AppointmentPolicy` reescrita con la matriz de SECURITY.md. Controladores: `index` usa
  `visibleQuery`; `reschedule` autoriza `update`; `grants/grantStore/grantDestroy` bajo `manage`.
- **F9-F topología de equipos (D054).** `EquipmentTopologyService` centraliza la mutación de la red:
  `setParent`/`removeParent`/`move` (transacción + auditoría `equipment.parent_changed`), `validate`
  (anti-ciclos con `MAX_DEPTH=50`, terminales/trashed), `getTree` y `descendantIds` para la UI.
  `EquipmentController@tree`/`assignParent`/`removeParent` + rutas propias en
  `routes/modules/equipment.php` (tree antes de `{equipment:ulid}`); `parent_equipment_id` validado
  `nullable|exists:equipment,ulid`. API v1: `EquipmentResource` expone `parent_id` y `parent`.
  La integridad a nivel BD (CHECKs) refuerza la lógica de servicio; la maquinaria de estados del
  equipo (terminales) se respeta, no se duplica.

## Correcciones POST-F9

- **Organizations como CRUD (D056).** `OrganizationService` centraliza create/update/destroy con las
  invariantes (una activa a la vez, borrado bloqueado con usuarios, `Branding::reset`), auditoría
  `organizations.organization.*`, y rutas propias `organizations.*` (fuera del loop de scaffold).
  AuthZ por `OrganizationPolicy` + permisos administrados a `admin`.
- **Defensa en profundidad en servicios (D059).** La validación de coherencia (p. ej. equipo ↔
  cliente del servicio) vive en el contrato HTTP (`Store/UpdateServiceRequest::after()`, error por
  fila) y se REPITE en la capa de servicio (`ServiceService::syncEquipment`,
  `LaboratoryEntryService::syncEquipment`) con casts `(int)` para evitar falso rechazo entre string
  de request y int de BD. La UI (filtros Alpine) es presentación; la verdad está en el servidor.
- **UI navegable por permisos (D061).** La sidebar agrupa módulos por dominio y es colapsable
  (Alpine, un grupo abierto), renderizando solo items de módulos que el usuario puede ver; los grupos
  sin items accesibles no se dibujan. Sin cambio de BD: la agrupación es estática por convención.

## Fase 10 — capas añadidas

La Fase 10 respeta el monolito modular: no agrega servicios residentes ni microservicios.

```text
Web (Blade) ──> FormRequest + Policy ──> Service ──> Model ──> PostgreSQL
Google Chat ──> ChatMessageRequest ──> GoogleChatService ──┬─> TicketService
                                                          └─> InventoryService
```

- **Helpdesk** (`TicketService`, `RequestService`, `ChangeService`): transacciones, transiciones de
  estado, numeración `TKT`/`REQ`/`CHG` e historial append-only (`ticket_events`,
  `ticket_assignments`). El ticket enlaza con `Service` sin duplicar mantenimiento (D084/D085).
- **Inventory** (`InventoryService`): detecciones, responsabilidades, cobertura, baseline mensual,
  inventario mensual y dependencias con morphMap (D077–D082). Es la única fuente de la métrica de
  cobertura; `ReportService` la consume en lugar de recalcularla.
- **Chat** (`GoogleChatService` + `GoogleChatTokenVerifier` + `app/Actions/Chat/*Command`): adaptador
  HTTP del webhook con verificación del bearer firmado por Google (D088), mapeo `chat_identities`,
  idempotencia por mensaje y una lista blanca **fija** de comandos, una Action por comando (D083, D089).
  Nunca accede a movimientos financieros, credenciales ni QR.
- **Sites/Cases**: sede física compartida por equipos, servicios, tickets e inventario; `cases`
  pasa de scaffold a módulo operativo sin borrar su historial (D086).

La auditoría de acciones sin petición web autenticada (webhook, comandos) usa
`AuditLogger::logActor()` para conservar al actor real como `user` o `system`. Los permisos nuevos
se materializan en `RolePermissionSeeder`; `AppServiceProvider` amplía el morphMap de dependencias
y los gates con `implement`. Las excepciones de autorización bajo `/api/*` se renderizan como JSON
403 sin stack traces.

## Identificadores

PK interna BIGSERIAL + ULID público en raíces de agregado + códigos legibles secuenciales (`EQ-`, `OS-`, `CAS-`, `PRE-`, `LAB-`, `TKT-`, `REQ-`, `CHG-`, `SIT-`) generados por `document_sequences`. QR = token opaco rotable auditablemente; jamás datos sensibles (D017/D007).

## Auditoría transversal

Tabla única append-only `audit_logs` (modelo y taxonomía en D016). Toda operación sensible pasa por el mismo mecanismo: cambios financieros, permisos, credenciales consultadas, estados sensibles, correcciones de historial y bajas lógicas.

## Archivos

Abstraer el almacenamiento mediante Laravel Filesystem para soportar:

- local;
- S3;
- MinIO.

No acoplar el dominio a un proveedor concreto.

## API

API versionada `/api/v1/`.

No exponer automáticamente todas las operaciones internas.

**Fase 8 (D029):** autenticación Laravel Sanctum con tokens Bearer (login stateless + rate limit
5/min + logout revocatorio), recursos por ULID, envelope JSON `{data|message|errors}` sin stack
traces y errores deterministas (401/403/404/422/500) desde `bootstrap/app.php`. Recursos expuestos
de forma explícita (auth, clients/equipment/services/budgets/laboratory/plans y
financial/notifications), respetando módulos activos y permisos por rol.

## Notificaciones

**Fase 8 (D030):** canal `database` (tabla `notifications` estándar) como fuente del centro de
notificaciones de la UI + canal `mail` opcional gobernado por el setting
`notifications.email_enabled` (default false). Emisores incipientes: ServiceAssigned,
ServiceClosed, BudgetDecided (un evento → una notificación, con destinatario único).

## Scheduler

Un único cron puede ejecutar el scheduler de Laravel cada minuto.

Los comandos deben ser idempotentes y seguros ante reejecución.
