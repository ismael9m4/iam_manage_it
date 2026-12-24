# PHASE-9-DESIGN-REVIEW

Fase de ANÁLISIS Y DISEÑO (sin implementación) — preparación de Fase 9.
Fases 0–8 CERRADAS (PASS). Fase 8 cerró: suite 403 passed / 1016 assertions, PG integration 48/66,
`migrate:fresh --seed` OK, Pint PASS, `php -l` limpio, smoke web + API OK.

Fecha: 2026-09-23 · Estado del documento: EN REVISIÓN (no implementado).

---

## 1. Objetivo

Verificar la factibilidad técnica de la **Fase 9** dentro de la arquitectura existente y documentar cómo
se debería implementar, sin ejecutar ninguna implementación. Los seis bloques de trabajo son:

- **F9-A** — Settings / Administration / Users (CRUD real vs scaffolding actual).
- **F9-B** — Corrección del defecto real `clients.address_country` (SQLSTATE[23502] → 502).
- **F9-C** — Número de afiliado (DNI / CUIT según tipo de cliente).
- **F9-D** — Terminología visible "Especialista" → "Técnico/Personal" + checkbox de movilidad.
- **F9-E** — Visibilidad de agenda (admin / propio / delegado).
- **F9-F** — Jerarquía de red sobre Equipment (estilo Ubiquiti).

Entregable de esta ejecución: **este documento**. NO se crean migraciones, NO se modifica código,
NO se instalan paquetes, NO se escriben tests.

---

## 2. Fuentes consultadas

**Normativas / documentación:**
- `Requerimientos.txt` (3622 líneas; §1, §5, §6, §7, §8, §9, §11, §14, §16, §18, §19, §21, §29, §35, §60, §97, etc.)
- `tasks/ROADMAP.md`
- `README.md`
- `AGENTS.md`
- `docs/API.md`, `docs/DOMAIN.md`, `docs/DATABASE.md`, `docs/DECISIONS.md`, `docs/ARCHITECTURE.md`,
  `docs/TRACEABILITY.md`, `docs/MODULES.md`, `docs/SECURITY.md`, `docs/TESTING.md`, `docs/OPS.md`,
  `docs/UX.md`, `docs/PHASE-8-CLOSURE.md`, `docs/PHASE-7-CLOSURE.md`, `docs/PHASE-8-DESIGN-REVIEW.md`

**Código real (inspección directa en host `D:\code\iam-manage-it`):**
- Rutas: `routes/web.php`, `routes/modules/index.php`, `routes/modules/*.php`
- Controladores: `ClientController`, `DashboardController`, `AppointmentController`, `GlobalSearchController`
- Requests: `StoreClientRequest`, `UpdateClientRequest`, `StoreAffiliationRequest`
- Models: `Client`, `Affiliation`, `Appointment`, `Service`, `ServiceAssignment`, `Module`,
  `ModuleSetting`, `Setting`, `Organization`, `EquipmentType`, `Specialist`
- Policies: `AppointmentPolicy`, `ServicePolicy`
- Services: `AgendaService`, `AffiliationService`, `MetricsService`, `AuditLogger`
- Middlewares: `ModuleActive`, `HasPermission`
- Migraciones: clients (2026_08_28_000001), affiliations (2026_08_28_000004),
  specialists (2026_08_29_000005), services (2026_08_29_000006), appointments (2026_08_29_000007),
  equipment (2026_08_29_000002)
- Seeders: `ModuleSeeder`, `RolePermissionSeeder`, `UserSeeder`, `SettingSeeder`, `EquipmentTypeSeeder`,
  `ServicePermissionSeeder`, `LaboratoryPermissionSeeder`
- Views: `clients/create` (+edit/show/index), `specialists/*`, `settings/index`, `administration/index`
- Tests: inventario completo de `tests/**/*.php`
- `composer.json` (dependencias)

---

## 3. Estado actual comprobado

### 3.1 Foundation / F9-A
- `modules` es tabla real: `Module` model (`enabled()`, `ordered()`, `getSetting()`), `ModuleSetting`
  (N:M module→settings), seeder `ModuleSeeder`. Middleware `ModuleActive` (403 si módulo inexistente o
  desactivado — línea clave del gating de módulos).
- **Un único scaffold-loop**: `routes/modules/index.php:24-37` registra `GET /{module}` para
  `settings, organizations, cases, inventory, contacts, audit, administration`, que renderiza
  `view("{$module}.index")` ("Module under development. Phase 0 scaffold"). Verificado en las vistas
  `settings/index`, `administration/index`, `organizations/index`.
- **No existen** controladores de: Users, Roles, Permissions, Settings, Administration, Organizations.
- RBAC propio (NO Spatie): modelos `Role`/`Permission`, `RolePermissionSeeder` crea 6 roles
  (super_admin, admin, manager, technician, operator, viewer) y permisos `{module}.{action}`.
  `AppServiceProvider` registra gates para los 21 módulos × acciones + `Gate::before` super_admin.
- `Organizations` **NO está en** `ModuleSeeder` ni `RolePermissionSeeder`, pero sí en rutas y gates
  → `GET /organizations` → `module.active:organizations` → 403 de facto. Scaffold huérfano.
- `UserSeeder` solo crea `admin@iam-manage-it.local`.
- `Setting` model + `SettingSeeder` (app.name, timezone, currency, tax_rate, invoice_prefix, qr.*,
  notifications.email_enabled) — consumidos por `Setting::get()` pero **sin UI de edición**.

### 3.2 F9-B — cadena completa del defecto (verificada línea a línea)
| Eslabón | Archivo:línea | Comportamiento |
|---|---|---|
| UI | `clients/create.blade.php:120-123` | `input type=text` "País (ISO 2)" **sin `*` ni `required`** |
| UI edit | `clients/edit.blade.php` | mismo input libre |
| Middleware global | `bootstrap/app.php` (Laravel default) | `ConvertEmptyStringsToNull` → `''` se convierte a `null` |
| FormRequest | `StoreClientRequest.php:34` | `'address_country' => ['nullable','string','size:2']` → **`null` pasa** |
| FormRequest update | `UpdateClientRequest.php:33` | idéntico |
| Controller | `ClientController.php:39-43` | `$data = $request->validated()` → `Client::create($data)` inserta `null` **explícito** |
| Controller update | `ClientController.php:81-85` | `$client->update($request->validated())` idem |
| Model | `Client.php:38` | `address_country` en `$fillable` |
| Migración | `clients` 2026_08_28_000001:39 | `$table->string('address_country', 2)->default('AR');` → **NOT NULL + DEFAULT 'AR'** |
| BD | PostgreSQL | `INSERT ... address_country = NULL` **explícito ignora el DEFAULT** (default solo aplica a columnas omitidas) → `SQLSTATE[23502]` → **502** |
| Factory | `ClientFactory.php:31` | siempre `'AR'` → **los tests nunca ejercitan el caso** |

Conclusión del defecto: **siempre fue posible** llegar al 23502 en PG; la suite (SQLite+factory) nunca lo
ejercitó. No es un defecto nuevo de F9 — es un defecto latente de F1 no detectado.

### 3.3 F9-C
- `affiliations.affiliation_number`: `string nullable`, **sin UNIQUE**, **sin auto-generación**.
- `AffiliationService.php:42` = pass-through (`$validated['affiliation_number'] ?? null`).
- `StoreAffiliationRequest.php:28`: `nullable string max:255`.
- `clients` ya tiene `dni` + `cuit` (migración clients:26-27, índices en :62-64).
- «DNI/CUIT» aparece en Requerimientos solo como datos del **cliente** (§6 persona/empresa), nunca como
  regla de numeración de afiliación.

### 3.4 F9-D
- Término "Especialista": aparece en vistas `specialists/*`, `ModuleSeeder.php:20`
  (`'name' => 'Especialistas'`), `RolePermissionSeeder.php` (rol technician label). **No hay lang/*.php**
  (proyecto sin i18n).
- `specialists.mobile` (string, :22) es **número de teléfono** — NO representa movilidad física.
- **No existe** campo `has_mobility` ni equivalente (grep `has_mobility|mobility|movilidad|vehículo` sin
  coincidencias en models/migrations/requests/views).
- `professional_type` default `'technician'`; labels de enum ya incluyen "Técnico".

### 3.5 F9-E
- `AppointmentPolicy`: `viewAny`/`view` = permiso `appointments.view` (sin ownership); `update`/`cancel`
  = `appointments.update` (sin ownership). `AppointmentController::index()` lista **TODOS** los turnos.
- `appointments.created_by` (FK users NOT NULL) existe; **no** hay `specialist_id` en appointments
  (el especialista se resuelve por `service_assignments`, D019, append-only).
- `Service::currentAssignment()` → `ServiceAssignment` con `unassigned_at IS NULL` (índice parcial).
- `AgendaService::serviceIdsForSpecialist()` ya existe y es reutilizable.
- `specialists.user_id` opcional 0..1 (`nullable()->unique()->constrained`): **no todos los usuarios
  tienen especialista**.

### 3.6 F9-F
- `equipment` NO tiene `parent_id` ni relación de red; atributos dinámicos vía
  `equipment_attribute_definitions`/`equipment_attribute_values` por tipo.
- `equipment_types` incluye "Router / Red" (`EquipmentTypeSeeder`); "Switch" aparece como ejemplo en
  Requerimientos §1 pero el seeder NO lo incluye actualmente.
- `composer.json`: bacon-qr-code, dompdf, sanctum — **sin librería de topología/gráficos**.
- Requerimientos §14 menciona IP/MAC como atributos dinámicos; **no existe requisito de jerarquía de red**.

---

## 4. Diferencias entre documentación y código

| # | Documentación | Código real | Severidad |
|---|---|---|---|
| 1 | §1/§14 listan "Router/Switch" como tipos de equipo | Seeder solo tiene "Router / Red"; no existe "Switch" ni topología | Baja (catálogo extensible) |
| 2 | Requerimientos no definen número de afiliado | `affiliation_number` nullable free-text sin UNIQUE ni generación | Media (F9-C) |
| 3 | §6 persona: "Apellido" está en datos mínimos | `StoreClientRequest` no exige `last_name` (solo `first_name` por tipo) | Media (F9-B campos) |
| 4 | §6 persona: DNI en datos mínimos | `dni` validado `nullable` en requests | Media (F9-B campos) |
| 5 | §5 pide módulos desactivables y que "organizations" pueda existir | `organizations` en rutas/gates pero **ausente en ModuleSeeder** → 403 latente | Alta (scaffold huérfano) |
| 6 | Documentación de agenda implícita "dar visibilidad propia" (#21 sin detalle) | `AppointmentPolicy`/`index()` sin ownership: ver global por permiso | Media (F9-E) |
| 7 | `clients.address_country` con DEFAULT 'AR' NOT NULL | FormRequest `nullable` + UI sin validación → puede insertarse null explícito → 502 PG | **ALTA** (defecto real) |
| 8 | No hay catálogo de países documentado | No existe tabla countries; convención de catálogos = tabla+seeder | Media (F9-B decisión) |

---

## 5. F9-A — Settings / Administration / Users

### 5.1 Hallazgos
- `settings` y `administration` SÍ son módulos reales en `modules` (tabla) y habilitados por defecto
  (`ModuleSeeder`: settings sort 2, administration sort 50), pero su contenido es **scaffold-only**
  (una ruta genérica que pinta "Phase 0 scaffold").
- No existe CRUD de usuarios, ni gestión de roles/permisos desde UI, ni edición de settings.
  Solo existe `admin@iam-manage-it.local` (UserSeeder) + materialización RBAC vía seeders.
- RBAC existente es **completo y reutilizable**: roles N:M + permisos `{module}.{action}` + gates +
  `Gate::before` super_admin + middlewares `ModuleActive`/`HasPermission`. **NO crear un segundo sistema.**

### 5.2 Diseño propuesto (sin implementar)
| Subsistema | Mecanismo | Módulo/policy/permiso | Cambio DB |
|---|---|---|---|
| Users CRUD | Nuevo `UserController` + vistas `users/*` + `UserPolicy` | Módulo `administration`; permisos `administration.users.{view,create,update}` | Ninguna (tabla users existe) |
| Roles asignación | Reutilizar `belongsToMany`. UI de asignación usuario↔rol | `administration.roles.assign` | Ninguna (pivot existe) |
| Permisos por rol | **DIFERIDO** (riesgo alto); hoy solo via seeder canónico | — | Ninguna |
| Settings | Nuevo `SettingController` + vistas `settings/*` + `SettingPolicy` | `settings.view`/`settings.update` (ya existen) | Ninguna (tabla settings + seeder existen) |
| Module toggle | Reutilizar `modules.enabled` + vista en administration | `administration.modules.update` | Ninguna (tabla existe) |
| Organizations | **Decisión**: agregar a ModuleSeeder+RolePermissionSeeder (multiempresa §60) **o** retirar ruta/gate huérfano | 403 hoy | Ninguna (tabla organizations existe) |

Impacto RBAC: los permisos nuevos se agregan a `RolePermissionSeeder` (admin/manager), **no** a un
sistema paralelo. `Gate::before` super_admin ya cubre a super_admin.

---

## 6. F9-B — Client / Country / Required Fields

### 6.1 Cadena del defecto (resumen verificado)
Ver §3.2. Causa raíz: el input de país es libre, el middleware `ConvertEmptyStringsToNull` lo vuelve
`null`, la validación `nullable` lo acepta, y el INSERT con `NULL` explícito vulnera `NOT NULL` (el
DEFAULT solo aplica a columnas omitidas). `ClientFactory` enmascara el caso en tests.

### 6.2 ¿Debe ser obligatorio el país?
- **Documentación no lo exige**: §6 lista para persona/empresa Domicilio/Localidad/Provincia/Código
  postal; **el país NO aparece en los datos mínimos**. `address_country` proviene del esquema preexistente.
- Por tanto: obligatorio NO está sustentado. País opcional con normalización server (→ `'AR'`) es la
  lectura coherente con el esquema actual (DEFAULT 'AR').

### 6.3 Estado de la UI
- `clients/create.blade.php`: solo `Nombre *` y `Razón social *` tienen asterisco. `DNI`, `Apellido`,
  `address_country` y el resto **no** lo tienen → la UI no marca correctamente los obligatorios.
- La convención del proyecto para obligatorios es `*` junto al label (ver first_name/company_name).
- No existe dropdown de países ni autocompletado; campo libre "País (ISO 2)".

### 6.4 Catálogo de países
- **No existe** tabla `countries` ni equivalente (grep sin coincidencias).
- **Convención de catálogos del proyecto**: tabla + seeder (ej. `equipment_types` + `EquipmentTypeSeeder`,
  `payment_methods` con schema jsonb, `technical_actions` + seeder). Un catálogo `countries`
  (ISO 3166-1 alpha-2 + nombre) sería coherente con esa convención si se decide agregar dropdown.

### 6.5 Opciones para `clients.address_country`
| Opción | Cambio | Etiqueta |
|---|---|---|
| A | Mantener string NOT NULL default 'AR' + **normalización server** (si null/vacío → 'AR') en request (`prepareForValidation`) o controller | CAMBIO (lógica) |
| B | Columna `nullable` (migración) + request `nullable` | CAMBIO (esquema) |
| C | Hacer `required` en UI (`*`) + request `required` + dropdown catálogo `countries` | CAMBIO (esquema+lógica) + NUEVO (catálogo) |
| FK a `countries` | en vez de string, `foreignId('address_country')` referenciando catálogo | NUEVO (catálogo) + CAMBIO (columna) |

Recomendación: **Opción A** (sin migración, mínima superficie, respeta el DEFAULT de BD y la
documentación que no exige país). Opciones B/C/FK requieren decisión del usuario.

### 6.6 Campos obligatorios según fuentes (gap actual)
| Campo | §6 (datos mínimos) | UI `*` hoy | FormRequest hoy |
|---|---|---|---|
| first_name (persona) | presente | ✓ `Nombre *` | `required_if:type,person` |
| company_name (empresa) | presente | ✓ `Razón social *` | `required_if:type,company` |
| last_name (persona) | presente | ✗ | nullable |
| dni (persona) | presente | ✗ | nullable |
| cuit (empresa) | presente | ✗ | nullable |
| email / phone | presente | ✗ | nullable |

Gap: la UI y la validación **sub-validan** vs datos mínimos §6. Se documenta; alinear requiere decisión
(no inventar dureza nueva sin confirmar).

---

## 7. F9-C — Affiliate Number DNI/CUIT

### 7.1 Modelado actual
- `Affiliation` pertenece a `Client` (client_id) y `Plan`; identificada por `ulid`/id.
- `affiliation_number`: `string nullable` sin UNIQUE, sin generación, passthrough en servicio y request.
- `clients.dni`/`clients.cuit` existen como datos del cliente (con índices).
- **Concepto DNI/CUIT como base del número de afiliado NO aparece** en Requerimientos ni en código.

### 7.2 Regla inferible de las fuentes (INCIERTO — decisión requerida)
- No hay soporte normativo para "número de afiliado = DNI/CUIT". La única lectura coherente con el
  dominio es: *persona → DNI, empresa → CUIT* como **identificador natural del titular**, pero eso es
  una inferencia de dominio, no un requisito escrito.
- Falta información para definir: criterio de unicidad, formato, comportamiento para cliente sin DNI/CUIT,
  coexistencia con numeración secuencial del sistema (document_sequences D017), y si es solo cosmético.

### 7.3 Opciones
| Opción | Descripción | Etiqueta |
|---|---|---|
| A | Mantener opcional manual (estado actual) | EXISTENTE |
| B | Auto-generado secuencial vía `document_sequences` (patrón OS-/PRE-), UNIQUE | NUEVO |
| C | `affiliation_number = dni/cuit` según tipo de cliente, UNIQUE, validación | NUEVO (depende decisión) |
| D | Añadir `document_type` a affiliations (dni/cuit) + valor, dejando el campo patrimonial | NUEVO |
| E | Híbrido: auto secuencial por default + flag `uses_natural_id` | NUEVO (overkill) |

Recomendación preliminar: B (coherente con identificación del resto del sistema) o C si el usuario
confirma la regla de negocio. **Requiere decisión de negocio — no implementar.**

---

## 8. F9-D — Specialist / Técnico / Personal / Mobility

### 8.1 Terminología "Especialista"
| Ubicación | Naturaleza | ¿Renombrar? |
|---|---|---|
| Vistas `specialists/*` (titles/headers/buttons) | UI | Sí (strings) |
| `ModuleSeeder` name 'Especialistas' | catálogo módulo | Sí (label) |
| `RolePermissionSeeder` rol technician label | catálogo rol | Sí (label) |
| Clases `Specialist`, tabla `specialists`, rutas, permisos `specialists.*` | dominio/código | **NO** (cascada innecesaria) |
| Enum `SpecialistProfessionalType` | dominio (labels ya "Técnico") | No |

Conclusión: basta cambiar **labels visibles** ("Especialista" → "Técnico" / "Personal" según contexto),
sin tocar clases/tablas/rutas/permisos. Decision: usar "Técnico/Personal" — aplicar de forma definida en
ModuleSeeder+views+role label. Este es un **CAMBIO de presentación acotado, ID testable por vistas**.

### 8.2 Movilidad (`has_mobility`)
- `specialists.mobile` = **teléfono celular** (string). NO es movilidad.
- No existe ningún campo equivalente. Se propone `specialists.has_mobility` `boolean` default `false`:
  - Migración nueva (CAMBIO/NUEVO) + `$fillable` + cast boolean en model
  - Checkbox en create/edit + validación `boolean` en Store/UpdateSpecialistRequest
  - Indicador en show/index
- **Alcance acotado**: solo el flag. NO vehículos, NO tipos de movilidad, NO licencias (no sustentado).

---

## 9. F9-E — Agenda Visibility

### 9.1 Estado actual
- Todo/rol: quien tenga `appointments.view` ve **toda** la agenda en `index()`.
- No hay ownership check, no hay delegación, no hay vínculo usuario→especialista obligatorio.
- `AgendaService::serviceIdsForSpecialist()` (D019) da la base para el filtro "mi agenda".
- `appointments.created_by` permite "lo que yo creé".

### 9.2 Modelo propuesto (a validar)
| Actor | Regla | Mecanismo |
|---|---|---|
| Administrador/Manager | Agenda total | existente (permiso) — sin bypass genérico nuevo |
| Usuario normal | Solo "su agenda": turnos de servicios donde es especialista vigente + turnos que creó | `Appointment::scopeVisibleTo($user)` + query D019 |
| Usuario con delegación explícita | Agenda de otro usuario específico | **NUEVO**: tabla `agenda_grants` (grantor/grantee) y/o columna en appointments; **o** reutilizar relación users (delegated_user_id) | 

Mecanismo recomendado (combinación):
1. Permiso global: `appointments.view` sigue controlando "puede ver agenda" (existente).
2. Policy: `AppointmentPolicy::view`/`viewAny` resuelve ownership (propio / especialista vigente / creado por / delegado) — **sin conceder acceso total implícito**.
3. Delegación: entidad mínima `agenda_visibility_grants` (grantor_user_id, grantee_user_id) **NUEVO** — para el caso "usuario autorizado ve agenda de otro".
4. `specialists.user_id` (0..1) vincula usuario→specialist cuando existe; usuarios sin asignación solo ven sus creaciones.

Riesgo IDOR: el filtro debe estar en el **scope del query y en la policy**, no solo en la UI.

---

## 10. F9-F — Network Hierarchy

### 10.1 Estado
- `equipment` sin `parent_id`; sin relaciones de red; ubicación vía `EquipmentOwnershipLocation`.
- IP/MAC solo posibles como **atributos dinámicos** (`equipment_attribute_definitions/values`).
- Sin librería de gráficos/topología en composer.json.
- Sin requisito normativo de jerarquía de red.

### 10.2 Diseño
| Opción | Descripción | Etiqueta | Riesgo |
|---|---|---|---|
| A | `equipment.parent_id` self-FK nullable + recorrido `with('children')` (árbol genérico) | NUEVO | ciclos (validación anti-ciclo) |
| B | Entidad `network_links`/`network_topology` (site/device/port/uplink) estilo Ubiquiti | NUEVO | over-engineering, sin consumidor claro |
| C | Sólo visualización sobre atributos dinámicos (IP/MAC) sin modelo de jerarquía | NUEVO (view) | no cumple "jerarquía" |

Recomendación: **A** si la necesidad es padre→hijo simple (router→switch→AP). B queda como evolución
documentada. Volumen objetivo y "visualización vs edición" son **decisiones pendientes**.

---

## 11. Database impact

| Cambio propuesto | Etiqueta | Bloque |
|---|---|---|
| `clients.address_country`: normalización server (sin esquema) | CAMBIO (lógica) | F9-B opción A |
| (alt.) `clients.address_country` nullable | CAMBIO (esquema) | F9-B opción B |
| (alt.) catálogo `countries` (id, code ISO2, name) + seeder | NUEVO | F9-B opción C/FK |
| (alt.) `affiliations.affiliation_number` UNIQUE | CAMBIO | F9-C |
| (alt.) `affiliations.document_type` | NUEVO | F9-C |
| `specialists.has_mobility` boolean default false | NUEVO | F9-D |
| `agenda_visibility_grants` (grantor_id, grantee_id) | NUEVO | F9-E |
| (recomendado) `equipment.parent_id` self FK nullable | NUEVO | F9-F |
| `modules.enabled` toggle | EXISTENTE (solo UI) | F9-A |

Nada de lo anterior se crea en esta fase.

---

## 12. Migration impact

- Cambios reales de esquema requeridos (según decisión): 1 (D), +1 (C/B), +0..1 (F9-C), **+1 `has_mobility`** (D),
  +1 `agenda_visibility_grants` (E), +1 `parent_id` (F).
- Backfill: `has_mobility` = false (default, sin backfill); `parent_id` = null (sin backfill);
  `address_country` = no requiere backfill si se elige A. Riesgo PG alto en `address_country` nullable
  **solo si no se normaliza antes** (evitar permitting NULL histórico).
- SQLite de tests: las migraciones del proyecto ya son compatibles (pattern usado en F1–F8);
  `nullable`/booleans self-FK funcionan igual. Unique en numbers con indexación parcial debe respetar
  el patrón condicional por driver (ya usado en PG-only indexes).

---

## 13. RBAC / Security impact

| Bloque | Requiere permission nueva | Policy nueva | Ownership check | Delegación |
|---|---|---|---|---|
| F9-A Users | `administration.users.*`, `administration.roles.*`, `administration.modules.*` | UserPolicy, SettingPolicy | n/a | n/a |
| F9-A Roles/Permissions asignación | `administration.roles.assign` | — | n/a | n/a |
| F9-B | ninguno (corrección) | — | — | — |
| F9-C | ninguno (regla de numeración) | — | — | — |
| F9-D | ninguno (`specialists.view/update` existen) | SpecialistsPolicy (existe) | — | — |
| F9-E **Alto** | `agenda.view_all` (admin), `agenda.view_own` implícito, `agenda.delegate` | **AppointmentPolicy rework** (ownership) | **SÍ** | **SÍ** (grants) |
| F9-F | `equipment.network.view` opcional | EquipmentPolicy + parent-owner check | SÍ (solo sub-árbol de su cliente) | — |

Regla: no crear segundo sistema de permisos; extender `RolePermissionSeeder` + gates existentes.
`Gate::before` super_admin sigue siendo el bypass documentado; **no** agregar bypasses nuevos.

---

## 14. API impact

- API v1 existente (Sanctum, `api/*`): no se toca. `ClientResource` ya expone `country`.
- F9-B: tras corregir web path, la API debe comportarse igual (crear cliente sin país → `AR` ⇒ status
  coherente). Sin cambio de contrato.
- F9-E: si se expone agenda por API en el futuro, el ownership debe replicarse en `AppointmentController`
  de API (misma política). **Pendiente**: hoy no hay endpoint de agenda en API v1.
- F9-A: usuarios/settings por API no estaban expuestos; si se agrega, usar policies existentes.
- Recursos nuevos (si deciden): `SpecialistResource` (has_mobility), `EquipmentResource` (children).

---

## 15. UI/UX impact

- F9-A: nuevas vistas `users/index/create/edit`, `settings/edit`, `administration/modules`.
- F9-B: corregir asteriscos (solo first_name/company_name hoy). Si se elige opción C, dropdown de países.
- F9-D: cambio de labels "Especialista"→"Técnico/Personal" + checkbox `has_mobility` en create/edit.
- F9-E: filtro agendario + selector "agenda de otro usuario" para delegación.
- F9-F: vista de árbol (recursivo) en show de equipment con permission gated.

---

## 16. Testing strategy

Existentes que cubren área:
- F9-A: `tests/Feature/RBAC/PermissionTest.php`, `tests/Feature/Modules/ModuleGatingTest.php`.
- F9-B: `tests/Feature/Phase1/ClientCrudTest.php` (usuario fuerte pero sin caso null country).
- F9-C: `tests/Feature/Phase1/AffiliationTest.php`.
- F9-D: `tests/Feature/Equipment/...` (no aplica); `Specialist` — revisar `F4` (Services) covers specialists.
- F9-E: `tests/Feature/Services/AgendaConflictTest.php`, `tests/Feature/Services/RbacIdorTest.php`,
  `AppointmentPolicy` probablemente testeado en F4.
- F9-F: `tests/Feature/Equipment/EquipmentRbacTest.php`, `EquipmentOwnershipLocationTest.php`.
- Infra: `tests/Integration/Postgres*SchemaTest.php` (PG-only assertions), F8TestCase.

Nuevos tests propuestos (NO escritos):
| Test | Tipo | Cubre |
|---|---|---|
| `ClientCountryNullTest` (create/update vacío → 200, no 502; PG integration incluido) | Feature + Integration | F9-B |
| `ClientRequiredFieldsTest` (asteriscos vs §6 si se alinean) | Feature | F9-B |
| `AffiliationNumberTest` (regla decidida: secuencial/document) | Feature/Unit | F9-C |
| `SpecialistMobilityTest` (checkbox persiste; boolean) | Feature | F9-D |
| `SpecialistTerminologyRenderTest` (vistas renderizan "Técnico/Personal") | Feature | F9-D |
| `AgendaVisibilityRbacTest` (admin total / usuario propio / delegado) | Feature | F9-E |
| `AgendaVisibilityIdorTest` (IDOR: otro usuario no ve ajeno) | Feature | F9-E |
| `EquipmentTopologyTest` (parent/child, anti-ciclo) | Feature | F9-F |
| `UsersAdminCrudTest` + `SettingEditTest` | Feature + RBAC | F9-A |

---

## 17. Seed/demo data impact

- `ModuleSeeder`, `RolePermissionSeeder`, `UserSeeder`, `SettingSeeder`: solo se **amplían** (permisos
  nuevos, labels) usando `firstOrCreate`/`syncWithoutDetaching` (patrón idempotente existente).
- `EquipmentTypeSeeder`: agregar "Switch" solo si F9-F lo requiere.
- Demo seeders F1–F8: no tocar; `migrate:fresh --seed` debe seguir OK.
- Nuevos catálogos (countries si se elige opción C) siguen patrón tabla+seeder idempotente.

---

## 18. Performance considerations

- F9-E: index en `appointments.created_by`, `service_assignments(unassigned_at, specialist_id)` parcial;
  query `serviceIdsForSpecialist()` debe usarse con `whereIn` paginado. Evitar N+1 al anidar D019.
- F9-F: árbol con `with('children')` — limitar profundidad o eager-load paginado para volúmenes grandes.
- Volumen objetivo de nodos: **decisión pendiente** (fija precauciones de paginación).

---

## 19. Backwards compatibility

- Cambios solo-aditivos: `has_mobility` (default false), `parent_id` (null), grants (tabla nueva) →
  compatibles con datos existentes y con SQLite.
- `address_country`: opción A no toca schema → 100% compat. Opción B/C cambian esquema → migración con
  `nullable()`/FK respetando `migrate:fresh`, PG y SQLite.
- `affiliation_number` UNIQUE: requiere backfill de duplicados antes (riesgo).
- Renombrar labels visibles no rompe rutas/permisos/reportes.

---

## 20. Risks

1. **F9-B defecto real**: persiste en producción PG hasta que se normalice (opción A). Riesgo ALTO.
2. **Gate vs Permission drifting** (`AppServiceProvider` listas vs RolePermissionSeeder): divergencia
   lenta; centralizar fuente única antes de F9-A.
3. **Scaffold huérfano `organizations`**: 403 silencioso; decidir seedear o retirar.
4. **F9-E IDOR/authorization**: el error más caro si se hace filtro solo en UI (acceso cruzado).
5. **F9-C DNI/CUIT sin respaldo normativo**: implementar regla inventada = requisito incorrecto.
6. **F9-F over-engineering**: crear topología compleja sin consumidor real.
7. **has_mobility**: confundirlo con `mobile` (teléfono) en UI.
8. Docker daemon caído en esta ejecución (análisis hecho en host): para implementar F9 se requiere
   levantar stack (PG/SQLite/opcache).

---

## 21. Ambiguities / decisions required

| # | Bloque | Decisión |
|---|---|---|
| 1 | F9-A | ¿Organizations: seedear (multiempresa §60) o retirar scaffold? |
| 2 | F9-A | ¿Editar permisos por rol desde UI ahora, o solo asignación usuario↔rol (recomendado)? |
| 3 | F9-B | ¿`address_country`: opción A normalización (recom.), B nullable, C required+catálogo? |
| 4 | F9-B | ¿Crear catálogo `countries`? (convención tabla+seeder si se hace dropdown) |
| 5 | F9-B | ¿Alinear campos obligatorios con §6 (apellido/dni/cuit/email)? (hoy sub-validados) |
| 6 | F9-C | ¿Regla del número de afiliado: manual, secuencial (document_sequences) o DNI/CUIT (sin respaldo)? |
| 7 | F9-D | Label final: "Técnico" o "Personal" (o ambos por contexto) |
| 8 | F9-E | ¿Delegación con tabla `agenda_visibility_grants` o solo por rol? ¿Secretaría/gestión ve todo el día? |
| 9 | F9-F | ¿`parent_id` simple (recom.) o entidad `network_topology`? |
| 10 | F9-F | ¿Solo visualización o también edición? ¿Volumen objetivo de nodos? |

---

## 22. Proposed implementation order

1. **F9-B** (defecto real, prioridad alta, independiente): normalización server + test PG (regresión 502).
2. **F9-D** (bajo riesgo, independiente): labels visibles + `has_mobility` migración + checkbox + tests.
3. **F9-C** (depende de decisión 21#6; si secuencial reutilizar `document_sequences` e idempotencia).
4. **F9-E** (depende de 21#8): policy+scope+grants+RBAC/IDOR tests.
5. **F9-A** (superficie amplia, depende de 21#1/2 y de que RBAC esté firme): users/settings/admin UI.
6. **F9-F** (depende de 21#9/10): parent_id + anti-ciclo + vista árbol.

Dependencias relevantes: **User/RBAC (F9-A) NO bloquea a F9-E** (el ownership usa specialist/services,
no el CRUD de usuarios), pero la **delegación** (agenda) requiere saber quién es "otro usuario" → la
relación users→specialists y el CRUD de F9-A ayudan. F9-B y F9-D son totalmente independientes y
entregables primero.

---

## 23. Acceptance criteria proposed

1. **F9-B**: crear/editar cliente dejando país vacío en PG → 200 (no 502), `address_country='AR'`
   persistido (opción A) — cubierto por test Feature + Integration PG.
2. **F9-D**: vistas/sidebar/role label muestran "Técnico/Personal"; `has_mobility` persiste (create/edit/
   show); migración idempotente; sin romper rutas/permisos.
3. **F9-C**: regla decidida (manual/secuencial/DNI-CUIT) implementada con UNIQUE si corresponde y tests.
4. **F9-E**: admin ve total; usuario normal solo su agenda; delegado solo agenda del delegado;
   RBAC+IDOR tests; sin bypass genérico nuevo.
5. **F9-A**: CRUD users/settings/módulos con permisos `administration.*`/`settings.*` existentes;
   sin segundo sistema de permisos; Gate::before intacto.
6. **F9-F**: topología padre→hijo con anti-ciclo y permisos; vista árbol.
7. Suite global sin regresión: ≥403 tests/1016 assertions (PG ≥48/66 + nuevos); Pint PASS; `php -l`
   limpio; `migrate:fresh --seed` OK; smoke web+API OK; docs actualizados (TRACEABILITY, ROADMAP,
   MODULES, SECURITY, DATABASE, DECISIONS, DOMAIN, API).

---

## 24. Explicit out-of-scope

- Implementación de cualquier bloque (requiere 2ª autorización del usuario).
- Migraciones, seeders, tests, código, vistas, rutas, paquetes — NO.
- Segundo sistema de permisos / RBAC paralelo — NO.
- By-pass "admin puede todo" nuevo (solo `Gate::before` super_admin documentado).
- Vehículos, tipos de movilidad, licencias — fuera de F9-D (flag solo).
- Topología por puertos/uplink estilo Ubiquiti formal — opción B diferida.
- Multiempresa completa (§60) — solo decidir Organizations scaffold.
- Reportes XLSX (D031), WhatsApp (D030), import CSV móvil (#51/#63/#15) — pendientes previos, no F9.

---

## 25. Final readiness assessment

**Suficientemente definidas para implementar (bajo riesgo):**
- **F9-B opción A** — corrección de defecto real con cero cambio de esquema; evidencia completa en §3.2;
  test de regresión en PG claro. READY (previa autorización).
- **F9-D parte 1** — rename visible de labels (acotado, testable por vistas). READY.
- **F9-D parte 2** — `has_mobility` boolean (aditivo default false, sin backfill). READY.

**Necesitan decisión funcional (bloqueadas por §21):**
- F9-C — regla del número de afiliado (manual/secuencial/DNI-CUIT). NO implementable hasta 21#6.
- F9-E — modelo de delegación (grants vs rol) y alcance de roles operativos. NO hasta 21#8.
- F9-F — tipo de topología (A vs B) y visualización/edición. NO hasta 21#9/10 y 21#8 (permisos).
- F9-A — organizations (seed o retiro) y profundidad de gestión de permisos. NO hasta 21#1/2.

**Dependencias entre bloques:**
- F9-B y F9-D son independientes y pueden ir primero.
- F9-E depende de decisión de delegación (no del CRUD de usuarios).
- F9-A puede acompañar a F9-E (mejor identificación de usuarios), pero no es estrictamente blocking.
- F9-C depende de la decisión de numeración; si se elige secuencial, reutiliza `document_sequences` ya OK.

**Riesgo técnico alto:**
- F9-B ya es un defecto vivo en PG (502). Cualquier otra corrección de esquema (C/B/FK) eleva superficie.
- F9-E: riesgo de IDOR si el filtro queda solo en UI (debe estar en scope+policy).

**Información faltante:**
- Decisión de negocio del número de afiliado (21#6).
- Modelo de delegación de agenda (21#8).
- Topología objetivo (21#9/10).
- Organisation future (21#1).
- Volumen de nodos red (21#10).

**Conclusión:** la plataforma (F1–F8) soporta F9 sin arquitectura nueva. Se recomienda implementar
**F9-B + F9-D** como primer entregable (independientes, bajo riesgo, defecto real en F9-B), y secuencialmente
**F9-E → F9-C → F9-A → F9-F** cerrando cada ambigüedad de §21 antes de tocar su código. Nada de esto se
ejecuta sin la 2ª autorización explícita del usuario.

---

Registro: 2026-09-23 · Autor: agente de diseño F9 · Estado: EN REVISIÓN (no implementado).
Próximo paso: resolver §21 con el usuario; con su OK, implementar y cerrar con `docs/PHASE-9-CLOSURE.md`.