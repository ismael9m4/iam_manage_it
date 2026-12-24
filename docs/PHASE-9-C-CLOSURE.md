# PHASE-9-C-CLOSURE — Afiliaciones: número de afiliado DNI/CUIT

Fecha de cierre: 2026-09-24. Entorno: Docker (`iam-manage-it-app`, PostgreSQL `iam_manage_it`,
nginx http://localhost:8080). Diseño: `docs/PHASE-9-C-DESIGN-REVIEW.md` (F9-C-D01..D10), decisiones
registradas en `docs/DECISIONS.md` (D042–D051).

## 1. Resumen ejecutivo

Implementado **F9-C completo**: `affiliation_number` queda definido como el **documento vigente del
titular** (`clients.type`: persona → DNI, empresa → CUIT), normalizado y validado, con columnas y
reglas nuevas (`affiliations.document_type`), sincronización automática transaccional y auditada ante
cambios de DNI/CUIT del cliente, máscara de documentos en UI y API, y redacción en `audit_logs`.
Validado integralmente: **503 tests SQLite (1297 assertions) PASS**, **63 tests PG integration PASS**,
**Pint PASS (497 files)**, `migrate:fresh --seed` OK y smoke HTTP real sobre PostgreSQL (13 checks +
12 assertions DB) PASS.

**Resultado: F9-C — PASS.**

## 2. Alcance autorizado vs implementado

Las decisiones D01–D10 quedaron aprobadas y se implementan en su totalidad (código + migración + tests
+ UI + API + auditoría + doc). Nada de F9-A/E/F se toca; F9-B/F9-D cerradas quedan intactas.

## 3. Decisiones implementadas (DECISIONS.md D042–D051)

| DR | DECISIONS | Decisión | Implementación |
|---|---|---|---|
| F9-C-D01 | D042 | Fuente del tipo de titular = `clients.type` (person→DNI, company→CUIT) | `AffiliationService::resolveDocument` (solo `person\|company`) |
| F9-C-D02 | D043 | `affiliation_number` = documento **SÍNCRONO** del cliente (no snapshot) | modelo `Client::updated` → `syncClientDocuments`; controlador transaccional |
| F9-C-D03 | D044 | DNI: solo dígitos, 7 u 8 | `DocumentNormalizer::isValidDni` + `regex:/^\d{7,8}$/` en requests |
| F9-C-D04 | D045 | CUIT: entrada con/sin guiones, almacenado plano; estructura 11 dígitos + prefijo, **sin checksum AFIP** | `normalizeCuit` + `isValidCuit` (prefijos 20/23/24/27/30/33/34) |
| F9-C-D05 | D046 | Persona con DNI+CUIT puede elegir documento en el alta | selector enmascarado (Alpine) + `document_type` persistente (se conserva) |
| F9-C-D06 | D047 | **Sin** UNIQUE global sobre `affiliation_number`: multi-afiliación legítima | sin índices únicos nuevos |
| F9-C-D07 | D048 | Bloquear afiliación si falta el documento requerido | `resolveDocument` lanza `ValidationException` con mensaje en `document_type` |
| F9-C-D08 | D049 | Sync automático transaccional y auditable al modificar dni/cuit | hook de modelo + `syncClientDocuments` + audit `affiliations.affiliation.document_synced` |
| F9-C-D09 | D050 | Máscara en UI/API (primeros 2 + `*` + último 1) y redacción en auditoría | `DocumentNormalizer::mask`, `ClientResource`/`AffiliationResource`, vistas, `AuditLogger` |
| F9-C-D10 | D051 | Solo `person\|company`; tercer tipo rechazado | `Rule::in(['person','company'])` (ya D024) reafirmado + tests |

## 4. Modelo de datos

Migración aditiva `2026_09_24_000001_add_document_type_to_affiliations_table`:

- `affiliations.document_type` (`dni\|cuit`, nullable): conserva la elección D05 (D01 dice que la
  fuente es el cliente; la columna no la re-deriva).
- SQLite comparte esquema (column nullable); **PostgreSQL** aplica las restricciones reales:
  `ALTER COLUMN document_type SET NOT NULL` — válido porque la BD está vacía (sin backfill) — +
  `CHECK (document_type IN ('dni','cuit'))` + índice `(client_id, document_type)`.
- Sin cambio a `affiliation_number` (ya existente, `string` nullable, `$fillable`); su nueva semántica
  no requiere alter de columna → 100 % aditivo y compatible con SQLite/PG y con la API existente.

## 5. Normalización y validación

`app/Services/DocumentNormalizer.php` (estático, unit-testable):

- `digits()`: elimina guiones, puntos, espacios (CUIT `30-71111111-4`→`30711111114`).
- `normalizeDni()`: 7–8 dígitos → string plano; en otro caso `null`.
- `normalizeCuit()`: 11 dígitos con prefijo válido → string plano; en otro caso `null`.
- `isValidDni()` / `isValidCuit()`: validez estructural (sin checksum AFIP, D045).
- `mask()`: primeros 2 + `*` del medio + último 1 (`20123456`→`20*****6`, `30711111114`→`30********4`).

Aplicado en:

- `Client` mutators `setDniAttribute`/`setCuitAttribute`: cualquier escritura (incl. factories/tests)
  persiste normalizado.
- `StoreClientRequest`/`UpdateClientRequest`: `prepareForValidation` normaliza antes de validar;
  DNI `regex:/^\d{7,8}$/`, CUIT `isValidCuit`; `withValidator` exige CUIT para empresa y DNI *o* CUIT
  para persona (D048). `UpdateClientRequest` solo mergea la clave si viene en el request (no pisa
  valores vigentes en ediciones parciales).
- `StoreAffiliationRequest`: `affiliation_number => ['prohibited']` (no se puede cargar texto libre)
  y `document_type => ['nullable', Rule::in(['dni','cuit'])]`.

## 6. Resolución del documento (`resolveDocument`, D042/D046/D048)

- **Empresa** → CUIT obligatorio: si no lo tiene, 422 `document_type` "El cliente empresa no tiene CUIT…";
  si el operador elige otro documento, 422 "Para empresas el documento de afiliación es CUIT.".
- **Persona** → sin preferencia usa DNI; si elige CUIT y lo tiene, CUIT; si elige un documento que no
  tiene (o no tiene ninguno), 422 con mensaje claro. Preferencia explícita ≠ invento: es la elección D05.
- El número guardado SIEMPRE es el documento del cliente en ese momento.

## 7. Sincronía (D043/D049)

- `Client::updated` (hook de modelo) → `AffiliationService::syncClientDocuments($client)`: por cada
  afiliación con `document_type` definido, si su `affiliation_number` difiere del documento vigente
  correspondiente (CUIT→`client.cuit`, DNI→`client.dni`) la actualiza y audita
  `affiliations.affiliation.document_synced`.
- Idempotente: si no cambió, no toca nada (y `updated` no se dispara si no hay cambios sucios).
- Cubre **cualquier** vía de escritura (web, API futura, factories, tests), no solo el controlador.
- `ClientController::update` envuelve la operación en `DB::transaction` (un solo commit: o se actualiza
  el cliente con sus afiliaciones, o nada).
- Verificado: cambiar el DNI sincroniza SOLO las afiliaciones `dni` (1 `document_synced`); la de `cuit`
  queda intacta.

## 8. UI y máscaras (D050)

- **Alta de afiliación** (`affiliations/create`): sin input libre de número; selector de documento
  enmascarado por cliente seleccionado (Alpine; server-side determinista), hidden `document_type` con
  valor efectivo. El número siempre es el del cliente.
- `affiliations/show`: título sin número; fila **Documento** con `DNI|CUIT` + máscara.
- `affiliations/index`: nueva columna **Documento** enmascarado (colspan ajustado a 6).
- `clients/index|show`: `dni/cuit` mostrados con rótulo `DNI`/`CUIT` y enmascarados.

## 9. API (D050)

- `ClientResource` y `AffiliationResource` serializan `dni`/`cuit`/`affiliation_number` **enmascarados**
  + `document_type` nuevo. Un `GET /api/v1/clients/{ulid}` jamás devuelve el documento completo.
- Búsqueda index de clientes con fallback por dígitos: `or` sobre `digitLike` para que
  `?q=30-71111111` encuentre `30711111114` (normalización en el request, no letra suelta).
- Sin cambios de contrato estructural (campo ya expuesto).

## 10. Auditoría / privacidad (D050)

- `AuditLogger::$sensitivePatterns` corregido (`' dni'`→`'dni'`) y ampliado con `cuit`, `tax_id`,
  `affiliation_number`: esas claves se persisten como `[REDACTED]` en `values_before`/`values_after`
  (registros futuros; compatible con el append-only existente).
- `clients.client.created/updated` no dejan el documento del cliente en claro; el `document_synced`
  tampoco deja el número anterior/nuevo.

## 11. Búsquedas / reportes (sin regresión)

- `GlobalSearchService` añade fallback por dígitos sobre dni/cuit y muestra el documento **enmascarado**
  en los resultados (test `test_search_does_not_leak_full_document`).
- Reportes/exports/PDF/dashboard NO leen `affiliation_number` ni muestran documentos nuevos: sin cambio
  de comportamiento (§17 del DR confirmado).

## 12. Tests

Nuevos:

- `tests/Unit/DocumentNormalizerTest.php` (7): normalización DNI/CUIT, validez estructural, máscara.
- `tests/Feature/Phase1/AffiliationDocumentTest.php` (24): alta persona→DNI, empresa→CUIT, persona con
  ambos eligiendo, multi-afiliación permitida (sin UNIQUE), bloqueos por documento faltante
  (persona/empresa), normalización en store, sync DNI, sync transaccional auditada, redacción de
  auditoría, máscaras en vistas, factory coherente con el cliente, endpoint bloquea cliente sin
  documento, tercer tipo rechazado.
- `tests/Feature/Api/ApiDocumentMaskingTest.php` (5): API enmascara `dni`/`cuit`/`affiliation_number`
  sin fuga del documento completo; guest 401; RBAC 403.
- `tests/Integration/PostgresFase9CSchemaTest.php` (3): `document_type` presente en PG, `NOT NULL` +
  CHECK `dni|cuit` aplicado (INSERT inválido → 23514), índice `(client_id, document_type)`.
- `tests/Feature/Search/GlobalSearchTest.php::test_search_does_not_leak_full_document` (nuevo).

Fixtures actualizados: `ClientCrudTest`/`ClientCountryTest` (dni/cuit), `AffiliationFactory`
(computed `document_type` + `affiliation_number` coherentes), `PostgresSchemaTest` (inserts con
`document_type`).

## 13. Validación realizada (todos PASS)

| # | Validación | Comando | Resultado |
|---|---|---|---|
| 1 | Suite SQLite completa | `php artisan test` | **503 tests · 1297 assertions PASS** |
| 2 | Integración PostgreSQL | `vendor/bin/phpunit -c phpunit.integration.xml` | **63 tests · 103 assertions PASS** |
| 3 | Estilo Pint | `vendor/bin/pint --test` | **PASS, 497 files** (11 issues nuevos resueltos con `vendor/bin/pint`) |
| 4 | PHP syntax | lint 23 archivos en contenedor (PHP 8.4.25) | **ALL_OK** |
| 5 | Migración + seed reales PG | `php artisan migrate:fresh --seed --force` | ✅ sin errores; `document_type` presente con NOT NULL + CHECK en PG |
| 6 | Smoke HTTP real (artisan serve 8090 + curl + postgres) | script retirado tras correr | **13 checks PASS**: login, alta persona (DNI `20.123.456`→`20123456`), alta empresa (CUIT `30-71111111-4`→`30711111114`), afiliaciones DNI/CUIT con máscara en show, persona con ambos eligiendo CUIT, cambio de DNI sincroniza solo la afiliación DNI, API enmascara; + **12 assertions DB**: normalización, sync (`20987654` / `27123456789`), un único `document_synced` para la afiliación DNI, 0 para la de CUIT, `[REDACTED]` en `clients.client.created/updated` y en `document_synced` |

## 14. Defectos detectados y corregidos durante la validación

1. **Bug latente pre-existente en `affiliations/show`**: `AffiliationStatusHistory` castea
   `from_status`/`to_status` a enum y la vista llamaba `AffiliationStatus::from($history->from_status)`
   → `TypeError` (500) al renderizar el historial. Ningún test anterior renderizaba esa sección.
   Corregido con acceso null-safe directo (`$history->from_status?->label() ?? '—'`).
2. **Pruebas mal formuladas (mías)**: DNI de 7 dígitos usado como "inválido" (`'2012345'` es válido);
   máscara esperada mal escrita (`'12****6'`→`'12****7'`, CUIT `'30*******4'`→`'30********4'`);
   tests de sync vía `$client->update()` sin el hook — resuelto con el hook de modelo (D043) y
   el test ahora prueba el camino real.
3. **Smoke vía curl**: `-X POST` + `-L` re-POSTea al destino del redirect → 405. Evitado usando
   `-d` (POST implícito) + `_method=PUT`.

## 15. Fuera de alcance / estado

- Checksum módulo 11 (AFIP) del CUIT: NO (D045 lo deja explícito, sin requisito).
- F9-A/E/F: NO. F9-B/F9-D: intactas. Tercer tipo de cliente/organización: NO (D051/D024).
- Backfill: BD vacía → no aplica; entornos reales con datos → intervención manual (§14 DR).
- Índice único parcial (`WHERE status='active'`): NO se adoptó (D047, multi-afiliación).

**Próximo paso: NO se implementan más bloques de Fase 9 sin nueva autorización explícita. (DETENTE)**