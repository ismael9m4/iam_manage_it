# POST-F9 BUDGET + QR FIX — CIERRE

> **Estado: CERRADO — POST-F9 BUDGET + QR FIX: PASS**
> Fecha: 2026-10-03. Entorno: Docker (`iam-manage-it-app` php-fpm, `iam-manage-it-nginx`,
> `iam-manage-it-postgres`), validación HTTP real en `http://iam-manage-it-nginx`.
> Decisiones: `docs/DECISIONS.md` D066–D069. NO comienza Fase 10.

## 1. Resumen ejecutivo

Se corrigieron los bloqueos reales que impedían cumplir el checklist de **Presupuesto (A/B)** y
**QR (C)**:

1. **C — `RouteNotFoundException` de `equipment.qr.download`:** la ruta siempre existió; el error
   era del runtime (php-fpm con `opcache.validate_timestamps=0` servía el código viejo). El flujo
   completo crear → ficha → descarga ahora funciona por HTTP real, y hay regresión que falla si la
   ruta deja de estar registrada.
2. **A.2 — agregar/quitar ítems roto en el navegador:** el componente Alpine `budgetForm()` nunca
   se servía (`@section('scripts')` en un layout que sólo renderiza `@stack('scripts')`). Los
   botones existían en el HTML pero no hacían nada: sólo se guardaba la primera fila.
3. **A.5 — "Equipo" como concepto visible:** el documento/PDF impresa `Equipo: {internal_code}`
   bajo cada ítem con equipo asociado. Se elimina del documento (el concepto visible es el **Ítem**),
   conservando la asociación en la base para trazabilidad.
4. **C — descarga del QR:** ahora es lectura pura (no crea identidad, no rota token, 409 si no hay
   identidad vigente).

Validación: **suite completa 696 tests / 1885 assertions PASS**, integración PostgreSQL **74 tests /
121 assertions PASS**, `migrate:fresh --seed --force` OK, **Pint PASS (537 files)**, `php -l` OK en
todos los archivos tocados, y **smoke HTTP real: TODAS LAS COMPROBACIONES OK**.

## 2. Problemas reportados y causa raíz

| # | Síntoma reportado | Causa raíz real | Corrección |
|---|---|---|---|
| 1 | `RouteNotFoundException: equipment.qr.download` al crear un equipo | `opcache.validate_timestamps=0` en php-fpm: el worker FPM seguía con `routes/*.php` y las vistas Blade compiladas **anteriores**. La CLI (sin opcache) y los tests veían la ruta correcta, por eso "la ruta existe" y el error ocurre igual | `docker/php/opcache.ini` → `validate_timestamps=1` (dev) + documentación de despliegue (D068) + tests de regresión de ruta/404/flujo |
| 2 | El formulario de presupuestos no deja agregar/quitar ítems | `@section('scripts')` nunca se renderiza (el layout sólo tiene `@stack('scripts')`) ⇒ `budgetForm()` ausente ⇒ `addRow()` inexistente | `@push('scripts')` / `@endpush` en `budgets/create` y `budgets/edit` (D069) |
| 3 | El documento muestra "Equipo" en las líneas | `_document.blade.php` imprimía `Equipo: {internal_code}` como nota del ítem | Nota eliminada del documento/PDF; la etiqueta de cabecera pasa a `Referencia técnica:`; la columna sigue siendo `Descripción` (D066) |
| 4 | El QR descargado no corresponde / se regenera | El controlador llamaba a `EquipmentQrService::ensure()` (creaba identidad si faltaba) y la firma no contemplaba 409 | Descarga de lectura pura sobre la `QrIdentity` vigente; 409 JSON si no existe (D067) |

## 3. Correcciones aplicadas

### 3.1 QR (C)

- `app/Http/Controllers/EquipmentQrDownloadController.php`: sin `EquipmentQrService::ensure()`;
  firma `Response|JsonResponse`; **409** si el equipo no tiene identidad vigente; el PNG se genera
  con el mismo `QrGraphicService::contentFor()` que se ve en pantalla (imagen idéntica).
- Contrato verificado por `tests/Feature/Equipment/EquipmentQrDownloadTest.php` (**15 tests / 42
  assertions**), incluidos los 3 nuevos de regresión:
  `download_route_is_registered_and_resolves` (URL real `/equipment/{ulid}/qr/download`),
  `full_create_show_download_flow_has_no_route_error` (alta → ficha → PNG),
  `missing_equipment_returns_404_instead_of_server_error` (404, no 500).
- Ruta: `routes/modules/equipment.php` → `GET /{equipment:ulid}/qr/download`, middleware `auth`,
  `permission:equipment.view` y policy `EquipmentPolicy::view`.

### 3.2 Presupuesto (A/B)

- **`A.5` Ítem, no Equipo**: `_document.blade.php` sin nota de equipo por ítem; columnas exactas
  `N° · Descripción · Cantidad · Precio · Total`. `BudgetPdfService::html()` deja de hacer
  `loadMissing(['items.equipment'])` porque ya no se imprime.
- **`A.2` Ítems N dynamics**: `BudgetItemsDynamicTest` (5 tests) prueba el contrato de servidor que
  sostiene el agregar/quitar: alta con N líneas genéricas, reemplazo completo al editar con recálculo
  de total, rechazo de guardar sin ítems (`items` `required|min:1`), presencia de
  `addRow()/removeRow()` **y de la definición `function budgetForm(config)`** en la página servida,
  y precarga de ítems en edición.
- **`B.1/B.2` Genérico sin regresión**: `StoreBudgetRequest`/`UpdateBudgetRequest`/`BudgetService`
  ya trataban ítems genéricos (`kind` ∈ `BudgetItemKind`); no se reescribieron.
- **`B.6` Laboratorio**: sin cambios (ya no era requisito de POST-F9 y no aparece en formulario,
  documento ni PDF).

### 3.3 Entorno / despliegue

- `docker/php/opcache.ini`: `validate_timestamps=1` para el entorno de desarrollo (bind mount) con
  comentario que explica el síntoma y la regla de producción.
- `docs/DEPLOYMENT.md`: sección nueva "OPcache y recarga de código" con el síntoma, la causa y la
  regla: en producción (`validate_timestamps=0`) cada despliegue **debe** reiniciar/cargar Graceful
  php-fpm.

## 4. Verificación

| Verificación | Resultado |
|---|---|
| `php artisan test` (suite completa SQLite) | **696 passed / 1885 assertions** |
| `php artisan test -c phpunit.integration.xml` (PostgreSQL) | **74 passed / 121 assertions** |
| `php artisan migrate:fresh --seed --force` | OK (exit 0); migraciones Budget `Ran` |
| `vendor/bin/pint --test` | **PASS — 537 files** |
| `php -l` (archivos tocados) | OK |
| Smoke HTTP real (`docs/tools/post-f9-smoke.php`) | **TODAS LAS COMPROBACIONES OK** |

Detalle del smoke (ejecutado contra nginx + php-fpm + PostgreSQL, con sesión real autenticada):

- **Equipment**: login → `/equipment/create` → POST (302) → `show` 200 → nº de serie e
  `internal_code` visibles → QR visible → enlace de descarga → PNG 200 `image/png` con firma
  binaria, `Content-Disposition: attachment; filename="equipo-EQ-…-QR.png"`, **token sin cambios**
  tras descargar, persistencia en el listado, **404** para equipo inexistente y **redirección al
  login** sin sesión. Sin `RouteNotFoundException` en ninguna respuesta.
- **Budget**: `/budgets/create` (cliente registrado o texto libre, fecha, vencimiento, condiciones de
  pago, ítems genéricos, componente Alpine cargado, sin "Ingreso de laboratorio") → POST 302 →
  `show` 200 (`PRESUPUESTO`, organización activa `IAM Manage IT`, ID, cliente, fecha, vencimiento,
  condiciones, 3 ítems genéricos, `TOTAL general 460.000`) → **sin columna/concepto "Equipo"** →
  PDF 200 `application/pdf` (23 KB, firma `%PDF-`) → `/budgets/{id}/edit` 200 con vencimiento,
  condiciones y los 3 ítems precargados.
- **Responsive**: `/budgets`, `/equipment`, `/specialists` con viewport responsive y scroll
  horizontal de tabla; sidebar con cajón móvil y botón de menú; documento de presupuesto con scroll
  controlado.

Herramienta reproducible: `SMOKE_BASE=http://iam-manage-it-nginx php docs/tools/post-f9-smoke.php`
(crea datos de prueba en el entorno local; no es parte de la suite automatizada).

## 5. Compatibilidad y datos

- **No se eliminó ningún dato**: no se hizo `DROP COLUMN`. `budgets.equipment_id`,
  `budget_items.equipment_id`, `budget_items.spare_part_id` y `laboratory_entry_id` se conservan; el
  formulario los expone como **opcionales** y el servicio mantiene su validación de dominio.
- `migrate:fresh --seed --force` se ejecutó **sobre la base local de desarrollo** porque el checklist
  lo exige; no afecta datos de producción.
- No se tocó la infraestructura más allá del `opcache.ini` del entorno de desarrollo y la
  documentación asociada.

## 6. Archivos relevantes

- `app/Http/Controllers/EquipmentQrDownloadController.php`
- `routes/modules/equipment.php` (ruta QR, binding `{equipment:ulid}`)
- `resources/views/equipment/show.blade.php` (botón Descargar QR)
- `tests/Feature/Equipment/EquipmentQrDownloadTest.php`
- `tests/Feature/Budget/BudgetItemsDynamicTest.php` (nuevo)
- `tests/Feature/Budget/BudgetDocumentTest.php`
- `resources/views/budgets/create.blade.php`, `resources/views/budgets/edit.blade.php`
  (`@push('scripts')`)
- `resources/views/budgets/_script.blade.php` (`budgetForm()` Alpine)
- `resources/views/budgets/_document.blade.php` (columnas exactas, sin "Equipo")
- `resources/views/budgets/document.blade.php` (`Referencia técnica:`)
- `app/Services/BudgetPdfService.php`
- `docker/php/opcache.ini`, `docs/DEPLOYMENT.md`
- `docs/tools/post-f9-smoke.php` (smoke HTTP real)

## 7. Pendientes / no bloqueantes

- `docs/tools/post-f9-smoke.php` crea registros de prueba en el entorno local al ejecutarse; queda
  como herramienta de validación, no como parte de la suite.
- El smoke se ejecutó con el usuario seed `admin@iam-manage-it.local` / `password`; no representa
  credenciales de producción.
- La carga de equipos de prueba queda en la base local; se pueden limpiar desde la UI (baja lógica).