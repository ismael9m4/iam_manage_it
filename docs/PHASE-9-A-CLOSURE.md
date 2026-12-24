# PHASE-9-A-CLOSURE — Users / Administration / Settings (F9-A)

Fecha de cierre: 2026-09-24. Entorno: Docker (`iam-manage-it-app`, PostgreSQL `iam_manage_it`,
nginx http://localhost:8080). Diseño: `docs/PHASE-9-DESIGN-REVIEW.md` (§3, §5, §19, §21#1/#2).
Decisiones: `docs/DECISIONS.md` D037–D041.

## 1. Resumen ejecutivo

F9-A (CRUD de usuarios, hub de Administración con toggle de módulos y Settings por whitelist) se
implementó **completo** sobre la arquitectura real del proyecto y quedó validado en contenido SQLite,
integración PostgreSQL, seed real, estilo y smoke HTTP (validación completa en §5). F9-C, F9-E y
F9-F se mantienen **sin implementar**.

Se corrigieron dos defectos reales del camino (documentados en §6): el input anidado de
`Request::only()`/`merge()` con claves con puntos (`settings` nunca coincidía la whitelist) y la
lectura a través de `data_get` que hacía `boolean()`/`merge()` malinterpretar `notifications.email_enabled`.
El fix definitivo lee y escribe las claves literales con `getInputSource()->get/set`, y el controlador
filtra por `array_intersect_key($request->input(), array_flip($this->catalog->keys()))`.

**Resultado: F9-A — PASS.**

## 2. Alcance autorizado vs implementado

| Bloque | Componentes autorizados (DR) | Estado |
|---|---|---|
| F9-A | CRUD users/settings/administration (§3, §5, §19, §21#1/#2) | ✅ implementado |
| F9-B | Países + fix 502 (D034) | ✅ ya cerrado (`PHASE-9-F9B-F9D-CLOSURE`) |
| F9-D | Terminología Técnicos + movilidad (D035/D036) | ✅ ya cerrado (`PHASE-9-F9B-F9D-CLOSURE`) |
| F9-C | Número de afiliado DNI/CUIT | ⛔ NO implementado (requiere decisión §21#6) |
| F9-E | Agenda visibility | ⛔ NO implementado |
| F9-F | Jerarquía de red | ⛔ NO implementado |

## 3. Entregables

| Entregable | Estado |
|---|---|
| `UserController` + `UserPolicy` + `UserAdminService` (CRUD bajo `administration/`, toggle `active`, send-password-reset) | ✅ implementado |
| `StoreUserRequest`/`UpdateUserRequest` (`organization_id` obligatorio, password rules) | ✅ implementado |
| Guardas anti-lockout en `UserAdminService`: solo super_admin asigna/quita rol super_admin; no auto-desactivar; no tocar al último super_admin activo | ✅ implementado |
| Login rechaza `active=false` con error genérico (`AuthenticatedSessionController`) | ✅ implementado |
| `SettingsCatalog` (whitelist 14 keys, tipos, defaults, rules) + `SettingController` + `SettingPolicy` + `UpdateSettingsRequest` | ✅ implementado |
| Fix claves con puntos: `array_intersect_key` (controller) + `getInputSource()->get/set` + `filter_var` (request) | ✅ implementado |
| `AdministrationController` (hub index + modules index + `PATCH modules/{module}/toggle`) con `PROTECTED_MODULES = ['administration','dashboard']` (403) y auditoría explícita del toggle | ✅ implementado |
| `ModuleSeeder`: organizations (sort 3, habilitado, D039) y administration (sort 50, habilitado); `Fase9APermissionSeeder` (matriz: super_admin→todo, admin→users.* + roles.assign + modules.update, manager→solo users.view) | ✅ implementado |
| Vistas blades: administration/index, users/index|create|show|edit, settings/index (editor por grupo) | ✅ implementado |
| Rutas propias `routes/modules/administration.php` y `routes/modules/settings.php` (fuera del scaffold-loop) | ✅ implementado |
| Tests: `F9ATestCase` + `UserAdminTest` (24) + `SettingsAdminTest` (8) + `AdministrationModuleTest` (7) + `OrganizationsRegistrationTest` (5) + `PostgresF9ASchemaTest` (PG) | ✅ escritos — **ejecución PASS** |

## 4. Decisiones registradas (DECISIONS.md D037–D041)

- **D037 — CRUD de usuarios bajo `administration`.** Rutas `/administration/users` con permisos
  `administration.users.{view,create,update}`; `users.organization_id` NOT NULL obligatorio; sin
  SoftDeletes (toggle `active`). Asignación de roles con `administration.roles.assign` (D038).
- **D038 — Guardas de asignación de roles.** Solo super_admin asigna/quita rol super_admin; se
  impide auto-desactivarse; no se desactiva ni se quita el rol super_admin al último activo; login
  bloquea inactivos con error genérico. CRUD de roles y edición de permisos-por-rol siguen **diferidos**.
- **D039 — organizations como módulo real.** Se registra en `ModuleSeeder` (sort 3, habilitado) y se
  otorga `organizations.view` a admin; la ruta/gate ya existían pero el módulo no estaba registrado
  → 403 latente. SIN CRUD.
- **D040 — Settings por whitelist.** 14 keys (`app.*`, `financial.*`, `qr.*`, `labels.*`,
  `files.*`, `notifications.email_enabled`) con tipo/default/rules en `SettingsCatalog`; arrays por
  textarea con comas; nunca input libre ni edición de `.env`. Nada se añade al esquema.
- **D041 — Hub `administration` + toggle.** Hub con `administration.view` y módulos listados con
  `administration.modules.update`; toggle `PATCH` auditado explícitamente (los middlewares solo
  loguean POST); `PROTECTED_MODULES` devuelven 403; el toggle deja siempre `dashboard` y
  `administration` activos.

## 5. Validación realizada (todos PASS)

| # | Validación | Comando | Resultado |
|---|---|---|---|
| 1 | Regresión SQLite suite completa | `CI=true php artisan test` | **470 tests PASS** (426 previos + 44 F9-A), sin regresiones |
| 2 | Suite de integración PG | `CI=true vendor/bin/phpunit -c phpunit.integration.xml` | **60 tests PASS** (incl. `PostgresF9ASchemaTest`) |
| 3 | Migración + seed reales PG | `CI=true php artisan migrate:fresh --seed --force` | ✅ sin errores; incl. `Fase9APermissionSeeder` |
| 4 | Estilo | `vendor/bin/pint --test` | **PASS, 491 files** (19 issues corregidos con `vendor/bin/pint`) |
| 5 | F9-A re-verificado tras pint | `CI=true php artisan test --filter=F9A` | ✅ 44 PASS |
| 6 | Smoke HTTP sobre datos reales | script PowerShell + recarga opcache (`kill -USR2 1`) | ✅ login, /administration, /administration/users, /administration/users/create, /settings (sin leak de `APP_KEY`), /administration/modules, /organizations 200; /administration anónimo → 302 |

Cobertura de tests destacada:

- `UserAdminTest` (24): CRUD admin (crear/editar/show con org obligatoria), validaciones (email
  único, password, roles), guardas anti-lockout (auto-desactivar, quitar/quitar super_admin propio,
  último super_admin), RBAC por HTTP (403 sin permiso exacto), auditoría en PUT/PATCH y toggle.
- `SettingsAdminTest` (8): whitelist rechaza keys fuera de catálogo, arrays (textarea → array,
  vacío → []), unchecked bool persiste `false`, check presente → true, RBAC (`settings.update`
  exigido), módulo deshabilitado → 403.
- `AdministrationModuleTest` (7): hub renderiza módulos, toggle activa/desactiva, toggle de
  PROTECTED → 403, auditoría del toggle, RBAC del hub.
- `OrganizationsRegistrationTest` (5): organizations figura como módulo habilitado, `organizations.view`
  para admin, acceso 200, sin CRUD.

## 6. Defectos reales detectados y corregidos

1. **`Request::only()` interpreta los puntos como anidamiento** (`data_get` interno): en
   `SettingController::update` las claves `notifications.email_enabled` se convertían en arreglo y la
   whitelist nunca coincidía (además de un error "Array to string conversion"). Fix:
   `array_intersect_key($request->input(), array_flip($this->catalog->keys()))`.
2. **`Request::merge()`/`$request->boolean()` también usan `data_set`/`data_get`:** un primer fix con
   `merge()` anidaba `['notifications' => ['email_enabled' => false]]` y otro con `boolean()` leía el
   valor por la ruta anidada (rompía el checkbox presente con '1'). Fix definitivo: leer/fijar la
   clave **literal** con `getInputSource()->get($key)` y `getInputSource()->set($key, filter_var($value ?? false, FILTER_VALIDATE_BOOLEAN))`.
3. **403 latente de organizations (D039):** la ruta y el gate existían pero el módulo nunca se
   registraba en `ModuleSeeder` → `module.active:organizations` bloqueaba.
4. **Login de usuarios inactivos:** no estaba bloqueado; implementado en
   `AuthenticatedSessionController` con error genérico.

## 7. Fuera de alcance (reafirmado)

- F9-C (afiliado DNI/CUIT), F9-E (agenda), F9-F (red): NO.
- CRUD de roles y edición de permisos-por-rol (D038): **diferido**, requiere nueva autorización.
- Organizations: solo registro/habilitación + `organizations.view`; sin CRUD ni formularios.
- `GlobalSearchService` sigue mostrando "Especialistas" (anotado en el cierre F9B-F9D).

## 8. Decisiones pendientes para próximos bloques F9

- §21#6 → F9-C; §21#8 → F9-E; §21#9/#10 → F9-F.
- Roles CRUD + permisos-por-rol en UI (D038) y organizations CRUD: pendientes de autorización.

**Próximo paso:** NO se implementan más bloques de Fase 9 sin nueva autorización explícita.