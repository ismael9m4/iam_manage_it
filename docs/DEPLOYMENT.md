# Despliegue

## Producción

Servicios:

```text
nginx
app (php-fpm)
postgres
```

Opcionales:

```text
redis
mailpit (solo desarrollo)
```

Node.js no debe permanecer ejecutándose en producción.

## OPcache y recarga de código (causa raíz de `RouteNotFoundException` falsos)

`docker/php/opcache.ini` se aplica en `php-fpm`. Con `opcache.validate_timestamps=0`, **php-fpm
nunca vuelve a leer un archivo editado**: el worker FPM sigue ejecutando el código viejo (vistas
Blade compiladas, `routes/*.php`, controllers) aunque el archivo en disco ya haya cambiado.

Síntoma característico (ocurre en desarrollo con bind mount y en producción si se despliega código
sin reiniciar php-fpm):

- `php artisan route:list`, los tests y `artisan` (CLI sin opcache) ven la ruta nueva;
- el navegador responde `Route [...] not defined` para una ruta que sí existe;
- la página servida muestra una versión anterior de la vista.

Reglas:

- **Desarrollo (este repo):** `validate_timestamps=1` + `revalidate_freq=0` (chequeo en cada
  request). Es lo que trae el archivo del repo.
- **Producción:** `validate_timestamps=0` es lo correcto, **pero** cada despliegue debe terminar
  con un reinicio/carga Graceful de php-fpm (`kill -USR2 1` como master, o reinicio del contenedor)
  para que el opcache se vacíe. Un despliegue sin ese paso sirve código viejo de forma silenciosa.
- Después de cambios en rutas o en vistas, si la duda persiste: `php artisan optimize:clear` y
  reinicio de php-fpm.

## Docker

Incluir:

- `Dockerfile`
- `docker-compose.yml`
- configuración Nginx
- `.env.example`
- scripts de instalación/arranque

La imagen de producción debe evitar herramientas de desarrollo innecesarias.

## PHP

Configurar:

- OPcache;
- PHP-FPM;
- límites razonables;
- extensiones mínimas requeridas.

## Laravel

En producción:

- `APP_ENV=production`
- `APP_DEBUG=false`
- cache de config;
- cache de rutas;
- cache de vistas;
- assets compilados.

## Base de datos

- PostgreSQL.
- backups regulares;
- migraciones controladas;
- no ejecutar comandos destructivos automáticamente.

## Scheduler

Cron del host:

```text
* * * * * php /var/www/html/artisan schedule:run
```

El comando real debe adaptarse a la ruta del contenedor/instalación.

## Redis

No es obligatorio para la instalación pequeña.

Si se utiliza, documentar qué funcionalidades dependen de él.

## Archivos

Usar Laravel Filesystem para permitir:

- local;
- S3;
- MinIO.

## Operación

Documentar:

- backup;
- restore;
- actualización;
- migraciones;
- rollback;
- logs;
- health checks;
- permisos de almacenamiento.
