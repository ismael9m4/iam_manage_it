# Cierre de Fase 10 — mesa de ayuda, inventario operativo y Google Chat

Fecha: 2026-12-19. Estado funcional: **implementada**. Estado de ejecución: **verificada el
2026-12-21** con PHP 8.4 y PostgreSQL 16 (ver §8; §5 queda como registro histórico).

## 1. Alcance entregado

| Bloque | Entregable |
|---|---|
| Tickets | `TicketService`, `TicketPolicy`, `TicketController`, vistas `tickets.*`, eventos, comentarios internos, responsable `ticket_assignments`, enlace opcional a `Service` |
| Solicitudes | `RequestService`, `ServiceRequestPolicy`, `ServiceRequestController`, vistas `requests.*`, rechazo con motivo, implementación |
| Cambios | `ChangeService`, `ChangeRequestPolicy`, `ChangeController`, vistas `changes.*`, riesgo alto restringido a `admin`/`super_admin` |
| Sedes / Casos | `SiteController` + vistas `sites.*`, `TechnicalCaseController` + vistas `cases.*`, `site_id` en equipos y servicios |
| Inventario | `InventoryService` (detecciones, responsables, cobertura, mensual, baseline, dependencias), `InventoryController`, vistas `inventory.*`, panel de responsable en `equipment/show` |
| Chat | `GoogleChatController`, `GoogleChatService`, `ChatIdentityController`, vistas `chat.*`, webhook `POST /api/v1/chat/google-chat` |
| Reportes | `inventory_coverage` e `inventory_monthly` en `ReportService` |
| Plataforma | 7 migraciones, seeders de módulos/permisos/secuencias, gates, morphMap, manejo JSON 403 de `AuthorizationException`, `.env.example`, README, LICENSE y CI |

## 2. Decisiones aplicadas

D076–D087 en `docs/DECISIONS.md`. Las críticas:

1. Responsables e historial: filas append-only; la vigente es `unassigned_at IS NULL`.
2. Cobertura: detecciones con equipo **identificado y con responsable vigente** dividido por el total de detecciones.
3. Ticket → mantenimiento: enlace a `Service` existente, sin duplicar la lógica de servicios.
4. Chat: HMAC con `CHAT_GOOGLE_SIGNING_SECRET` o Bearer con `CHAT_GOOGLE_BOT_TOKEN`, `hash_equals`,
   idempotencia por `google_message_id`, mapeo obligatorio en `chat_identities`, sin finanzas/secretos/QR.
5. Riesgo alto de cambios: rol exacto `admin`/`super_admin` vía `ChangeService::assertCanApprove()`.
6. Responsabilidad de inventario: permiso `inventory.update`, no `equipment.update`.
7. Módulos nuevos habilitados por defecto en instalaciones limpias (`firstOrCreate`), sin alterar filas existentes.

## 3. Esquema

Migraciones `2026_12_19_000001` … `000007`: sites/cases, tickets, requests/changes, `site_id`,
inventario, chat y constraints. Detalle de columnas, índices y CHECKs en `docs/DATABASE.md`.
Ninguna migración previa fue modificada; no se eliminan datos históricos.

## 4. Pruebas escritas

`tests/Feature/Phase10/`: `Phase10TestCase`, `TicketWorkflowTest`, `RequestsChangesApprovalTest`,
`InventoryCoverageTest`, `GoogleChatWebhookTest` y `SitesAndCasesTest`. Escenarios y cobertura en
`docs/TESTING.md`; trazabilidad en las filas 83–89 de `docs/TRACEABILITY.md`.

## 5. Limitación de verificación

**En el entorno de generación no fue posible ejecutar PHP, Composer, Pint, migraciones ni PHPUnit.**
`php` y `composer` no están en `PATH`; Docker responde
`open //./pipe/docker_engine: The system cannot find the file specified.` En consecuencia:

- no hay resultado de `php -l`, `vendor/bin/pint --test`, `php artisan migrate` ni PHPUnit;
- la revisión disponible fue manual (archivos PHP/Blade, rutas, FormRequests, Policies, vistas y tests);
- los tests de Fase 10 **deben ejecutarse** en CI (`.github/workflows/tests.yml`) o en un entorno con
  PHP 8.2+, Composer y PostgreSQL antes de considerar la fase validada operativamente.

Comandos de verificación pendientes:

```bash
composer install
cp .env.example .env
php artisan key:generate
vendor/bin/pint --test
vendor/bin/phpunit -c phpunit.xml
php artisan migrate:fresh --seed
vendor/bin/phpunit -c phpunit.integration.xml
```

## 5.1 Correcciones de la revisión estática

La revisión manual posterior a la implementación detectó y corrigió estos defectos (todos cubiertos
por tests cuando aplica):

| Severidad | Corrección |
|---|---|
| ALTA | `TicketAssignment` e `EquipmentResponsibility` declaran `$timestamps = false`: sus tablas no tienen `created_at`/`updated_at`, por lo que asignar responsables fallaba en DB. |
| ALTA | `ChatIdentityController::toggle/destroy` usan `$chat_identity`, igual que el parámetro `{chat_identity}` de la ruta: antes se autorizaba un modelo vacío y se intentaba insertar. |
| MEDIA | Las rutas `decide` ya no exigen fijamente `approve`: el FormRequest elige entre `approve` y `reject`. `changes.implement` exige el permiso correcto. |
| MEDIA | Los listados de solicitudes y casos aplican el mismo filtro de técnico que sus políticas `view`. |
| MEDIA | `sites/edit` envía `active=0` oculto para poder desactivar la sede; `GoogleChatService` usa `Y-m` (no `Y-M`) para el mes por defecto; la autenticación del webhook corre en `ChatMessageRequest::authorize()`, antes de la validación (403 antes que 422). |
| BAJA | `StoreDependencyRequest` valida `exists` según el tipo; la vista de dependencias tolera relaciones nulas; `StoreTicketRequest` valida `responsible_user_id`; editar un ticket genera evento y auditoría. |

## 6. Riesgos y follow-up

- Si una instalación existente tenía los módulos nuevos desactivados, `firstOrCreate` conserva ese
  estado: hay que habilitarlos desde `administration/modules`.
- El webhook depende de que un administrador vincule cada remitente en `chat/*`; sin mapeo el bot
  sólo responde `ayuda` y mensajes de rechazo.
- La firma HMAC requiere el body exacto. Si un proxy re-serializa el JSON, usar el modo Bearer o
  configurar el proxy para preservar el cuerpo (documentado en `docs/API.md`).
- Las restricciones CHECK/UNIQUE de PostgreSQL están en la migración `000007`; las suites
  SQLite no las validan, por eso la job `integration` de CI es obligatoria.
- No se hicieron commit ni push: todos los cambios quedan en el árbol de trabajo.

## 7. Segunda pasada de requerimientos

Revisión adicional contra el alcance solicitado (tickets, solicitudes/cambios, sedes/casos,
cobertura e inventario mensual/inicial, dependencias, chatbot y documentación):

| Ítem | Resultado |
|---|---|
| Máquinas de estado de Ticket/ServiceRequest/ChangeRequest | Documentadas en `architecture/STATE-MACHINES.md` con permisos, estados terminales, motivo de rechazo y regla de riesgo alto. |
| ERD de Fase 10 | `architecture/ERD.md` incorpora sedes, tickets, solicitudes, cambios, detecciones, responsabilidades, baselines, dependencias, chat y sus cardinalidades. Se corrigió la relación obsoleta `cases → services` (no existe `services.case_id`). |
| Contradicciones de decisiones | D077 usa el nombre real `InventoryService::identify()`; D080 aclara la unicidad `(month, site_key)`; D085 precisa que `create()` emite `pending`. |
| Menú y manifiesto | Sidebar ya contenía los cinco accesos nuevos; `MANIFEST.json` incluye este cierre. |
| UX | `docs/UX.md` describe navegación, permisos, comentarios internos, cobertura, baseline, dependencias y límites del bot. |
| Pruebas de sedes/casos | Agregada `SitesAndCasesTest`: creación con `SIT-`/`CAS-`, evento inicial, auditoría, desactivación sin borrado y 403 sin permiso. |
| Consistencia HTTP | `ChatMessageRequest` ahora documenta correctamente que `authorize()` ejecuta la verificación HMAC/Bearer antes de validar. |
| Permisos de transición | `tickets.status` dejó de exigir fijamente `tickets.update`: `ChangeTicketStatusRequest` aplica el permiso exacto (`update`/`assign`/`close`/`cancel`). Nuevo test con `tickets.close` y con sólo `tickets.update`. |

Sigue vigente la limitación de §5: la segunda pasada fue estática porque el entorno no tiene PHP,
Composer ni Docker Engine. La validación definitiva continúa pendiente en CI.

## 8. Verificación ejecutada y cierre de brechas (2026-12-21)

Entorno: PHP 8.4.30 (compilado desde las fuentes oficiales), Composer 2, PostgreSQL 16, PHPUnit 11.5.

**Línea base del v9 entregado** (antes de cambios): 780 tests, **9 fallos, todos de Fase 10**; Pint
fallaba en 12 archivos (la CI con PHP 8.2 tampoco podía instalar dependencias: `composer.lock`
exige PHP ≥ 8.4.1). Defectos reales encontrados al ejecutar:

| Severidad | Defecto | Corrección |
|---|---|---|
| CRÍTICA | El webhook de Google Chat respondía **500 a todo mensaje** (`[$m, $c] = firstOrCreate()` desestructuraba un modelo). | Reescritura de `GoogleChatService` + Actions por comando (D089). |
| CRÍTICA | La autenticación HMAC `X-Goog-Signature` no es un mecanismo de Google Chat: en producción ningún mensaje real habría pasado. | Verificación oficial del bearer firmado por Google (D088). 401 en vez de 403. |
| ALTA | Alta de caso: `$this->validate()` inexistente → 500. Ficha de caso: pivote `technical_case_id` inexistente → 500. | `StoreCaseRequest`, `CaseService`, claves pivote correctas (D097). |
| ALTA | Un ticket cerrado podía editarse, comentarse y reasignarse; los eventos podían modificarse. | `assertMutable()`, `AppendOnly` y triggers PostgreSQL (D091). |
| ALTA | `mis tickets` del chat devolvía tickets de cualquier usuario visibles por el rol. | Alcance propio (D089). |
| ALTA | Un cambio de riesgo alto podía aprobarse sin actor. | `assertCanApprove()` sin excepción por actor nulo. |
| MEDIA | El inventario mensual cambiaba meses pasados al reasignar responsables hoy; no filtraba por sede/cliente/mes. | Foto al cierre desde el historial (D094). |
| MEDIA | El baseline existente se "completaba" con activos nuevos, quedando inconsistente. | Baseline congelado + comando `inventory:baseline` (D093). |
| MEDIA | No existía forma de asignar `equipment.site_id`; ni comando Artisan de baseline; ni conversión ticket → servicio; ni filtro por sede/activo en dependencias. | D100, D093, D096, D081 ampliada. |
| MEDIA | N+1 sistémico: cada `@can` consultaba roles/permisos. | Memoización por petición (D102). |
| MEDIA | Errores 500 de la API exponían el mensaje interno. | D104. |
| BAJA | Numeración de 7 dígitos (`TKT-0000001`) en vez de `TKT-000001`; tipos de solicitud libres; matriz de permisos con operator cerrando tickets. | D099, D101, D098. |

**Resultado final:**

```text
vendor/bin/phpunit -c phpunit.xml              OK (819 tests, 2723 assertions)
vendor/bin/phpunit -c phpunit.integration.xml  OK (82 tests, 171 assertions)
vendor/bin/pint --test                         passed
php artisan migrate:fresh --seed               OK (PostgreSQL 16); rollback/re-migrate de 2026_12_21_000001 OK
php artisan inventory:baseline --month=2026-12 (x2)  1 creado, luego "ya existía: sin cambios"
```

Suites nuevas en `tests/Feature/Helpdesk`, `tests/Feature/Inventory`, `tests/Feature/Chat` y
`tests/Integration/PostgresPhase10SchemaTest.php` (detalle en `docs/TESTING.md`). Las suites de
`tests/Feature/Phase10/*Test.php` se reemplazaron por éstas; se conserva la base `Phase10TestCase`.
Finanzas (`FinancialMovement`, `PaymentAllocation`, saldos, morosidad) no se tocaron.

