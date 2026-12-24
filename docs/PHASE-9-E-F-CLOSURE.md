# Cierre de Fase 9-E y 9-F — Agenda con delegaciones y topología de equipos

> **Estado: CERRADO — F9 FINAL con F9-E + F9-F: PASS**
> Cierra el alcance autorizado de Fase 9 para la agenda del PHASE-9-DESIGN-REVIEW §9 (agenda
> global/propia/delegada) y §10 (red interconectada de equipos), Fase 9-F.

## 1. Resumen ejecutivo

- **F9-E.** Se implementó el alcance de agenda por rol: admin/manager ven la agenda GLOBAL
  (`appointments.manage`), cada usuario ve SOLO su propia agenda, y una agenda ajena SOLO se ve con
  delegación explícita registrada en la nueva tabla `agenda_visibility_grants` (D052/D053).
  Sin delegación, `appointments.view` no da acceso a agenda ajena (anti-IDOR a nivel servicio +
  policy + rutas).
- **F9-F.** Se implementó la red de equipos como jerarquía `parent/child` sobre la propia tabla
  `equipment` (`parent_id` self-FK), con CHECK en PostgreSQL, anti-ciclos, auditoría y vista de red
  (D054).
- Estado de los tests al cierre: suite completa **529 tests (1366 assertions)** PASS; integración
  PostgreSQL **69 tests (109 assertions)** PASS; Pint limpio (505 archivos); `migrate:fresh --seed`
  sobre PG OK; lint `php -l` OK; smoke real nginx→PostgreSQL PASS.

## 2. Alcance autorizado vs implementado

Implementado íntegro, sin cortes ni reglas de negocio nuevas fuera del DR:

- Agenda admin global, usuario propia, usuario delegada (DR §9).
- Red de equipos: catálogo + topología interconectada (DR §10).
- Fuera de alcance (documentado, no falsificado): conectividad física (cables/puertos, no requerida,
  D054), scanner móvil/relevamiento (#51/#63/#64, ya fuera de alcance en Fase 7), scope multi-cliente
  de topología (D009 single-tenant — se descarta explícitamente en D054).

## 3. Decisiones implementadas (DECISIONS.md D052–D055)

| # | Decisión |
|---|---|
| D052 | Delegaciones de agenda explícitas en `agenda_visibility_grants` (usuario→usuario, unique, CHECK not-self, created_by restrict, cascadas). |
| D053 | Permiso `appointments.manage` (super_admin/admin/manager): agenda global + gestión de delegaciones; policy con canSee. |
| D054 | `equipment.parent_id` self-FK nullable + CHECK no-self en PG; anti-ciclos en servicio; FK SET NULL. |
| D055 | Grantor de delegación limitado en UI a usuarios con especialista (defensa en servidor igualmente). |

## 4. Modelo de datos

- **`agenda_visibility_grants`** (migración `2026_09_25_000001`): `id`, `grantor_user_id` FK `users`
  `cascadeOnDelete`, `grantee_user_id` FK `users` `cascadeOnDelete`, `created_by` FK `users`
  `restrictOnDelete`, timestamps; `UNIQUE(grantor_user_id, grantee_user_id)`, índice
  `grantee_user_id`; PostgreSQL CHECK `agenda_visibility_grants_not_self_check
  (grantor_user_id <> grantee_user_id)`.
- **`equipment.parent_id`** (migración `2026_09_25_000002`): nullable self-FK `ON DELETE SET NULL` +
  índice; PostgreSQL CHECK `equipment_parent_id_check (parent_id IS NULL OR parent_id <> id)`.
- Ambos CHECKs y las relaciones fueron verificados en PostgreSQL tanto por `php artisan
  migrate:fresh --seed` como por los tests de integración dedicados (ver §12).

## 5. Permisos y política de agenda (D053)

`appointments.manage` seed en `ServicePermissionSeeder`: super_admin (vía "all"), admin, manager.
`AppointmentPolicy` reescrita:

| Acción | Sin manage | Con manage |
|---|---|---|
| viewAny | `appointments.view` → `AgendaService::visibleQuery()` | todo |
| view | `appointments.view` AND `AgendaService::canSee($owner)` | sí |
| update / cancel | `appointments.update` AND `canSee` | sí |
| delete | `appointments.delete` AND `canSee` | sí |
| create | `appointments.create` | sí |
| manage (rutas grants) | 403 en middleware `permission:appointments.manage` | sí |

## 6. Visibilidad de agenda — reglas

- **Propia:** `created_by == usuario` OR es el especialista vigente del servicio del turno
  (`service_assignments` D019, `unassigned_at IS NULL`).
- **Delegada:** se añaden los turnos de cada `grantor` (por su misma regla de propiedad).
- `AgendaService::visibleQuery()` (scope para `index`) y `canSee()` (para policies) comparten el
  criterio: una sola fuente de verdad. `appointments.manage` aterriza en `visibleQuery` → sin filtro.

## 7. Delegaciones (grant / revoke)

- `grantAgenda(grantor, grantee, actor)`: valida `grantor <> grantee` (LogicException, además de los
  CHECKs/UNIQUE de BD), idempotente (firstOrCreate), audita `agenda.granted`.
- `revokeGrant(grant, actor)`: elimina y audita `agenda.revoked`.
- Controlador + rutas (solo `manage`): `GET/POST /appointments/grants`, `DELETE
  /appointments/grants/{grant}`.
- `created_by` en FK `restrictOnDelete` impide borrar un usuario que otorgó delegaciones (integridad
  de la auditoría).

## 8. Topología — reglas y servicio (D054)

`EquipmentTopologyService`:

- `setParent` / `removeParent` / `move` (alias) en transacción; auditan `equipment.parent_changed`
  (previous/new, motivo opcional).
- `validate` rechaza: equipo retirado/eliminado, self-parent, ciclos directos e indirectos (recorrido
  ascendente con `MAX_DEPTH = 50`).
- `getTree` (raíces + hijos recursivos) y `descendantIds` (BFS con guarda) para la UI.
- Integridad en BD: CHECK `parent_id <> id`; FK `SET NULL`.

## 9. UI

- `appointments/index`: banner de alcance (`agenda global` para manage; `tu agenda` + grantors
  incluidos para el resto) y acceso "Delegaciones" para manage.
- `appointments/grants`: tabla de delegaciones + alta (grantor de usuarios con especialista D055,
  grantee todos) y revocación.
- `equipment/index`: botón "Ver Red". `equipment/tree` + recursivo `_tree_node` (jerarquía e
  indentación; alta/baja de parent inline con formularios no-JS).
- Tailwind vía CDN (clases dinámicas en runtime OK).

## 10. API v1

`EquipmentResource` expone `parent_id` y objeto `parent{ulid, internal_code}`; `Api\EquipmentController`
hace `load('parent')`. Sin endpoint específico de grants (administrativo vía web; no requerido).

## 11. Seguridad / anti-IDOR

- Acceso a agenda ajena: SOLO por grant o `appointments.manage` — imposible con `appointments.view`
  (tests de feature lo prueban con turnos ajenos y usuarios sin propiedad).
- Delegaciones: capa de servicio + reglas de BD (UNIQUE, not-self) + rutas protegidas por permiso.
- Topología: mutaciones con `equipment.update`; la lógica de servicio vuelve a validar terminales/
  trashed/ciclos; la BD refuerza con CHECK.

## 12. Tests

Nuevos (32 tests):

- `tests/Feature/Services/AgendaVisibilityTest.php` (13) — alcance, grants, IDOR, auditoría, HTTP.
- `tests/Feature/Equipment/EquipmentTopologyTest.php` (13) — set/remove/move, ciclos, terminales,
  RBAC, tree, HTTP.
- `tests/Integration/PostgresAgendaVisibilitySchemaTest.php` (3) — CHECK not-self, UNIQUE, pares
  distintos.
- `tests/Integration/PostgresTopologySchemaTest.php` (3) — CHECK self vía UPDATE (para que la FK no
  enmascare el CHECK), FK enforced, hijos múltiples.

Totales: `php artisan test` **529/1366 PASS**; `CI=true vendor/bin/phpunit -c
phpunit.integration.xml` **69/109 PASS**. Suites previas (Services, Equipment, Rbac/IDOR, UI render)
sin regresión.

## 13. Validación realizada (todos PASS)

1. `php artisan test` (SQLite) — 529 PASS.
2. `phpunit.integration.xml` en PostgreSQL — 69 PASS (incluye los 6 nuevos).
3. `php artisan migrate:fresh --seed --force` en PG dev — OK; esquema verificado con `\d
   equipment` / `\d agenda_visibility_grants` (CHECKs, índices, FKs presentes) y `appointments.manage`
   en roles super_admin/admin/manager.
4. `vendor/bin/pint --test` — PASS (505 archivos; 9 arreglos estilo en los archivos nuevos).
5. `php -l` sobre los 19 archivos PHP tocados — sin errores.
6. Suite Unit (15 tests) dentro del total.
7. Smoke real por nginx→PostgreSQL (login admin y secretaria con CSRF; index agenda con banner
   global; POST grant → delegación visible para la secretaria con el turno del admin; 403 en grants
   para la secretaria; DELETE grant → vuelve a `tu agenda`; POST parent.set; intento de ciclo
   rechazado sin mutación; DELETE parent.remove; tree render).

## 14. Defectos detectados y corregidos durante la validación

1. **302 en vez de 403 (DELETE remove parent):** en el test, dos usuarios de la misma clase de
   prueba caían en el MISMO rol fijo (`operator`), por lo que el segundo adquiría permisos del
   primero (`equipment.update`). Corregido con nombres de rol por prueba (token único). No era un
   defecto de producto: middleware `permission:` aborta 403 correctamente (verificado por HTTP).
2. **Solapamiento de turnos en `AgendaVisibilityTest`:** fixture usaba 10:00 (propio) y 09:01
   (ajeno) → conflicto legítimo de agenda al programar. Corregido a 11:00 (no solapado). Regla de
   conflicto intacta (AgendaConflictTest pasa).
3. **`dumps()` inexistente:** usada para diagnóstico temporal (no existe en namespace de test) —
   reemplazada por `dump()` y luego retirada.
4. **Integración PG `Not null violation` en `internal_code`:** los inserts crudos del test de
   topología omitían `internal_code`. Añadido código único por fila (PG exige NOT NULL, columna del
   esquema preexistente).
5. **`php -l` fallaba de forma masiva vía script `docker cp`:** los saltos de línea CRLF de
   PowerShell inyectaban `\r` en las rutas. Resuelto escribiendo el script con LF (`WriteAllText`).
6. **Pint (9 avisos):** corregidos en el propio `vendor/bin/pint` (estilo en archivos nuevos).

## 15. Pendientes / riesgos

- Conexión GRÁFICA de red (grafos, no lista jerárquica) y conectividad física fuera de alcance
  (D054) — se puede iterar sobre `getTree`/`descendantIds` sin cambios de esquema.
- Lista de delegaciones en la agenda (botón + página) presente; un panel "delegadas a mí" en el
  índice es mejora futura (los datos ya están vía `delegatedAgendasFor`).
- Sin cambios en la API v1 para grants: si se pidiera delegación remota, añadir ruta protegida con
  el mismo policy.

## 16. Estado final

- Cierre de Fase 9 (F9-E + F9-F): **PASS** según criterio de cierre (DR §9/§10 implementado,
  tests green SQLite + PG + seed + smoke).
- No se inician tareas de Fase 10 ni se reabren F9-A/B/C/D en esta iteración.
- Documentación actualizada: DECISIONS (D052–D055), TRACEABILITY (71–72), DATABASE (grants +
  parent_id + migraciones), SECURITY (matriz + auditoría), TESTING (niveles + casos), ARCHITECTURE
  (servicios/policy), MODULES (permisos/rutas), STATE-MACHINES (anexo F9-F), ERD (§5 Fase 9).