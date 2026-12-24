# CLIENT-AFFILIATION-TYPES-AUDIT — Clientes: feedback de validación + "Tipos de Afiliación" + auditoría de formularios

Bloque de auditoría y corrección ejecutado tras el cierre de las correcciones POST-F9 (ver `docs/POST-F9-CORRECTIONS-CLOSURE.md`). Se auditan tres partes: **A)** alta de cliente que "falla silenciosamente", **B)** el concepto "Tipos de Afiliación", **C)** el patrón de feedback de errores en los formularios principales.

Resultado: **PASS**, con evidencia de tests, estilos, lint y smoke HTTP real. Sin cambios de esquema ni de permisos.

---

## 1. Resumen ejecutivo

- **Parte A — Causa raíz del "fallo silencioso":** el backend NUNCA falló. El POST válido crea el cliente (302 → `/clients/{id}`) y la validación redirigía con `old()` preservado; el problema era 100 % de presentación:
  1. `clients/create` y `clients/edit` fijaban `x-data="{ type: 'person' }"` **hardcodeado**, ignorando `old('type')`. Tras una alta de Empresa sin CUIT, el botón radio "Empresa" quedaba `checked` en el HTML pero Alpine arrancaba con el panel persona vacío → el error de CUIT quedaba oculto y el usuario "perdía" su selección.
  2. La vista solo emitía 4 `@error` (type, first_name, company_name, address_country); dni/cuit/email/phone/mobile/birthdate/trade_name/last_name/direcciones/contactos eran **invisibles**.
  3. `layouts/app.blade.php` nunca renderizaba el bag `$errors` global, así que no existía un resumen de validación en ninguna pantalla.
- **Parte B — "Tipos de Afiliación":** no existe tal concepto en código ni BD (reporte F9-C: "no hay tipo de afiliación; company = clientes company | N/A"). El clasificador de una afiliación es el **`Plan`** (`Affiliation.plan_id → Plan`). Se descarta crear una entidad nueva y se mejora la navegación a los catálogos existentes (Planes / Tipos de equipo).
- **Parte C — Auditoría de formularios:** recuento de `@error` por vista; se crean dos componentes Blade reutilizables (resumen accesible + error inline) y se incorporan en los 9 módulos auditados conservando los `@error` correctos existentes (sin refactor masivo).

---

## 2. Problemas originales

| # | Síntoma | Parte |
|---|---------|-------|
| P1 | "Alta nuevo cliente falla silenciosamente": se completan los datos, se envía y "no pasa nada" (se recarga el form vacío sin selección ni mensaje) | A |
| P2 | Campo `address_country` con rule visiblemente `exists:countries,code` y 'AR' rechazado sin feedback claro | A (observación F9-C heredada) |
| P3 | El cliente persona sin DNI/CUIT recibe redirección con valores, pero **sin ningún error visible** en el formulario | A |
| P4 | Empresa sin CUIT: los campos de empresa "desaparecen" (Alpine muestra el panel persona) y el error de CUIT no se ve | A |
| P5 | Errores internos (excepciones de persistencia) podrían filtrar stack/SQLSTATE al usuario | A |
| P6 | No existe entidad "tipo de afiliación"; se sospecha que `Plan` cumple ese rol | B |
| P7 | Los catálogos Planes y Tipos de equipo existen con CRUD completo pero **no son navegables** desde el sidebar ni desde el listado de afiliaciones | B |
| P8 | Inconsistencia de `@error` entre formularios (clientes 4 vs presupuestos 11); campos dinámicos (`attributes.*`, `items.*`) sin feedback | C |

---

## 3. Causa raíz

**Parte A.** Confirmada por reproducción HTTP real (login admin + POST a `clients.store`):

1. `StoreClientRequest` valida correctamente y `redirect()->back()->withErrors()->withInput()` funciona; los datos viajan en `old()`.
2. `clients/create.blade.php` renderiza el HTML de "Empresa" con `checked`, pero `x-data="{ type: 'person' }"` hardcodeado hace que Alpine inicialice `type='person'` → `x-show` oculta los campos de empresa y muestra el de persona. El CUIT no posee `@error`, por lo que el mensaje "El CUIT es obligatorio para clientes empresa." (agregado en `withValidator`) jamás se renderiza.
3. No existe ningún `@error`/resumen global: un `422` no tiene representación visual.

**Parte B.** Búsqueda exhaustiva (grep `affiliation_type`, `plan_type`, "tipo de afiliaci", `AffiliationType`) sin coincidencias en `app/`, `database/`, `resources/`, `routes/`. Única referencia documental: `docs/PHASE-9-C-DESIGN-REVIEW.md` (≈línea 215). La clasificación se materializa por plan en `affiliations.plan_id`.

**Parte C.** Recuento real de `@error` por vista (antes del bloque):

| Vista | `@error` | Resumen global |
|-------|---------:|----------------|
| clients/create | 4 | No |
| clients/edit | 5 | No |
| affiliations/create | 6 | No |
| affiliations/edit | 4 | Sí (bloque plano `$errors->all()`) |
| plans/create | 3 | No |
| plans/edit | 3 | No |
| equipment/create | 3 | No (faltan `attributes.*`) |
| equipment/edit | 2 | No |
| equipment_types/create | 1 | No |
| equipment_types/edit | 1 | No |
| specialists/create | 13 | No |
| specialists/edit | 13 | No |
| services/create | 3 | No |
| services/edit | 2 | No |
| budgets/create | 11 | Sí (bloque plano) |
| budgets/edit | 11 | Sí (bloque plano) |
| organizations/_form | ≈15 | No |

---

## 4. Alternativas consideradas

**Parte A:** (a) refactor a paquetes/componentes de terceros (Laravel Jetstream-style) — descartado por deuda; (b) `redirect()->withErrors()` en el controlador — redundante y disperso; (c) **componentes Blade propios + `old('type')` — elegido** (mínimo, reutilizable, sin dependencias).

**Parte B — Tipos de Afiliación:**
- **Caso A**: tabla `affiliation_types` con FK en `affiliations`. Rechazado: función de un catálogo adicional sin operación real.
- **Caso B**: columna `affiliation_type` en `affiliations`. Rechazado: duplica la información del plan.
- **Caso C (elegido)**: **no crea entidad**; `Plan` ya clasifica la afiliación. Se prioriza la **navegación** a los catálogos existentes (Planes, Tipos de equipo) desde el sidebar y el listado de afiliaciones.

**Parte C:** normalizar todos los `@error` existentes a los componentes — descartado (reescritura masiva y riesgo); solo se incorpora el **patrón de resumen + relleno de huecos críticos**.

---

## 5. Solución implementada — Parte A

- `resources/views/clients/create.blade.php` y `edit.blade.php`:
  - `x-data="{ type: @js(old('type', 'person')) }"` (y `old('type', $client->type->value)` en edit) → el panel Empresa/Persona se conserva tras cualquier fallo.
  - `<x-validation-summary entity="el cliente" />` al inicio del form.
  - `<x-input-error field="...">` para dni, cuit, email, phone, mobile, birthdate, trade_name, last_name, address_street/city/province/postal_code y `contacts.0.*`.
- `app/Http/Controllers/ClientController.php`: `store`/`update`/`destroy`/`restore` envuelven la persistencia en `try/catch (\Throwable $e)`:
  - `report($e)` → detalle completo a logs, **nunca al HTML**.
  - `return back()->withInput($request->input())->with('error', 'No se pudo {registrar|actualizar|eliminar|recuperar} el cliente debido a un error interno. Intente nuevamente.')`.
- Nuevos componentes Blade reutilizables (usados en todas las partes):
  - `resources/views/components/validation-summary.blade.php`: rol alert, "No se pudo registrar {entity}." + "Hay N campos que requieren atención:" + un `<li>` por campo (mensaje único) enlazado a `#field-{key}`.
  - `resources/views/components/input-error.blade.php`: párrafo inline con `id="field-{key}"` (anchas del resumen).

---

## 6. Cambios de BD

**Ninguno.** No se crea entidad de "tipo de afiliación" (D064). No se agregan columnas. `migrate:fresh --seed --force` usado para validación y smoke.

---

## 7. Cambios de permisos

**Ninguno.** La navegación de catálogos reutiliza `affiliations.view` (vía políticas `PlanPolicy`/`EquipmentTypePolicy` ya existentes y `module.active:affiliations`).

---

## 8. Cambios de UI — Partes B y C

- **Parte B — navegación:**
  - `resources/views/components/sidebar.blade.php`: dentro del grupo "Clientes y afiliaciones", após el item de módulo `affiliations`, se emiten sub-enlaces **Planes** (`affiliations.plans.index`) y **Tipos de equipo** (`affiliations.equipment-types.index`), visibles solo si el módulo `affiliations` está activo y el usuario tiene `affiliations.view`; estado activo por `request()->routeIs('affiliations.plans.*')` / `affiliations.equipment-types.*`.
  - `resources/views/affiliations/index.blade.php`: cabecera con bloque **"Catálogos:"** + enlaces a Planes y Tipos de equipo (`@can('viewAny', Plan::class)` / `EquipmentType`, ambas políticas = `affiliations.view`).
- **Parte C — resumen accesible (`<x-validation-summary>`) en:**
  - clients/create, clients/edit (Parte A)
  - affiliations/create, affiliations/edit (reemplaza el bloque `$errors->all()` plano)
  - plans/create, plans/edit
  - equipment/create, equipment/edit
  - equipment_types/create, equipment_types/edit
  - specialists/create, specialists/edit
  - services/create, services/edit
  - budgets/create, budgets/edit (reemplaza el bloque plano)
  - organizations/create, organizations/edit (`_form`)
- **Relleno de huecos de error inline:**
  - clients: dni, cuit, email, phone, mobile, birthdate, trade_name, last_name, direcciones, `contacts.0.*`
  - equipment: `<x-input-error field="attributes.{{ $def->id }}">` por definición dinámica (create y edit)
  - affiliations: `billing_frequency`, `charging_mode`
  - plans: `description`
  - services: `requested_at`, `scheduled_date`, `problem_description`, `visit_address`
  - budgets: `items.*` además del `items` existente
- Se **conservan** los `@error` correctos preexistentes (sin reescritura masiva).

---

## 9. Cambios de servicios/aplicación

- `ClientController`: helper privado `failure(Request, Throwable, string)` para el mensaje seguro centralizado.
- Ningún cambio en servicios de dominio (`AffiliationService`, `DocumentNormalizer`, etc.).

---

## 10. Tests

Nuevos (todos PASS):

- `tests/Feature/Phase1/ClientFormValidationTest.php` (6 tests / 37 assertions):
  1. `test_create_view_defaults_to_old_type_after_failed_company_submit` — el escenario exacto del reporte: empresa sin CUIT → errors(`cuit`), `old('type')='company'`, no se crea fila, y la vista re-renderizada muestra resumen + "El CUIT es obligatorio para clientes empresa." + `value="EmpresaSonda"` + ancla `id="field-cuit"`.
  2. `test_person_must_have_dni_or_cuit_and_errors_are_visible` — persona sin documento → error visible + valor preservado.
  3. `test_invalid_email_shows_error_and_preserves_other_input`.
  4. `test_duplicate_dni_is_allowed_by_design` — documenta la decisión vigente (sin UNIQUE).
  5. `test_internal_error_is_logged_and_shown_without_sensitive_details` — excepción controlada en `Client::creating`: flash seguro, input preservado, **sin** `boom-interno-secreto` ni `SQLSTATE`, sin fila creada.
  6. `test_edit_view_keeps_company_tab_and_shows_cuit_error`.
- `tests/Feature/Phase1/SidebarNavigationCorrectionTest.php` (+2 tests):
  - `test_sidebar_and_index_link_to_plan_and_equipment_type_catalogs` — sidebar + cabecera "Catálogos:" en `affiliations.index`.
  - `test_catalog_links_hidden_without_affiliations_permission` — sin `affiliations.view` los enlaces NO se renderizan.

Total suite SQLite tras el bloque: **608 tests / 1606 assertions PASS** (antes 600/1561).
Suite de integración PostgreSQL (`phpunit.integration.xml`): **78 tests / 118 assertions OK**.

---

## 11. Validación PostgreSQL / estilo / lint

| Verificación | Comando | Resultado |
|---|---|---|
| Suite Feature SQLite | `php artisan test` | 608 PASS (1606 assertions) |
| Integración PostgreSQL | `CI=true ./vendor/bin/phpunit -c phpunit.integration.xml` | OK (78/118) |
| Estilo | `./vendor/bin/pint` | 1 issue auto-fijado en ClientFormValidationTest; `--test` limpio (526 files) |
| Sintaxis | `php -l` recursivo (app, routes, database, tests) | 0 errores |
| Migración + seed | `php artisan migrate:fresh --seed --force` | OK |

---

## 12. Defectos encontrados y corregidos durante la validación

1. **Código de país**: la regla `address_country` es `exists:countries,code` y `'AR'` NO es un código válido del catálogo actual; los tests de validación omiten ese campo (comportamiento correcto del request, sin cambio).
2. **Tests de Arquitectura**: `Route::resource` registra `clients.store` como `POST /clients` (no `/clients/store`); el primer borrador del smoke apuntaba al URI incorrecto (405).
3. **Caché de bytes (opcache)**: tras editar vistas, `php artisan test` reflejaba los cambios pero nginx/PHP-FPM seguía sirviendo la sidebar compilada anterior; se resolvió reiniciando el contenedor de la app (nota operativa para próximos cambios de vistas).
4. **Harness del smoke**: curl.exe devuelve el HTML como array de líneas en PowerShell (el `-match` sobre arrays no llena `$Matches`); el harness debe unir a un único string.
5. **Detalle de URL**: `redirect_url` de curl es absoluta (`http://localhost:8080/clients/3`), no relativa.

Ninguno de los anteriores es defecto del producto; el único defecto real de producto fue el heredado de la Parte A (x-data + `@error` faltantes).

---

## 13. Limitaciones restantes

- Sin UNIQUE sobre `clients.dni`/`cuit` (decisión vigente D-serie F9-C; documentada por test `duplicate_dni_is_allowed_by_design`).
- `address_country` sigue siendo un código de 2 letras `exists:countries,code`; no se cambia el catálogo.
- Los resúmenes de otros módulos (budgets, organizations) reemplazaron el bloque plano pero preservan el mismo conjunto de mensajes; la redacción autogenerada por el `withValidator` se mantiene tal cual.
- El panel de contactos adicionales en clientes solo valida/refleja la primera fila (`contacts.0.*`) en el resumen; las filas dinámicas posteriores dependen del `@error('contacts.*')` global del bag (ancla no navegable).

---

## 14. Decisiones documentadas (DECISIONS.md)

- **D063** — Causa raíz del alta "silenciosa" de clientes + feedback de errores visible — CERRADA.
- **D064** — No existe entidad "Tipo de Afiliación": el Plan es el clasificador — CERRADA.
- **D065** — Patrón de feedback de formularios: componentes reutilizables + resumen accesible — CERRADA.

---

## 15. Evidencia final

### Parte A (ejecutada por HTTP real con cookie jar, `curl.exe`, admin@iam-manage-it.local/password)

| Escenario | Resultado |
|---|---|
| Alta empresa VÁLIDA (EmpresaSondaAudit, CUIT 30-71111111-4) | 302 → `/clients/3`, flash "Cliente creado correctamente.", nombre visible en show. **PASS** |
| Alta empresa INVÁLIDA (sin CUIT) | 302 back; /clients/create muestra "No se pudo registrar el cliente.", "El CUIT es obligatorio para clientes empresa.", `value="EmpresaFallaAudit"` y ancla `#field-cuit`. **PASS** |
| Persistencia de la alta inválida | `/clients?q=EmpresaFallaAudit` → "No se encontraron". **PASS** |
| Sidebar catálogos | `/dashboard` renderiza sub-enlaces Planes y Tipos de equipo (gate `affiliations.view`). **PASS** |
| Cabecera de afiliaciones | `/affiliations` muestra "Catálogos:" con Planes y Tipos de equipo. **PASS** |

### Resumen del bloque

| Métrica | Valor |
|---|---|
| Tests nuevos | 8 (6 clientes + 2 sidebar) |
| Suite SQLite | 608 PASS / 1606 assertions |
| Integración PostgreSQL | 78 OK / 118 assertions |
| Pint | limpio |
| php -l | limpio |
| Smoke HTTP real | PASS (login, alta válida, alta inválida con feedback, navegación catálogos) |
| Cambios de BD | ninguno |
| Cambios de permisos | ninguno |
| Decisiones | D063, D064, D065 (CERRADAS) |

**Marcación: `CLIENT + AFFILIATION TYPES AUDIT — PASS`.**