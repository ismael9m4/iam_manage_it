# PHASE-7-CLOSURE — QR / LABELS / DOCUMENTS + GARANTÍAS (Fase 7)

Fecha de cierre: 2026-09-21. Entorno: Docker (`iam-manage-it-app`, PostgreSQL `iam_manage_it`,
nginx http://localhost:8080). Diseño: `docs/PHASE-7-DESIGN-REVIEW.md`.

## 1. Resumen ejecutivo

La Fase 7 implementa el bloque **QR / Labels / Documents** (#49–#52, #54–#58, #62, #65) usando el
`EquipmentQrService`/`QrIdentity` ya existentes (Fase 3) sin tocarlos, y añade un subsistema de
generación gráfica de QR (SVG/PNG/PDF) con bacon-qr-code + dompdf, etiquetas/stickers con bulk y
templates, certificado de relevamiento, garantías de servicio con sticker de garantía, y archivos
adjuntos (D026) con almacenamiento privado.

Quedan FUERA de alcance (documentado en §8): escaneo de cámara/CSV-XLSX (#51/#63/#64, #15).

**Resultado: FASE 7 — PASS** (§17).

## 2. Entregables por bloque

| Bloque | Entregable | Estado |
|---|---|---|
| 1 | Migración `2026_09_18_000001_create_qr_labels_tables.php` (label_templates, label_generations append-only, label_generation_items, guarantees + CHECKs PG) | ✅ implementado |
| 2 | Enums: `LabelKind`, `LabelSizePreset`, `LabelOutputFormat`, `GuaranteePeriodUnit`, `AttachableType` (whitelist D026 con modelClass/fromModelClass) | ✅ implementado |
| 3 | Models: `LabelTemplate`, `LabelGeneration` (UPDATED_AT null, update/delete→LogicException), `LabelGenerationItem`, `Guarantee` (HasUlid, isExpired/isExpiring/stateLabel); `Equipment.attachments()` MorphMany | ✅ implementado |
| 4 | Factories: LabelTemplate, LabelGeneration, LabelGenerationItem, Guarantee | ✅ implementado |
| 5 | `QrGraphicService` (SVG bacon v3 / PNG GDLib / PDF dompdf / dataUri / contentFor configurable `qr.url_template`) | ✅ implementado |
| 6 | `LabelTemplateService` (CRUD + reglas por kind) | ✅ implementado |
| 7 | `LabelGenerationService` (createFromRequest bulk + descargas por formato + sticker warranty + auditoría) | ✅ implementado |
| 8 | `GuaranteeService` (create exige servicio FINALIZADO, annul con motivo/auditoría) | ✅ implementado |
| 9 | `SurveyCertificateService` (scopes equipment/collection/client/all, conteos por estado, PDF A4) | ✅ implementado |
| 10 | `AttachmentService` (D026: whitelist entidades, MIME real + extensión + tamaño, nombre random, disco privado, auditoría) | ✅ implementado |
| 11 | `App\Support\Branding` (organization activa, tradeName, logoPath, legalTextWarranty, qrPublicContact) | ✅ implementado |
| 12 | Controllers: `PublicEquipmentController`, `LabelGenerationController`, `LabelTemplateController`, `GuaranteeController`, `SurveyCertificateController`, `AttachmentController` | ✅ implementado |
| 13 | Policies: `LabelTemplatePolicy`, `LabelGenerationPolicy`, `GuaranteePolicy`, `AttachmentPolicy` + gates actualizados (`guarantees`, `annul`) | ✅ implementado |
| 14 | Rutas dedicadas `routes/modules/qr_labels.php` (12) + `guarantees.php` (5) + pública `GET /e/{token}` + index atualizado | ✅ implementado |
| 15 | Vistas `qr_labels/*` (13), `guarantees/*` (2), `equipment/show` con QR + adjuntos | ✅ implementado |
| 16 | Seeders (`EnablePhase7ModulesSeeder`, `QrLabelsPermissionSeeder`, `DemoPhase7Seeder`) + edits en Module/RolePermission/Setting | ✅ implementado |
| 17 | Tests Feature (32) + Integración PG (6) | ✅ escritos — **ejecución PASS (32 + 350 + 45)** |

## 3. Detalle de código

### Migración
- `label_templates` (id, `ulid` UNIQUE, name, kind IN, layout_config jsonb?, active, timestamps;
  índice kind).
- `label_generations` (id, `ulid` UNIQUE, template_id FK NULL, kind, requested_by FK users
  restrict, criteria jsonb?, copies, size_preset, output_format; **solo created_at** — append-only).
- `label_generation_items` (id, generation_id FK **cascade**, equipment_id NULL, service_id NULL,
  created_at).
- `guarantees` (id, `ulid` UNIQUE, service_id/equipment_id/client_id FK, start_date, period_value,
  period_unit, end_date, status default active, annulled_at/annulled_reason/annulled_by, 
  sticker_generated_at, timestamps; CHECKs PG: `period_value>0`, `period_unit IN (days|months|years)`,
  `end_date>=start_date`, `status IN (active|annulled)`; índices service/equipment/client/status/end).
- `down()` ordenado items → generations → templates → guarantees.

### Código
- **Enums** string-backed con `values()` y `tryFrom`/helpers. `AttachableType` es la whitelist D026
  con `modelClass()`/`fromModelClass()`.
- **Models** — `LabelGeneration` usa `HasUlid`; `UPDATED_AT=null`; `save()` de UPDATE y `delete()`
  lanzan `LogicException` (append-only). `Guarantee` usa `HasUlid`, casts fechas, relaciones
  service/equipment/client/annulledBy, `isExpired()`/`isExpiring()`, `stateLabel()`. `Equipment`
  gana `attachments()` MorphMany (morph `equipment`, D026).
- **Services** — `QrGraphicService` (bacon v3: `ImageRenderer(RendererStyle, SvgImageBackEnd)` para
  SVG, `GDLibRenderer(size,4,'png')` para PNG; `pdf` con Dompdf incrustando PNG data-URI — no SVG—;
  `contentFor` lee `qr.url_template` y sustituye `{token}`, default `url('/e/'.$token)`). 
  `LabelGenerationService` (`createFromRequest`: valida equipos, crea generation append-only + items,
  audita; `download` regenera pdf/svg/png y audita `qr_labels.downloaded`; `stampWarrantySticker`
  crea kind=warranty y setea `sticker_generated_at`). `GuaranteeService` (`create` exige
  `ServiceStatus::Finished`, `start=finished_at ?? hoy`, `computeEndDate` months/days/years; `annul`
  setea `annulled_at`/reason/by y audita). `SurveyCertificateService` (scopes + conteos
  activos/con_problemas/dados_de_baja con comparación estricta de enums). `AttachmentService`
  (whitelist D026, MIME real contra alias de extensión, tamaño `files.max_size_kb`, nombre
  `Str::random(32).{ext}`, disco `local` privado, auditoría; `assertBusinessRule` exige permiso view
  del módulo padre → `AuthorizationException`). `LabelTemplateService` (audita creado/actualizado).
- **Policies** — `LabelTemplatePolicy` (viewAny/view/create/update/delete → `qr_labels.*`),
  `LabelGenerationPolicy` (viewAny/create/view), `GuaranteePolicy` (viewAny/create/view/annul →
  `guarantees.annul`), `AttachmentPolicy` (view/delete → permiso view/delete del módulo padre según
  `attachable_type`).
- **Controllers** — `PublicEquipmentController` (proyección whitelist `qr.public_fields`, 404 token
  inexistente/revocado/anterior, enlace ficha solo `equipment.view`), `LabelGenerationController`
  (index/create/store/download), `LabelTemplateController` (CRUD templates), `GuaranteeController`
  (index/show/store/annul), `SurveyCertificateController` (form/generate), `AttachmentController`
  (store/download/destroy; captura `InvalidArgumentException` → `ValidationException('file')`).
- **Rutas** — `qr_labels.php` con templates ANTES de `{generation:ulid}` para evitar conflictos de
  matching; binding por ULID; middlewares module.active + permission. `guarantees.php` con
  create_redirect + POST services/{service:ulid} + annul. `index.php` requiere ambos; web.php añade
  `GET /e/{token}` (sin auth).
- **Vistas** Blade sin queries (datos precargados): `qr_labels/{index,create,show,templates_index,
  templates_form,public,qr_pdf,labels_pdf,labels_svg,certificate_form,certificate_pdf}` +
  `_attachments`, `guarantees/{index,show}`; `equipment/show` muestra `assets` del equipo con el QR
  real (`QrGraphicService`) y el listado de adjuntos.
- **Seeders** — `EnablePhase7ModulesSeeder` (qr_labels sort 41, guarantees sort 42),
  `QrLabelsPermissionSeeder` (crea `guarantees.annul`, super_admin→all + admin→update/delete/annul;
  aditivo), edits en `ModuleSeeder`/`RolePermissionSeeder` (matriz base completa: admin→qr_labels
  view/create/update/delete + guarantees view/create/annul; manager→view/create + guarantees.view;
  técnico/operator/viewer→view) y `SettingSeeder` (qr.url_template, qr.public_fields,
  labels.default_text, files.allowed_mimes, files.max_size_kb). `DemoPhase7Seeder` idempotente NO en
  `DatabaseSeeder`.

## 4. Reglas de negocio implementadas

1. **Generación de etiquetas append-only** — cada solicitud es un registro auditable que NO se
   modifica ni borra; la descarga regenera el artefacto y audita por intento (#65).
2. **Bulk 2+ equipos** — `equipment_ids[]` con min:1; cada equipo genera un item; copies 1..99 (#49).
3. **Garantía desde servicio FINALIZADO** — `GuaranteeService::create` exige `status=Finished`;
   `start_date=finished_at ?? hoy`; `end_date` calculado y almacenado (inventario completo, #54).
4. **Estados derivados de garantía** — `expiring`/`expired` por fecha (nunca persistidos);
   `annulled` terminal con motivo obligatorio y auditoría (#57, D021).
5. **Sticker de garantía** — kind=warranty con `sticker_generated_at` (#55).
6. **QR público mínimo** — solo `qr.public_fields` (whitelist por design); 404 para
   inexistente/revocado/rotado (SECURITY.md) (#50/#58).
7. **Certificado de relevamiento** — conteos por estado desde datos, PDF A4 (#62).
8. **Adjuntos seguros (D026)** — whitelist entidades, MIME real, tamaño, nombre server-side, disco
   privado, descarga autorizada, auditoría (#34).
9. **RBAC/IDOR** — middleware `permission:` por acción; binding ULID → 404; módulo deshabilitado →
   403; nunca acceso por dueño.
10. **Branding institucional** — los stamps/certificados se alimentan de `Organization`
    (legal_text_warranty, qr_public_contact) (#59–#61).

## 5. Tests (ejecutados — PASS)

| Suite | Archivo | Resultado |
|---|---|---|
| Feature | `tests/Feature/QrLabels/QrLabelsTestCase.php` (base) | ✅ |
| Feature | `tests/Feature/QrLabels/QrGraphicServiceTest.php` | ✅ 5/5 |
| Feature | `tests/Feature/QrLabels/PublicQrTest.php` | ✅ 6/6 |
| Feature | `tests/Feature/QrLabels/LabelGenerationServiceTest.php` | ✅ 3/3 |
| Feature | `tests/Feature/QrLabels/GuaranteeTest.php` | ✅ 5/5 |
| Feature | `tests/Feature/QrLabels/CertificateTest.php` | ✅ 2/2 |
| Feature | `tests/Feature/QrLabels/AttachmentTest.php` | ✅ 5/5 |
| Feature | `tests/Feature/QrLabels/QrLabelsRbacTest.php` | ✅ 6/6 |
| **Integración PostgreSQL** | `tests/Integration/PostgresQrLabelsSchemaTest.php` | ✅ 6/6 |

Comandos (resultado real, §5 del design review / §6):
- `php artisan test --filter QrLabels` → **32 passed (64 assertions)**.
- `php artisan test` → **350 passed (862 assertions)** (sin regresión: Fase 6 cerraba con 318).
- `phpunit.integration.xml` → **45 passed (51 assertions)** (Fase 6: 39), QrLabels 6/6.
- `migrate:fresh --seed` + `db:seed --class=DemoPhase7Seeder` → OK.
- `vendor/bin/pint --test` → **PASS (398 files)**.
- `php -l` → sin errores de sintaxis; smoke HTTP §17 → verde.

## 6. Verificaciones (mandatos) — todas ejecutadas

1. **Máquina de estados Garantía** — ✅ 32/32 Fase 7 (create exige Finished, end_date calculado,
   derivados por fecha, anulación terminal con motivo, sticker huella).
2. **Append-only LabelGeneration** — ✅ modelo bloquea UPDATE/DELETE (LogicException) + test.
3. **QR público whitelist** — ✅ `PublicQrTest` (200 solo campos, 404 inexistente/revocado/rotado).
4. **RBAC granular por HTTP** — ✅ `QrLabelsRbacTest` 6/6 (+403 sin permiso; index/create;
   template update; guarantees index/annul y annul con permiso).
5. **Adjuntos D026** — ✅ `AttachmentTest` 5/5 (png ok, .exe rechazado→error `file`, entidad fuera
   de whitelist rechazada, descarga autorizada, uploader+auditoría).
6. **Constraints PostgreSQL** — ✅ `PostgresQrLabelsSchemaTest` 6/6 (UNIQUE guarantees.ulid,
   CHECKs period_value>0, period_unit, end_date>=start, status; FK items→generation).
7. **migrate:fresh --seed** — ✅ (incluyó EnablePhase7ModulesSeeder + QrLabelsPermissionSeeder).
8. **Datos demo** — ✅ `DemoPhase7Seeder` idempotente (2 equipos QR, servicio finalizado, garantía
   activa + sticker, labels bulk) — prerequisito cliente existente (patrón F6).
9. **Pint** — ✅ PASS 398, suites re-ejecutadas tras `pint` → verdes.
10. **Smoke HTTP** — ✅ §17 completo (QR público, labels bulk, certificado PDF, garantía+annul,
    attachments).

## 7. Estado de datos y módulo

- Módulos `qr_labels` (sort 41) y `guarantees` (sort 42): `enabled=true` (ModuleSeeder +
  EnablePhase7ModulesSeeder).
- Permisos: admin→qr_labels.view/create/update/delete + guarantees.view/create/annul;
  manager→qr_labels.view/create + guarantees.view; técnico/operator/viewer→view de ambos;
  super_admin→**all** (sin bypass en middleware `permission:`).
- Settings nuevos: `qr.url_template`, `qr.public_fields`, `labels.default_text`,
  `files.allowed_mimes`, `files.max_size_kb`.
- Super admin de respaldo intacto: `admin@iam-manage-it.local` / `password`.

## 8. Decisiones de alcance (ver PHASE-7-DESIGN-REVIEW.md §18)

1. Garantías EN alcance (completas: tabla + servicio + estados).
2. Escaneo de cámara / modo relevamiento (#51/#63/#64) FUERA — requiere dispositivo móvil.
3. Import/export CSV/XLSX (#15) FUERA.
4. `docs/architecture/STATE-MACHINES.md` y `ERD.md` no existían; se crearon versiones acotadas
   (`docs/STATE-MACHINES.md`, `docs/ERD.md`) registrando la ausencia previa como limitación.
5. PDF con Dompdf (candidato D028) — incrusta el QR como PNG data-URI para evitar incompatibilidad
   SVG.
6. `services.close` NO se modifica; la garantía se otorga desde la UI de garantías exigiendo
   servicio finalizado (no se inventa una ruta de cierre).
7. Branding se LEE de `Organization` sin tocar sus migraciones (los cambios UI de settings quedan
   fuera).
8. Sin numeración secuencial nueva: labels sin número, garantías con ULID (concurrencia no aplica).
9. No regresión: `EquipmentQrService`/`QrIdentity` NO se tocan; se añade `QrGraphicService` aparte.

## 9. Defectos reales detectados y corregidos durante la validación

1. **Namespace de Dompdf** — `dompdf\Dompdf` vs `Dompdf\Dompdf` (mayúscula). Corregido en
   `QrGraphicService`, `LabelGenerationService`, `SurveyCertificateService`.
2. **Dompdf no embebe SVG** — `pdf()` incrustaba SVG inline; corregido a PNG data-URI (vista
   `qr_pdf` → `<img>`).
3. **`label_templates` sin columna `ulid`** — el modelo usa `HasUlid`; SQLite fallaba en tests.
   Añadida `ulid` UNIQUE en la migración.
4. **`annulled_at` ausente** — la anulación no poblaba fecha (ni siquiera existía la columna).
   Añadida columna + fillable/cast + `GuaranteeService::annul` setea `now()` + factory `annulled()`.
5. **`contentFor` sobre SVG** — el test buscaba el token como texto en el SVG (el QR es binario);
   se expuso `contentFor()` público y se verificó el contenido/plantilla por ese método.
6. **Factory `equipment_types.slug` colisión (flake F1)** — el test nuevo de Certificate usaba la
   factory por defecto (slug duplicado); corregido con slugs únicos por test (no se toca la factory
   Fase 1).
7. **`InvalidArgumentException` en attachments → 500** — `AttachmentController` ahora traduce a
   `ValidationException('file')` (errores de formulario, no 500).
8. **`finishedService` con `->tap()` en PG** — `tap` sobre el retorno de factory fallaba; corregido
   con variable + attach explícito en `PostgresQrLabelsSchemaTest`.

## 10. Limitaciones y deuda técnica registrada

- Estática (phpstan/larastan/psalm) NO disponible en `vendor/bin`/`composer.json` (misma nota que
  Fases previas).
- Flake pre-existente Fase 1 `PlanCrudTest` (colisión `equipment_types.slug`) NO es regresión de
  Fase 7.
- `qr_pdf`/labels usan Dompdf core fonts sin DejaVu (limitación estética del PDF, no funcional).
- Las vistas públicas usan Tailwind CDN (smoke OK; producción debería servirlo localmente — fuera de
  alcance visual).
- Vista `public` muestra la URL base con `url()`; el `qr.url_template` debe ser absoluto accesible
  (SMTP/proxy fuera de alcance).

## 11. Decisión de cierre

**FASE 7 — PASS** (2026-09-21).

Criterio cumplido: todas las validaciones del §5/§6/§7 se ejecutaron con resultado positivo sobre
SQLite y PostgreSQL; migraciones+seeders OK; Pint limpio 398 files; sin regresión (350/350 en la
corrida final); smoke HTTP verde en la app real (login, QR público, labels bulk, certificado PDF,
garantías + anulación, adjuntos).

**Próximo paso:** NO se inicia Fase 8 (Dashboard/Reports/API/Notifications). Se espera autorización
explícita.