# Seguridad

## Autenticación

Usar mecanismos estándar de Laravel.

- Password hashing.
- Sesiones seguras.
- CSRF.
- Rate limiting.
- Protección contra enumeración cuando aplique.

## Autorización

Permisos granulares.

Ejemplos:

```text
equipment.view
equipment.create
equipment.update
equipment.delete
equipment.retire
services.view
services.create
services.assign
services.close
budgets.create
budgets.approve
qr_labels.view
qr_labels.create
qr_labels.update
guarantees.view
guarantees.create
guarantees.annul
financial.payments.create
financial.refunds.approve
financial.refunds.execute
financial.credentials.view
audit.view
administration.view
administration.users.view
administration.users.create
administration.users.update
administration.roles.assign
administration.modules.update
administration.modules.toggle
```

No depender solo del nombre del rol. Módulo deshabilitado → rutas bloqueadas (403);
super_admin NO tiene bypass en los middlewares `permission:`; recibe los permisos explícitamente
en el seeder (ver `RolePermissionSeeder`/`QrLabelsPermissionSeeder`/`Fase8PermissionSeeder`).

**Fase 8:** permisos específicos `reports.export` (D031) y `reports.search` (#35/D032). Búsqueda
global visible solo con `reports.search`. Centro de notificaciones solo con `notifications.view`.

**Fase 9-A (D037/D038/D041):** la gestión de usuarios vive bajo `administration`: hub con
`administration.view`, CRUD con `administration.users.{view,create,update}` y asignación de roles
con `administration.roles.assign` (todos materializados por `Fase9APermissionSeeder`, aditivo sobre
`RolePermissionSeeder`; super_admin recibe todo explícitamente). Reglas anti-lockout en
`UserAdminService`: solo un usuario con rol `super_admin` puede asignar/quitar el rol `super_admin`;
nadie puede desactivar su propio usuario; no se permite desactivar ni quitar el rol super_admin al
último super_admin activo (403 con mensaje de regla). El login rechaza usuarios `active=false` con
error genérico (sin revelar el estado — `AuthenticatedSessionController`). El toggle de módulos
(`administration.modules.update` + `PATCH administration.modules.toggle`) está auditado
explícitamente (`audit.log`), y los módulos **PROTECTED** (`administration`, `dashboard`) devuelven
403. Settings: solo las keys de la whitelist del `SettingsCatalog` (D040) son editables; el input
libre se descarta y las claves con puntos anidados se manipulan de forma literal
(`getInputSource()->get/set`), nunca con `Request::only()`/`merge()`.

**Fase 9-E (D052/D053): visibilidad de agenda.** Un usuario con `appointments.view` ve SOLO su propia
agenda (creada por él o turnos donde es especialista vigente por D019). Cualquier agenda ajena exige
una delegación explícita en `agenda_visibility_grants` o pertenecer al alcance global
(`appointments.manage`). Matriz de `AppointmentPolicy`:

| Acción | Sin manage | Con manage |
|---|---|---|
| viewAny (index) | `appointments.view` → `visibleQuery` (scope propio + delegado) | todas |
| view | `appointments.view` AND `AgendaService::canSee(owner)` | sí |
| update / cancel | `appointments.update` AND `canSee` | sí |
| delete | `appointments.delete` AND `canSee` | sí |
| create | `appointments.create` | sí |

Integridad de delegaciones: UNIQUE(grantor,grantee), CHECK PG `grantor <> grantee`, `created_by`
FK RESTRICT, grants/grantStore/grantDestroy bajo middleware/permitir `appointments.manage` (403 para
el resto — verificado por HTTP). `grantAgenda` rechaza self-grant e ignora duplicados.

**Fase 9-F (D054): topología de equipos.** Cambios de red (`POST/DELETE equipment/{ulid}/parent`)
requieren `equipment.update` (middleware `permission:`), igual que el resto de mutaciones de equipos.
La capa de servicio vuelve a validar terminales/trashed y ciclos; la BD refuerza con CHECK
`parent_id <> id`.

**POST-F9 (D056–D062):** 
- **Organizations (#4):** permisos `organizations.{view,create,update,delete}` otorgados a `admin`
  (super_admin vía "all"); manager/técnico/operador/viewer NO los tienen. CRUD propio (política +
  requests + servicio) con auditoría `organizations.organization.{created,updated,deleted}`; invariante
  "una sola organización activa" en el servicio; borrado físico bloqueado si hay usuarios asignados
  (`OrganizationService::destroy` + policy). `tax_id` se enmascara en `show`.
- **Técnicos (#6):** `first_name` y al menos un contacto (teléfono/móvil) obligatorios por validación
  `after()` y guard del servicio; PostgreSQL refuerza con CHECK `specialists_contact_check`.
- **Equipos por cliente (#7/#8):** al crear/editar servicios, el servidor valida por fila que cada
  `equipment_ids[]` exista y pertenezca al cliente del servicio (o no tenga propietario) en
  `Store/UpdateServiceRequest` (error en `equipment_ids.N`); `ServiceService` y
  `LaboratoryEntryService` lo revalidan con casts `(int)` (defensa en profundidad — fallo de
  `!==` estricto string/int que rechazaba equipos legítimos). La UI filtra los equipos visibles con
  Alpine, pero la autorización depende del servidor, no del filtrado.
- **Tipos de equipo (#5):** el borrado se bloquea cuando el tipo está referenciado por plan_items,
  equipment o attribute_definitions (error amigable sugiriendo `active=false`), además del RBAC
  `equipment.delete` (permiso `affiliations.delete` para planes).

## API v1 (Fase 8, D029)

- Autenticación Sanctum token-Bearer, sin cookies ni sesión web.
- Login stateless: credenciales validadas contra el provider (nunca `Auth::attempt`, que crearía
  sesión web y haría inefectiva la revocación del Bearer). Rate limit 5/min (throttle → 429).
- `/logout` revoca el token presentado; `/me` expone perfil + roles + permisos.
- Recursos por ULID (nunca PK interna); inexistente/ulid inválido → 404 `Recurso no encontrado.`
- Errores JSON cerrados (401/403/404/422/500) bajo `/api/*`, sin stack traces ni clases internas
  (ver `bootstrap/app.php`); ValidationException con `errors`.
- Idempotencia financiera: cargos/pagos/reintegros con `X-Idempotency-Key` (UUID para charges/concept
  económicos y `financial_movements.idempotency_key` uuid; refunds string). Reenvío → mismo
  movimiento con `idempotency_replay=true`.
- Notificaciones propias únicamente; acceder a la de otro usuario → 404 (IDOR).
- Rate limiting + middleware `audit.log`; auditoría `api.login`, `api.login.failed`, `api.logout`.

## Credenciales de equipos

- Cifrado con mecanismos de Laravel.
- Nunca loguear el secreto.
- Permiso específico.
- Auditoría de cada consulta.
- No mostrar en QR público.
- No incluir en exportaciones generales.

## Archivos

Validar:

- MIME real cuando sea posible;
- extensión;
- tamaño;
- nombre;
- ubicación;
- autorización de descarga.

Nunca confiar en el nombre de archivo suministrado por el usuario.

**Fase 7 (D026, `AttachmentService`):** whitelist de entidades adjuntables
(clients/equipment/services/laboratory_entries/budgets); MIME REAL del archivo contra alias de la
extensión (`files.allowed_mimes`, default jpg/png/pdf); tamaño máximo `files.max_size_kb`; nombre en
disco `Str::random(32).{ext}` (nunca el del cliente); disco `local` privado (nunca servido por URL
pública); descarga y borrado autorizados por `AttachmentPolicy` (permiso view/delete del módulo padre)
+ auditoría `attachments.created`/`attachments.deleted`. Errores de regla de negocio →
`ValidationException` (`file`) para que el cliente vea un error de formulario, no un 500.

## QR público

Debe mostrar únicamente campos expresamente autorizados.

Nunca:

- DNI;
- credenciales;
- tokens;
- datos privados;
- información técnica sensible.

**Fase 7:** la proyección pública se resuelve desde el setting `qr.public_fields` (whitelist por
design, default `internal_code`, `equipment_type`, `brand`, `model`). Token opaco (base64url, 43)
nunca se expone. Rutas: `GET /e/{token}` sin autenticación → 200 solo con los campos whitelisted; 404
para token inexistente/revocado/anterior. El contenido a codificar es configurable
(`qr.url_template`, default `url('/e/{token}')`) — ver `PublicEquipmentController` y
`QrGraphicService`.

## Fase 10 — mesa de ayuda, inventario y chatbot

- **Autorización.** FormRequests y Policies exigen permisos granulares por módulo. El técnico sólo
  ve tickets con asignación vigente a su usuario y no ve comentarios internos
  (`TicketController::show`). La responsabilidad de equipos exige `inventory.update`. El rechazo de
  solicitudes/cambios exige motivo y los cambios de riesgo alto exigen rol exacto `admin` o
  `super_admin` además del permiso.
- **Aislamiento de datos.** `StoreTicketRequest` valida en `after()` que `equipment_id` y `site_id`
  pertenezcan al `client_id` informado; `TicketService::visibleQuery()` evita IDOR por rol. Las
  respuestas de chat nunca incluyen datos de terceros.
- **Webhook (D088).** Se verifica el bearer firmado por Google (RS256, emisor, audiencia,
  vigencia; sin downgrade de algoritmo) contra los certificados públicos de Google. El modo relay
  usa `CHAT_GOOGLE_BOT_TOKEN` (en claro o `sha256:<hex>`) con `hash_equals`. Configuración en
  `.env` → `config/services.php`; sin audiencia configurada falla cerrado (401). Nunca se registran
  el token ni el payload crudo: `chat_messages` guarda id del mensaje, comando normalizado y
  respuesta. Rate limit `30/min`; módulo desactivable sin borrar datos.
- **Alcance del bot (D089).** Lista blanca de 6 comandos; sólo tickets propios; agregados de
  inventario sin filas ni responsables; respuesta fija para todo lo demás.
- **Anti-IDOR (D095).** Recursos por ULID; un ticket fuera del alcance responde 404.
- **Historial inmutable (D091/D092).** Eventos de ticket, filas de baseline, detecciones
  identificadas y asignaciones cerradas no se pueden reescribir (modelo + triggers PostgreSQL).
- **Historial.** Asignaciones/responsabilidades son append-only; la fila vigente se cierra con
  `unassigned_at`. Correcciones y decisiones se auditan con `AuditLogger` (o
  `AuditLogger::logActor()` cuando el actor es el bot), sin stack traces ni secretos en `audit_logs`.
- **Errores.** Bajo `/api/*`, `AuthorizationException` se convierte en 403 JSON; los 500 responden
  `Error interno del servidor.` fuera de `APP_DEBUG` (D104), sin stack traces.

## Auditoría

Auditar:

- cambios de permisos;
- altas/bajas relevantes;
- modificaciones financieras;
- aprobación/rechazo de presupuestos;
- consulta de credenciales;
- reasignación de servicios;
- baja de equipos;
- correcciones de historial.

**Fase 7:** `qr_labels.created`/`qr_labels.downloaded`, `guarantees.create`/`guarantees.annul`,
`attachments.created`/`attachments.deleted`, `label_templates.created`/`label_templates.updated`
(`LabelGenerationService`, `GuaranteeService`, `AttachmentService`, `LabelTemplateService`).

**Fase 9 (F9-C, D050):** redacción de documentos en `audit_logs`. `AuditLogger` filtra las claves
`dni`, `cuit`, `tax_id`, `affiliation_number` (patrón corregido `' dni'`→`'dni'` y ampliado) y las
persiste como `[REDACTED]` en `values_before`/`values_after` de los registros nuevos
(`clients.client.created/updated`, `affiliations.affiliation.document_synced`, etc.). La UI y la API
muestran documentos de clientes/afiliaciones con máscara (primeros 2 + `*` + último 1) vía
`DocumentNormalizer::mask`; la búsqueda global también.

**Fase 9 (F9-E/F, D052/D054):**
- `agenda.granted` / `agenda.revoked` (`agenda_visibility_grants`): otorgar o revocar delegación de
  agenda es siempre auditable, con `created_by` restricción en la FK (no se puede borrar un otorgante
  con delegaciones) y `actor_user_id` en el registro.
- `equipment.parent_changed`: alta, baja o movimiento de un equipo en la red (topología) con
  `previous`/`new` de `parent_id` y motivo cuando aplica.

**Auditoría Clientes / Tipos de Afiliación (D063–D065):** `ClientController::store/update/destroy/restore`
capturan `Throwable` y el detalle de la excepción viaja SOLO a logs (`report()`); el usuario recibe un flash
genérico ("No se pudo registrar el cliente…") con `withInput()`. Nunca se renderiza el mensaje de excepción
ni `SQLSTATE` en el HTML (verificado por `ClientFormValidationTest::test_internal_error...`). Los resúmenes
de validación (`x-validation-summary`) son role=alert y enlazan al campo (`#field-{key}`), sin volcar el bag.

## Secretos

Nunca versionar `.env`.

Mantener `.env.example` sin secretos reales.

## Dependencias

Actualizar dependencias de forma controlada y ejecutar tests después de cada actualización relevante.
