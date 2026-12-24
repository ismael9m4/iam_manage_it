# Guía de Desarrollo

## Requisitos Previos

- Docker Desktop (con WSL2 backend habilitado)
- Git
- Editor (VS Code recomendado)

## Inicio Rápido

```bash
# 1. Clonar el repositorio
git clone <url-repo>
cd iam-manage-it

# 2. Copiar .env
cp .env.example .env

# 3. Levantar Docker
docker compose up -d

# 4. Instalar dependencias PHP
docker compose exec app composer install

# 5. Generar APP_KEY
docker compose exec app php artisan key:generate

# 6. Ejecutar migraciones
docker compose exec app php artisan migrate

# 7. Ejecutar seeders
docker compose exec app php artisan db:seed

# 8. Acceder
# Aplicación: http://localhost:8080
# Mailpit: http://localhost:8025
# PostgreSQL: localhost:5432 (iam_user/iam_secret)
```

## Credenciales por Defecto

- Email: `admin@iam-manage-it.local`
- Contraseña: `password`

## Servicios Docker

| Servicio | Puerto | Descripción |
|----------|--------|-------------|
| nginx | 8080 | Servidor web |
| app (php-fpm) | 9000 | PHP-FPM |
| postgres | 5432 | PostgreSQL 17 |
| mailpit | 8025/1025 | Email testing |

## Comandos Útiles

```bash
# Laravel
docker compose exec app php artisan <comando>

# Tests
docker compose exec app php artisan test

# Pint (code style)
docker compose exec app vendor/bin/pint

# Shell PHP
docker compose exec app php artisan tinker

# Logs
docker compose exec app tail -f storage/logs/laravel.log

# Reconstruir Docker
docker compose down -v
docker compose up -d --build
```

## Estructura del Proyecto

```
app/
├── Http/
│   ├── Controllers/
│   │   └── Auth/           # Controladores de autenticación
│   └── Middleware/
│       ├── AuditLogMiddleware.php
│       ├── HasPermission.php
│       └── ModuleActive.php
├── Models/
│   ├── Organization.php
│   ├── User.php
│   ├── Role.php
│   ├── Permission.php
│   ├── Module.php
│   ├── Setting.php
│   ├── DocumentSequence.php
│   ├── AuditLog.php
│   └── Attachment.php
├── Providers/
│   └── AppServiceProvider.php   # Gates RBAC
└── Services/
    └── AuditLogger.php

database/
├── migrations/           # Migraciones base (12 tablas)
└── seeders/
    ├── OrganizationSeeder.php
    ├── ModuleSeeder.php
    ├── RolePermissionSeeder.php
    ├── UserSeeder.php
    ├── DocumentSequenceSeeder.php
    └── SettingSeeder.php

docker/
├── php/
│   ├── Dockerfile
│   ├── php.ini
│   └── opcache.ini
└── nginx/
    └── default.conf

routes/
├── web.php               # Rutas auth + dashboard
├── health.php            # Health check
└── modules/
    └── index.php         # Rutas stubs por módulo

tests/
├── Feature/
│   ├── Auth/LoginTest.php
│   ├── RBAC/PermissionTest.php
│   ├── Modules/ModuleGatingTest.php
│   ├── Settings/SettingsTest.php
│   ├── Organization/OrganizationTest.php
│   └── Audit/AuditLogTest.php
└── CreatesApplication.php
```

## RBAC (D015)

- Implementación propia (sin spatie)
- Gates: `{module}.{action}`
- Middleware: `module.active`, `permission`
- Roles iniciales: super_admin, admin, manager, technician, operator, viewer
- Super admin bypass por Gate::before

## Auditoría (D016)

- Append-only (no UPDATE/DELETE en AuditLog)
- AuditLogger service para logging programático
- Registra: actor, acción, módulo, subject, valores before/after, IP, user agent

## Configuración de Calidad

```bash
# Pint (code style)
docker compose exec app vendor/bin/pint

# Pint dry-run (solo muestra cambios)
docker compose exec app vendor/bin/pint --test

# PHPUnit
docker compose exec app php artisan test

# PHPUnit con cobertura
docker compose exec app php artisan test --coverage
```

## Variables de Entorno Clave

| Variable | Valor por defecto | Descripción |
|----------|-------------------|-------------|
| DB_CONNECTION | pgsql | PostgreSQL |
| DB_HOST | postgres | Host Docker |
| DB_PORT | 5432 | Puerto PostgreSQL |
| DB_DATABASE | iam_manage_it | Base de datos |
| DB_USERNAME | iam_user | Usuario PostgreSQL |
| DB_PASSWORD | iam_secret | Contraseña PostgreSQL |
| MAIL_MAILER | smtp | Mailpit SMTP |
| MAIL_HOST | mailpit | Host Mailpit |
| MAIL_PORT | 1025 | Puerto SMTP Mailpit |

## Troubleshooting

### Docker no inicia
```bash
# Verificar WSL2
wsl --status
# Si no hay distros: wsl --install -d Ubuntu
```

### Migraciones fallan
```bash
# Verificar conexión PostgreSQL
docker compose exec postgres psql -U iam_user -d iam_build -c "SELECT 1"
```

### Permisos de archivos
```bash
docker compose exec app chown -R www-data:www-data storage bootstrap/cache
```
