# Auditoría inicial del proyecto — iam-manage-it

Fecha: 2026-08-24
Alcance: auditoría de repositorio y documentación previa a la primera implementación.
Este informe no modifica código funcional. Es el entregable de la Tarea 00 (análisis previo) y del punto 22 de las instrucciones de trabajo.

---

# Estado actual

- El repositorio **no contiene ninguna aplicación**: no existe proyecto Laravel, ni `composer.json`, ni `package.json`, ni migraciones, ni tests, ni Dockerfile.
- Contenido real del repositorio (27 archivos, todos documentación):

```text
AGENTS.md, README.md, MANIFEST.json, Requerimientos.txt
architecture/ERD.md, architecture/STATE-MACHINES.md
docs/ (11 documentos: API, ARCHITECTURE, CODING_STANDARDS, DATABASE,
       DECISIONS, DEPLOYMENT, DOMAIN, MODULES, SECURITY, TESTING, UX)
tasks/ (ROADMAP + tareas 00..07)
```

- **No es un repositorio git** (no existe `.git`). No hay historial, ni ramas, ni remoto.
- No hay artefactos generados, cachés, binarios ni secretos.
- Conclusión de estado: **proyecto greenfield con paquete de contexto documental completo**. El nivel de especificación es alto y mayoritariamente coherente; la implementación es 0%.

# Arquitectura detectada

Documentada en `docs/ARCHITECTURE.md`:

- Monolito modular sobre Laravel. Sin microservicios, sin Kubernetes, sin SPA separada.
- Capas: HTTP/Livewire → Controllers/Livewire Actions → Form Requests + Policies → Services/Actions → Reglas de dominio → Eloquent → PostgreSQL.
- Servicios transversales: Audit, Files, Notifications, Documents/PDF, QR, Search, Settings, Authorization.
- 20 módulos lógicos (Dashboard … Notifications), agrupados en base / dominio / presentación transversal, con reglas de dependencia documentadas (`docs/MODULES.md`).
- Multiempresa preparada desde el inicio mediante entidad `organizations` (decisión D009), aunque con una organización principal inicial.
- Automatización por Laravel Scheduler + cron único, procesos idempotentes (D010).
- La modularidad se implementa a nivel lógico/autorización (tabla `modules` + gating), nunca eliminando datos al desactivar.

La arquitectura documentada es adecuada para los requisitos y consistente con `Requerimientos.txt` (#5, #41, #46). No se detectan decisiones arquitectónicas contradictorias entre documentos.

# Stack detectado

## Stack documentado (objetivo)

| Componente | Valor documentado | Fuente |
|---|---|---|
| Laravel | 12 o estable compatible | README, Requerimientos #2 |
| PHP | 8.4 o estable recomendado | README, Requerimientos #2 |
| Base de datos | PostgreSQL | docs/DATABASE.md |
| Frontend | Blade + Livewire + Alpine.js + Tailwind CSS | docs/D002 |
| Servidor web | Nginx + PHP-FPM | docs/DEPLOYMENT.md |
| Infraestructura | Docker Compose (nginx, app, postgres; redis/mailpit opcionales) | Requerimientos #4/#42 |
| Cache/colas | Redis opcional; instalación pequeña sin Redis | D004 |
| Scheduler | cron del host → `php artisan schedule:run` cada minuto | docs/DEPLOYMENT.md |
| API | `/api/v1/`, autenticada, no expone todo internamente | docs/API.md |

## Stack realmente instalado en este entorno de trabajo

| Herramienta | Estado |
|---|---|
| PHP | **No instalado** |
| Composer | **No instalado** |
| Docker / Docker Compose | **No instalado** |
| PostgreSQL (cliente/servidor) | **No instalado** |
| Node.js | v24.12.0 (suficiente para build de assets) |
| winget | v1.29.290 (viable para instalar dependencias) |

**Hallazgo operativo:** el entorno actual no puede ejecutar Laravel ni PostgreSQL. Antes de Fase 0 debe instalarse Docker Desktop (opción recomendada: replica el stack objetivo) o bien PHP 8.4 + Composer + PostgreSQL local. Este punto se lista como riesgo/dependencia.

# Base de datos detectada

- **No existe base de datos física ni migraciones.** Todo el modelo está documentado:
  - `architecture/ERD.md`: diagrama conceptual (mermaid).
  - `docs/DATABASE.md`: convenciones y listado de ~45 tablas por dominio.
  - `docs/DOMAIN.md`: entidades, relaciones esenciales e identificadores legibles (`EQ-0000001`, `OS-000001`, `CAS-000001`, `PRE-000001`, `LAB-000001`).

- Convenciones fijadas: PK UUID/ULID cuando hay exposición pública; FK con índice; `created_at/updated_at`; soft delete solo donde el dominio lo permita (**prohibido como corrección financiera**); money `numeric(14,2)`; índices prioritarios ya definidos (dni, email, internal_code, serial_number, numbers de documentos, `financial_movements(client_id, occurred_at)`, `payment_allocations(charge_id)`, `equipment_history(equipment_id, occurred_at)`).
- Integridad financiera definida como sistema de movimientos reconstruible (`saldo = cargos − pagos aplicados ± ajustes/débitos/créditos − reintegros`), con `payment_allocations` como entidad de asignación (D005/D006). Fórmula final pendiente de formalización en servicio de dominio + tests (entregable Tarea 00).
- Brechas detectadas en el modelo documentado: ver sección **Inconsistencias** (I1–I6). Ninguna invalida el diseño general; todas son resolubles antes/durante las fases correspondientes.

# Funcionalidades existentes

**Ninguna.** No hay código ejecutable, UI, endpoints, migraciones, seeders ni tests.

Lo único "existente" es el paquete de gobernanza:

- Instrucciones de trabajo y criterio de calidad (AGENTS.md).
- Especificación funcional primaria (Requerimientos.txt, 108 secciones).
- Arquitectura, dominio, DB, seguridad, testing, despliegue, API, UX, estándares de código.
- Máquinas de estados parciales y ERD conceptual.
- Roadmap de 9 fases (Fase 0..8) y 8 tareas con checklists.

# Funcionalidades faltantes

Todas las funcionales. Resumen por fase del roadmap:

| Fase (roadmap) | Alcance | Estado |
|---|---|---|
| 0 — Fundación | Proyecto Laravel, Docker, Nginx, PostgreSQL, auth, users, roles/permisos, modules, settings, organization, auditoría base, layout Blade, sidebar, health check, tests base | Falta todo |
| 1 — Clientes y afiliaciones | Clients, empresas, plans, plan_items, affiliations (+histórico de precio), historial de estado, cobertura/límites, permisos, tests | Falta todo |
| 2 — Finanzas | Cuenta corriente: cargos, pagos, allocations, créditos, débitos, reintegros, ajustes, métodos de pago, comprobantes, morosidad configurable, scheduler idempotente, tests exhaustivos | Falta todo |
| 3 — Equipos | Tipos, atributos dinámicos, equipos con identidad permanente, estados/condición, ubicación, código interno + identificador seguro, snapshots, historial base, cobertura por plan | Falta todo |
| 4 — Servicios y casos | Specialists, services (N—N equipment), assignments, appointments, cases, case_events, service_actions, resumen técnico, línea de tiempo, metadata remota | Falta todo |
| 5 — Laboratorio | Ingresos, accesorios, estado físico, fotografías, credenciales cifradas+auditadas, egreso, comprobante PDF | Falta todo |
| 6 — Presupuestos | Budgets + items (snapshot histórico), spare parts, aprobación, conversión controlada a servicio, garantías | Falta todo |
| 7 — QR/inventario/relevamiento | QR persistente, generación backend SVG/PNG/PDF, escaneo público/privado, escáner cámara, modo rápido, etiquetas/stickers masivos, import CSV/XLSX, export CSV/XLSX/PDF, certificado relevamiento | Falta todo |
| 8 — Reportes/hardening | Dashboard (+financiero), reportes con filtros/export, búsqueda global, notificaciones, API v1, auditoría completa, performance/security/N+1 audit, backup/restore, docs operativas | Falta todo |

Adicionalmente faltan (transversales, no asignados explícitamente a una tarea): CI básico, `.env.example`, Pint/phpStan config, plantilla de PR/commits convencionales.

# Requerimientos cubiertos

Interpretación: "cubierto" = especificado en documentación y trazable a una fase. Implementación cubierta = 0%.

| Dominio de requisito (Requerimientos.txt) | Cobertura documental | Implementación |
|---|---|---|
| #1–5 Objetivo, stack, frontend, infra, modularidad | Completa | 0% |
| #6–11 Clientes, estado de cuenta, afiliaciones, planes flexibles (plan_items), precio histórico | Completa (con decisión abierta sobre modelado de empresas) | 0% |
| #12–14 Equipos, ficha dinámica, límites/advertencias configurables | Completa | 0% |
| #15 Inventario/relevamiento, import/export | Completa | 0% |
| #16–21 Especialistas, roles/permisos granulares, servicios, secretaría, remotos, agenda | Completa | 0% |
| #22–26 Laboratorio: ingreso, accesorios, credenciales cifradas, orden de ingreso, egreso | Completa (brecha de cardinalidad entry↔equipment, I1) | 0% |
| #27–29 Presupuestos, repuestos, relación presupuesto→reparación | Completa | 0% |
| #30–37 Cuotas, dashboard, reportes, auditoría, archivos, búsqueda global, notificaciones, seguridad | Completa | 0% |
| #38–39 API v1 y modelo de datos | Completa (mecanismo de auth API abierto) | 0% |
| #40–45 Diseño, rendimiento, docker, pruebas, seeders, UX | Completa | 0% |
| #46 Fases | Alineada con tasks/ROADMAP.md | — |
| #49–58 QR, escaneo, etiquetas, stickers (inventario/relevamiento/revisión/garantía), garantías | Completa | 0% |
| #59–62 Configuración de empresa prestadora, multiempresa preparada, branding en documentos, certificado de relevamiento | Completa | 0% |
| #63–68 Flujo QR optimizado, modo rápido, historial de etiquetas, requisitos técnicos QR/print | Completa | 0% |
| #69–90 Finanzas avanzadas: cuenta corriente, medios de pago, cobros, pagos parciales/adelantados, créditos, reintegros, notas, morosidad configurable, estados separados, historial de cambios, suspensión automática, aplicación de pagos, comprobantes, auditoría financiera, scheduler, dashboard financiero | Completa y de alta calidad (modelo movements + payment_allocations) | 0% |
| #91–108 Casos, intervenciones, historial técnico consolidado, acciones estandarizadas, resúmenes, timeline, snapshots, filtros, integridad del historial | Completa | 0% |

# Requerimientos no cubiertos

Ningún requerimiento queda sin especificación documental que lo impida implementar. Los siguientes puntos quedan **parcialmente especificados** y requieren decisión o precisión antes de su fase (detalle en Inconsistencias y Decisiones pendientes):

1. Modelado de empresa cliente vs persona (¿subtype de client o agregado `companies`?) — afecta Fase 1 y FKs de equipment/budgets/services.
2. Cardinalidad ingreso de laboratorio ↔ equipos (falta entidad puente `laboratory_entry_equipment` o equivalente) — afecta Fase 5.
3. Numeración fiscal vs interna, IVA por defecto, AFIP/ARCA, moneda, redondeos — bloqueantes solo para reglas fiscales definitivas (DECISIONS puntos 1–6); el núcleo de movimientos puede avanzar con montos contractuales neutrales.
4. Mecanismo de autenticación de la API (Sanctum/token) — diferible a Fase 8.
5. Estrategia de campos extra por método de pago (metadata semiestructurada) — decidir en Fase 2.
6. Máquinas de estado faltantes (refunds, laboratory entries, garantías, estados de equipo, payment methods) — completar documentación antes de codificar esas transiciones.

# Inconsistencias

Detectadas comparando Requerimientos.txt vs docs vs architecture. Ninguna es estructuralmente grave; todas deben resolverse documentadamente.

- **I1 (Importante) — Laboratorio ↔ Equipos.** `DOMAIN.md` dice "LaboratoryEntry: ingreso físico de uno o varios equipos"; `DATABASE.md` define `laboratory_entry_items` como accesorios; `ERD.md` solo relaciona SERVICES→LABORATORY_ENTRIES. No existe tabla que vincule la entrada con los equipos ingresados. Propuesta: agregar `laboratory_entry_equipment (entry_id, equipment_id, condition_in, ...)` y reservar `laboratory_entry_items` para accesorios; permitir entrada de equipo aún-no-registrado (alta inline durante el ingreso).
- **I2 (Importante) — financial_accounts.** `DATABASE.md` incluye `financial_accounts`, pero `ERD.md` relaciona CLIENTS directamente con FINANCIAL_MOVEMENTS. Decidir: movimientos referencian `client_id` directo (más simple, V1) y `financial_accounts` queda diferida, o se introduce cuenta intermedia. Recomendación V1: `client_id` directo + unique de negocio en cargos recurrentes.
- **I3 (Importante) — Roles/permisos.** `DATABASE.md` describe esquema propio (`roles`, `permissions`, `role_user`, `permission_role`) mientras que la opción por defecto del ecosistema (spatie/laravel-permission) usa otro esquema (`model_has_roles`, etc.). Decidir librería vs implementación propia acorde al esquema documentado; no mezclar.
- **I4 (Menor) — STATE-MACHINES incompleto.** Faltan máquinas/transiciones para: Refund (pendiente→aprobado→realizado/rechazado/cancelado), LaboratoryEntry, Guarantee (vigente/vencida/anulada — parcialmente derivables), Equipment.status, PaymentMethod activo/inactivo, LabelGeneration. Completar antes de implementar dichas transiciones.
- **I5 (Menor) — Estado "Morosa" de afiliación.** Requerimientos #11 enumera afiliación "Morosa", pero #80/DOMAIN separan estado contractual vs financiero (la morosidad vive en el estado financiero). Confirmar que affiliation NO tiene estado Morosa (la máquina en STATE-MACHINES.md ya lo refleja así). Documentar la resolución.
- **I6 (Importante) — Estado de cargo derivado.** Requerimientos #30 define cuotas con estados (Pendiente/Pagado/Vencido/Cancelado) y #73/#88 exigen saldo desde allocations. Riesgo de doble fuente de verdad. Regla a formalizar: `charges.status` es **dato calculado/cache** derivado de `payment_allocations` + fechas, recalculado transaccionalmente tras cada movimiento; nunca editado a mano.
- **I7 (Menor) — equipment_locations.** Ambiguo: ¿ubicación actual (columna) o historial de ubicaciones (tabla)? Definir semántica en Fase 3 (recomendación: columna actual en `equipment` + eventos en `equipment_history`; `equipment_locations` como catálogo si se requiere normalizar ubicaciones).
- **I8 (Menor) — service_assignments.** No definido si es historial de reasignaciones de especialista o tabla operativa. Definir en Fase 4 (recomendación: historial append-only; `services.specialist_id` = vigente cacheada o derivada del último assignment).
- **I9 (Menor) — QRIdentity 1—1 vs regeneraciones.** La identidad es 1—1 (correcto), pero existen regeneración gráfica e historial de impresiones (`label_generations`). Aclarar contenido de `qr_identities` (token opaco, url, created_at inmutable) vs `label_generations` (solicitudes de impresión). Sin conflicto real, solo precisión.
- **I10 (Menor) — Empresas como clientes.** `DATABASE.md` deja `companies` condicionado ("si se decide separar"); Requerimientos #6/#60 piden cliente persona/empresa/organización y organización prestadora separada. Necesita decisión explícita (ver D-pendiente 2).
- **I11 (Menor) — Tooling de pruebas/estilo.** TESTING.md no fija PHPUnit vs Pest; CODING_STANDARDS fija PSR-12 pero no configura Pint/phpstan. Decisión reversible tipo A.
- **I12 (Menor) — Import/Export.** Requerimientos #15/#32 exigen CSV/XLSX/PDF sin definir librerías ni política de licencias. Decisión técnica reversible (A/B).

# Riesgos críticos

1. **Integridad financiera (alto impacto).** Dobles asignaciones de pagos, condiciones de carrera concurrentes, redondeos flotantes, saldos no reconstruibles.
   Mitigaciones obligatorias: transacciones con bloqueo pesimista (`SELECT … FOR UPDATE`) en pago/asignación; CHECK constraints (`amount > 0`, `allocated_amount <= charge_amount` vía validación de dominio + constraint de suma); unicidad idempotente de generación de cuotas (`affiliation_id, period_year, period_month, type` UNIQUE); montos en `numeric(14,2)` (nunca float); reversión solo mediante movimientos correctivos vinculados al original; comando scheduler idempotente probado con doble ejecución.
2. **Decisiones fiscales/contables indefinidas (bloqueante parcial).** IVA, AFIP/ARCA, moneda única/multi-moneda, numeración fiscal, redondeos. No inventarlas. El núcleo de movimientos puede implementarse neutral (montos contractuales, sin cálculo impositivo); presupuestos usan "impuesto configurable genérico" documentado como supuesto reversible hasta confirmación.
3. **Entorno local vacío.** Sin PHP/Composer/Docker no puede ejecutarse nada. Bloqueante operativo de Fase 0; resolver instalando Docker Desktop (preferente) o PHP 8.4+Composer+PostgreSQL.
4. **Pérdida de APP_KEY.** Las credenciales de laboratorio cifradas serían irrecuperables. Exigir respaldo seguro de APP_KEY fuera del repo y procedimiento documentado de rotación.
5. **Avance de fase con fallos críticos.** ROADMAP lo prohíbe explícitamente; hacer cumplir con criterios de salida verificables por fase (tests verdes, lint, revisión de permisos).

# Riesgos de seguridad

- Credenciales de laboratorio: exigir cast cifrado, permiso dedicado (`laboratory.credentials.reveal`), auditoría por consulta, exclusión de logs/listados/exportaciones/QR/API pública.
- QR público: riesgo de enumeración y fuga de datos → token opaco aleatorio (no secuencial, no internal_code), URL firmada si aplica, rate limiting, whitelist configurable de campos visibles (jamás DNI/credenciales/datos privados), comportamiento público/privado según auth.
- Archivos adjuntos: disco privado (no public), descarga solo por ruta autorizada con Policy, validación de MIME real + extensión + tamaño configurable, nombres regenerados server-side, sanitización.
- Autorización: Policies/Gates en backend siempre (nunca ocultamiento visual); middleware de módulo activo; denegación por defecto.
- Validación: Form Requests en todo write; protección mass assignment (`$fillable` estrictos).
- CSRF/XSS/rate limiting/password hashing: estándar Laravel + headers de sesión seguros; escapado por defecto en Blade ({!! !!}} prohibido salvo HTML confiable controlado).
- Secretos: `.env` fuera del repo; `.env.example` sin valores reales.
- Auditoría: registrar cambios de permisos, financieros, aprobaciones, consultas de credenciales, bajas y correcciones de historial; proteger audit_logs contra edición/borrado desde la app.

# Riesgos de datos

- Uso indebido de soft delete como corrección financiera (prohibido por DATABASE.md): reforzar con revisiones y tests que verifiquen inmutabilidad.
- Históricos: precio de afiliación (`affiliations.monthly_amount` contractual), items de presupuesto como snapshot, garantías y estados históricos — preservar valor histórico ante cambios posteriores (tests específicos).
- Atributos dinámicos: definir tipo de dato/validaciones/opciones por definición; evitar todo-texto sin razón (DATABASE.md) — diseñar casting tipado en Fase 3.
- audit_logs/equipment_history: garantizar referencia al evento origen (service_id, case_id, entry_id) para evitar segunda fuente de verdad desconectada; correcciones append-only con autoría.
- Zona horaria y fechas: definir TZ de aplicación (pendiente en DECISIONS #7); almacenar UTC y presentar en TZ organizacional.
- Backups: ausencia total hasta Fase 0/8; establecer backup/restore probado temprano (aunque sea manual documentado) antes de datos reales.
- Seeders: no depender del orden accidental para integridad; datos falsos jamás en producción.

# Riesgos de rendimiento

- Historial técnico consolidado (timeline que une services, cases, laboratory, snapshots, guarantees, relevamientos): mayor riesgo de N+1 y queries pesadas. Mitigar con eager loading selectivo, consultas UNION acotadas por equipo, índice `equipment_history(equipment_id, occurred_at)`, paginación/cursor en timeline.
- Listados (clientes, equipos, servicios): paginación server-side obligatoria; índices priorizados ya definidos; búsquedas por columnas indexadas (dni/email/internal_code/serial_number/números).
- Livewire: componentes enfocados, debounce en búsquedas, evitar stateful grandes; nunca accessors con query oculta.
- Dashboard/reportes: agregados SQL puntuales con filtros por fecha; caché solo si se justifica medición; evitar cargar tablas completas.
- Generación PDF/QR: procesos puntuales bajo demanda; sin workers residentes; assets compilados en build (Node nunca residente en producción).
- Infraestructura baja: OPcache + PHP-FPM tuning; Redis solo opcional; no introducir infraestructura sin justificación.

# Decisiones pendientes

Clasificación: A = no bloqueante (decidir y documentar supuesto reversible) · B = importante (registrar en DECISIONS.md antes de cerrar la fase afectada) · C = bloqueante (detener esa parte hasta resolver).

## Heredadas de docs/DECISIONS.md (puntos 1–23)

| # | Tema | Clasificación | Fase límite |
|---|---|---|---|
| 1 | IVA incluido/excluido por defecto; alícuotas | C para reglas fiscales definitivas; B para presupuestos (usar % configurable documentado) | 2/6 |
| 2 | Alícuotas permitidas | C (ídem) | 2/6 |
| 3 | Numeración fiscal vs interna | B (V1: numeración interna por organización; fiscal diferida) | 1/2 |
| 4 | AFIP/ARCA facturación electrónica | C si se exige; asumir NO en V1 salvo indicación | post-V1 |
| 5 | Moneda única o múltiple | B (asumir moneda única, campo currency diferido) | 2 |
| 6 | Redondeo financiero | B (definir: round half-up a 2 decimales en totales; centavos exactos en allocations) | 2 |
| 7 | Zona horaria por organización | A (app TZ America/Argentina/Buenos_Aires por defecto) | 0 |
| 8 | Calendario laboral/feriados | A (fuera de V1) | — |
| 9 | Políticas de cancelación | A | 4 |
| 10 | Reglas exactas de cobertura de afiliación | B (qué cuenta como "cubierto": equipos activos? por afiliación vigente?) | 1/3 |
| 11 | Servicios cubiertos por plan además de cantidad | B (V1: cobertura = cantidades por tipo; extras diferidos) | 1 |
| 12 | Empresa cliente y propietaria simultáneo | B | 1 |
| 13 | Múltiples propietarios históricos de un equipo | B (propuesta: ownership history vía events; dueño vigente único) | 3 |
| 14 | Privacidad de datos médicos | B (si habrá equipos médicos: tratar atributos sensibles igual que credenciales) | 3/5 |
| 15 | Retención de fotos/documentos | A (sin límite en V1, configurable después) | 5 |
| 16 | Política de backup/retención | B (mínimo operativo documentado en Fase 0/8) | 0/8 |
| 17 | Proveedor de correo | A (SMTP configurable + mailpit dev) | 0 |
| 18 | WhatsApp oficial futuro | A (interfaz de notificaciones abstracta) | 8 |
| 19 | Firma digital/electrónica | A (fuera de V1) | — |
| 20 | Multi-moneda | B (ídem 5) | 2 |
| 21 | Multi-sucursal | A (fuera de V1; organizations ya prepara multiempresa) | — |
| 22 | Stock de repuestos con movimientos en V1 o solo catálogo | B (Requerimientos #28 dice catálogo simple con stock opcional → V1 catálogo+stock simple sin movimientos) | 6 |
| 23 | Portal del cliente en V1 | A (no; API preparada) | post-V1 |

## Nuevas detectadas por esta auditoría

| # | Tema | Clasificación | Recomendación |
|---|---|---|---|
| 24 | Modelo de empresa cliente (subtype de clients vs companies agregado) | B | Un solo agregado `clients` con `type=person/company` + `client_contacts`; `companies` del sistema = `organizations` (prestadora). Evitar dos jerarquías paralelas |
| 25 | Cardinalidad LaboratoryEntry↔Equipment (I1) | B | Agregar `laboratory_entry_equipment`; items = accesorios |
| 26 | financial_accounts sí/no (I2) | B | V1 sin cuentas intermedias: movimientos con `client_id` directo |
| 27 | RBAC propio vs spatie/laravel-permission (I3) | B | Evaluar spatie (madurez, caching) mapeando a permisos granulares documentados; si propio, respetar esquema de DATABASE.md |
| 28 | Auditoría: propia (audit_logs) vs spatie/activitylog | B | Tabla propia simple acorde a DATABASE.md; librería solo si aporta (auditoría de modelos Eloquent) |
| 29 | Librería PDF | A | Dompdf (pure PHP, sin binarios) propuesta; reversible |
| 30 | Librería QR | A | bacon/bacon-qr-code (base de endroid) SVG/PNG backend; reversible |
| 31 | Import/Export XLSX/CSV | A | openspout/league-csv (livianos, streaming) o maatwebsite/excel si se justifica; reversible |
| 32 | Pest vs PHPUnit | A | Pest sobre PHPUnit (estándar Laravel 12); reversible |
| 33 | Auth API (Sanctum u otra) | A | Sanctum tokens personales; diferir a Fase 8 |
| 34 | Metadata extra de payment_methods (I12) | B | Columna jsonb validada por esquema por método; no usar JSON para relaciones |
| 35 | Semántica equipment_locations / service_assignments (I7/I8) | B | Ubicación actual en equipment + eventos; assignments = historial append-only |
| 36 | Estados faltantes en STATE-MACHINES (I4) | B | Completar documento antes de codificar refunds/laboratorio/garantías/equipment |
| 37 | Instalación de entorno local (Docker vs PHP nativo) | B (operativo) | Docker Desktop preferente; alternativa laravel herd/php nativo |

# Dependencias

## De infraestructura (faltantes en el entorno)

- Docker Desktop (nginx, php-fpm, postgres, mailpit opcional) **o** PHP 8.4 + Composer + PostgreSQL local. Cron del host o contenedor para scheduler.
- Node.js ya disponible (v24) para build de assets (Vite/Tailwind).

## De paquetes Composer (candidatos, cada uno requiere justificación al incorporarse)

- `laravel/framework` (núcleo), `laravel/tinker`, `laravel/pint` (estilo), `larastan/larastan` (análisis estático, recomendado).
- Auth API futura: `laravel/sanctum` (Fase 8).
- RBAC: `spatie/laravel-permission` **o** implementación propia según decisión 27.
- PDF: dompdf u equivalente (decisión 29). QR: bacon/bacon-qr-code (30). Import/Export: openspout/league-csv (31).
- Evitar: colas/workers, Elasticsearch, Redis obligatorio, cualquier SaaS externo para QR/PDF (Requerimientos #66 exige autonomía offline).

## Entre módulos (documentadas en MODULES.md, ampliar matriz en Tarea 00)

Finance→Affiliations→Clients · Services→Clients/Equipment/Specialists · Laboratory→Equipment · Budgets→Clients/Services/SpareParts · Cases→Services/Equipment · QR/Labels→Equipment · Reports→(todos, lectura).

# Plan de implementación recomendado

Se mantiene el roadmap existente (es correcto y completo). Se precisan criterios de salida por fase y pasos inmediatos:

**Paso 0 — Cierre de Tarea 00 (análisis)**
- Completar entregables pendientes: mapa de entidades final, ERD técnico actualizado (incluye I1/I2), matriz módulo-dependencias completa, matriz de permisos inicial (roles × permisos granulares), fórmula financiera formalizada, estrategia de identificadores (ULID público + códigos legibles con secuencia por organización), estrategia archivos/PDF/QR, plan de pruebas detallado.
- Registrar en DECISIONS.md las decisiones B/A arriba listadas con sus supuestos.
- Resolver entorno local (instalar Docker o stack PHP).

**Fase 0 — Fundación (Tarea 01)**
Salida: `docker compose up` levanta app+postgres+nginx; login funcional; usuarios/roles/permisos/modules/settings/organization/audit base migrados y seedeados; layout Blade+sidebar modular por módulos activos; health check; tests base (auth, permisos, gating de módulos) en verde; pint/larastan configurados.

**Fase 1 — Clientes y afiliaciones (Tarea 02 parte contractual)**
Salida: CRUD clientes/planes/plan_items/afiliaciones con precio histórico inmutable, historial de estados auditado, cálculo de cobertura con advertencia excedentes (configurable bloquear/no), policies+tests (precio histórico, límites, suspensiones).

**Fase 2 — Finanzas (Tarea 02 parte financiera)** ⚠ máxima criticidad
Orden interno: financial core (movements+allocations) → charges → payments → credits/debits → adjustments → refunds → payment methods → comprobantes → morosidad configurable → scheduler idempotente.
Salida: reconstrucción de saldo testeada exhaustivamente (los 20 casos de TESTING.md), doble ejecución de scheduler sin duplicados, concurrencia probada, reversión solo por movimientos correctivos.
Bloqueo parcial: sin reglas fiscales definitivas, montos neutrales; presupuesto con impuesto genérico configurable recién en Fase 6.

**Fase 3 — Equipos** (identidad permanente, tipos, atributos dinámicos tipados, snapshots, historial base, cobertura por plan).

**Fase 4 — Servicios y casos** (specialists, services N—N equipos, assignments, agenda liviana, casos con múltiples servicios, acciones estandarizadas, resumen editable, timeline consolidada).

**Fase 5 — Laboratorio** (ingreso con puente entry↔equipment, accesorios, fotos, credenciales cifradas+auditadas, egreso, comprobante PDF).

**Fase 6 — Presupuestos** (items snapshot, repuestos catálogo+stock simple, flujo de aprobación, conversión controlada, garantías + sticker garantía).

**Fase 7 — QR/Inventario/Relevamiento** (qr_identities token opaco, generación backend, escaneo público/privado, escáner cámara, modo rápido móvil, etiquetas/stickers/plantillas, bulk PDF, imports/exports, certificado).

**Fase 8 — Reportes/Hardening** (dashboards, reportes+exports, búsqueda global, notificaciones, API v1 sanctum, auditoría completa, performance/N+1/security audit, backup/restore probado, docs operativas).

Regla de avance: la del ROADMAP (no avanzar con fallos críticos de integridad/seguridad/datos) + verificación de checklist de salida de cada fase.

# Fase recomendada para comenzar

**Comenzar por: Tarea 00 (cerrar análisis y decisiones) + Fase 0 (Fundación, Tarea 01).**

Justificación: no existe ningún código; toda la cadena posterior (finanzas críticas, equipos, servicios) depende de la fundación (auth, RBAC, módulos, settings, organización, auditoría base). Además, hay un bloqueante operativo inmediato (entorno sin PHP/Docker) y un conjunto de decisiones clasificadas B que deben registrarse antes de tocar el modelo financiero.

Primer hito concreto propuesto:
1. Registrar decisiones 24–37 en `docs/DECISIONS.md`.
2. Actualizar ERD/STATE-MACHINES/DATABASE con I1–I9.
3. Preparar entorno (Docker Desktop o PHP+Composer).
4. Scaffold Laravel 12 + Docker + PostgreSQL + auth + RBAC + modules + settings + organization + audit base + tests base (Tarea 01 completa).

# Archivos que deberían modificarse primero

Documentación (antes de codear):
1. `docs/INITIAL-AUDIT.md` — este informe (nuevo).
2. `docs/DECISIONS.md` — incorporar decisiones D011+ con clasificación y supuestos.
3. `architecture/ERD.md` — agregar `laboratory_entry_equipment`, clarificar `financial_accounts`/companies.
4. `architecture/STATE-MACHINES.md` — máquinas faltantes (refund, laboratory_entry, guarantee, equipment.status, payment_method, label_generation).
5. `docs/DATABASE.md` — precisar I1/I2/I7/I8/I12 y unicidad idempotente de cargos.
6. `tasks/00-analysis.md` — marcar entregables completados conforme se cierren.

Creación inicial de código (Fase 0, en este orden aproximado):
`composer.json` / `artisan` / scaffold Laravel 12 → `.env.example` → `docker-compose.yml` + `Dockerfile` + `docker/nginx.conf` → migraciones base (organizations, users, roles, permissions, role_user, permission_role, modules, module_settings, settings, audit_logs, attachments, notifications) → seeders (roles/permisos/admin/módulos) → middleware de módulos + Policies base → layout Blade + sidebar modular → health check → tests base + pint/larastan.

# Conclusión

- El proyecto está **documentalmente maduro** (arquitectura, dominio, finanzas basadas en movimientos, seguridad, UX y roadmap coherentes) pero **vacío de implementación (0%)**: es greenfield puro.
- No hay código preexistente que preservar; el riesgo principal no es de migración sino de **ejecución disciplinada**: respetar el orden de fases, no improvisar reglas fiscales/financieras y sostener calidad con tests desde el primer día.
- Hallazgos clave: (1) entorno local sin PHP/Docker — bloqueante operativo inmediato; (2) 6 inconsistencias documentales menores-medias (I1–I6) resolubles con decisiones puntuales; (3) ~14 decisiones nuevas clasificadas A/B, ninguna invalida el diseño; (4) los riesgos críticos concentran en integridad financiera, credenciales cifradas, QR público y backups tempranos.
- Recomendación: **iniciar Tarea 00 (cierre de decisiones y artefactos de análisis) y luego Fase 0 — Fundación**, con criterios de salida verificables y sin avanzar de fase con fallos críticos, tal como exige tasks/ROADMAP.md.

---

# Addendum — Cierre de Tarea 00 (2026-08-25)

Fecha de cierre: 2026-08-25
Alcance: cierre de diseño y decisiones de Tarea 00. NO se instaló software ni se escribió código.

## Resolución de inconsistencias I1–I9

| ID | Resuelta en | Solución técnica | Documentos actualizados |
|---|---|---|---|
| I1 | D011 | `laboratory_entries` + `laboratory_entry_equipment` (N:M entrada↔equipo con condición in/out) + `laboratory_entry_items` (accesorios ligados a equipo específico) + `laboratory_credentials` por equipo cifradas | DATABASE, DOMAIN, ERD, STATE-MACHINES |
| I2 | D012 | Sin `financial_accounts` en V1; `financial_movements.client_id` directo | DATABASE, DECISIONS |
| I3 | D015 | RBAC propio (users→roles→permissions, 5 tablas, Gates); spatie documentado como reversibilidad | DECISIONS, DATABASE, MODULES |
| I4 | D021 | Máquinas completas: LaboratoryEntry, Guarantee (derivos por fecha), Refund, Equipment.status, PaymentMethod, LabelGeneration sin máquina | STATE-MACHINES, DOMAIN |
| I5 | D022 | affiliation.status sin "morosa"; morosidad exclusivamente en clients.financial_status cacheado | DATABASE, STATE-MACHINES, DECISIONS |
| I6 | D014 | `charges.status` caché derivada de allocations (pending/partial/paid); "vencido" = query-time condition | DATABASE, DECISIONS |
| I7 | D020 | Ubicación en campo `location_description` de equipment + cambios en equipment_history; tabla `equipment_locations` eliminada de V1 | DATABASE, DOMAIN, DECISIONS |
| I8 | D019 | `service_assignments` append-only es fuente de verdad del especialista; `services.specialist_id` eliminado | DATABASE, DOMAIN, DECISIONS |
| I9 | D017/D007 | `qr_identities` = token opaco inmutable + rotación auditable; regeneraciones gráficas en `label_generations` | DATABASE, DOMAIN |

## Decisiones cerradas (D011–D028)

18 decisiones cerradas (ver `docs/DECISIONS.md`). Ninguna introduce regla de negocio inventada; todas cierran el modelo técnico que soporta requisitos existentes.

## Decisiones pendientes (humanas)

19 puntos listados en DECISIONS.md como "pendientes de confirmación humana", incluyendo fiscal (IVA/AFIP/moneda/redondeos) — nada impide avanzar fases 0–5; fiscal bloquea parcialmente automatismos financieros avanzados y presupuestos con impuestos.

## Documentos modificados

| Documento | Cambio |
|---|---|
| docs/DECISIONS.md | D001–D010 + D011–D028 cerradas + pendientes reclasificados |
| docs/DATABASE.md | Modelo completo por tablas: laboratorio (D011), finanzas (D012/D013/D014), RBAC propio, document_sequences, audit_logs, QR tokens, índices, idempotencia, fórmula corregida |
| docs/DOMAIN.md | Entidades nuevas, identificadores, finanzas inmutables, separación de dimensiones |
| architecture/ERD.md | Diagrama actualizado: puente laboratorio, allocations, refunds, secuencias, notas V1 |
| architecture/STATE-MACHINES.md | Todas las máquinas: Affiliation, Service, Budget, Case, LaboratoryEntry, Guarantee, Refund, FinancialMovement, Equipment.status, PaymentMethod, Appointment |
| docs/ARCHITECTURE.md | Secciones Autorización, Identificadores, Auditoría transversal |
| docs/MODULES.md | Matriz de dependencias entre módulos + convención permisos + matriz rol×alcance |
| docs/TRACEABILITY.md | 42 dominios trazados requerimiento→test |
| docs/TASK-00-CLOSURE.md | Checklist de cierre (nuevo) |
| tasks/00-analysis.md | Entregables marcados completados |

## Revisión cruzada

Verificación grep/contradicciones (2026-08-25): `financial_accounts`, `equipment_locations`, `morosa`, `specialist_id` y fórmula de saldo verificados — **sin contradicciones** entre documentos actualizados. Estado: CONSISTENTE.

## Estado de cierre

✅ Diseño cerrado. 18 inconsistencias identificadas y resueltas. 19 decisiones fiscales/negocio pendientes (humanas) clasificadas e identificadas. Tarea 00 completada.

Para el seguimiento completo: `docs/TASK-00-CLOSURE.md`.
