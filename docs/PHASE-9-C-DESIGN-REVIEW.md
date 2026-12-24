# PHASE-9-C-DESIGN-REVIEW — Número de afiliado (DNI / CUIT)

Fecha: 2026-09-24 · Estado: EN ANÁLISIS (sin implementación). Ejecución de SOLO LECTURA: no se modificó
código, base de datos, migraciones, seeders, tests, views, rutas ni documentación previa (solo se
crea este documento).

## 1. Objetivo

Determinar con evidencia qué significa y cómo debería implementarse el requisito:

> "El número de afiliado debe ser DNI o CUIT dependiendo de la empresa/tipo correspondiente."

Sin inventar la regla de negocio: este documento compila la evidencia existente (documentación
normativa, código real y datos), identifica qué está definido y qué no, y deja explícitas las
decisiones pendientes. F9-C NO se implementa; F9-A/B/D ya cerradas no se tocan; F9-E/F fuera de alcance.

## 2. Fuentes consultadas

**Documentación / normativa:**
- `Requerimientos.txt` (§6, §8, §9, §10, §11, §12, §59 — leído directo).
- `docs/PHASE-9-DESIGN-REVIEW.md` (§3.3, §7, §11, §19, §21#6, §25).
- `docs/PHASE-9-A-CLOSURE.md`, `docs/PHASE-9-F9B-F9D-CLOSURE.md`, `docs/PHASE-1-CLOSURE.md`,
  `docs/PHASE-8-DESIGN-REVIEW.md`, `docs/INITIAL-AUDIT.md`.
- `docs/DOMAIN.md`, `docs/DATABASE.md`, `docs/DECISIONS.md` (D007, D017, D022, D023, D024, D034–D041),
  `docs/ARCHITECTURE.md`, `docs/TRACEABILITY.md`, `docs/MODULES.md`, `docs/SECURITY.md`,
  `docs/TESTING.md`, `docs/API.md`, `docs/OPS.md`.
- `tasks/ROADMAP.md`, `tasks/00-analysis.md`, `tasks/02-clients-affiliations-finance.md`, `README.md`, `AGENTS.md`.

**Código real (inspección directa):**
- `app/Models/Affiliation.php`, `app/Services/AffiliationService.php`, `app/Services/AffiliationCoverage.php`,
  `app/Http/Controllers/AffiliationController.php`, `app/Http/Requests/StoreAffiliationRequest.php`,
  `app/Http/Requests/ChangeAffiliationStatusRequest.php`, `app/Policies/AffiliationPolicy.php`,
  `database/migrations/2026_08_28_000004_create_affiliations_table.php`, `database/factories/AffiliationFactory.php`.
- `app/Models/Client.php`, `app/Models/Organization.php`, `app/Models/Supplier.php`, `app/Models/Specialist.php`,
  `app/Enums/ClientType.php`, `database/migrations/2026_08_28_000001_create_clients_table.php`,
  `database/migrations/0001_01_01_100000_create_organizations_table.php`, `database/factories/ClientFactory.php`,
  `app/Http/Requests/StoreClientRequest.php`, `app/Http/Requests/UpdateClientRequest.php`,
  `app/Http/Requests/StoreSpecialistRequest.php`, `app/Http/Requests/StoreSupplierRequest.php`.
- `app/Services/AuditLogger.php`, `app/Services/GlobalSearchService.php`,
  `app/Services/Reports/ReportService.php`, `app/Http/Resources/Api/{ClientResource,AffiliationResource}.php`,
  `app/Http/Controllers/Api/AffiliationController.php`, `routes/modules/affiliations.php`, `routes/api.php`,
  `resources/views/affiliations/{index,create,show}.blade.php`, `resources/views/clients/{index,show,create,edit}.blade.php`,
  `tests/Feature/Api/ResourceApiTest.php`, `tests/Feature/Search/GlobalSearchTest.php`.
- `database/seeders/{DatabaseSeeder,ModuleSeeder,RolePermissionSeeder,PlanSeeder}.php`.

**Datos:** consultas SQL de SOLO LECTURA sobre PostgreSQL real (`iam_manage_it`), vía `docker exec`,
2026-09-24 (resultados en §13).

## 3. Estado actual

Comprobado en esta ejecución (no se asumió la documentación):

| # | Afirmación | Estado real verificado |
|---|---|---|
| 1 | `affiliations.affiliation_number` existe | ✅ `string('affiliation_number')->nullable()` (migración 0004:34); en `$fillable` (Affiliation.php:33) |
| 2 | Sin UNIQUE, sin auto-generación, sin secuencia | ✅ columna sin unique; ningún uso de `document_sequences` ni generación para esta columna |
| 3 | Pass-through en servicio | ✅ `AffiliationService.php:42` `'affiliation_number' => $validated['affiliation_number'] ?? null`; rule `['nullable','string','max:255']` (:136) |
| 4 | API GET expone el campo | ✅ `AffiliationResource.php:20`; rutas `routes/api.php:50-53` (GET index/show) |
| 5 | UI web: input libre opcional en alta; título en show | ✅ `affiliations/create.blade.php:50-53` ("N.º de afiliación", sin `*`); `affiliations/show.blade.php:3` (título fallback) |
| 6 | NO se muestra en index ni se busca | ✅ `affiliations/index.blade.php` (sin columna); `AffiliationController::index` filtra por cliente/plan/estado, no por número |
| 7 | `clients` ya tiene `dni` + `cuit` (strings, indexados, NO únicos) | ✅ migración clients:26-27, índices :62-64; `Client.php:29-30`; ambos `nullable` |
| 8 | `clients.type` solo person\|company (D024) | ✅ modelo + enum `ClientType` (persona/empresa); NO existe tipo organización en código |
| 9 | `organizations` = prestadora (no es "empresa cliente") | ✅ `Organization.php` (`tax_id` nullable unique); DOMAIN.md:7; DECISIONS.md D024 |
| 10 | Las afiliaciones son INMUTABLES tras el alta (solo cambia `status`) | ✅ no hay ruta update/edit ni `UpdateAffiliationRequest`; `routes/modules/affiliations.php` solo `/create`, `/store`, `/show`, `PATCH /status` |
| 11 | Sin seeding/demo de afiliaciones | ✅ no existe `AffiliationSeeder`; grep en seeders sin coincidencias; `DB` vacía de afiliaciones (§13) |
| 12 | Sin tests que usen `affiliation_number` | ✅ grep `affiliation_number` en `tests/` sin coincidencias |

## 4. Modelo de dominio actual

- **Client**: "Persona, empresa u organización que recibe servicios y/o contrata afiliaciones"
  (DOMAIN.md:11); en código un solo agregado `clients.type ∈ {person, company}` con campos
  separados por tipo y DNI/CUIT compartidos (D024; DECISIONS.md:202; INITIAL-AUDIT.md:236).
  Relación `Client 1---N Affiliation` (DOMAIN.md:136) — el cliente puede tener **varias** afiliaciones.
- **Affiliation**: contrato histórico entre Client y Plan (DOMAIN.md:23-25; D022/D023). Solo estados
  contractuales. `monthly_amount` se congela al contratar. Campos: client, plan, fechas, status,
  cobro, `affiliation_number` (libre), notes (migración 0004).
- **Plan / PlanItem**: límites por tipo de equipo; sin noción de persona/empresa.
- **Organization** (prestadora): branding/numeración/documentos; `tax_id` (no `cuit`); NO participa
  en la afiliación (DOMAIN.md:7; migración organizations).
- **Specialist**: `dni` propio (string, opcional; views DNI) — otro uso del término DNI, ajeno a F9-C.
- **Supplier**: `tax_id` "CUIT / Tax ID" (views `spare_parts/suppliers/*`) — otro uso de CUIT, ajeno a F9-C.

Titular de la afiliación = el **Client** (client_id FK). No hay "empresa patrocinadora" ni
"titular" separado en `affiliations`.

## 5. Semántica actual de `affiliation_number`

- Único campo, `string` **nullable**, sin formato, sin máximo semántico (`max:255`), sin UNIQUE,
  sin generación, sin secuencia, sin normalización.
- Solo se captura en el alta (input libre, opcional) y se muestra como fallback del título en `show`
  (`Afiliación #{{ affiliation_number ?: id }}`).
- **No tiene peso de dominio**: no participa en cobertura, cobros, finanzas, búsqueda global,
  reportes ni unicidad. Es un campo patrimonial librado al operador.
- La palabra "número de afiliado" **no aparece** en Requerimientos.txt (§8/§11 no la listan); el
  campo proviene del esquema inicial y quedó como text-free sin contrato.

## 6. Evidencia sobre DNI/CUIT

Búsqueda exhaustiva `DNI|CUIT|CUIL|dni|cuit|document|tax_id|identification|national_id` en
migraciones, models, services, controllers, requests, views, seeders, factories, tests y docs —
coincidencias relevantes:

| Fuente | Campo/uso | Naturaleza |
|---|---|---|
| `Requerimientos.txt` §6 | Persona: "DNI" en datos mínimos; "CUIT opcional" para persona | **Normativa** (datos mínimos del CLIENTE) |
| `Requerimientos.txt` §6 | Empresa: "CUIT" | **Normativa** (datos mínimos del CLIENTE) |
| `Requerimientos.txt` §59 | Empresa prestadora: "CUIT opcional" | **Normativa** (prestadora → `organizations.tax_id` en código) |
| `Requerimientos.txt` | "número de afiliado" como regla DNI/CUIT | **NO EXISTE** en el documento |
| `Requerimientos.txt` §622 | Especialista: "DNI" | Normalmente normativa (entes propia); ajeno a afiliación |
| `clients` migración/modelo | `dni`, `cuit` (nullable, indexados, NO únicos) | Dato técnico de identificación del cliente |
| `ClientFactory.php:23/43` | person→`dni` 8 dígitos; company→`cuit` `30-########-#` | Convención interna de fixtures (no normativa) |
| `tests/Feature/Api/ResourceApiTest.php:46` | `cuit` = `30-71111111-4` | Fixture de test (formato `30-XXXXXXXX-X`) |
| `tests/Feature/Search/GlobalSearchTest.php:23-24` | empresa con cuit, dni null | Fixture de test |
| `organizations.tax_id` (migración) | prestadora, nullable, **unique** | Datos técnicos (identificador fiscal de la prestadora) |
| `suppliers.tax_id`, `specialists.dni` | "CUIT / Tax ID", "DNI" | Otros agregados con su propio documento |
| `Store/UpdateClientRequest` | `dni`/`cuit`: `nullable string max:20` — **sin formato, sin checksum, sin required, sin regla por tipo** | Estado actual de validación (sub-valida, gap ya señalado en DR §6.6 y cierre F9B-F9D §8) |
| `AuditLogger.php:14` | patrón `' dni'` (con espacio) en lista sensible | Riesgo de redacción: la clave literal `dni` NO lo matchea | 

Conclusión de evidencia: DNI y CUIT existen **como identificadores del cliente** (§6) y como
atributos de otras entidades; **jamás** como regla de numeración de la afiliación. La única lectura
soportada por el modelo es "cliente persona → DNI; cliente empresa → CUIT", que es una inferencia de
dominio coherente (ya anotada en DR §7.2 como INCIERTO), NO un requisito escrito.

## 7. Regla de negocio determinada

**NO determinada de forma normativa.** Estado de la cuestión:

- La frase "El número de afiliado debe ser DNI o CUIT dependiendo de la empresa/tipo correspondiente"
  proviene de la autorización del producto (hamada F9-C) y su eco en `PHASE-9-DESIGN-REVIEW.md:18`
  ("DNI / CUIT según tipo de cliente") y §7.3 opción C. No existe en `Requerimientos.txt`.
- La regla que SÍ es derivable de forma inequívoca del modelo actual es:

  > `affiliation_number = documento del titular`, donde titular = Client, y el documento se elige por
  > `clients.type`: **person → DNI**, **company → CUIT**.

  Fundamentos: (a) §6 RFQ asocia DNI a persona y CUIT a empresa; (b) la afiliación pertenece a
  `client_id` y no existe otro titular/empresa patrocinadora; (c) D024 consolida la clasificación
  persona/empresa en `clients.type`; (d) ClientFactory y fixtures usan esa convención.

- **Salvedad normativa**: no se ha escrito "el número de la afiliación DEBE ser ese documento".
  Esta ejecución NO decide la regla: la deja formulada con su evidencia y pendiente de confirmación
  (F9-C-D01), porque de su forma exacta dependen unicidad, nullabilidad y sincronía (§11/§12/§14).

## 8. Empresa / tipo que determina el identificador

"Empresa/tipo" tiene una sola dimensión realizable en el modelo actual: **`clients.type`** (`person | company`).

| Lectura posible | ¿Existe en el modelo? | Corte |
|---|---|---|
| Tipo de Client (persona/empresa) | ✅ `clients.type` (D024) | Es LA dimensión determinista |
| Tipo de Company (entities `companies`) | ❌ no existe tabla `companies` (D024 unificó en clients) | No aplica |
| Tipo de Organization (prestadora) | ❌ organizaciones no participan en afiliación (DOMAIN.md:7) | No aplica |
| Tipo de Plan | ❌ plan solo describe límites por tipo de equipo (§9/§10) | Sin evidencia |
| Tipo de Affiliation | ❌ no existe columna tipo en affiliations | Sin evidencia |
| "Organización" como tipo de cliente | ⚠️ §6 RFQ menciona "Organización", pero el código solo implementa person/company | Gap doc↔código (ya señalado en INITIAL-AUDIT.md:137,157; DR tabla §4) |

Nota: "Una empresa" en §12 RFQ (equipos asociados a "una empresa") se refiere a una empresa-cliente
(`clients.type=company`), no a `organizations`. Si el negocio confirmara un tercer tipo legítimo de
cliente, la regla DNI/CUIT **no** tiene un documento normativo asociado y requeriría definición.

## 9. Formato DNI

- **Sin convención formal.** No hay normalización, regex, helper ni doc que defina DNI.
- Evidencia de formato implícito: `ClientFactory.php:23` `fake()->numerify('########')` = **8 dígitos,
  sin puntos ni guiones, string**. Request clientes `max:20`; specialists `max:32` (misma clave, sin norma).
- No hay campo `document_type` en ningún lado; DNI no tiene checksum.
- No se toca ni se impone formato aquí. Estado: **DNI FORMAT — DECISIÓN PENDIENTE** (F9-C-D03).

## 10. Formato CUIT

- **Sin convención formal ni checksum.** Evidencia implícita:
  `ClientFactory.php:43` `30-########-#` y `tests/.../ResourceApiTest.php:46` `30-71111111-4`
  → formato **`XX-XXXXXXXX-X` con guiones, 11 dígitos + 2 guiones** (en strings).
  `organizations.tax_id` y `suppliers.tax_id` son strings libres `max:50` (sin formato).
- Requests clientes/suppliers: `nullable string max:20/max:50`, **sin checksum ni regex**.
- **Requisito documentado de checksum: NO existe.** Los fixtures incluso producen CUITs con dígito
  verificador no garantizado (`fake()`).
- Separación solicitada:
  - *Requisito documentado*: ninguno (formato y validez de CUIT no están definidos como requisito).
  - *Recomendación técnica* (solo si se confirma que CUIT = documento de la afiliación): validar
    checksum módulo 11 (AFIP) y normalizar (con o sin guiones) a convención única. Es recomendable
    porque un CUIT inválido rompería la semántica del "número de afiliado"; su adopción es una
    decisión (F9-C-D04), separada del requisito actual.

## 11. Modelo de datos propuesto

Opciones consideradas (ninguna elegida; todas requieren F9-C-D01/D05):

| Opción | Descripción | Dominio | DB | Validación | Queries/Uniqueness | Reporting | API | Compat/backfill |
|---|---|---|---|---|---|---|---|---|
| **A. Mantener manual opcional** (estado actual) | campo libre `nullable` | no modela el requisito | sin cambio | `nullable string max:255` (hoy) | sin unique, sin búsqueda | sin uso | campo expuesto tal cual | 100 % | 
| **B. Auto-derivado del cliente (snapshot al alta)** | `affiliation_number = client.dni/cuit` según `clients.type`, almacenado al crear | coherente con "DD", titular=client | sin columna nueva | require dni/cuit del cliente (o null) + formato | unique PARCIAL nullable opcional | OK | campo ya existe | requiere decisión de null + sync |
| **C. Derivar en lectura (sin persistir)** | no escribir el campo; exponer `client.dni/cuit` al leer (show/index/API) | mismo dominio; elimina redundancia | columna sobrante en desuso | misma que cliente | UNIQUE natural = unique de clientes (no existe) | OK | resource cambia fuente | requiere retirar/dejar columna |
| **D. `document_type` + separar** | `affiliations.document_type (dni|cuit)` + reutilizar/escribir el número | explícito pero duplica datos del cliente | columna(s) NUEVA(s) | formato por tipo | unique por tipo opcional | columnas por tipo | superficie API + | duplica fuente de verdad |
| **E. Secuencial vía `document_sequences`** (AF-) | numera la afiliación como sistema | **contradice el requisito** "debe ser DNI o CUIT" | sin columna nueva | n/a | unique fácil | OK | n/a | n/a |

Observaciones de compatibilidad que condicionan la elección:
- `Affiliation` es **inmutable** tras el alta (sin update route): si se elige B, el snapshot queda
  congelado; si el cliente cambia DNI/CUIT luego, el número NO se actualiza (coherente con el patrón
  `monthly_amount` D023, pero debe confirmarse la sincronía → F9-C-D02/D09).
- Opción D crearía una fuente duplicada vs `clients.dni/cuit` ya existentes → riesgo de divergencia.
- La opción E contradice literalmente "El número de afiliado DEBE ser DNI o CUIT".

## 12. Unicidad e índices

Preguntas obligatorias y estado evidencial:

| Pregunta | Evidencia | Estado |
|---|---|---|
| ¿DNI único global (clientes)? | `clients.dni` indexado pero **no UNIQUE**; §6 RFQ no lo exige | Sin decisión |
| ¿CUIT único global (clientes)? | idem: indexado, no UNIQUE | Sin decisión |
| ¿`affiliation_number` único? | hoy sin UNIQUE; DR §11/§19 anota "UNIQUE requiere backfill de duplicados" | Sin decisión |
| ¿Mismo DNI en diferentes "companies"? | un DNI pertenece a un cliente; con el modelo actual la cross-company no existe (organizations no está en la afiliación); duplicar clientes con el mismo DNI es posible hoy | N/A parcial |
| ¿Mismo CUIT en distintas afiliaciones? | el mismo cliente puede tener **varias** afiliaciones (Client 1--N Affiliation, sin regla de una-única-activa) → el mismo documento se repetiría legítimamente en 2 afiliaciones si se impone UNIQUE por fila | Determinante: **UNIQUE por fila bloquearía planes múltiples** a menos que se defina (a) unique por `(documento) WHERE status='active'` (partial), (b) unique por cliente, o (c) regla nueva "una afiliación activa por cliente" |
| ¿Unicidad depende de company/affiliation type? | no hay tipo de afiliación; company = clientes company | N/A |
| ¿NULOS permitidos? | cliente y número hoy opcionales; §6 exige DNI para persona y CUIT para empresa SOLO en datos mínimos (la UI sub-valida: gap DR §6.6 / F9B-F9D §21#5) | Sin decisión |

Nada se crea. Recomendación técnica (enmarcada como decisión): si se elige B y se quiere unique,
usar **índice único parcial sobre el valor normalizado `WHERE affiliation_number IS NOT NULL`** (y,
si la regla "una afiliación activa" no se adopta, solo sobre `status='active'` para permitir planes
múltiples históricos). Patrón PG ya usado en el proyecto (cuotas membresía, D013).

## 13. Datos existentes

Consultas de SOLO LECTURA sobre PG real (2026-09-24, `iam_manage_it`):

| Consulta | Resultado |
|---|---|
| afiliaciones totales / con número / nulas / nros distintos | **0 / 0 / 0 / 0** |
| afiliaciones agrupadas por status | vacío |
| afiliaciones duplicadas por `affiliation_number` | vacío |
| clientes con más de una afiliación | vacío |
| distribución de longitudes / primeros caracteres / muestra de `affiliation_number` | vacío |
| clientes por tipo | vacío |
| clientes persona con dni / empresa con cuit / dnni duplicados / cuit duplicados / persona con dni+cuit | vacío |
| specialists con dni | vacío (0) |
| suppliers con tax_id | vacío (0) |
| usuarios | **1 (admin)** |

Estado de datos: la base actual **no contiene afiliaciones ni clientes** (solo el usuario admin del
seeder). Por tanto: (a) no hay valores reales de `affiliation_number` que analizar; (b) no hay
duplicados ni inconsistentes que migrar en este entorno; (c) no hay evidencia empírica de formato.

## 14. Estrategia de migración / backfill

- En el entorno actual (BD vacía) **no se requiere backfill** para F9-C.
- Para entornos con datos reales (este no los tiene), se documenta:
  - La distinción DNI (7–8 dígitos) vs CUIT (11 dígitos) **no es fiable** por longitud/patrón para
    clasificación automática (un DNI de 8 dígitos = un CUIT truncado, números ambivalentes según
    normalización de guiones). Como los `clients.dni/cuit` ya clasifican el documento del titular y
    la afiliación apunta a `client_id`, la clasificación NO debería inferirse del texto de
    `affiliation_number` sino del **tipo del cliente** (siempre que el cliente tenga su documento).
  - Si existieran filas con `affiliation_number` discordante vs el documento del cliente:
    **intervención manual** (no backfill automático) o re-derivación bajo decisión humana.
  - Registros sin documento de cliente (dni/cuit nulos): no derivables → decisión de nullabilidad
    (F9-C-D07).

## 15. UI propuesta

Estado actual de la UI: `affiliations/create.blade.php:50-53` input libre "N.º de afiliación" sin
`*` ni ayuda; `affiliations/show.blade.php:3` usa el número solo como fallback del título; el index
no lo muestra. No existe edición de afiliación.

Comportamientos posibles (según el modelo elegido en F9-C):
- **B (auto-derivado)/C (derivado)**: ocultar el input manual; mostrar **label dinámico** según el
  cliente seleccionado: al elegir el cliente (x-data ya usado en el form, `create.blade.php:5`),
  mostrar "DNI" si persona o "CUIT" si empresa, con el documento del cliente prefiliado/solo lectura
  (o derivado en servidor) + ayuda contextual ("Documento del titular registrado").
- **A (manual)**: agregar al menos ayuda contextual y validación de formato básica (decidida).
- **D (document_type)**: selector DNI/CUIT + número, con validación por tipo.
Según lo que decida el negocio; si se confirma el requisito "DEBE ser DNI o CUIT", la opción
manual enmascarada sin validación no satisface el requisito.

## 16. API impact

- `AffiliationResource.php:20` ya serializa `affiliation_number`; `ClientResource.php:26-27` expone
  `dni`/`cuit`. La API es solo lectura para afiliaciones (`routes/api.php:50-53`): index (filtros
  status/client) y show por ULID.
- Si `affiliation_number` pasa a contener un documento real:
  - el campo ya existe en el contrato (compatibilidad de forma OK), pero **sube la sensibilidad** de
    `/api/v1/affiliations` (de un texto patrimonial a un dato identificatorio, actualmente sin
    enmascarar).
  - No hay write-API de afiliaciones → no hay request a cambiar.
  - Documentación: `docs/API.md`/PHASE-8-DESIGN-REVIEW §198-200 no lista campos puntuales; actualizar
    semántica si se decide B/D.
  - Filtros/búsquedas por número: hoy no existen en API; decidir si se agregan (impacta saneado de
    exponer DNI como parámetro de búsqueda).

## 17. Reports / exports impact

- `ReportService::clients()` usa `client->dni ?: $client->cuit` en la columna "Documento" y busca por
  dni/cuit en su filtro `q` (ReportService.php:142-143,154) — **independiente** de `affiliation_number`.
- **No hay** reporte que lea `affiliation_number` (grep en ReportService: 0 coincidencias); tampoco en
  PDFs (certificado de relevamiento solo usa `client->displayName()`) ni exports CSV.
- Cambiar la semántica de `affiliation_number` **no rompe** reportes/exports/dashboard/búsqueda
  actuales. La búsqueda global tampoco indexa afiliaciones (GlobalSearchService).
- Impacto indirecto: si el número pasa a mostrarse en listados, el reporte NO la incluye hoy; decidir
  si se agrega (y con qué enmascaramiento, §18).

## 18. Security / privacy impact

- **Almacenamiento**: `clients.dni/cuit`, `affiliations.affiliation_number`, `specialists.dni`,
  `suppliers.tax_id` son columnas en texto plano; `organizations.tax_id` idem. Sin cifrado ni
  enmascarado en este dominio.
- **Visualización**: `clients/index|show` muestran `dni ?: cuit` **completos** sin máscara
  (`clients/show.blade.php:24`, `clients/index.blade.php:48`); `specialists/*` y `suppliers/*` idem.
- **API**: `ClientResource` y `AffiliationResource` exponen los campos completos.
- **Búsquedas**: `LIKE` sobre dni/cuit (scopeSearch de Client, GlobalSearchService:46-47,
  ReportService:142-143) — el DNI funciona como término de búsqueda en listados.
- **Auditoría (hallazgo)**: `AuditLogger` filtra por subcadena de `$sensitivePatterns`
  (AuditLogger.php:88-104). La lista incluye `' dni'` con **espacio inicial** (:14), por lo que la
  clave literal `dni` NO se redacta (`str_contains('dni',' dni')` = false); `cuit`, `tax_id` y
  `affiliation_number` NO están en la lista. `AffiliationService::create` audita
  `valuesAfter: getAttributes()` (:52) → si el número devuelve un DNI/CUIT, el documento completo
  quedaría **en `audit_logs.values_after` en claro**.
- **QR público**: DNI/CUIT ya excluidos por diseño (D007/D017; SEGURITY.md QR público; no impacto).
- Controles de acceso: ver por permiso `affiliations.view`/`clients.view` (sin ownership de datos);
  los listados de afiliaciones no muestran hoy el número.
- Recomendación (a decidir, NO aplicada): agregar a `AuditLogger::$sensitivePatterns` las claves
  `dni`, `cuit`, `tax_id`, `affiliation_number` (y corregir el patrón `' dni'` por `'dni'`); evaluar
  máscara parcial (ej. `30-XXXX-XXXX-X`) en listados/API. Impacto: cambiar la redacción altera
  registros de auditoría FUTUROS (compatible), pero debe confirmarse si es requisito o recomendación.

## 19. Tests requeridos

Identificados para la futura implementación (NO escritos):

- **Unit**
  - normalización de documento (DNI/CUIT: quitar guiones/puntos, validar dígitos);
  - checksum CUIT módulo 11 (afip) si se adopta; clasificación por tipo de cliente (si hace falta
    para backfill); resolución `affiliation_number` desde `Client` (`person→dni`, `company→cuit`).
- **Feature**
  - alta de afiliación para cliente persona → número = DNI del cliente;
  - alta para cliente empresa → número = CUIT del cliente;
  - cliente sin documento (null) → comportamiento decidido (null/error);
  - input manual (si se elige A) invalid / formato inválido / largo;
  - duplicidad según regla elegida (misma persona 2 afiliaciones; número repetido);
  - show/index reflejan el número según el modelo decidido.
- **RBAC** — sin permiso nuevo: cubrir que `affiliations.create/view/update` siguen gobernando el
  acceso (sin regresión) y que la derivación no abre un bypass.
- **PostgreSQL**
  - unique parcial (si aplica) `WHERE affiliation_number IS NOT NULL`/`status='active'` según decisión;
  - CHECK de `document_type IN (dni,cuit)` si se elige D; migración idempotente y `migrate:fresh --seed`.
- **Regresión**
  - `AffiliationTest`/`AffiliationStatusTest` existentes (sin tocar `affiliation_number`);
  - `ClientCrudTest` (dni/cuit intactos), GlobalSearch, reports clientes (`Documento`),
    `ResourceApiTest` (AffiliationResource serializa el campo), búsqueda de afiliaciones (no romper).

## 20. Compatibilidad

- Aditiva/neutral: opción B no requiere columna nueva; C deja la columna en desuso; D agrega
  columnas nuevas (sin renombrar `affiliation_number` → compatible con datos y SQLite/PG).
- `affiliation_number` ya está en `$fillable` y en el resource → cambiar el valor que se persiste no
  rompe serialización.
- No hay UNIQUE actual → agregarlos es aditivo (sin backfill en esta BD vacía; con datos reales,
  requiere el análisis de §14).
- `AuditLogger` redacción: sóol comienza a aplicarse a registros nuevos.
- `migrate:fresh --seed` debe seguir OK (patrón de fases previas; sin tocar seeders hoy).

## 21. Decisiones pendientes

No se marca ninguna opción como decidida: las fuentes no la respaldan unívocamente.

| ID | Pregunta | Opciones | Evidencia existente | Recomendación técnica | Impacto |
|---|---|---|---|---|---|
| F9-C-D01 | ¿La fuente normativa del tipo DNI/CUIT es `clients.type`? | (a) person→DNI / company→CUIT; (b) otro criterio | §6 RFQ; D024; ClientFactory; DR §7.2 | lectura (a) es la única determinista | toda la implementación |
| F9-C-D02 | Semántica de `affiliation_number`: ¿auto-derivar (B/C) o manual (A)? | A manual · B snapshot al alta · C derivación en lectura · D document_type · E secuencial | DR §7.3; inmutableidad de la afiliación; el requisito dice "debe ser DNI o CUIT" | B (coherente con D023); E contradice el requisito | DB, UI, API |
| F9-C-D03 | Formato DNI | 8 dígitos plano · con puntos · 7-9 dígitos · validación | ClientFactory 8 dígitos; requests `max:20` | normalizar a dígitos plano + `min/max:7,8` de país | validación, normalización |
| F9-C-D04 | Formato CUIT + checksum | `XX-XXXXXXXX-X` con guiones · 11 dígitos plano · validar dígito verif. (mód 11) | ClientFactory/fixtures con guiones; sin requisito de checksum; fixtures incluso inválidos | validar mód 11 como recomendación (separada del requisito) | validez de datos |
| F9-C-D05 | Persona con "CUIT opcional" (§6): ¿número = DNI siempre, o CUIT si existe? | DNI preferente · priorizar cualquier documento presente | §6 lista DNI primero y CUIT opcional | DNI preferente salvo indicación | regla de resolución |
| F9-C-D06 | Unicidad | global por fila · partial por activa · por cliente · ninguna · empresa-tipo | multi-afiliación legítima (Client 1--N); dni/cuit no únicos hoy | unique parcial `WHERE status='active'` SI se exige número único | índice, backfill |
| F9-C-D07 | Cliente sin DNI/CUIT: ¿alta de afiliación sin número, bloquear, o generar? | permitir null · requerir documento del cliente | §6 exige el doc en datos mínimos, pero UI sub-valida (gap F9-B); hoy nullable | dependiente de alinear los obligatorios §6 (decisión F9-B +21#5) | nullabilidad |
| F9-C-D08 | Sincronía tras alta (afiliación inmutable): ¿snapshot congelado o re-derivar si el cliente edita su documento? | congelado (patrón D023) · sin sincronía | no hay update route; D023 congela price | congelado | comportamiento |
| F9-C-D09 | ¿Aplicar redacción de dni/cuit/tax_id/affiliation_number en auditoría y máscaras? | sí (recomendado) · no | hallazgo §18 (`' dni'` no matchea `dni`; cuit/number fuera de lista) | sí, redacción en `AuditLogger` + evaluar máscara en listados/API | privacidad |
| F9-C-D10 | ¿Tercer tipo de cliente "Organización" (§6) entra en F9-C? | no (fuera de D024) · sí (nuevo modelo) | §6 lista Organización; código solo person/company; INITIAL-AUDIT D-pend. 24 | NO (bloque F separado) | clasificación |

## 22. Riesgos

1. **Implementar una regla inventada**: si se codifica DNI/CUIT sin confirmar F9-C-D01/D02, se
   materializa un requisito no escrito (riesgo ya señalado en DR §20.5).
2. **UNIQUE por fila bloqueando planes múltiples**: imponer unicidad global de `affiliation_number`
   sin considerar la multi-afiliación legítima del mismo cliente (hoy permitida) genera falsos
   positivos/imposibilidad de alta.
3. **Doble fuente y divergencia**: opción D (duplicar doc en affiliations) crea divergencia con
   `clients.dni/cuit` al no existir update de afiliación.
4. **Datos poco fiables en entornos reales**: clasificación DNI/CUIT por texto cuando solo existe el
   número (backfill) es ambigua → intervención manual requerida; en esta BD vacía no aplica.
5. **Exposición de documentos**: al volverse el número un documento real, la API y auditoría lo
   exponen (ClientResource/AffiliationResource/AuditLogger) → riesgo de privacidad sin redacción.
6. **Contradicción con numeración del sistema**: la secuencia `document_sequences` (D017) sugiere
   que algún día se numeren las afiliaciones; el requisito DNI/CUIT choca con esa dirección si se
   eligiera E.

## 23. Acceptance criteria propuestos

(Solo si se confirman las decisiones; NO ejecutados.)
1. Al crear una afiliación, `affiliation_number` queda igual al documento del titular del cliente
   (DNI para persona, CUIT para empresa) o explícitamente null según la decisión de nullabilidad.
2. Validación de formato (según D03/D04) rechaza documentos inválidos en la futura UI/request.
3. La unicidad (si aplica) respeta la multi-afiliación legítima (partial/única-activa) y se valida
   en SQLite + PG.
4. La API sigue serializando el campo y (si se decide) con la redacción/máscara acordada.
5. Reportes, búsqueda global y PDFs existentes no cambian de comportamiento.
6. `AuditLogger` redacta dni/cuit/tax_id/affiliation_number en registros nuevos (si se confirma D09).
7. Suite global sin regresión (470 SQLite / 60 PG base + nuevos), Pint PASS, `migrate:fresh --seed` OK.

## 24. Out of scope

- Implementación de F9-C (requiere autorización posterior).
- F9-E (agenda), F9-F (red): NO. F9-A/B/D: cerradas, sin refactor.
- Tercer tipo de cliente/Organización: fuera (F9-C-D10).
- Checksum AFIP completo/tabla de tipos impositivos: solo si se confirma D04 como requisito.
- Multiempresa (`organizations` por afiliación): diferido (D009/D017).
- Cambios de permisos/roles: no aplican (mismos `affiliations.*`).
- Modificación de cualquier dato, esquema, código, vista, test, seeder o paquete.

## 25. Readiness assessment

| Aspecto | Estado | Qué falta |
|---|---|---|
| Fuente del tipo DNI/CUIT | **PARCIALMENTE DEFINIDO** | Confirmación F9-C-D01 (lectura `clients.type` inferida, no escrita) |
| Formato DNI | **NO DEFINIDO** | F9-C-D03 (única pista: factory 8 dígitos) |
| Formato CUIT | **PARCIALMENTE DEFINIDO** | F9-C-D04 (convención con guiones en fixtures, sin checksum; separar requisito de recomendación) |
| Significado de `affiliation_number` | **PARCIALMENTE DEFINIDO** | F9-C-D02 (hoy manual/free-text; el requisito fija "DNI o CUIT") y F9-C-D05/D08 |
| Unicidad | **NO DEFINIDO** | F9-C-D06 (interacción con multi-afiliación y nulidad; index parcial vs global) |
| Estrategia de migración/backfill | **PARCIALMENTE DEFINIDO** | Este entorno: BD vacía → sin backfill. Entornos reales: clasificación no confiable → manual. Definir D07 |
| UI | **NO DEFINIDO** | Depende de D02/D03/D04 (label dinámico por tipo de cliente vs campo manual) |
| API | **PARCIALMENTE DEFINIDO** | Campo ya expuesto; decidir sensibilidad/máscara y búsquedas (D09) |
| Reporting | **DEFINIDO SIN IMPACTO** | `affiliation_number` no se usa en reportes/PDF/CSV; columna "Documento" viene de clientes |
| Seguridad | **PARCIALMENTE DEFINIDO** | Impacto identificado (log claro, API/UI sin máscara, patrón `' dni'` no matchea); aplicar D09 |
| RBAC / permisos | **DEFINIDO** | Mismos permisos `affiliations.*`; sin permisos nuevos |
| Compatibilidad | **DEFINIDO** | Modelos aditivos; campo ya en fillable/resource; sin unique hoy |

Conclusión: la **regla más plausible** (cliente persona → DNI, cliente empresa → CUIT) es
implementable con el modelo actual una vez confirmadas F9-C-D01, D02, D03/D04 y D06-D08. Antes de
esa confirmación, la implementación sería una regla inventada. No se requiere infraestructura nueva;
la plataforma soporta la opción B/C sin cambios de esquema mayores. **F9-C NO está listo para
implementar hasta resolver las decisiones listadas.**

---

Registro: 2026-09-24 · Autor: agente de diseño F9-C · Estado: EN ANÁLISIS (sin implementación).
Próximo paso: confirmar F9-C-D01..D10 con el usuario; con su OK, nueva autorización para implementar.