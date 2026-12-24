# Validación — Fase 0 (Fundación)

Fecha: 2026-08-28
Método: Docker Compose + pruebas HTTP en vivo (curl) + `php artisan test` + accesos directos a PostgreSQL.
Estados honestos usados: `PASS` / `FAIL` / `NOT TESTED` / `NOT APPLICABLE`.

---

## Resumen

La fundación fue validada en el entorno real (Docker + PostgreSQL 17.11). Todos los puntos críticos de seguridad (RBAC, module gating, auditoría append-only, rate limiting, secuencias atómicas) fueron verificados contra el sistema en ejecución. Los 22 tests pasan y Pint pasa.

**Veredicto final: `PASS CON ASUNTOS NO BLOQUEANTES`**

Asuntos no bloqueantes documentados: remapeo de puerto host PostgreSQL (5432→6000 por conflicto de puertos excluidos de Windows), AuditLogMiddleware aún registrado globalmente (inconsistencia con la revisión técnica), logout no auditado por diseño del middleware en fase de respuesta, y fixture de evaluación (`limited_validation` / usuario `limited`).

---

## Entorno y Versiones

| Componente | Versión | Estado |
|-----------|---------|--------|
| PHP (FPM/alpine) | 8.4.25 | `PASS` |
| Laravel | 12.68.0 | `PASS` |
| Composer | 2.10.2 | `PASS` |
| PostgreSQL | 17.11 (x86_64-linux-musl) | `PASS` |
| Nginx | alpine (última) | `PASS` |
| Mailpit | axllent/mailpit:latest | `PASS` |

---

## Infraestructura / Contenedores

| Servicio | Estado | Nota |
|----------|--------|------|
| app (php-fpm) | `PASS` | `iam-manage-it-app` Up |
| nginx | `PASS` | `iam-manage-it-nginx` Up, expuesto en 8080 |
| postgres | `PASS` | `iam-manage-it-postgres` Up, expuesto en **6000** | 
| mailpit | `PASS` | Up (healthy), SMTP 1025, UI 8025 |

**Nota infraestructura**: El puerto host PostgreSQL original `5432` estaba administrativamente bloqueado por la exclusión de puertos de Windows (Hyper-V/WSL), incluso `5433-5440`. Se remapeó a `6000:5432` en `docker-compose.yml`. La app se conecta vía nombre de servicio (`postgres:5432`), por lo que **no se ve afectada**. `PASS` con asunto no bloqueante.

---

## Base de Datos

| Item | Valor | Estado |
|------|-------|--------|
| Migraciones | 11 archivos | `PASS` |
| Tablas creadas | 20 | `PASS` |
| Seeders | 6 | `PASS` |
| Módulos | 19 | `PASS` |
| Permisos (`{module}.{action}`) | 266 | `PASS` |
| Roles base | 6 (super_admin, admin, manager, technician, operator, viewer) | `PASS` |
| Usuarios | 2 (admin + fixture `limited`) | `PASS` |
| Secuencias de documento | 6 (EQ, OS, CAS, PRE, LAB, PAY) | `PASS` |
| Audit logs | 4 (incluye `post_login` de usuario) | `PASS` |

Módulos habilitados: dashboard, settings, clients, equipment, specialists, services, administration.
Módulos deshabilitados: affiliations, appointments, laboratory, budgets, financial, inventory, cases, reports, contacts, notifications, audit, qr_labels.

---

## Autenticación

| Check | Resultado | Estado |
|-------|-----------|--------|
| `GET /` guest → redirect a `/login` | 302 | `PASS` |
| `GET /login` | 200 | `PASS` |
| Login admin correcto | 302 → sesión válida | `PASS` |
| Dashboard autenticado | 200 | `PASS` |
| Logout (POST `logout`) | 302 | `PASS` |
| Rate limiting login (`throttle:5,1`) | 5 fallidos → 302, 6º → **429** | `PASS` |
| Rate limiting forgot-password (`throttle:3,1`) | `PASS` |

Sesiones: driver de base de datos; CSRF activo (POST inválido sin token correcto → 419).

---

## RBAC (D015)

| Check | Resultado | Estado |
|-------|-----------|--------|
| super_admin bypass (`Gate::before`) | `can()` true para cualquier permiso | `PASS` |
| Usuario con permiso accede | `limited` (`clients.view`) → `GET /clients/` = **200** | `PASS` |
| Usuario sin permiso bloqueado | `limited` → `GET /services/` = **403** | `PASS` |
| `permission` middleware | aplicado a rutas de módulos | `PASS` |
| 266 permisos + pivotes con timestamps | migración corregida | `PASS` |

**Nota fixture**: Se creó el rol `limited_validation` (solo `clients.view`) y el usuario `limited@iam-manage-it.local` (`password`) para validar los 403 vía HTTP. Es un fixture de validación, no parte del seed de producción.

---

## Module Gating (D021)

| Módulo | Estado | HTTP | Resultado |
|--------|--------|------|-----------|
| clients | habilitado | 200 | `PASS` |
| services | habilitado | 200 | `PASS` |
| affiliations | deshabilitado | 403 | `PASS` |
| budgets | deshabilitado | 403 | `PASS` |
| financial | deshabilitado | 403 | `PASS` |

El gate es **server-side** (middleware `module.active` + `auth` + `permission` en `routes/modules/index.php`), no solo de UI. Módulos deshabilitados devuelven 403 para usuarios autenticados.

---

## Auditoría (D016)

| Check | Resultado | Estado |
|-------|-----------|--------|
| `update()` lanza `LogicException` | sí (append-only) | `PASS` |
| `delete()` lanza `LogicException` | sí | `PASS` |
| `forceDelete()` lanza `LogicException` | sí | `PASS` |
| Filtrado de campos sensibles | `password` → `[REDACTED]`; `name` conservado | `PASS` |
| `AuditLog::create()` funcional | sí | `PASS` |
| `created_at` poblado por default DB | sí (`useCurrent()` corregido) | `PASS` |
| AuditLogMiddleware registra POST autenticado | login → fila `post_login` (user_id=1) | `PASS` |

**Hallazgo corregido durante validación**: La ruta **POST `/login` no tenía nombre** (`->name('login')` solo en el GET). El middleware de auditoría exige `$request->route()->getName()` no nulo, por lo que **los logins no se auditaban**. Se agregó `->name('login')` al POST en `routes/web.php` → ahora cada login genera `post_login` con actor_type `user`. Sin esta corrección el auto-logueo del middleware era efectivamente no funcional.

**Limitación documentada**: `POST /logout` **no genera** entrada de auditoría. Es inherente al patrón del middleware en fase de respuesta: el controlador de logout invalida la sesión antes de que el middleware verifique `$request->user()`, por lo que el usuario ya no existe en ese punto. No es un fallo de seguridad; es una limitación de diseño de este patrón para la acción concreta "logout".

**Inconsistencia con revisión técnica (C1)**: `AuditLogMiddleware` sigue registrado **globalmente** en el grupo `web` (`bootstrap/app.php` líneas 27-28), mientras que la revisión técnica (C1) indicaba que se eliminara del middleware global y solo se aplicara a rutas nombradas. La mitigación actual (solo registra POST con nombre de ruta) limita el ruido, pero el middleware **sí se ejecuta en cada request** del grupo web. Impacto mínimo (no loguea GET ni POST sin nombre), pero es una discrepancia respecto a la intención documentada.

---

## Secuencias de Documento (D020)

| Check | Resultado | Estado |
|-------|-----------|--------|
| Formato `PREFIX-%07d` | `PAY-0000001`, `PAY-0000002`, `EQ-0000001` | `PASS` |
| Incremento atómico (`lockForUpdate()` en transacción) | sí, nunca `SELECT MAX+1` | `PASS` |
| 6 prefijos sembrados | EQ, OS, CAS, PRE, LAB, PAY | `PASS` |
| Numeración fiscal | no aplica (fuera de alcance Fase 0) | `NOT APPLICABLE` |

---

## Calidad y Pruebas

| Tool | Resultado | Estado |
|------|-----------|--------|
| PHPUnit (`php artisan test`) | 22 passed (39 assertions) | `PASS` |
| Pint (`vendor/bin/pint --test`) | 65 archivos, 0 style issues | `PASS` |
| Larastan (`phpstan`) | No instalado/configurado en Fase 0 | `NOT APPLICABLE` |

**Limitación de tests (documentada)**: Los 22 tests usan **SQLite in-memory**, no PostgreSQL. No detectan problemas específicos de PostgreSQL (jsonb, `FOR UPDATE`, concurrencia de secuencias). La validación de concurrencia y funcionalidad real se hizo directamente en PostgreSQL vivo. `PASS` con limitación documentada (coincide con la decisión A de la revisión técnica).

---

## Health Check y HTTP

| Check | Resultado | Estado |
|-------|-----------|--------|
| `GET /health` | `{"app":"ok","database":"connected","php":"8.4.25","laravel":"12.68.0"}` = 200 | `PASS` |
| `GET /` | 302 | `PASS` |
| `GET /login` | 200 | `PASS` |
| `GET /dashboard` (auth) | 200 | `PASS` |

---

## Email (Mailpit)

| Check | Resultado | Estado |
|-------|-----------|--------|
| Envío vía SMTP 1025 | recibido en Mailpit | `PASS` |

Email de prueba recibido: asunto "IAM Validation Test", desde `noreply@iam-manage-it.local` hacia `test@example.com`, snippet "Hello from IAM validation".

---

## Correcciones Realizadas Durante la Validación

1. **Ruta POST `/login` sin nombre** → se agregó `->name('login')` en `routes/web.php`. Sin esto, el auto-logueo de auditoría nunca disparaba para logins. (Hallazgo corregido.)
2. **Eliminación de scripts temporales** `_probe.php`, `_mkuser.php`, `_validate.php` del root — eran herramientas de validación, no código de producto. (Limpieza.)
3. Se **conservó** el rol/usuario `limited_validation`/`limited` y se documentó como fixture de validación.

---

## Deuda Técnica / Asuntos No Bloqueantes

1. **Puerto host PostgreSQL 5432 → 6000** por puerto excluido de Windows. App no afectada (usa nombre de servicio). Revertible si se libera el puerto.
2. **AuditLogMiddleware global** — inconsistencia con la intención de C1 (revisión técnica). Impacto bajo; se recomienda mover a `routes/modules/index.php` o middleware en rutas nombradas en Fase 1.
3. **Logout no auditado** — limitación del patrón de middleware en fase de respuesta (documentado arriba).
4. **`routes/modules/index.php`** aún incluye `organizations` en el loop de módulos (inconsistencia menor con los 19 módulos).
5. **Fixture de validación** `limited_validation`/`limited` — conservado para reproducir las comprobaciones RBAC; retirar en producción.
6. **Tests en SQLite** — no cubren características PostgreSQL; previsto CI con PostgreSQL en Fase 1.
7. **Gap vs MODULES.md** — Technical History, Guarantees, Spare Parts no son módulos de navegación separados (documentado como deuda).
8. **`AuditLog::subject()`** — pendiente verificación `class_exists()` (M5 revisión técnica).
9. **ConfirmablePassword** — pendiente de fortalecer (revisión técnica).
10. **Password reset** — requiere email real/del proveedor para probarse fuera de Mailpit (no probado end-to-end con proveedor real).

---

## Cómo Reproducir

```bash
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint --test
```

- App: http://localhost:8080
- Mailpit UI: http://localhost:8025
- Admin: `admin@iam-manage-it.local` / `password` (super_admin)
- Usuario limitado (fixture): `limited@iam-manage-it.local` / `password` (solo `clients.view`)
- PostgreSQL host: `localhost:6000`, `iam_user` / `iam_secret` / `iam_manage_it`

---

## Conclusión

La Fase 0 cumple los requisitos de fundación y seguridad verificables. El veredicto es **`PASS CON ASUNTOS NO BLOQUEANTES`**. Los hallazgos corregidos en validación (nombre de ruta de login para auditoría) ya están aplicados y verificados. No se inicia la Fase 1 hasta autorización explícita.
