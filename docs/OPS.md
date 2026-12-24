# OPS — Operación, backup y restore

Guía operativa mínima para el entorno Docker (`iam-manage-it-app`, PostgreSQL `iam_manage_it`,
nginx http://localhost:8080). Fase 8 (#D033).

## Servicios

```text
app     php-fpm + artisan  (container: iam-manage-it-app, webroot /var/www/html)
db      PostgreSQL
nginx   http://localhost:8080
```

## Comandos frecuentes

```bash
# Consola artisan dentro del app
docker exec -it iam-manage-it-app php artisan <comando>

# Migrar + sembrar (desarrollo)
docker exec iam-manage-it-app php artisan migrate:fresh --seed --force

# Tests
docker exec iam-manage-it-app sh -c "CI=true php artisan test"
docker exec iam-manage-it-app sh -c "CI=true vendor/bin/phpunit -c phpunit.integration.xml"
docker exec iam-manage-it-app sh -c "vendor/bin/pint --test"

# Recargar php-fpm/opcache tras editar PHP (kill es builtin de sh)
docker exec iam-manage-it-app sh -c "kill -USR2 1"
```

## Backup (PostgreSQL)

Se usa `pg_dump` del contenedor de base de datos (nunca volcado de archivos mientras la DB escribe).

```bash
# Sólo el esquema + datos de la DB de la app (formato custom, comprimido)
docker exec <db-container> pg_dump -U postgres -d iam_manage_it -Fc -f /var/backups/backup-$(date +%F).dump

# Extraer el volcado fuera del contenedor
docker cp <db-container>:/var/backups/backup-YYYY-MM-DD.dump ./backups/
```

Consideraciones:

- Ejecutar con la app en modo mantenimiento o aceptando una ventana de consistencia para
  (mutating) exports (siguientes pasos).
- Validar el backup con `pg_restore -l <archivo>` periódicamente.

## Restore

```bash
# Restaurar sobre una DB vacía (destructivo: detiene el servicio o usa una DB temporal)
docker exec -i <db-container> pg_restore -U postgres -d iam_manage_it --clean --if-exists < backup.dump
```

Después del restore:

1. `php artisan migrate:status` para confirmar que el esquema coincide.
2. `php artisan view:clear` y `sh -c "kill -USR2 1"` en el app.
3. Smoke mínimo: login, dashboard, reportes, API `/api/v1/me`.

## Almacenamiento (adjuntos, QR/etiquetas)

- Disco `local` privado (Laravel Filesystem): `storage/app/private`.
- Backup del storage mediante copia de archivos en paralelo al volcado de la DB
  (`docker cp iam-manage-it-app:/var/www/html/storage/app/private ...`) — los paths en
  `attachments` son relativos al disco, así que restaurar la carpeta en el mismo lugar es
  suficiente.

## Cheat-sheet de la API v1 (Fase 8)

```bash
TOKEN=$(curl -s -H 'Content-Type: application/json' -d '{"email":"admin@iam-manage-it.local","password":"password"}' \
  http://localhost:8080/api/v1/login | jq -r .data.token)
curl -s -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/v1/me
curl -s -X POST -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/v1/logout
```

Todo cambio productivo (nueva migración, seeder, comando) debe acompañarse de su vuelta atrás
documentada y de la re-ejecución de los tests del bloque correspondiente.