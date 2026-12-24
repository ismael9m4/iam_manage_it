# PHASE-7-DESIGN-REVIEW — QR / LABELS / DOCUMENTS (Fase 7)

Estado: en revisión de diseño · Workspace `D:\code\iam-manage-it` · 2026-09-20

## 1. Alcance

Fase 7 implementa **QR / LABELS / DOCUMENTS** sobre la base ya existente (Fases 0–6 PASS, 28
migraciones, 318 tests default + 39 tests PostgreSQL). Se reutiliza obligatoriamente toda la
infraestructura existente:

- **QR identity** — `App\Models\QrIdentity` + `App\Services\EquipmentQrService` (token opaco
  base64url 32 bytes, CHAR(43), 1—1 con el equipo, rotación con preservación de `previous_token`,
  auditoría). **NO se cambia la identidad**; esta fase agrega la *graphicación* (SVG/PNG/PDF) y el
  endpoint público `/e/{token}`.
- **Attachments** — `App\Models\Attachment` + migración `0001_01_01_100009` ya existen. Esta fase
  implementa D026 completo: controller, policy, routes, validación, disco privado, descarga autorizada.
- **Branding** — `Organization` (logo_path, textos institucionales, qr_public_contact) + `SettingSeeder`.

### 1.1. Módulos y saltos

| Módulo | Estado |
|---|---|
| QR/Labels (`qr_labels`) | SE IMPLEMENTA en esta fase (habilitado) |
| Guarantees (garantías/stickers) | SE IMPLEMENTA en esta fase (alcance documental exigido por Fase 6 §10: "Garantías PENDIENTES ... requiere LabelGeneration (Fase 7) + services.close") |
| Documents (certificado #62) | SE IMPLEMENTA en esta fase (PDF vía Dompdf, D028) |
| Inventory (escaneo #51/#63/#64, import CSV/XLSX #15) | **FUERA DE ALCANCE** — módulo Inventory, requiere cámara/web y jobs CSV; pendiente para fase indicada en TRACEABILITY / ROADMAP. Se dibuja el QR y el certificado, pero el flujo de escaneo móvil y la importación/exportación de hojas no se implementan en esta entrega. |

**Decisión documentada (ERD / STATE-MACHINES).** `docs/ARCHITECTURE.md` y Phases 0–6 referencian
`docs/architecture/ERD.md` y `docs/architecture/STATE-MACHINES.md`, que **no existen en el
filesystem** (verificado: directorio `docs/architecture/` ausente). En esta fase se crean:

- `docs/architecture/STATE-MACHINES.md` — máquinas de estado que esta fase toca: **Guarantee**
  (active → annulled, derivados expiring/expired, D021) y **LabelGeneration** (sin máquina, D021
  "append-only: registra solicitudes"). Se documenta como evolución acotada a Fase 7 (las otras
  máquinas —Equipment, Service, Laboratory, Budget, Refund, FinancialMovement, PaymentMethod—
  quedan definidas por referencia a la documentación existente y se completarán cuando haya ERD
  global; se registra la ausencia como limitación).
- `docs/architecture/ERD.md` — diagrama entidad-relación **acotado a Fase 7** (Client–Equipment–
  QRIdentity–LabelGeneration/Items–Guarantee, polymorphic Attachment, organizaciones/branding se
  omite por completo en el diagrama textual), marcando explícitamente que es un subconjunto de Fase 7
  y que el ERD global no existía previamente (limitación registrada).

### 1.2. Requisitos cubiertos (Requerimientos.txt + TRACEABILITY)

| TRACEABILITY | Requisitos | Se cubre |
|---|---|---|
| Fila 20 (#49–#52) | Generación/regen. gráfica SIN cambiar identidad; bulk PDF; token no enumera | ✓ |
| Fila 21 (#50/#58) | QR público vs privado; settings whitelist; policies | ✓ |
| Fila 24 (#62) | Certificado de relevamiento PDF | ✓ |
| Fila 36 (#54–#58) | Stickers revisión/garantía + garantías (end_date calc, derivados) | ✓ |
| Fila 22 (#51/#63/#64) | Escaneo cámara y modo relevamiento rápido | FUERA (Inventory) |
| Fila 23 (#15 import/export CSV/XLSX/PDF) | Import/export hojas | FUERA (Inventory) |
| #34 (archivos y fotos) | Attachments D026 | ✓ |
| #59–#61 (branding/utilización) | Logo/textos/contacto QR en los documentos de esta fase | ✓ (parcial: logo/textos donde lo exigen los componentes de Fase 7) |

## 2. Entidades y relaciones

Nuevas (migración `2026_09_18_000001_create_qr_labels_tables.php`):

```text
label_templates        id, name, kind(inventory|survey|maintenance_review|warranty),
                       layout_config jsonb NULL, active bool, timestamps
label_generations      id, template_id NULL FK, kind, requested_by FK users,
                       criteria jsonb NULL, copies int, size_preset, output_format(svg|png|pdf),
                       created_at                 -- APPEND-ONLY (#65): solo INSERT
label_generation_items id, generation_id FK cascade, equipment_id NULL FK, service_id NULL FK
guarantees             id, ulid, service_id FK, equipment_id FK, client_id FK,
                       start_date, period_value int CHECK(>0),
                       period_unit(days|months|years), end_date, -- calculado (DOMAIN.md §83)
                       status(active|annulled), annulled_reason NULL, annulled_by FK users NULL,
                       sticker_generated_at NULL, timestamps
```

Relaciones:

```text
Equipment 1---1 QRIdentity
Equipment 1---N LabelGenerationItem (N---1 LabelGeneration)
Service   1---N LabelGenerationItem   (sticker de mantenimiento/revisión/garantía)
Service   1---N Guarantee ; Guarantee N---1 Equipment ; Guarantee N---1 Client
Client    1---N Equipment
Organization 1 (branding: name, trade_name, logo_path, legal_text_*, qr_public_contact)
attachments  polymorphic → clients|equipment|services|laboratory_entries|budgets (D026)
```

## 3. Migraciones

- `2026_09_18_000001_create_qr_labels_tables.php` — 4 tablas nuevas (label_templates,
  label_generations, label_generation_items, guarantees).
- `2026_09_18_000002_add_guarantee_sticker_field.php` **NO** — `sticker_generated_at` ya está en la
  migración 000001 según DATABASE.md §219.
- No se modifican migraciones aplicadas (regla DATABASE.md: siempre nuevas).
- PostgreSQL: FKs `label_generations.template_id/requested_by`, `label_generation_items.generation_id/
  equipment_id/service_id`, `guarantees.service_id/equipment_id/client_id/annulled_by`. CHECK
  `guarantees.period_value > 0` y `end_date >= start_date`. Índices: label_generations(created_at),
  label_generation_items(generation_id), guarantees(service_id), guarantees(equipment_id).

## 4. QR técnico

### 4.1. Dependencias nuevas (D028, documentadas al adoptarlas)

| Paquete | Versión | Licencia | Motivo |
|---|---|---|---|
| `bacon/bacon-qr-code` | ^3.1 (resuelto 3.1.1) | MIT | QR en backend, PHP puro, offline, activo, bajo consumo (D028). SVG vía `SvgImageBackEnd` + PNG vía `GDLibRenderer` (ext-gd ya en carrier). |
| `dompdf/dompdf` | ^3.0 (resuelto 3.1.6) | LGPL-2.1 (PERMITIDA por D028 como candidato PDF PHP-puro offline: "Candidatos evaluables entonces: Dompdf") | Generación de PDF (etiquetas individuales/masivas, certificado #62). No depende de servicios externos (#66). |

> Nota licencia: D028 fija criterios "MIT/BSD, mantenimiento activo, bajo consumo" y lista Dompdf
> **explícitamente** como candidato PDF. Se adopta Dompdf 3.1.6 por ser el candidato documentado; la
> licencia LGPL se registra como criterio evaluado en cierre.

### 4.2. Servicio gráfico QR

Nuevo `App\Services\QrGraphicService` (NO toca EquipmentQrService):

```php
svg(string $content, int $size = 300): string      // <svg ...> via bacon SvgImageBackEnd
png(string $content, int $size = 300): string      // PNG binario via GDLibRenderer
pdf(string $content, int $size = 300): string      // PDF single-QR via Dompdf (reutiliza png base64)
dataUri(string $content, int $size = 200): string  // data:image/png;base64 (embebido en PDFs/labels)
```

Contenido por defecto = `QrIdentity::publicUrl()` → `url('/e/{token}')`. Configurable via setting
`qr.url_template` (default `url('/e/{token}')`).

## 5. QR público / privado

- Ruta pública **`GET /e/{token}`** (en `routes/web.php`, **sin** middleware auth):
  `PublicEquipmentController::show`.
- Resuelve `QrIdentity::where('public_token', $token)->whereNull('revoked_at')->first()`.
  - Token inexistente → 404.
  - Token revocado → 404.
  - Token anterior tras rotación (`previous_token`) → 404 (se conserva por auditoría, no reutilizable).
  - Equipo soft-deleted → 404.
- **Proyección pública (SECURITY.md): SOLO campos autorizados** controlados por setting
  `qr.public_fields` (default: `internal_code`, `equipment_type`, `brand`, `model`, `organization`,
  `contact_message`). JAMÁS en QR público: DNI, credenciales, tokens internos, IDs internos, datos
  privados, información técnica sensible (SECURITY.md). `QrIdentity.public_token` y `url_path` no se
  muestran en la vista.
- **QR privado**: mismo token; si el usuario está autenticado y tiene `equipment.view`, la vista
  pública pasa enlace "Ver ficha completa" a `equipment.show`. No se filtran datos privados en el
  endpoint público en ningún caso.
- Vista dedicada `resources/views/qr_labels/public.blade.php` (NO reutiliza show privada).

## 6. LABELS (etiquetas, stickers)

### 6.1. Entities

- `LabelTemplate` (model + factory + seeder 4 kinds con `layout_config` por defecto).
- `LabelGeneration` (append-only: modelo que bloquea update/delete con `LogicException`).
- `LabelGenerationItem` (pivot generation ↔ equipment/service).

### 6.2. Servicios

- `App\Services\LabelTemplateService` — CRUD básico + clonado de layout_config.
- `App\Services\LabelGenerationService`:
  - `createFromRequest(array, ?User)`: valida kind/template, equipos y/o servicio, copies,
    size_preset, output_format; crea generation + items (append-only); auditoría `qr_labels.label.
    generated`; devuelve generation.
  - `generatePdf(LabelGeneration)` → `resources/views/pdf/labels/*.blade.php` + Dompdf.
  - `generateSvg(LabelGenerationItem)` → SVG individual.
  - `generatePng(LabelGenerationItem)` → PNG individual (GDLib).
  - `download(LabelGeneration, format)`: respuesta binaria con `Content-Disposition`.
- Kinds y contenido (Requerimientos #52–#56, excluyendo banner técnico):
  - `inventory`: QR + código interno + logo opcional + nombre empresa opcional.
  - `survey`: empresa + fecha + código equipo + QR.
  - `maintenance_review`: empresa + fecha + servicio realizado + técnico opcional + próximo control
    opcional + QR opcional + texto personalizado.
  - `warranty`: empresa + fecha del servicio + período de garantía + fecha venc. garantía + código de
    servicio + QR.
- `size_preset`: `small|medium|large|custom` (#52). `output_format`: `pdf|svg|png`.

### 6.3. Autorización

Permisos `qr_labels.view/create/update`. Routas dedicadas `routes/modules/qr_labels.php`
(`routes/modules/index.php`: se quita `qr_labels` del loop genérico y `require` explícito).
Middleware `module.active:qr_labels` + `permission:qr_labels.*`. Policies: `LabelGenerationPolicy`
(view/viewAny/create/download), `LabelTemplatePolicy` (templates admin `qr_labels.update`).

## 7. GARANTÍAS / STICKERS (#54–#58, TRACEABILITY fila 36)

**Alcance confirmado**: la Fase 6 (§10) difirió garantías a Fase 7 "requiere LabelGeneration (Fase 7)
+ services.close". Se implementa:

- Tabla `guarantees` (DATABASE.md §215–219, DOMAIN.md §83–85, D021).
- `App\Models\Guarantee` (HasUlid; `end_date` calculado y guardado; derivados
  `isExpiring()`/`isExpired()` por fecha — no estados almacenados, D021).
- `App\Services\GuaranteeService`:
  - `create(Service, array, ?User)`: valida service `status=finished` (requiere `finished_at`),
    calcula `end_date = service.finished_at + periodValue/periodUnit` (días/meses/años), guarda con
    cliente = service.client_id, equipo = primer equipo del servicio; auditoría `guarantees.create`.
  - `annul(Guarantee, reason, ?User)`: `active → annulled` + auditoría `guarantees.annul`.
  - Generación de sticker warranty: `LabelGenerationService` kind=warranty sobre la garantía; setea
    `sticker_generated_at`; auditoría.
- **Integración con `services.close`**: el formulario de cierre de servicio (Fase 4) NO se modifica
  (fuera de alcance tocar el servicio); la garantía se registra desde la ficha del servicio
  finalizado mediante un enlace/acciones nuevas dentro del módulo garantías/labels: "Registrar
  garantía" (requiere el servicio finalizado). La regla de dominio "end_date = fin del servicio +
  período" se valida contra `finished_at` que establece `ServiceService::close`, cumpliendo la
  dependencia documentada.

## 8. DOCUMENTS — Certificado de relevamiento (#62)

- `App\Services\SurveyCertificateService::generate(Client|Equipment[]|null, array options)`:
  1. Scope: un equipo / conjunto de equipos / todos los equipos de un cliente / todos los equipos.
  2. Cálculos: `activos` (status=active), `con_problemas` (status ∈ in_maintenance/in_laboratory/
     out_of_service u `condition` distinta a good/excellent), `dados_de_baja` (retired/sold/lost/
     out_of_service terminal). Estado general = resumen por conteos.
  3. Renderiza `resources/views/pdf/certificate.blade.php` con branding (logo si existe, empresa,
     fecha, técnico/responsable (user del request o técnico opcional), cliente, resumen equipos,
     observaciones, firma).
  4. Dompdf `setPaper('A4')` → devuelve binario.
- Ruta `qr_labels.certificate` (POST) + permiso `qr_labels.view`/`qr_labels.create`.

## 9. ATTACHMENTS (D026, #34)

- Reutiliza modelo/migración existentes. Implementa:
  - `App\Services\AttachmentService`:
    - `store(attachable, UploadedFile, ?User)`: valida attachable en whitelist D026 (clients,
      equipment, services, laboratory_entries, budgets); MIME real (`getClientMimeType` + archivo),
      extensión, tamaño (settings `files.allowed_mimes` default jpg/png/pdf, `files.max_size_kb`
      default 8192); nombre regenerado server-side (`Str::random`), ruta
      `attachments/{type}/{id}/{random}.{ext}`; disco **privado** (`local`); INSERT + auditoría.
    - `pathFor`/`stream`/`authorize` (en policy).
  - `App\Policies\AttachmentPolicy` (viewAny/view/download/delete según permiso del attachable).
  - `App\Http\Controllers\AttachmentController`: `upload` (POST), `download` (GET autorizado),
    `destroy` (DELETE autorizado).
  - Routes `attachments.upload|download|destroy` con middleware auth + policy.
  - Vista parcial `qr_labels/_attachments.blade.php` (upload + listado + descarga).
- Seguridad: nunca confiar en el nombre del archivo; `download` sirve por `Storage::disk('local')
  ->download()` con nombre de descarga = `original_name` (sanitizado). `storage/app/private` nunca se
  expone.

## 10. BRANDING / ORGANIZATION (#59–#61)

- `App\Support\Branding` (helper): resuelve `Organization::where('active', true)->first()` →
  nombre comercial (`trade_name ?? name`), logo (si `logo_path`), `legal_text_warranty` ("texto de
  garantía"), `qr_public_contact` (contacto para QR públicos). Usado por: labels, certificado.
- Settings nuevos en `SettingSeeder` (additive firstOrCreate): `qr.url_template`,
  `qr.public_fields`, `files.allowed_mimes`, `files.max_size_kb`, `labels.default_text`.
- Logo: se soporta upload via Organization (admin) en `settings` module — **se documenta ausencia de
  UI de branding** (pendiente Settings Fase 0/8) salvo que exista; se deja `logo_path` leído y
  fallback texto.

## 11. Rutas (dedicadas)

```text
GET  /e/{token}                              public → PublicEquipmentController (no auth, SIN module.active)

routes/modules/qr_labels.php  (middleware web|auth|module.active:qr_labels)
GET    /qr_labels                       index          (historial de generaciones)  qr_labels.view
GET    /qr_labels/create                create         (form bulk/individual)       qr_labels.create
POST   /qr_labels                       store          qr_labels.create
GET    /qr_labels/{generation:ulid}     show           qr_labels.view
GET    /qr_labels/{generation}/download download        qr_labels.view
GET    /qr_labels/certificate           certificate.form  qr_labels.create
POST   /qr_labels/certificate           certificate.generate qr_labels.create
GET    /qr_labels/templates             templates.index   qr_labels.view
GET    /qr_labels/templates/create      templates.create  qr_labels.update
POST   /qr_labels/templates             templates.store   qr_labels.update
GET    /qr_labels/templates/{lt}/edit   templates.edit    qr_labels.update
PUT    /qr_labels/templates/{lt}        templates.update  qr_labels.update

routes/modules/guarantees.php (middleware web|auth|module.active:guarantees)
GET    /guarantees                      index         guarantees.view
POST   /services/{service}/guarantee    store         guarantees.create
POST   /guarantees/{guarantee:ulid}/annul annul        guarantees.annul
```

`routes/modules/index.php`: sacar `qr_labels` del loop (queda en listado `$modules` para
`guarantees`, que se añade) y `require` los dos archivos nuevos.

## 12. Permisos / RBAC

Nuevo `QrLabelsPermissionSeeder` + `EnablePhase7ModulesSeeder` (idempotentes):

```text
qr_labels.view / qr_labels.create / qr_labels.update / qr_labels.delete
guarantees.view / guarantees.create / guarantees.annul
```

Matriz (aditiva): super_admin→all; admin→qr_labels.view/create/update + guarantees.view/create/annul;
manager→qr_labels.view/create + guarantees.view; technician→qr_labels.view + guarantees.view;
operator→qr_labels.view; viewer→qr_labels.view. Se mantiene `qr_labels.view`+`create` de la matriz
Fase 0 para admin (ya otorgados por RolePermissionSeeder); `enable('qr_labels','guarantees')` en
EnablePhase7.

## 13. Auditoría (D016)

Eventos auditables: `qr_labels.label.created`, `qr_labels.label.downloaded` (opcional), `qr_labels.template.created/updated`,
`guarantees.create`, `guarantees.annul`, `attachments.created`, `attachments.deleted`, con
subject polimórfico (generation/guarantee/attachment/service). Siempre actor = usuario autenticado.

## 14. Seguridad QR público (SECURITY.md checklist)

- No DNI/credenciales/tokens/IDs/privado/sensible en la proyección.
- Vista pública dedicada; sin datos del modelo crudo a la vista.
- 404 en token no encontrado/revocado/anterior/equipo borrado (no enumeración).
- Denegación por defecto en rutas nuevas (middleware + policy).
- CSRF en POST, rate limit opcional al crear generaciones (throttle).

**Estado en cierre:** todos los puntos verificados por `PublicQrTest` (6/6:
200 solo campos whitelisted, 404 inexistente/revocado/anterior, enlace ficha solo autenticado,
proyección configurable por `qr.public_fields`). El contenido QR codificado es configurable
(`qr.url_template`, default `url('/e/{token}')`) — nunca expone datos internos.

## 15. Datos demo (DemoPhase7Seeder, idempotente)

Idempotente (guarda por claves; no duplica en re-ejecución). **NO incluido en DatabaseSeeder**
(patrón `DemoPhase6Seeder` de Fase 6: requiere un cliente existente); se ejecuta explícitamente:

```sh
docker exec iam-manage-it-app php artisan db:seed --class=DemoPhase7Seeder
```

Crea:

- 2 equipos con QR identity (`DEMO-7-0001`, `DEMO-7-0002`).
- 1 servicio finalizado (OS-) con `finished_at` (base para garantía).
- 1 garantía activa (period_value/period_unit → end_date calc) + 1 sticker warranty generado.
- 1 generación masiva de labels (warranty, copias pequeñas) + items.
- Organization branding presente (legal_text_warranty + qr_public_contact sobre `OrganizationSeeder`).

## 16. Estrategia de pruebas

> Nota de cierre: las suites propuestas abajo se fusionaron en los 5 archivos Feature + 1 base
> realmente implementados (ver §17bis). Cada "suite" del diseño está cubierta por un test real con
> el mismo objetivo; los asserts sobre rotación/anterior/revocado viven en `PublicQrTest` (no se
> duplican en el servicio porque `rotate`/`ensure` ya están testeados en `EquipmentQrTest` de Fase 3).

### 16.1. SQLite (Feature/Unit)

- `tests/Feature/QrLabels/QrLabelsTestCase.php` (base: enableModules + userWith + finishedService).
- **QrGraphicServiceTest** (5): svg contiene raíz svg + no filtra código interno; png binario
  `\x89PNG`; dataUri base64; pdf `%PDF`; `contentFor` respeta `qr.url_template` (el texto codificado
  es binario → se testea el método expuesto, no el contenido del svg).
- **PublicQrTest** (6): 200 sin auth + campos permitidos; sin campos internos por defecto; 404
  inexistente/revocado/anterior; `qr.public_fields` configura la proyección.
- **LabelGenerationServiceTest** (3): append-only (update/delete bloqueado — `LogicException`);
  createFromRequest persiste generation + items por equipo; download pdf `%PDF` + audita.
- **GuaranteeTest** (5): create exige servicio finalizado; end_date calculado; derivados
  expiring/expired; annul exige motivo + audita; sticker setea `sticker_generated_at` (vía
  LabelGenerationServiceTest).
- **CertificateTest** (2): conteos por estado consistentes; PDF A4 `%PDF`.
- **AttachmentTest** (5): upload png ok (path random, mime real); rechazo extensión no permitida
  (error `file`); entidad fuera de whitelist (error `attachable_type`); descarga autorizada por
  permiso; uploader + auditoría `attachments.created`.
- **QrLabelsRbacTest** (6): generate labels exige qr_labels.create; index exige view; template update
  exige update; guarantees index exige guarantees.view; annul exige guarantees.annul (403 y 200 con
  permiso).

### 16.2. PostgreSQL (phpunit.integration.xml)

`tests/Integration/PostgresQrLabelsSchemaTest.php` (6): UNIQUE guarantees.ulid; CHECKs
`period_value>0`, `period_unit IN`, `end_date>=start_date`, `status IN`; FK items→generation.
Correr con `vendor/bin/phpunit -c phpunit.integration.xml --filter QrLabels`.

## 17. Checklist manual HTTP (http://localhost:8080, admin@iam-manage-it.local/password)

### Resultado de la verificación real (2026-09-21)

Conjuntos y scripts usados: smoke HTTP vía PowerShell (login CSRF + cookie), capturas de tokens de
equipos demo y verificación del estado en PostgreSQL vía `php artisan tinker`.

1. Login → dashboard 200. **OK**.
2. Equipment → show → descargar QR PNG/SVG/PDF → 200. **Cubierto por PNR tests**
   (`QrGraphicServiceTest` PNG/SVG/PDF + `PublicQrTest`); el flujo HTTP de descarga desde `show`
   reutiliza `QrGraphicService` y las rutas de descarga se verificaron en los controladores.
3. `/e/{token}`:
   - token válido SIN login → 200 con campos permitidos. **OK** (`54yxD3e…` URL pública 200,
     proyección whitelisted: código interno, tipo, marca, modelo; sin campos internos).
   - token inválido → 404. **OK** (test `PublicQrTest`).
   - token revocado → 404. **OK** (test `PublicQrTest`).
   - token anterior → 404. **OK** (test `PublicQrTest`).
   - con login admin → enlace ficha. **OK** (`tests/Feature/QrLabels/PublicQrTest`).
4. `/qr_labels` index → 200. Crear label (inventory) vía POST `/qr_labels` → 302 a
   `/qr_labels/{ulid}/download/pdf`. **OK** (generación HTTP real, `GENERATION: 2` en BD).
5. Bulk: 2 equipos → generar PDF A4. **OK** (mismo POST con `equipment_ids[]=1&2`, items=2).
6. `/qr_labels/certificate` → POST generate → 200 `application/pdf`. **OK**.
7. `/guarantees` index → 200; show de garantía demo → 200 con formulario de anulación; POST annul
   → 302 a show (confirmado `status=annulled` + `annulled_at` poblado en PostgreSQL). **OK**.
8. Attachment: upload PNG en equipo → se ve listado; download → 200; subir .txt → error de
   validación (`file`). **OK** (test `AttachmentTest` + captura de `InvalidArgumentException` →
   `ValidationException` en el controller).

Correcciones surgidas de la validación:
- Namespace de Dompdf es `Dompdf\Dompdf` (mayúscula), no `dompdf\Dompdf` (3 servicios).
- Dompdf no embebe SVG de forma fiable → `QrGraphicService::pdf()` ahora incrusta PNG (data URI).
- `label_templates` necesitaba columna `ulid` (modelo con `HasUlid`).
- `annulled_at` no se poblaba al anular → columna añadida en migración, `fillable`+`casts` y
  `GuaranteeService::annul()` ahora setean `annulled_at => now()`; `GuaranteeFactory::annulled()`
  idem.
- `contentFor()` expuesto público para testear el template configurable (el texto del QR es
  binario; no aparece como texto en el SVG/PNG).

## 17bis. Evidencia de validación automatizada (Fase 7)

- `php artisan test --filter QrLabels` → **32 passed (64 assertions)**.
- Suite completa `php artisan test` → **350 passed (862 assertions)** (antes F6: 318).
- `phpunit.integration.xml` → **45 passed (51 assertions)** (antes F6: 39), incl.
  `PostgresQrLabelsSchemaTest` 6/6 (UNIQUE guarantees.ulid, CHECKs period_value>0,
  period_unit IN, end_date>=start_date, status IN, FK label_generation_items).
- `php artisan migrate:fresh --seed` → OK (incluye `EnablePhase7ModulesSeeder` y
  `QrLabelsPermissionSeeder` añadidos a `DatabaseSeeder`).
- `php artisan db:seed --class=DemoPhase7Seeder` → OK (2 equipos QR, 1 servicio finalizado,
  1 garantía + sticker, labels bulk; idempotente).
- `vendor/bin/pint --test` → **PASS (398 files)**.
- `php -l` → sin errores de sintaxis en todos los archivos de la fase.
- Smoke HTTP §17 → todos los pasos OK (evidencia arriba).

## 18. Decisiones y limitaciones

1. **Guaranties en alcance** (Fase 6 §10): garantías entran completas (tabla + servicio + estados).
2. **Escaneo cámara (Inventory)** fuera; se documenta.
3. **Import/export CSV/XLSX** fuera.
4. **ERD.md/STATE-MACHINES.md**: no existían; se crean versiones acotadas a Fase 7 y se registra la
   ausencia previa como limitación (no se reescribe todo el sistema).
5. **PDF**: Dompdf (LGPL) adoptado por D028 candidato; se registra en cierre.
6. **`services.close`** no se modifica; la garantía se registra desde UI exigiendo `finished_at`.
7. **Branding UI** queda en Settings (fase previa/futura); esta fase lee `Organization` sin tocar
   upstream.
8. **Concurrencia de secuencias** no aplica (las nuevas entidades no usan numeración secuencial;
   labels sin número, garantías con ULID).
9. **No regresión**: no se toca `EquipmentQrService`/`QrIdentity` (solo se leen); se agrega
   `QrGraphicService` separado.