# PHASE-9-F9B-F9D-CLOSURE — Cliente/País (F9-B) + Specialista/Técnico/Movilidad (F9-D)

Fecha de cierre: 2026-09-24. Entorno: Docker (`iam-manage-it-app`, PostgreSQL `iam_manage_it`,
nginx http://localhost:8080). Diseño: `docs/PHASE-9-DESIGN-REVIEW.md` (§6, §8, §21, §22, §23, §24).

## 1. Resumen ejecutivo

Tras la autorización explícita para implementar **únicamente F9-B** (defecto 502 de
`clients.address_country` + catálogo de países) y **F9-D** (terminología "Técnico/Personal" +
`specialists.has_mobility`), se implementaron y validaron ambos bloques. F9-A, F9-C, F9-E y F9-F
se mantienen **sin implementar** (autorización parcial).

La causa raíz del 502 (cadena del §3.2/§6.1 del DR) era: input libre → `ConvertEmptyStringsToNull`
→ null → `nullable` acepta → INSERT con NULL explícito vulnera `NOT NULL` (el DEFAULT solo aplica a
columnas omitidas). El fix mantiene el DEFAULT `'AR'` para campos omitidos y permite NULL explícito
para "sin país", validado contra catálogo en los FormRequests, y verificado con regresión PG.

**Resultado: F9-B y F9-D — PASS** (validación completa en §5).

## 2. Alcance autorizado vs implementado

| Bloque | Componentes autorizados (DR) | Estado |
|---|---|---|
| F9-B | §6: fix 502, catálogo de países opcional (§21#3/#4), UI selector, validación | ✅ implementado |
| F9-D | §8: labels visibles "Técnico/Personal" (§21#7) + `has_mobility` flag (§8.2, §24 sin vehículos/licencias) | ✅ implementado |
| F9-A | Settings/Administration/Users CRUD | ⛔ NO implementado |
| F9-C | Número de afiliado DNI/CUIT | ⛔ NO implementado (requiere decisión §21#6) |
| F9-E | Agenda visibility | ⛔ NO implementado |
| F9-F | Jerarquía de red | ⛔ NO implementado |

## 3. Entregables por bloque

| Bloque | Entregable | Estado |
|---|---|---|
| F9-B | Migración `countries` (ISO 3166-1 alpha-2) + `Country` model + `CountryFactory` + `CountrySeeder` (idempotente, AR + catálogo regional) en `DatabaseSeeder` | ✅ implementado |
| F9-B | `clients.address_country` → `nullable` conservando `DEFAULT 'AR'` (migración aditiva) | ✅ implementado |
| F9-B | Validación `exists:countries,code` en `StoreClientRequest`/`UpdateClientRequest` (+ `size:2`) | ✅ implementado |
| F9-B | Selector de país en `clients/create|edit|show.blade.php`; `*` solo en obligatorios (§6.3) | ✅ implementado |
| F9-B | `ClientController::availableCountries()` incorpora códigos legados al catálogo (sin pérdida en edición) | ✅ implementado |
| F9-D | Migración `specialists.has_mobility` (boolean default false) + `$fillable` + cast | ✅ implementado |
| F9-D | Checkbox "Tiene movilidad" en `specialists/create|edit` con normalización ausencia→false (`prepareForValidation` + `$this->boolean`) | ✅ implementado |
| F9-D | Indicador Movilidad en `specialists/index|show` | ✅ implementado |
| F9-D | Terminología "Técnico(s)": vistas `specialists/*`, `ModuleSeeder` (name 'Técnicos' con update explícito), rol `technician` → "Técnico / Personal", flash controller, razones auditoría | ✅ implementado |
| Tests | `Phase9TestCase` + `ClientCountryTest` (10) + `SpecialistMobilityTest` (9) + `SpecialistTerminologyRenderTest` (4) + `PostgresPhase9SchemaTest` (8) | ✅ escritos — **ejecución PASS** |

## 4. Decisiones registradas (DECISIONS.md D034–D036)

- **D034 — Catálogo de países SIN FK físico.** `address_country` nullable + DEFAULT `'AR'` (opción
  B del §6.5); catálogo `countries` con validación `exists:countries,code` en los FormRequests.
  Motivo: la validación debe vivir en la aplicación (opciones B+C del §21#3/#4) y NO depender solo de
  la restricción PG; un FK físico rompería la suite Feature (SQLite `:memory:` con FK habilitadas y
  tests sin seeders). `availableCountries()` upserts códigos legados para que editar no pierda datos.
- **D035 — Terminología visible "Técnico".** Labels visibles → "Técnico(s)"/"Técnico / Personal".
  Clases/tablas/rutas/permisos/enum NO renombrados (evita cascada, ID testable por vistas, §8.1).
- **D036 — `has_mobility` boolean, separado del teléfono.** No reutiliza `mobile` (celular);
  checkbox normaliza ausencia → false.

Comportamiento del fix (verificado por tests): campo **omitido** → no entra en `validated()` → el
DEFAULT de BD persiste `'AR'`; campo **`''`** → `ConvertEmptyStringsToNull` → `null` → se persiste
NULL (el camino del 502 original, ahora válido). Se corrigió además que SQLite `change()` sin
default explícito elimina el default → la migración declara `->nullable()->default('AR')->change()`.

## 5. Validación realizada (todos PASS)

| # | Validación | Comando | Resultado |
|---|---|---|---|
| 1 | Regresión SQLite suite completa | `CI=true php artisan test` | **426 tests · 1081 assertions PASS** (incl. 23 nuevos Phase9) |
| 2 | Suite de integración PG | `CI=true vendor/bin/phpunit -c phpunit.integration.xml` | **56 tests · 82 assertions PASS** (incl. 8 nuevos `PostgresPhase9SchemaTest`) |
| 3 | Estilo | `vendor/bin/pint --test` | **PASS, 472 files** (11 issues de los archivos nuevos corregidos con `vendor/bin/pint`) |
| 4 | Migración + seed reales PG | `CI=true php artisan migrate:fresh --seed --force` | ✅ sin errores; `CountrySeeder` idempotente |
| 5 | Smoke datos reales | script PHP en contenedor (retirado tras correr) | ✅ 14 countries, AR presente; módulo "Técnicos"; rol técnico "Técnico / Personal"; cliente con `address_country=null` inserta OK; specialist `has_mobility=false` por defecto |

Cobertura de tests destacada:

- `ClientCountryTest` (10): regresión 502 (omitir campo → `'AR'`; `''` → null), default aplicado,
  validación rechaza código inexistente, acepta código del catálogo, `size:2`, edición preserva país,
  `availableCountries()` reincorpora código legado ausente del catálogo, `*` solo en obligatorios,
  módulo bloqueado → 403.
- `SpecialistMobilityTest` (9): checkbox true se persiste, ausencia → false (create y update),
  validación `boolean`, columna default false, cast boolean real, edición cambia true→false,
  sin regresión sobre `mobile`.
- `SpecialistTerminologyRenderTest` (4): index/show/create/edit renderizan "Técnico(s)"/headers;
  sidebar/rol label vía seeders.
- `PostgresPhase9SchemaTest` (8): tabla `countries` + UNIQUE code en PG, `address_country` nullable
  sin FK física, INSERT con NULL en PG OK (regresión 502 con constraints reales), `has_mobility`
  default false, seeder idempotente sobre PG.

## 6. Defectos reales detectados y corregidos

1. **502 en PG por `clients.address_country`** (causa raíz §6.1) — corregido con nullable+DEFAULT
   + validación catálogo; regresión cubierta en Feature y PG.
2. **SQLite `change()` elimina el default** al pasar a nullable — resuelto declarando
   `->default('AR')` en el propio `change()` (verificado por TestCase SQLite, no solo por inspección).
3. **Flake pre-existente (NO regresión F9)** — `EquipmentTypeFactory` usaba nombres fijos con
   `randomElement`, pudiendo colisionar `equipment_types.slug` en `PlanCrudTest`; corregido con
   `fake()->unique()->randomElement`. No relacionado con Phase 9; se documenta por trazabilidad.

## 7. Fuera de alcance (reafirmado, DR §24)

- F9-A (CRUD users/settings/admin), F9-C (afiliado DNI/CUIT), F9-E (agenda), F9-F (red): NO.
- Vehículos, tipos de movilidad, licencias (§8.2): NO — solo el flag.
- `GlobalSearchService` continúa mostrando "Especialistas" (label del módulo/search, no alcanza a la
  terminología F9-D autorizada; anotar si se confirma renombrar también ahí).
- Alineación de campos obligatorios de clientes vs §6 (§21#5) pendiente de confirmación humana — no
  se endureció nada nuevo (gap documentado en DR §6.6, sin inventar).

## 8. Decisiones pendientes para próximos bloques F9

- §21#1/#2 → F9-A; §21#6 → F9-C; §21#8 → F9-E; §21#9/#10 → F9-F.
- §21#5 obligatoriedad de `last_name`/`dni`/`cuit`/email (gap sub-validación) — requiere confirmación.

**Próximo paso:** NO se implementan más bloques de Fase 9 sin nueva autorización explícita.