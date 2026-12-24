# IAM Manage IT

Sistema de gestión para prestadores de servicios de IT: clientes, afiliaciones, finanzas, equipos,
servicios, laboratorio, presupuestos, QR, garantías, reportes, inventario, mesa de ayuda y un
asistente acotado de Google Chat.

Monolito modular construido con **Laravel 12**, **PHP 8.4**, **PostgreSQL** y Blade + Alpine.js + Tailwind (Livewire no está instalado). Sin microservicios ni SPA separada. Toda la numeración comercial se genera de forma
transaccional mediante `document_sequences`; el historial financiero y técnico es append-only.

## Requisitos

- PHP 8.4.1+ (lo exige `composer.lock`) con `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `dom`, `curl`, `zip`, `intl`, `bcmath`, `gd`.
- Composer 2.
- Node 20+ (para compilar los assets con Vite).
- PostgreSQL 17 (o Docker + Docker Compose).

## Instalación con Docker

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
npm install && npm run build
```

La aplicación queda en `http://localhost:8080`. PostgreSQL se expone en `localhost:6000`
(usuario `iam_user`, base `iam_manage_it`; cambiar las credenciales en `.env` para producción).

## Instalación local

```bash
composer install
cp .env.example .env
php artisan key:generate
# Ajustar DB_* en .env a una PostgreSQL existente
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

## Módulos principales

| Dominio | Qué resuelve |
|---|---|
| Clientes y afiliaciones | Altas persona/empresa, planes con `plan_items`, precios históricos y límites por tipo de equipo |
| Finanzas | Cuenta corriente reconstructible: cargos, pagos con allocations, créditos, débitos, reintegros y ajustes; morosidad configurable e idempotencia |
| Equipos | Identidad permanente `EQ-`, atributos dinámicos, estados, topología, QR opaco y garantías |
| Servicios y agenda | Órdenes `OS-`, asignaciones append-only, turnos, historial técnico y acciones estandarizadas |
| Laboratorio | Ingresos `LAB-`, accesorios, credenciales cifradas y egreso verificado |
| Presupuestos y QR | Presupuestos `PRE-`, conversión controlada, etiquetas, stickers y relevamiento |
| Inventario | Detecciones, responsables, cobertura, inventario mensual/inicial y mapa de dependencias |
| Mesa de ayuda | Tickets `TKT-`, solicitudes `REQ-` y cambios `CHG-` con aprobación auditada |
| Sedes y casos | Sedes físicas compartidas y seguimiento técnico de casos `CAS-` |
| Google Chat | Asistente acotado: consultar/crear/cerrar tickets propios y cobertura de inventario |
| Reportes y API v1 | Reportes CSV/PDF, dashboard, búsqueda, notificaciones y API Sanctum |

## Seguridad y operación

- Autorización por permisos granulares (`{modulo}.{accion}`), no por nombre de rol.
- Módulos desactivables: ocultan menús y bloquean rutas sin borrar datos.
- Auditoría central en `audit_logs`; credenciales de laboratorio cifradas; secretos nunca en logs/QR.
- Scheduler con un único cron del sistema; comandos idempotentes.
- Índices, paginación y eager loading para evitar N+1.

## Comandos Artisan

| Comando | Uso |
|---|---|
| `php artisan migrate --seed` | Esquema + módulos, roles, matriz de permisos y secuencias |
| `php artisan inventory:baseline [--site=SIT-000001\|all] [--month=YYYY-MM]` | Inventario inicial por sede/mes (idempotente; un baseline existente no se modifica) |
| `php artisan finance:generate-membership-charges` | Cuotas de membresía (scheduler diario, idempotente) |
| `php artisan budgets:expire` | Expira presupuestos vencidos (scheduler diario) |
| `php artisan schedule:run` | Ejecutar desde un único cron del sistema cada minuto |

## Variables de entorno

Ver `.env.example` (nunca contiene valores reales). Además de `APP_*`, `DB_*`, `MAIL_*`,
`SESSION_*`, `CACHE_STORE` y `QUEUE_CONNECTION`, la Fase 10 agrega:

```dotenv
CHAT_GOOGLE_AUTH_MODE=google    # google (oficial) | bearer (relay propio)
CHAT_GOOGLE_AUDIENCE=           # número de proyecto de Google Cloud o URL del endpoint
CHAT_GOOGLE_ISSUER_EMAIL=       # sólo apps creadas como complemento de Workspace
CHAT_GOOGLE_BOT_TOKEN=          # sólo modo bearer (en claro o sha256:<hex>)
```

## Estado de inventario y Google Chat

- **Inventario:** operativo. Detecciones (append-only), identificación, responsables con historial,
  cobertura (`identificados con responsable / detectados`, objetivo 100 %), inventario mensual al
  cierre de cada mes, baseline por sede y mapa de dependencias filtrable por sede/activo
  (`/inventory/dependencies`). Reportes `inventory_coverage` e `inventory_monthly` en CSV y PDF.
- **Google Chat:** operativo. Endpoint `POST /api/v1/chat/google-chat`, verificado con el bearer
  firmado por Google según la documentación oficial. En Google Cloud, configurar la app de Chat con
  *HTTP endpoint URL* y *Authentication Audience* (número de proyecto o URL) y copiar ese valor en
  `CHAT_GOOGLE_AUDIENCE`. Cada remitente debe vincularse en **Google Chat → Identidades** a un
  usuario interno (y a un cliente para crear tickets). Comandos: `ayuda`, `mis tickets`,
  `ticket estado TKT-000001`, `ticket nuevo <asunto> | <descripción>`, `ticket cerrar TKT-000001`,
  `inventario cobertura [YYYY-MM]`. Nunca expone finanzas, credenciales, QR ni datos de terceros.

## Pruebas y calidad

```bash
composer test                                   # Unit + Feature (SQLite en memoria)
vendor/bin/pint --test                          # Estilo
vendor/bin/phpunit -c phpunit.integration.xml   # Integración PostgreSQL
```

La matriz de trazabilidad está en `docs/TRACEABILITY.md`, la estrategia de pruebas en
`docs/TESTING.md` y las decisiones arquitectónicas en `docs/DECISIONS.md`.

Última verificación (2026-12-21, PHP 8.4 + PostgreSQL 16): 819 tests Unit+Feature y 82 de
integración en verde, Pint en verde y `migrate:fresh --seed` correcto. CI en
`.github/workflows/tests.yml` (PHP 8.4; job de integración con PostgreSQL 17).

## Documentación

- `Requerimientos.txt`: requerimientos funcionales y técnicos.
- `docs/ARCHITECTURE.md`, `docs/DOMAIN.md`, `docs/DATABASE.md`, `docs/MODULES.md`: diseño.
- `docs/DECISIONS.md`: decisiones D001–D104 y sus consecuencias.
- `docs/API.md`, `docs/SECURITY.md`, `docs/TESTING.md`, `docs/UX.md`.
- `architecture/STATE-MACHINES.md` y `architecture/ERD.md`: estados y relaciones, incluida Fase 10;
  `docs/STATE-MACHINES.md` conserva el detalle de garantías de la Fase 7.
- `tasks/ROADMAP.md`: estado de las fases.

## Licencia

MIT (permisiva, compatible con Laravel y las dependencias del proyecto). Ver `LICENSE`.
