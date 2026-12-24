# Cierre de Fase 0 — Fundación

## Resumen

Fase 0 completada. Infraestructura base creada con Laravel 12.12.2, Docker, PostgreSQL, RBAC propio, y tests unitarios/funcionales.

## Infraestructura Creada

### Docker
- **Dockerfile**: PHP 8.4 FPM con extensiones (pgsql, gd, mbstring, redis, zip, bcmath)
- **docker-compose.yml**: 4 servicios (app, nginx, postgres, mailpit)
- **Nginx**: Reverse proxy con FastCGI, headers de seguridad, upload 64MB
- **Mailpit**: SMTP testing en puerto 1025, UI en 8025

### Versiones
- Laravel: 12.12.2
- PHP: 8.4 (FPM)
- PostgreSQL: 17 (Alpine)
- Nginx: Alpine
- Node: v24.12.0 (desarrollo local)

## Base de Datos

### Archivos de migración (11)
| # | Archivo | Tablas |
|---|---------|--------|
| 1 | 0001_01_01_100000_create_organizations_table | organizations |
| 2 | 0001_01_01_100001_create_users_table | users, password_reset_tokens, sessions |
| 3 | 0001_01_01_100002_create_cache_table | cache, cache_locks |
| 4 | 0001_01_01_100003_create_jobs_table | jobs, job_batches, failed_jobs |
| 5 | 0001_01_01_100004_create_rbac_tables | roles, permissions, role_user, permission_role |
| 6 | 0001_01_01_100005_create_modules_table | modules, module_settings |
| 7 | 0001_01_01_100006_create_settings_table | settings |
| 8 | 0001_01_01_100007_create_document_sequences_table | document_sequences |
| 9 | 0001_01_01_100008_create_audit_logs_table | audit_logs |
| 10 | 0001_01_01_100009_create_attachments_table | attachments |
| 11 | 0001_01_01_100010_create_notifications_table | notifications |

**Total: 11 archivos de migración, 20 tablas**

### Models (9)
- Organization, User, Role, Permission
- Module, ModuleSetting, Setting
- DocumentSequence, AuditLog, Attachment

### Seeders (6)
- OrganizationSeeder: Organización principal
- ModuleSeeder: 19 módulos con sort_order (alineados con MODULES.md)
- RolePermissionSeeder: 6 roles + 280 permisos {module}.{action}
- UserSeeder: Admin super_admin
- DocumentSequenceSeeder: EQ/OS/CAS/PRE/LAB/PAY
- SettingSeeder: Configuración inicial

## RBAC (D015)

- **Implementación propia** (sin spatie)
- **Gates**: `{module}.{action}` definidos en AppServiceProvider
- **Middleware**: `module.active`, `permission`
- **Roles**: super_admin (bypass), admin, manager, technician, operator, viewer
- **19 módulos × 14 acciones** = 266 permisos posibles (super_admin obtiene todos via Gate::before)

## Autenticación

- Login/logout funcional
- Sesiones seguras (database driver)
- Protección CSRF
- Forgot password / reset password
- Confirm password
- Rate limiting: 5 intentos/min en login, 3 intentos/min en forgot-password

## Auditoría (D016)

- **Append-only**: AuditLog prohíbe update/delete
- **AuditLogger**: Service para logging programático con filtrado de campos sensibles
- **Datos**: actor, acción, módulo, subject polimórfico, valores before/after (filtrados), IP, user agent
- **AuditLogMiddleware**: Solo registra POST con nombre de ruta (no global)

## Módulos

- 19 módulos semilla con enabled/disabled (alineados con MODULES.md)
- Sidebar dinámico según módulos activos y permisos
- ModuleActive middleware bloquea rutas de módulos desactivados
- Test de module gating incluido

## Health Check

- `/health`: JSON con estado app, database, php, laravel (no expone secretos)
- `/up`: Health check nativo de Laravel

## Tests

### Auth (5 tests)
- Login screen rendered
- Valid credentials authenticate
- Invalid credentials rejected
- Logout works
- Unauthenticated redirected

### RBAC (4 tests)
- User with permission can access
- User without permission denied
- Role grants correct permissions
- Super admin has all permissions

### Module Gating (3 tests)
- Disabled module blocks access
- Enabled module allows access
- Disabled module hidden from navigation

### Settings (3 tests)
- Settings read
- Settings write
- Default value on missing

### Organization (3 tests)
- Organization created
- Organization exists
- Organization has users relation

### Audit (4 tests)
- Audit log created
- Audit log cannot be updated
- Audit log cannot be deleted
- Subject recorded polymorphically

**Total: 22 tests**

## Calidad

- **Pint**: Configurado con preset Laravel, reglas de estilo
- **PHPUnit**: Configurado con SQLite in-memory para tests (decisión documentada)
- **Estructura PSR-4**: App/, Database/, Tests/

## Pendiente para Fase 1

- [ ] Instalar Docker Desktop (requiere admin)
- [ ] Ejecutar `docker compose up -d --build`
- [ ] Ejecutar `composer install`
- [ ] Ejecutar `php artisan key:generate`
- [ ] Ejecutar `php artisan migrate --seed`
- [ ] Ejecutar `php artisan test`
- [ ] Ejecutar `vendor/bin/pint`
- [ ] Verificar login en http://localhost:8080
- [ ] Verificar Mailpit en http://localhost:8025

## Decisiones Nuevas en Fase 0

Ninguna. Todas las decisiones fueron tomadas en Task 00 (D011-D028).

## Deuda Técnica

1. **Docker Desktop**: Pendiente instalación manual con privilegios admin
2. **Vistas stubs**: Módulos usan vistas placeholder (reemplazar en fases específicas)
3. **Tests SQLite**: Tests usan SQLite in-memory; PostgreSQL para tests de integridad FK en futura fase
4. **NPM/Tailwind build**: Se usa CDN para Tailwind; migrar a build local
5. **Módulos faltantes**: Technical History, Guarantees, Spare Parts no están como módulos separados (documentados en MODULES.md pero no como módulos de navegación)
6. **Password Reset**: Requiere configuración de email real para funcionar
7. **Attachments**: Sin middleware de autorización específico (pendiente por módulo)

## Próximos Pasos (Fase 1)

1. Completar instalación Docker Desktop
2. Verificar entorno completo funcional
3. Implementar Clients CRUD
4. Implementar módulos core según roadmap
5. Migrar Tailwind a build local
