# Módulos y responsabilidades

| Módulo | Responsabilidad |
|---|---|
| Dashboard | Indicadores y accesos rápidos |
| Clients | Clientes (persona/empresa), contactos y domicilios |
| Affiliations | Planes, plan_items, afiliaciones y cobertura |
| Finance | Cuenta corriente: cargos, pagos, allocations, créditos, débitos, reintegros, ajustes |
| Equipment | Activos, tipos y atributos dinámicos |
| Specialists | Personal técnico (label UI "Técnicos" — D035) |
| Services | Órdenes/intervenciones |
| Agenda | Turnos de agenda / programación de servicios (label UI "Agenda" — D072; clave `appointments`) |
| Laboratory | Ingresos, equipos por ingreso, accesorios, credenciales, egresos |
| Budgets | Presupuestos |
| Spare Parts | Catálogo y stock inicial |
| Inventory | Relevamiento/importación/exportación |
| Cases | Seguimiento técnico |
| Technical History | Línea de tiempo consolidada de equipos |
| QR/Labels | QR, etiquetas y stickers |
| Guarantees | Garantías |
| Reports | Reportes y exportaciones |
| Users | Usuarios, roles, permisos |
| Settings | Configuración general y organización |
| Administration | Hub de administración + toggle de módulos |
| Audit | Auditoría |
| Notifications | Notificaciones |

## Activación/desactivación

Configuración por módulo: `enabled`, orden/navegación, permisos, configuración específica (`modules`, `module_settings`).

Desactivar:

1. Oculta navegación.
2. Bloquea rutas/autorización (middleware de módulo + permiso).
3. Conserva datos e integridad referencial.
4. No ejecuta procesos de negocio del módulo salvo dependencia explícita.

Antes de desactivar, validar la matriz de dependencias: si un módulo activo depende del candidato, se impide la desactivación o se exige estrategia explícita.

## Dependencias entre módulos (matriz Tarea 00)

```text
Dashboard        -> (lectura de todos los activos)
Clients          -> (base; sin dependencias)
Affiliations     -> Clients
Finance          -> Clients, Affiliations (para cargos), Settings
Equipment        -> Clients
Specialists      -> Users (vínculo opcional)
Services         -> Clients, Equipment, Specialists
Agenda           -> Services
Laboratory       -> Clients, Equipment
Budgets          -> Clients, Equipment, Services, SpareParts
SpareParts       -> (catálogo independiente)
Inventory        -> Equipment, Clients
Cases            -> Clients, Equipment, Services
TechnicalHistory -> Services, Cases, Laboratory, Equipment (lectura)
QR/Labels        -> Equipment (+Services/Guarantees para stickers)
Guarantees       -> Services, Equipment
Reports          -> (lectura de todos los activos)
Users            -> (base)
Settings         -> Organizations (base)
Audit            -> (transversal; lectura propia)
Notifications    -> (transversal)
```

Dependencia bloqueante = el módulo dependiente pierde funcionalidad esencial. Ejemplos críticos: Finance requiere Affiliations+Clients; Laboratory/Cases requieren Equipment.

## Convención de permisos

`{module}.{action}` — acciones estándar: `view`, `create`, `update`, `delete`. Especiales documentadas en SECURITY.md (`equipment.retire`, `services.assign`, `services.close`, `budgets.approve`, `financial.*`, `laboratory.credentials.reveal`, `audit.view`, etc.).

**Fase 7:** módulos `qr_labels` (QR/Labels, sort_order 41) y `guarantees` (sort_order 42). Acciones
además de las estándar: `qr_labels.*` usa view/create/update; `guarantees.annul` (anulación de
garantía, #57). Permisos por rol (Fase 7, materializados por `QrLabelsPermissionSeeder` +
`EnablePhase7ModulesSeeder`): super_admin→todo; admin→qr_labels.view/create/update + guarantees.view/
create/annul; manager→qr_labels.view/create + guarantees.view; technician/operator/viewer→QR/labels y
garantías solo view. La creación de garantía se origina SIEMPRE en un servicio finalizado
(`services.close`), ver `routes/modules/guarantees.php`.

**Fase 8:** módulos `dashboard` (sort 0), `reports` (sort 0 nav "Reportes" con permisos
reports.view/export), `notifications` (transversal, sort 0). Se añaden los permisos `reports.search`
(búsqueda global, #35/D032) y acciones de reportes con filtros por fecha (D031: export CSV `;` con BOM
UTF-8 y PDF Dompdf únicamente, nunca XLSX). La API v1 (`/api/v1`, D029) autentica con Sanctum sin
sesión web y respeta los mismos permisos por rol; errores JSON sin stack traces. Permisos por rol
(Fase 8, materializados por `Fase8PermissionSeeder` + `EnablePhase8ModulesSeeder`): super_admin→todo;
admin→dashboard.view + reports.view/create/export + search; manager→dashboard.view + reports.view/export
+ search; technician/operator/viewer→dashboard.view y reports.view. El centro de notificaciones
(`/notifications`) requiere `notifications.view`; los eventos ServiceAssigned/ServiceClosed/BudgetDecided
son los primeros emisores (#36, D030).

**Fase 9-A:** el módulo `administration` (sort 50, habilitado) aloja el hub (`administration.view`),
el CRUD de usuarios (permisos `administration.users.{view,create,update}`), la asignación de roles
usuario↔rol (`administration.roles.assign`) y el toggle de módulos (`administration.modules.update` +
`administration.modules.toggle`; `administration` y `dashboard` son **PROTECTED** → 403). `settings`
deja de ser scaffold: `settings.view`/`settings.update` editan la whitelist del `SettingsCatalog`
(D040), sin editar `.env`. `organizations` se registra y habilita (sort 3) con permisos
`organizations.*` y `organizations.view` solo para `admin` (D039). Matriz por rol
(F9-A, materializada por `Fase9APermissionSeeder`): super_admin→todo;
admin→users.view/create/update + roles.assign + modules.update; manager→solo `administration.users.view`.

**POST-F9:** `organizations` deja de ser scaffold (D056 SUPERSEDE el "SIN CRUD" de D039 como alcance
F9-A): CRUD real bajo rutas `organizations.*` con `OrganizationsPolicy` + `OrganizationService`
(invariante UNA organización activa; borrado bloqueado con usuarios; auditoría
`organizations.organization.{created,updated,deleted}`). Permisos `organizations.create/update/delete`
otorgados a `admin` (super_admin "all"); manager/técnico/operador/viewer NO gestionan organizaciones.
Los "Técnicos" (`specialists`) exigen `first_name` + al menos un contacto (#6, D058). El menú lateral
agrupa los módulos por dominio y filtra por `{module}.view` (#10, D061).

**Fase 9-E (agenda):** nuevo permiso `appointments.manage` (D053) añadido por `ServicePermissionSeeder`
a super_admin/admin/manager — agenda GLOBAL + gestión de delegaciones. La agenda NORMAL se muestra
según `AgendaService::visibleQuery` (propia + delegada); la delegación (`/appointments/grants`,
lista/tabla + alta/revocación) solo es accesible con `appointments.manage` (403 si no). Globo en el
índice de agenda indica el alcance (`agenda global` vs `tu agenda` + grantors incluidos). El usuario
delegado con `appointments.update` gestiona la agenda delegada (D019 como owner alternativo).

**Auditoría #10 (agenda) — nombre visible "Agenda":** el nombre VISIBLE del módulo `appointments`
es **"Agenda"** (`ModuleSeeder` name + UPDATE defensivo; D072, SUPERSEDE el label "Mi Agenda" de
D070); la clave técnica `appointments` (rutas, permisos, relaciones) NO cambia. El alcance global se
resuelve en BACKEND (`AgendaService::visibleQuery` + `AppointmentPolicy`): super_admin/admin/manager
(`appointments.manage` o rol de acceso total) ven TODOS los servicios de la agenda. La rama del
TÉCNICO es estricta (D019): sólo servicios con asignación vigente
(`service_assignments.unassigned_at IS NULL`) a un especialista vinculado a su usuario
(`specialists.user_id`) — ni servicios sin técnico, ni de otro técnico, ni siquiera sus propias
creaciones sobre servicios ajenos (`User::isTechnician()` = rol `technician` o especialista vinculado,
nunca roles de acceso total). En Services, `ServicePolicy::view/update` exige ese mismo ownership
(anti-IDOR) y `UpdateServiceRequest` RECHAZA en backend cualquier campo distinto de `observations`
para el técnico (el formulario `services/edit` sólo renderiza ese campo); el técnico puede además
transicionar el estado de SUS servicios (`services.update`), pero no `services.assign/reassign`.
super_admin/admin/manager mantienen edición completa y reasignación. Encabezado de
`appointments/index`: "Agenda — Todos los servicios" vs "Agenda — Mis servicios asignados" vs
"Agenda".

**Separación Servicios / Agenda (D071–D075):** la Agenda lista SÓLO turnos **programados**
(`AppointmentStatus::Scheduled`) — Realizado/Cancelado/Reprogramado quedan fuera; un turno
reprogramado se reemplaza por su nuevo turno programado (`rescheduled_from_id`). Filtro de rango de
fechas **Desde/Hasta** (inclusivo, sobre `appointments.starts_at`, la fecha de agendamiento real)
validado por `AgendaIndexRequest` (`from <= to`), con botones Filtrar/Limpiar; el selector de estado
se eliminó del formulario. **Programar un servicio crea automáticamente su turno en la Agenda** (D073,
`ServiceService::schedule` → `syncAgendaTurno`, misma transacción, sin duplicar; hora por defecto
09:00), de modo que el **alta completa del servicio** (#10) en una sola operación entrega un servicio
ya operativo: estado inicial derivado pendiente / programado / asignado según fecha y técnico, con
asignación condicionada al permiso `services.assign`. El módulo **Servicios** sigue listando TODOS
los servicios (sin filtrar por técnico); sólo `view/update` conservan el ownership D019. Tests:
`MiAgendaTest`, `AgendaIndexTest`, `ServiceCreationFlowTest`, `TechnicianServiceOwnershipTest`.

**Fase 9-F (equipos):** vista de red `GET /equipment/tree` (`equipment.tree`, requiere
`equipment.view`) antes de `{equipment:ulid}`; mutaciones `POST /equipment/{ulid}/parent` y
`DELETE /equipment/{ulid}/parent` (`equipment.parent.set/remove`, requieren `equipment.update`).
`equipment.index` gana acceso a "Ver Red". La API v1 (`EquipmentResource`) expone `parent_id` y
`parent` para lectura de topología.

## Fase 10 — módulos y permisos añadidos

| Módulo | Clave | Responsabilidad |
|---|---|---|
| Mesa de ayuda | `tickets` | Tickets, responsable por asignaciones append-only, eventos, comentarios y SLA |
| Solicitudes | `requests` | Solicitudes `REQ-` con aprobación/rechazo con motivo e implementación |
| Cambios | `changes` | Cambios `CHG-` con riesgo; aprobación de riesgo alto sólo `admin`/`super_admin` |
| Sedes | `sites` | Sedes físicas compartidas por equipos, servicios, tickets e inventario |
| Inventario (ampliado) | `inventory` | Detecciones, responsables, cobertura, baseline, mensual y dependencias |
| Google Chat | `chat` | Mapeo de identidades externas y asistente acotado de tickets/inventario |
| Casos (operativo) | `cases` | Alta/listado/detalle de casos técnicos; deja de ser scaffold |

Permisos por módulo: `{clave}.view`, `.create`, `.update`, `.delete` según corresponda, más
`tickets.assign/close/cancel`, `requests.approve/reject`, `changes.approve/reject/implement`,
`inventory.export` y los permisos de `chat` para la UI de mapeo. La responsabilidad de un equipo se
gestiona con `inventory.update` (D078), nunca con `equipment.update`. Las rutas web exigen
`web`, `auth`, `module.active:{clave}` y `permission:{clave}.{accion}`; la API de chat es la única
ruta nueva fuera de `auth:sanctum` y se protege con el bearer firmado por Google (D088) +
`throttle:30,1`.

Comandos del bot: `ayuda`, `mis tickets`, `ticket estado TKT-000001`,
`ticket nuevo <asunto> | <descripción>`, `ticket cerrar TKT-000001` e
`inventario cobertura [YYYY-MM]` (D089). El bot no responde consultas financieras, de
credenciales, de QR ni de otros usuarios.

Matriz por rol (D098, `HelpdeskPermissionSeeder` + `ChatPermissionSeeder`):

| Rol | tickets | requests / changes | sites | inventory | chat |
|---|---|---|---|---|---|
| super_admin / admin | todo | todo (riesgo alto sólo admin/super_admin) | todo | todo | todo |
| manager | view, create, update, assign | view/create/update/approve/reject (+implement en cambios) | view | view/create/update | — |
| technician | view, update, close (sólo asignados) | view | view | view, update | — |
| operator | view, create | requests view/create; changes view | view | view | — |
| viewer | view | view | view | view | — |

Rutas nuevas relevantes: `POST /tickets/{ulid}/service` (ticket → mantenimiento, D096),
`POST /cases/{ulid}/tickets` y `POST /cases/{ulid}/close` (D097),
`PATCH /equipment/{ulid}/site` (cambio de sede auditado, D100),
`GET /inventory/dependencies?site_id=&equipment=` (mapa filtrable y jerárquico), y el comando
`php artisan inventory:baseline [--site=SIT-000001|all] [--month=YYYY-MM]`.

## Matriz de permisos V1 (rol × alcance)

| Rol | Alcance |
|---|---|
| Superadministrador | Todo, incluida gestión de roles/permisos/módulos |
| Administrador | Operación completa salvo gestión de roles/permisos y settings críticos |
| Secretario/a | Clients, Affiliations (view/create/update), Services (create/schedule/assign), Agenda, Budgets (create/send) |
| Técnico / Ingeniero / Especialista | Equipment (view/update), Services propias asignadas (update/close), Laboratory (operación), Cases propias, QR scan |
| Operador | Altas básicas (clients/equipment/services) sin cierres ni finanzas |
| Solo lectura | view sobre módulos habilitados |

Regla: los roles son agrupadores iniciales; la autorización REAL se resuelve por permisos granulares, nunca por nombre de rol (#17). La matriz completa permiso-por-permiso se materializa como seeder canónico en Fase 0 y se valida con tests.

## Campos dinámicos

Los tipos de equipo definen atributos específicos con tipo de dato declarativo (DATABASE.md). Ejemplos:

PC:
- CPU
- RAM
- storage
- OS

Medical:
- registration_number
- calibration_date
- next_control

No agregar columnas a `equipment` cada vez que aparezca un nuevo tipo.
