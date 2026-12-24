# Decisiones y puntos a confirmar

Registro central de decisiones. Las decisiones marcadas CERRADAS fueron analizadas contra `Requerimientos.txt` y no introducen reglas de negocio nuevas: solo cierra el modelo técnico que las soporta.

## Decisiones ya establecidas

### D001 — Arquitectura

Monolito modular Laravel.

### D002 — Frontend

Blade + Livewire + Alpine + Tailwind.

### D003 — DB

PostgreSQL.

### D004 — Redis

Opcional.

### D005 — Finanzas

Cuenta corriente basada en movimientos.

### D006 — Pagos

Asignaciones mediante `payment_allocations`.

### D007 — QR

Identificador persistente + URL/identificador seguro.

### D008 — Historial

Consolidación desde eventos reales; no alterar silenciosamente históricos.

### D009 — Multiempresa

Preparado desde el inicio mediante organización/prestadora (`organizations`).

### D010 — Automatización

Laravel Scheduler + cron, procesos idempotentes.

---

## Decisiones cerradas en Tarea 00

### D011 — Laboratorio: ingreso, equipos y accesorios (resuelve I1) — CERRADA

**Problema.** `DOMAIN.md` definía LaboratoryEntry para "uno o varios equipos", pero el modelo solo tenía `laboratory_entries` + `laboratory_entry_items` (accesorios), sin vínculo entrada↔equipo. El ERD tampoco lo expresaba.

**Decisión.** Estructura de tres tablas con responsabilidades separadas:

- `laboratory_entries` — la orden de ingreso (número LAB-, cliente, fechas, estado del ingreso como proceso, problema informado, egreso).
- `laboratory_entry_equipment` — puente entrada↔equipo (N:M controlada): condición física de ingreso por equipo, condición de egreso, observaciones. Un ingreso admite uno o varios equipos sin duplicar datos del equipo.
- `laboratory_entry_items` — accesorios entregados, cada uno ligado a una fila de `laboratory_entry_equipment` (un cargador acompaña a una notebook concreta). Permite verificación completa al egreso.
- `laboratory_credentials` — credenciales por EQUIPO (no por ingreso): la credencial pertenece a la identidad del dispositivo; se registra/revela con auditoría.
- `laboratory_entry_status_history` — historial de estados del ingreso.

**Verificación contra requisitos.** Compatible con #22–#26 (ingreso, estado recibido, accesorios múltiples con cantidad/descripción/estado, comprobante, egreso con diagnóstico/trabajo/estado final). No contradice ninguno.

**Tipo.** Modelo de datos. Documentos afectados: DATABASE, DOMAIN, ERD, STATE-MACHINES.

### D012 — Finanzas: sin `financial_accounts` en V1 (resuelve I2) — CERRADA

**Problema.** `DATABASE.md` listaba `financial_accounts` mientras el ERD relacionaba CLIENTS directamente con FINANCIAL_MOVEMENTS.

**Análisis.** Los requisitos hablan siempre de "cuenta corriente del cliente" (#69–#90). La cuenta NO es una entidad con ciclo de vida propio: es la proyección de los movimientos de un cliente. Introducir una tabla intermedia añade joins y reglas sin beneficio actual.

**Decisión.**
- `financial_movements.client_id` referencia directa al cliente. La cuenta corriente ES el conjunto de movimientos del cliente.
- `financial_accounts` queda FUERA de V1. Se reabrirá solo si aparece necesidad real (subcuentas, escrow, cuentas por organización). Ningún documento V1 debe referenciarla.
- El saldo nunca se almacena como única verdad: columna cacheada opcional en `clients` recalculable desde movimientos (ver D013).

**Verificación.** Cumple #88 (reconstruibilidad) e #89 (modelo recomendado). No contradice requisitos.

### D013 — Formalización de signos, saldo y reconstrucción financiera — CERRADA

Regla de dominio (implementación futura en servicio + tests exhaustivos; aquí se fija el contrato):

Convención: cada movimiento tiene `amount` **con signo** (`numeric(14,2)`, CHECK `amount <> 0`) y `type`:

| type | Signo | Efecto sobre el saldo |
|---|---|---|
| charge | + | aumenta deuda |
| debit (nota de débito / recargo autorizado) | + | aumenta deuda |
| payment | − | disminuye deuda en la parte ASIGNADA (`payment_allocations`); el remanente no asignado permanece como saldo a favor |
| credit (nota de crédito / bonificación / descuento) | − | disminuye deuda |
| adjustment | ± | según corrección (siempre vinculado a otro movimiento) |
| refund (ejecutado) | + | consume saldo a favor (el dinero salió hacia el cliente) |

```text
saldo(cliente) = SUM(financial_movements.amount)
```

Ejemplo verificado:

```text
01/08 charge  cuota agosto            +20.000 → saldo +20.000
05/08 payment transferencia          −60.000 (20.000 asignado a la cuota,
                                              40.000 sin asignar) → saldo −40.000
10/08 refund  reintegro ejecutado    +10.000 → saldo −30.000
```

Definiciones derivadas:
- `deuda real = MAX(saldo, 0)` considerando período de gracia y reglas configurables (#78–#79).
- `crédito disponible = |MIN(saldo, 0)| − Σ(reintegros aprobados no ejecutados)`.
- Reconstrucción: cualquier estado financiero cacheado debe poder recalcularse recorriendo movimientos por `(client_id, occurred_at)`. Test obligatorio de reconstrucción.
- Concurrencia: asignaciones dentro de transacción con bloqueo pesimista (`SELECT … FOR UPDATE`) sobre el cargo; invariantes: `allocation.amount > 0` (CHECK) y `Σ allocations ≤ charge.amount` (servicio + tests; constraint adicional opcional).
- Idempotencia: `financial_movements.idempotency_key` UNIQUE NULLable para API/scheduler; generación de cuotas protegida además por índice único parcial (ver DATABASE).

**Verificación.** Implementa exactamente #69–#90. La fórmula corrige el borrador anterior de DATABASE ("− reintegros") que era inconsistente con el ejemplo de cuenta corriente de #70: un reintegro ejecutado consume crédito, por lo que suma al saldo.

### D014 — Estado del cargo: dato calculado, no fuente de verdad (resuelve I6) — CERRADA

`charges` son movimientos `type=charge`. Su estado visible:
- `paid_amount = Σ(payment_allocations.amount where charge_movement_id = cargo)`
- Estado almacenado SOLO como caché recalculada transaccionalmente tras cada cambio de asignaciones: `pending | partial | paid`. Nunca editable a mano.
- "Vencido": condición temporal derivada (`due_date < hoy AND paid_amount < amount`); no se almacena como estado.
- Anulación/corrección del cargo: nuevo movimiento correctivo vinculado (D016); el original jamás se muta ni elimina.

Cumple #30 y #73/#88 simultáneamente sin doble fuente de verdad.

### D015 — RBAC propio (sin paquete externo) (resuelve I3) — CERRADA

Comparativa realizada:

| Criterio | Propio | spatie/laravel-permission |
|---|---|---|
| Mantenimiento | nuestro (alcance mínimo: 5 tablas + 2 middlewares) | terceros, activo |
| Complejidad | baja; esquema ya documentado | media; esquema propio del paquete |
| Flexibilidad permisos granulares | total | total |
| Permisos por módulo | directo (convención `{module}.{action}`) | requiere convención igualmente |
| Integración Policies/Gates | nativa vía Gate | nativa |
| Auditoría de cambios de permisos | trivial (tablas propias pequeñas) | posible, más superficie |
| Crecimiento futuro | suficiente para V1–V2 | teams/multi-tenant incorporado |

**Decisión:** implementación propia acorde al esquema documentado (users, roles, permissions, role_user, permission_role). Motivos: dependencia mínima (AGENTS §3), ajuste exacto al modelo ya especificado, auditoría simple, y Laravel Gates/Policies aportan la maquinaria de verificación. La ventaja de `teams` de spatie no aplica todavía (multiempresa resuelta vía organizations, D009).

**Impacto/estrategia de reversión:** si más adelante spatie se volviera necesario, existe ruta de migración directa (roles→roles, permissions→permissions, role_user→model_has_roles, permission_role→role_has_permissions) sin cambios de dominio, porque las verificaciones se hacen por Gates nombrados `{module}.{action}`, no por estructura interna.

Detalle del modelo en `docs/DATABASE.md` y matriz de permisos en `docs/MODULES.md`.

### D016 — Auditoría: modelo y taxonomía — CERRADA

- Tabla única `audit_logs`, **append-only**: sin UPDATE/DELETE desde la aplicación.
- Columnas: id, user_id NULL (sistema/scheduler), actor_type (user/system), action (`{modulo}.{evento}`, p.ej. `financial.payment.created`), module, subject_type/subject_id polimórfico nullable, values_before/values_after JSONB nullable, reason nullable, ip, user_agent, created_at.
- Consulta restringida a `audit.view`.
- Eventos auditables desde V1 (lista normativa): login exitoso/fallido; cambios de usuarios/roles/permisos; activación/desactivación de módulos; cambios críticos de settings; generación/anulación/corrección de movimientos financieros; pagos y reasignaciones de allocations; créditos/débitos/ajustes; aprobación/ejecución/rechazo de reintegros; aprobación/rechazo/conversión de presupuestos; consulta de credenciales de laboratorio; asignación/reasignación/cierre de servicios; retiro/baja de equipos y reversión; correcciones de historial técnico; rotación de token QR; altas/bajas lógicas de entidades clave.
- Detalle de columnas en DATABASE.md.

### D017 — Estrategia de identificadores — CERRADA

- **PK técnica:** BIGSERIAL interno en todas las tablas (join barato, orden natural).
- **Exposición pública/API:** columna `ulid` (CHAR(26)) en raíces de agregado: clients, equipment, services, cases, budgets, laboratory_entries, financial_movements, refunds, affiliations. Nunca exponer PK secuencial en URLs públicas.
- **Códigos legibles:** generados por tabla `document_sequences(prefix, next_number)` con incremento transaccional (`SELECT … FOR UPDATE`). Formato `PREFIX-0000001`: EQ-, OS-, CAS-, PRE-, LAB-. Comprobantes de pago: PAY-. En V1 la numeración es global única; la numeración POR ORGANIZACIÓN queda preparada (la tabla admite agregar organization_id) pero diferida hasta activarse multiempresa real.
- **QR:** token opaco aleatorio (32 bytes, base64url, UNIQUE) en `qr_identities`; el QR contiene URL `https://dominio/e/{token}`. Jamás incluye código interno, DNI ni datos técnicos. Rotación de token = acción administrativa auditable; la identidad del equipo nunca cambia (D007).

### D018 — Historial técnico: consolidación con trazabilidad a origen — CERRADA

- Fuentes primarias: services (+service_actions, service_events), cases (+case_events), laboratory_entries, equipment_snapshots, guarantees, relevamientos.
- `equipment_history` es materialización de lectura: fila append-only con `source_type/source_id` OBLIGATORIOS apuntando al registro real. Sin origen no hay evento.
- Correcciones de resúmenes: append-only (nueva versión vinculada a la original + autoría); el registro cerrado nunca se muta silenciosamente (#106).
- Timeline consolidada = consulta UNION acotada por equipo + `equipment_history`; paginada.

### D019 — Asignación de especialistas (resuelve I8) — CERRADA

`service_assignments` es la fuente de verdad (append-only): service_id, specialist_id, assigned_by/at, unassigned_at, reason. La tabla `services` NO tendrá columna `specialist_id` duplicada; el especialista vigente se resuelve por relación con scope (`unassigned_at IS NULL`) indexada. Evita doble verdad y conserva quién reasignó y cuándo (#19).

### D020 — Ubicación de equipos (resuelve I7) — CERRADA

Ubicación actual como campo(s) de texto en `equipment` (ubicación descriptiva libre en V1). Cada cambio relevante queda registrado en `equipment_history`/snapshots. La tabla `equipment_locations` sale de V1 (era ambigua: ¿catálogo o historial?); si en el futuro se necesita catálogo normalizado de sitios/empresas con muchas ubicaciones, se agregará como migración nueva.

### D021 — Estados de laboratorio, garantías y reintegros (resuelve I4) — CERRADA

Máquinas completadas en `architecture/STATE-MACHINES.md`:
- LaboratoryEntry: open → in_progress → ready_for_pickup → closed; cancelación administrativa auditable desde estados no cerrados. Estados de PROCESO mínimos justificados por #22–#26.
- Guarantee: estados almacenados `active | annulled` solamente; `próxima a vencer` y `vencida` son DERIVADOS de `end_date` (no se almacenan, evita datos inconsistentes). Cumple #57.
- Refund: pendiente → aprobado → realizado; rechazo/cancelación según máquina. Permisos ya definidos en SECURITY.md.
- FinancialMovement: sin estados mutables; solo creación inmutable + movimientos correctivos vinculados (D012/D013/D016).
- Equipment.status: transiciones validadas; retiro/baja requieren `equipment.retire` + auditoría; reversión administrativa auditable.
- PaymentMethod: active/inactive (toggle administrativo auditable); nunca se borra un método con pagos históricos.
- LabelGeneration: registro append-only de solicitudes de impresión/generación; NO tiene máquina de estados (#65 pide registrar solicitudes, no gestionar ciclos).

### D022 — Afiliación sin estado "Morosa" (resuelve I5) — CERRADA

Confirmado: la morosidad vive exclusivamente en la dimensión FINANCIERA (`clients.financial_status` cacheado + `financial_state_histories`), calculada desde movimientos (#78–#80). `affiliations.status` solo contractual: active/suspended/cancelled/finished. Un cliente puede tener afiliación Activa y estado financiero Moroso simultáneamente (#80).

### D023 — Reglas de afiliación formalizadas — CERRADA (cierra entregable Tarea 00)

- Precio contractual: `affiliations.monthly_amount` se congela al contratar; cambiar `plans.monthly_price` no afecta afiliaciones existentes (#11).
- Límites: `plan_items(plan_id, equipment_type_id, quantity)`; nada hardcodeado (#9/#10).
- Cobertura V1: un equipo está cubierto si pertenece al cliente, está asociado a la afiliación vigente y su estado NO es retired/sold/lost. Excedentes = equipos cubribles que superan `quantity` por tipo. Advertencia visible; bloqueo opcional configurable (#12).
- Cobro: `billing_frequency` (mensual/trimestral/semestral/anual) + `charging_mode` (anticipado/vencido) + `billing_day`. Descuento por pago anticipado y recargo por atraso: campos porcentuales opcionales por afiliación; SU APLICACIÓN AUTOMÁTICA queda supeditada a decisión de redondeos/recargos (pendiente humana, ver Pendientes #6) — en V1 se registran como movimientos manuales tipo adjustment/credit autorizados.
- Suspensión automática por morosidad: configurable (#82); nunca elimina datos.

### D024 — Empresas cliente vs organización prestadora — CERRADA CON SUPUESTO REVERSIBLE

Un solo agregado `clients.type ∈ {person, company}` con columnas compartidas + específicas nullable; contactos en `client_contacts`. `organizations` representa EXCLUSIVAMENTE a la empresa prestadora del sistema (branding, numeración, documentos) (#59–#60). Una empresa-cliente es un client de tipo company; NO se modela doble jerarquía companies+organizations para clientes. Supuesto reversible: si el negocio exigiera que una prestadora sea también cliente, se crea su client normal; no requiere cambio estructural.

### D025 — Metadata de métodos de pago — CERRADA

`payment_methods.extra_fields_schema` (JSONB declarativo: lista de campos con nombre/tipo/requerido) definido por método; los valores capturados en el pago van a `financial_movements.payment_metadata` JSONB validado contra ese schema. Es información semiestructurada genuina (cada método exige campos distintos, #71): no sustituye relaciones relacionales.

### D026 — Archivos adjuntos — CERRADA

`attachments` polimórfico (attachable_type/id) restringido a entidades permitidas (#34): clients, equipment, services, laboratory_entries, budgets. Disco PRIVADO por defecto (Laravel Filesystem; local ahora, S3/MinIO después), descarga solo por ruta autorizada con Policy. Validación: MIME real, extensión, tamaño configurable, nombre regenerado server-side. Tipos permitidos configurables (JPG/PNG/PDF inicial).

### D027 — Tooling de calidad y pruebas — CERRADA CON SUPUESTO REVERSIBLE

PHPUnit como motor (base Laravel), sintaxis opcional Pest por encima; Laravel Pint (PSR-12) + Larastan nivel alto en CI manual/local. Reversible sin costo: son herramientas, no arquitectura.

### D028 — Librerías PDF / QR / import-export: criterios fijados, elección en fase — DIFERIDA CON CRITERIOS

No se fija paquete ahora (no hay scaffold). Criterios obligatorios de selección cuando corresponda (Fases 5–7): PHP puro (sin binarios externos), funcionamiento offline (#66), licencia MIT/BSD, mantenimiento activo, bajo consumo. Candidatos evaluables entonces: Dompdf (PDF), bacon/bacon-qr-code o endroid/qr-code (QR), openspout + league/csv (XLSX/CSV). Decisión registrará nombre/motivo/impacto al adoptarse.

---

## Decisiones cerradas en Fase 8

### D029 — API v1 con Laravel Sanctum — CERRADA

API JSON bajo `/api/v1` autenticada con **Laravel Sanctum** (tokens Bearer puros, sin cookies):
login por email/contraseña con rate limit 5/min (throttle), token con ability `*`, `/logout` revoca el
token presentado, `/me` devuelve perfil + roles + permisos. Recursos por **ULID** (nunca PK interna,
reutilizando el patrón de Fases previas), paginación/filtros `q`/`type`, envelope JSON `{data|message|errors}`
sin stack traces (#38). **Login stateless**: las credenciales se validan contra el provider de usuarios sin
`Auth::attempt` (no crea sesión web), garantizando que la revocación del Bearer sea efectiva.

### D030 — Notificaciones database+mail — CERRADA

Motor `database` como canal primario (notificación persistente, centro de notificaciones en UI) + canal
`mail` opcional controlado por el setting `notifications.email_enabled` (default `false`). Contenido por
evento (ServiceAssigned, ServiceClosed, BudgetDecided) con nombre del usuario objetivo, sin duplicar por
audit_logs.

### D031 — Exportaciones CSV y PDF únicamente — CERRADA

Los reportes se exportan como **CSV nativo** (separador `;`, BOM UTF-8 para Excel) y **PDF (Dompdf)**.
Sin XLSX; export vía ruta única `reports/export?report={key}&format={csv|pdf}` con el permiso
`reports.export` y auditoría por descarga (#15 fuera de alcance).

### D032 — Búsqueda global solo para usuarios con permiso — CERRADA

La búsqueda global (`/search`) usa un índice propio (unión de scopes) sobre clientes, servicios,
presupuestos, equipos, cargos de laboratorio y personal técnico, acotada por el permiso `reports.search`;
resultados agrupados por sección con query mínima de 2 caracteres.

### D033 — Backup/restore operativo — CERRADA

Rutinas documentadas en `docs/OPS.md` sin biblioteca nueva: `pg_dump`/`pg_restore` para PostgreSQL y
exportación de almacenamiento local; fuera de V1 los snapshots cross-servicio.

---

## Puntos pendientes de confirmación HUMANA (NO inventar)

Clasificación: **BLOQUEANTE PARCIAL** = no impide avanzar fases previas, pero detiene la parte específica hasta resolverse.

1. IVA incluido/excluido por defecto y alícuotas permitidas — BLOQUEANTE PARA reglas fiscales definitivas (Fase 2/6). V1 usa impuesto genérico configurable en presupuestos sin pretensión fiscal.
2. Numeración fiscal vs interna — V1 asume numeración INTERNA (D017). Confirmar antes de emitir documentos con valor legal.
3. AFIP/ARCA facturación electrónica — fuera de V1 salvo indicación expresa.
4. Moneda única o múltiple — supuesto reversible: moneda única; columna `currency` prevista en movimientos/presupuestos sin conversión.
5. Reglas de redondeo financiero — BLOQUEANTE PARA automatismos de recargos/descuentos automáticos (Fase 2/6). V1: montos exactos manuales.
6. Zona horaria — supuesto reversible: app TZ `America/Argentina/Buenos_Aires`, storage UTC. Confirmable sin costo.
7. Calendario laboral/feriados — fuera de V1.
8. Políticas de cancelación de servicios/agenda — decidir en Fase 4 si el negocio exige reglas.
9. Reglas de cobertura adicionales (qué SERVICIOS cubre un plan además de cantidades) — V1: cobertura por cantidades de equipos (D023). Ampliable.
10. Si una empresa puede ser cliente Y prestadora simultáneamente — resuelto técnicamente (D024), confirmar expectativa de negocio.
11. Múltiples propietarios históricos de un equipo — V1: propietario vigente único + historia en events/snapshots. Confirmar si se requiere cadena de propiedad formal.
12. Privacidad de datos de equipos médicos — aplicar SI aparecen clientes médicos: atributos sensibles tratados como credenciales. Confirmar alcance.
13. Retención de fotos/documentos y política de backup/retención — definir operativa antes de producción (Fase 0/8).
14. Proveedor de correo productivo — SMTP configurable; mailpit solo dev.
15. WhatsApp oficial futuro — interfaz de notificaciones abstracta; nada no-oficial.
16. Firma digital/electrónica — fuera de V1.
17. Multi-moneda / multi-sucursal — fuera de V1; modelo preparado (currency column, organizations).
18. Portal del cliente en V1 — NO; API v1 preparada.
19. Stock de repuestos: V1 = catálogo + stock simple SIN movimientos (#28); inventario completo futuro.

## Regla

Si una decisión cambia el modelo de datos o la contabilidad, no improvisar: registrar la decisión antes de cerrar la implementación.

---

## Decisiones Fase 9 (F9-B / F9-D) — registradas

Resolución de las ambigüedades §21 del Design Review de Fase 9. Detalle completo en `docs/PHASE-9-F9B-F9D-CLOSURE.md`.

### D034 — F9-B: catálogo de países SIN FK físico — CERRADA

`address_country` pasa a **nullable** conservando `DEFAULT 'AR'` (migración aditiva sobre la columna existente, sin backfill: no existían NULLs porque era NOT NULL). El catálogo `countries` (id, code ISO2 único, name, active) se valida en los FormRequests con `exists:countries,code`, **sin FK físico**:

- La validación debe funcionar a nivel de aplicación y no depender solo de la restricción PG (§6.5 opciones B+C).
- Un FK físico rompería la suite Feature (SQLite `:memory:` con `DB_FOREIGN_KEYS=true`, tests sin seeders ni filas del catálogo).
- `availableCountries()` incorpora códigos legados al catálogo sobre la marcha para no perder valor editable.

### D035 — F9-D: terminología visible "Técnico" — CERRADA

Labels visibles (vistas `specialists/*`, `ModuleSeeder` name, rol `technician` description, flash del controlador y razones de auditoría) usan **"Técnico(s)"** y **"Técnico / Personal"**. Clases, tablas, rutas, permisos y el enum `SpecialistProfessionalType` NO se renombran (rompería claves/tests/RBAC); los labels del enum ya estaban en "Técnico".

### D036 — F9-D: `specialists.has_mobility` boolean, separate del teléfono — CERRADA

Aditivo, default `false` (sin backfill, compatible SQLite y PG). El checkbox "Tiene movilidad" normaliza **ausencia === false** vía `prepareForValidation` (`$this->boolean()`), por lo que desmarcar en edición produce `true → false`. NO reutiliza `mobile` (teléfono): son campos independientes.

---

## Decisiones Fase 9 (F9-A) — registradas

Resolución de las ambigüedades de Fase 9-A (Users / Administration / Settings). Detalle completo en `docs/PHASE-9-A-CLOSURE.md`.

### D037 — F9-A: CRUD de usuarios bajo `administration` — CERRADA

La gestión de usuarios vive bajo el módulo `administration` (NO se crea un módulo `users` separado). Permisos nuevos: `administration.users.view` (listar/ver), `administration.users.create`, `administration.users.update` (editar campos + permiso-toggling `active`), y `administration.roles.assign` (asignar/quitar roles a un usuario; el assign-control en store/update se ignora sin este permiso). Rutas bajo `/administration/...`. `users.organization_id` es NOT NULL → `organization_id` es obligatorio en `StoreUserRequest`/`UpdateUserRequest`. Sin SoftDeletes en el modelo `User` (solo `active` toggle).

### D038 — F9-A: asignación usuario↔rol con guardas; login bloquea inactivos — CERRADA

- Solo un usuario con rol `super_admin` puede asignar o quitar el rol `super_admin` a otros.
- Guardas anti-lockout en `UserAdminService`: no desactivar el propio usuario; no desactivar (y no quitar el rol `super_admin` a) el **último super_admin activo**.
- `AuthenticatedSessionController` ahora rechaza el login de usuarios `active = false` con error genérico (sin revelar estado).
- Roles CRUD / edición de permisos-por-rol **DIFERIDOS** a una fase posterior: en F9-A solo existe la asignación usuario↔rol.

### D039 — F9-A: organizations registrado como módulo, SIN CRUD — CERRADA

`ModuleSeeder` registra y habilita el módulo `organizations` (sort_order 3, "Organizaciones"); `RolePermissionSeeder` crea los permisos `organizations.*` y concede `organizations.view` al rol `admin`. Queda el scaffold existente como único punto de acceso (rutas genéricas del loop de `routes/modules/index.php`). NO se implementa CRUD de organizaciones en F9-A.

### D040 — F9-A: Settings con whitelist estricta (SettingsCatalog) — CERRADA

Se editan solo las 14 keys respaldadas por `SettingSeeder`/código, definidas en `SettingsCatalog` (type, default, rules, grupo, label). Permisos existentes `settings.view` / `settings.update` (sin permisos nuevos). Valores `array` (qr.public_fields, files.allowed_mimes) se editan como textarea separada por comas. Total de la whitelist: `app.name, app.timezone, app.date_format, app.currency, financial.tax_rate, financial.invoice_prefix, financial.grace_days, financial.delinquent_min_debt, qr.url_template, qr.public_fields, labels.default_text, files.allowed_mimes, files.max_size_kb, notifications.email_enabled`. No se expone `.env`.

### D041 — F9-A: hub Administration + toggle de módulos — CERRADA

El hub `/administration` (permiso `administration.view`) lista tarjetas a vistas de Users y Settings; la lista de módulos usa `administration.modules.update` y el toggle PATCH `/administration/modules/{module}` (`administration.modules.toggle`) invierte `enabled` con auditoría explícita (PATCH no se auto-loguea). `PROTECTED_MODULES = ['administration', 'dashboard']` devuelven 403 al intentar toggle.

---

## Decisiones Fase 9 (F9-C) — registradas

Resolución de las ambigüedades F9-C (número de afiliado DNI/CUIT). Detalle completo en `docs/PHASE-9-C-CLOSURE.md`.

### D042 — F9-C: fuente del tipo de titular = `clients.type` — CERRADA

`affiliation_number = documento del titular`, con titular = `Client`. La dimensión determinista es `clients.type`: **person → DNI**, **company → CUIT** (lectura (a) del F9-C-D01). El tercer tipo "Organización" NO existe en el modelo (D024).

### D043 — F9-C: `affiliation_number` = documento SÍNCRONO — CERRADA

Semántica opción **B evolutiva** del DR §11: al alta, `affiliation_number` se deriva del documento vigente del cliente; si el cliente edita su DNI/CUIT después, las afiliaciones se **sincronizan automáticamente** (a diferencia del snapshot congelado tipo `monthly_amount`). Implementado con hook `Client::updated` → `AffiliationService::syncClientDocuments` (idempotente) + `ClientController::update` transaccional. La afiliación sigue siendo inmutable en sí (solo cambia `status`); el número acompaña al documento del titular.

### D044 — F9-C: formato DNI — CERRADA

Solo dígitos, **7 u 8**. Entrada libre normalizada a string plano (mutators de `Client` + `prepareForValidation`); validación `regex:/^\d{7,8}$/`. Sin puntos ni guiones en almacenamiento.

### D045 — F9-C: formato CUIT, SIN checksum — CERRADA

CUIT con o sin guiones en la entrada, almacenado **11 dígitos planos**; validez estructural: 11 dígitos + prefijo ∈ {20,23,24,27,30,33,34}. **No se valida checksum módulo 11 (AFIP)**: no es requisito documentado y los fixtures existentes producen dígitos verificadores no garantizados (recomendación técnica separada del requisito).

### D046 — F9-C: persona con DNI y CUIT puede elegir (D05) — CERRADA

En el alta, la persona con ambos documentos puede elegir DNI o CUIT. La elección se **conserva** en `affiliations.document_type` (dni|cuit) pero la SINCERIDAD del número sigue siendo el documento vigente del cliente (D043); `document_type` no re-deriva el tipo (D042 manda).

### D047 — F9-C: SIN UNIQUE sobre `affiliation_number` — CERRADA

No se impone unicidad: la multi-afiliación del mismo cliente (Client 1—N) es legítima y el mismo documento se repetiría en varias filas. Se descarta incluso el índice único parcial `WHERE status='active'` (requeriría adoptar la regla "una afiliación activa por cliente", no solicitada).

### D048 — F9-C: se bloquea la afiliación sin documento — CERRADA

Cliente sin el documento requerido **no puede afiliarse**: `AffiliationService::resolveDocument` lanza `ValidationException` (422) con mensaje claro en `document_type` (empresa sin CUIT, persona sin DNI ni CUIT, o sin el documento elegido). No se genera ni se deja null.

### D049 — F9-C: sync automático auditable — CERRADA

La sincronización D043 corre en la **misma transacción** que la modificación del cliente y audita cada cambio con `affiliations.affiliation.document_synced` (append-only). Solo afecta a las afiliaciones cuyo `document_type` coincide con la dimensión modificada (cambiar DNI no toca afiliaciones `cuit`).

### D050 — F9-C: redacción y máscara de documentos — CERRADA

Aplicado el hallazgo del DR §18: `AuditLogger::$sensitivePatterns` corregido (`' dni'`→`'dni'`) y ampliado con `cuit`, `tax_id`, `affiliation_number` → esas claves se guardan como `[REDACTED]` en registros futuros. UI y API muestran documentos con **máscara** (primeros 2 + `*` + último 1) vía `DocumentNormalizer::mask`; búsqueda global también.

### D051 — F9-C: solo `person|company` — CERRADA

Reafirma D024: cualquier tercer tipo queda fuera. `Rule::in(['person','company'])` cubre store/update de clientes y la resolución del documento falla explícitamente ante un tipo desconocido.

### D052 — F9-E: delegaciones de agenda explícitas vía `agenda_visibility_grants` — CERRADA

**Problema.** PHASE-9-DESIGN-REVIEW §9: agenda por alcance (admin → global, usuario → propia, usuario delegada → la de otro). El borrador proponía `agenda_user_permissions`. Requisito de seguridad: un usuario con `appointments.view` NO debe ver agendas ajenas sin autorización explícita (anti-IDOR).

**Decisión.** Tabla `agenda_visibility_grants` con pares `(grantor_user_id, grantee_user_id)` a nivel usuario (no rol):

- `grantor` = dueño de la agenda delegada; `grantee` = beneficiario.
- Integridad en la aplicación Y en la BD: `UNIQUE(grantor, grantee)`, índice `grantee_user_id`, FKs a `users` (`cascadeOnDelete` para ambos lados — si un usuario se elimina, sus delegaciones caducan), `created_by` FK `users` (`restrictOnDelete`, quién otorgó, auditable), timestamps, CHECK de PostgreSQL `grantor_user_id <> grantee_user_id`.
- La agenda ajena SOLO se ve por grant (o `appointments.manage`): no hay acceso implícito con `appointments.view`.
- `created_by` evita delegaciones huérfanas y hace a `agenda.granted`/`agenda.revoked` trazables.

**Verificación contra requisitos y DR.** Cumple agenda del admin global, del usuario propia y delegada explícita; no introduce regla de negocio nueva. **Tipo.** Modelo de datos + seguridad.

### D053 — F9-E: permiso `appointments.manage` (agenda global + gestión de delegaciones) — CERRADA

**Decisión.** Nuevo permiso `appointments.manage` seed presentado en `ServicePermissionSeeder`: super_admin (vía "all"), admin y manager. Su alcance en `AppointmentPolicy`:

- `viewAny` = `appointments.view` | `appointments.manage` (index con scope: `AgendaService::visibleQuery` — manage → todo; si no, propia + delegada).
- `view`/`update`/`cancel`/`delete` = `appointments.manage` OR (permiso base AND `AgendaService::canSee(owner)`).
- `create` = `appointments.create` | `appointments.manage`.
- `manage` (Gate) protege las rutas de delegaciones (grants/grantStore/grantDestroy).

Justifica que admin/manager vean agenda total y administren delegaciones (DR §9 "admin/manager"). El usuario delegado gestiona la agenda delegada solo con su permiso base (`appointments.update`) — no recibe `manage`.

### D054 — F9-F: jerarquía de equipos por `equipment.parent_id` + CHECK anti-self, sin ciclos — CERRADA

**Problema.** PHASE-9-DESIGN-REVIEW §10: red/catálogo de equipos interconectados (parent/child).

**Decisión.** Self-FK `equipment.parent_id` nullable hacia la misma `equipment`:

- CHECK de PostgreSQL `equipment_parent_id_check CHECK (parent_id IS NULL OR parent_id <> id)` impide auto-paternidad a nivel BD.
- FK `ON DELETE SET NULL` (al borrar un padre se desconectan los hijos, nunca se rompe el subtree).
- Índice `(parent_id)`.
- Anti-ciclos y validación en **capa de servicio** (`EquipmentTopologyService`): rechaza self-link, ciclos directos e indirectos (recorrido ascendente con `MAX_DEPTH=50`), equipos en estado terminal (retired/sold/lost/other) o eliminados como nodos de red, y `trashed`. `setParent`/`removeParent`/`move` en transacción con auditoría `equipment.parent_changed`; `getTree` (raíces + hijos recursivos) y `descendantIds` (BFS con guarda) para la UI y futuros consumidores.
- Alcance multi-cliente DESCARTADO (D009 single-tenant); conectividad física (cables, sofás, puertos) FUERA de V1 (no requerida).

**Verificación.** Sin contradicción con #13/#14 ni reglas nuevas de negocio; la máquina de estados del equipo (operativas vs terminales) se aprovecha, no se modifica. **Tipo.** Modelo de datos + servicio.

### D055 — F9-E/F: grantor de delegación limitado en UI a usuarios con especialista — CERRADA

**Decisión.** En `appointments.grants` el selector de grantor solo lista usuarios con al menos un `Specialist` (quien tiene agenda por D019); `grantStore` valida igualmente `exists:users,id` + `different:grantor_user_id` (defensa en servidor). Un usuario sin especialista puede aparecer como grantee y recibir agendas, pero no figurar como dueño delegable hasta tener especialista (puede tener agenda propia por `created_by`, pero la forma de delegación de la UI sigue siendo "agenda de especialista"). La matriz de permisos de UI y las rutas HTTP no contradicen la autorización por capa de servicio.

---

## Decisiones POST-F9 (correcciones) — registradas

Bloque de correcciones posterior a F9 (SUPERSEDE el alcance de D039 en lo que respecta a Organizations). Cada decisión está verificada por tests dedicados en `tests/Feature/Phase1/` y suites `Budget/`, `Services/`, `Phase9/`, `F9A/`; los cambios de BD se validan contra PostgreSQL en `tests/Integration/Postgres*`.

### D056 — POST-F9 #1: presupuestos con conceptos que no son equipos — CERRADA

`budget_items` pasa de "equipo obligatorio" a **item genérico**: `concept` + `description` cubren presupuestos de servicio sin equipo; `quantity`, `unit_price`, `currency` (default = moneda del presupuesto), `scheduled_date` y `duration_minutes` por item. Sigue siendo SNAPSHOT inmutable una vez enviado el presupuesto. La conversión a servicio respeta el desduplicado por `equipment_id` del encabezado.

### D057 — POST-F9 #4: Organizations deja de ser scaffold — CRUD administrado por admin — CERRADA

SUPERSEDE el "SIN CRUD" de D039 (que era válido solo como alcance de F9-A). Organizations se implementa como **CRUD real** de la entidad base multiempresa (D009/D024): rutas propias `organizations.*` (fuera del loop scaffold), policy + FormRequests + `OrganizationService`, y permisos `organizations.view/create/update/delete` otorgados a `admin` (además de super_admin="all"); manager/técnico/operador/viewer NO gestionan organizaciones. Invariante "como máximo UNA organización activa" (Branding) enforced en el servicio: activar una desactiva las otras, en transacción con auditoría `organizations.organization.{created,updated,deleted}` (módulo `organizations`). El borrado es físico pero **bloqueado cuando hay usuarios asignados** (`users.organization_id` es `nullOnDelete`); `show` enmascara `tax_id` con `DocumentNormalizer::mask`.

### D058 — POST-F9 #6: nombre y contacto obligatorios en técnicos — CERRADA

`firstName` (columna `first_name`) y al menos uno de `phone`/`mobile` son obligatorios en altas y ediciones de técnicos. Migración `2026_09_28_000002_require_specialist_contact_fields` (backfill defensivo `'Sin nombre'`, NOT NULL en `first_name`) + CHECK de PostgreSQL `specialists_contact_check` (phone|mobile CON NULLIF) + validación `after()` por request + guard del servicio. `mobile` conserva su semántica F9-D (teléfono celular, no movilidad) y `has_mobility` la de "tiene movilidad".

### D059 — POST-F9 #7+#8: equipos por cliente y rechazo erróneo de equipos legítimos — CERRADA

En el alta/edición de servicios, el selector de equipos lista **solo los del cliente seleccionado + los sin propietario** (filtro Alpine reactivo en create/edit). Causa raíz del #8: comparación estricta `!==` entre el `client_id` llegado por HTTP (string) y `owner_client_id` leído de BD (int) → falso rechazo; se corrige en `ServiceService` y `LaboratoryEntryService` con casts `(int)` (defensa) y se agrega validación `after()` por fila en `Store/UpdateServiceRequest`. El guard del servicio permanece como defensa en profundidad; laboratorio conserva flash error del servicio (sin validación por fila).

### D060 — POST-F9 #9: técnico en reportes al final de fila — CERRADA

El reporte de servicios agrega la columna **Técnico** en la ÚLTIMA posición (índice 8), dejando `$row[5]` = Estado para que el resumen "abiertos" y el layout existente sigan siendo válidos. Eager-load `currentAssignment.specialist` (D019: el vigente se resuelve de `service_assignments`).

### D061 — POST-F9 #10: menú lateral agrupado y colapsable — CERRADA

Sidebar reescrito con grupos por dominio (Inicio, Clientes y afiliaciones, Operaciones, Comercial y finanzas, Información, Administración), colapsables (acordeón Alpine, un grupo abierto, `x-show`), y **consciente de permisos**: cada item solo se muestra si el usuario tiene `{module}.view` y los grupos sin items accesibles no se renderizan; el grupo de la sección actual se abre solo. Sin cambios de BD.

### D062 — POST-F9 #3: edición y baja (lógica) de afiliaciones — CERRADA

La baja de afiliación es **lógica** vía máquina de estados (`Suspended→Cancelled` y `Active→Cancelled` con destino terminal), sin borrado físico (historia financiera intocable); `AffiliationService::update` congela `affiliation_number` (re-deriva solo si cambia `document_type`) e ignora cambios de plan/cliente/monthly_amount. La eliminación física queda prohibida a nivel de máquina de estados: los estados terminales son definitivos.

## Decisiones CLIENT + AFFILIATION TYPES AUDIT — registradas

Bloque de auditoría de Clientes y Tipos de Afiliación (Partes A/B/C) ejecutado tras las correcciones POST-F9. Documentado en `docs/CLIENT-AFFILIATION-TYPES-AUDIT.md`; verificado por `tests/Feature/Phase1/ClientFormValidationTest.php` (6 tests nuevos, 37 assertions) y 2 tests nuevos de sidebar en `SidebarNavigationCorrectionTest.php`. Sin cambios de esquema de BD.

### D063 — Causa raíz del alta "silenciosa" de clientes + feedback de errores visible — CERRADA

El alta de cliente NUNCA falló en el backend (POST válido → 201/302 + fila creada); la validación SÍ redirigía con `old()`. El fallo era 100 % de presentación: (1) `x-data="{ type: 'person' }"` hardcodeado en `clients/create|edit` ignoraba `old('type')` → tras fallar una Empresa sin CUIT, Alpine arrancaba con el panel persona y "desaparecían" los campos de empresa junto con el error `cuit`; (2) la vista solo renderizaba 4 `@error` (la mayoría de los errores de validación eran invisibles); (3) el layout nunca mostraba el bag `$errors` global. Corrección: `x-data` con `@js(old('type', ...))`, resumen accesible de validación (componente `x-validation-summary`) y error inline por campo (componente `x-input-error` con ancla `#field-{key}`). `ClientController::store/update/destroy/restore` ahora capturan `Throwable`, registran el detalle con `report()` y devuelven `back()->withInput()` con flash seguro ("No se pudo registrar el cliente…"), NUNCA el detalle/SQLSTATE al navegador.

### D064 — No existe entidad "Tipo de Afiliación": el Plan es el clasificador — CERRADA

Auditoría PARTE B: no hay ningún `affiliation_type`/`plan_type`/tipo de afiliación en código ni BD (única referencia documental: `docs/PHASE-9-C-DESIGN-REVIEW.md` línea ~215, "no hay tipo de afiliación; company = clientes company | N/A"). La clasificación de una afiliación la hace `Affiliation.plan_id → Plan` (plan con nombre, precio, items por tipo de equipo). Se descarta crear una entidad nueva (deuda innecesaria). Mejora de navegación: el grupo "Clientes y afiliaciones" del sidebar enlaza los catálogos **Planes** y **Tipos de equipo** (gated por módulo `affiliations` activo + `affiliations.view`), y la cabecera de `affiliations/index` muestra el bloque "Catálogos:" con los mismos enlaces (`@can viewAny` sobre `Plan`/`EquipmentType`, mapeados a `affiliations.view`).

### D065 — Patrón de feedback de formularios: componentes reutilizables + resumen accesible — CERRADA

Auditoría PARTE C (recuento de `@error` por vista): se crean `components/validation-summary.blade.php` (resumen accesible: "No se pudo registrar {entity}. Hay N campos que requieren atención:" + una entrada por campo, única, con enlace a `#field-{key}`) y `components/input-error.blade.php` (párrafo inline con `id="field-{key}"`). Se incorpora el resumen en create/edit de: clientes, afiliaciones, planes, equipos, tipos de equipo, técnicos, servicios, presupuestos (reemplaza el bloque `$errors->all()` plano preexistente) y organizaciones (_form); se rellenan huecos de error inline concretos: clientes (dni/cuit/email/phone/mobile/birthdate/trade_name/last_name/direcciones/contactos), equipos (`attributes.*` por definición dinámica), afiliaciones (`billing_frequency`/`charging_mode`), planes (`description`), servicios (`requested_at`/`scheduled_date`/`problem_description`/`visit_address`) y presupuestos (`items.*`). Los `@error` correctos existentes se conservan tal cual (sin refactor masivo ni reescritura de vistas).


## Decisiones POST-F9 BUDGET + QR FIX (cierre correctivo) — registradas

Bloque de cierre `POST-F9 BUDGET + QR FIX` documentado en `docs/POST-F9-BUDGET-QR-FIX-CLOSURE.md`.

### D066 — El concepto visible de una línea de presupuesto es el Ítem genérico; "Equipo" sale del documento — CERRADA

El documento (web y PDF, `_document.blade.php`) tiene EXACTAMENTE las columnas `N° · Descripción ·
Cantidad · Precio · Total`. La asociación técnica heredada (`budgets.equipment_id`,
`budget_items.equipment_id`) **se conserva en la base para trazabilidad y validación de dominio**
(`BudgetService` sigue exigiendo que el equipo pertenezca al cliente), pero deja de imprimirse: se
elimina la nota `Equipo: {internal_code}` bajo la descripción y la etiqueta `Equipo:` del bloque de
estado de `document.blade.php` pasa a `Referencia técnica:`. El selector del formulario se mantiene
**opcional** (`— Sin equipo —`, nunca obligatorio): los ítems son 100% genéricos y no están atados a
un tipo de equipo ni a un equipo concreto. Verificado por `BudgetDocumentTest`
(`equipment_is_never_a_line_concept_column`, `pdf_never_shows_the_equipment_reference_of_a_line`) y
por el smoke HTTP (`SIN concepto visible "Equipo:" en el documento`).

### D067 — La descarga del QR es lectura pura (409 si no hay identidad) — CERRADA

`EquipmentQrDownloadController` **no** llama a `EquipmentQrService::ensure()`: descargar el QR no
crea identidad, no rota `public_token`, no escribe `equipment_histories` ni altera `rotated_at`. Si
el equipo no tiene `QrIdentity` vigente responde **409** en JSON (no genera una nueva). El PNG se
genera con el mismo `QrGraphicService::contentFor()` que se muestra en pantalla, de modo que la
imagen descargada es idéntica a la visible.

### D068 — Causa raíz del `RouteNotFoundException` en desarrollo: opcache con `validate_timestamps=0` — CERRADA

La ruta `equipment.qr.download` **siempre estuvo registrada** (`routes/modules/equipment.php`, binding
`{equipment:ulid}`) y `php artisan route:list`/los tests la veían: el error sólo aparecía en el
navegador. Causa raíz: `docker/php/opcache.ini` traía `opcache.validate_timestamps=0`, por lo que
**php-fpm nunca releía** un archivo editado (vistas Blade compiladas, `routes/*.php`); el proceso FPM
seguía ejecutando las rutas antiguas compiladas. La CLI no opcachea (`opcache.enable_cli=Off`), por eso
CLI y tests iban bien y HTTP no. Se corrige a `validate_timestamps=1` (entorno de desarrollo con bind
mount) y se documenta en `docs/DEPLOYMENT.md` que en producción `validate_timestamps=0` exige reinicio
o carga Graceful de php-fpm en cada despliegue. Regresión cubierta por `EquipmentQrDownloadTest`
(`download_route_is_registered_and_resolves`, `full_create_show_download_flow_has_no_route_error`,
`missing_equipment_returns_404_instead_of_server_error`) y por el smoke HTTP.

### D069 — El script Alpine del formulario de presupuestos se inyecta con `@push('scripts')` — CERRADA

`budgets/create.blade.php` y `budgets/edit.blade.php` usaban `@section('scripts')`, pero el layout
`layouts/app.blade.php` sólo renderiza `@stack('scripts')`: **la función `budgetForm()` nunca llegaba
al navegador**. Los botones "Agregar ítem"/"Quitar" existían en el HTML pero `addRow()` no existía, de
modo que agregar/quitar ítems, buscar cliente y calcular totales en vivo NO funcionaban (A.2 roto) y
sólo se guardaba la fila inicial. Se cambia a `@push('scripts')` / `@endpush`. Cubierto por
`BudgetItemsDynamicTest::test_form_exposes_row_add_and_remove_controls` (afirma
`function budgetForm(config)` presente en la página) y por el smoke HTTP
(`componente Alpine budgetForm() cargado`).
### D070 — Auditoría #10: nombre visible "Mi Agenda" + ownership D019 del técnico - CERRADA

El módulo `appointments` se muestra como **"Mi Agenda"** (`ModuleSeeder`: name + UPDATE defensivo de
filas ya existentes). La clave técnica `appointments` (`modules.key`, rutas `appointments.*`,
permisos `appointments.*`, relaciones) NO cambia, siguiendo el precedente D035 (label visible != clave).
El sidebar ya renderiza `{{ $module->name }}`, así que el cambio es único y centralizado.

Alcance GLOBAL de la agenda resuelto en BACKEND: `User::hasFullAgendaAccess()` = permiso
`appointments.manage` (D053) o rol de acceso total (`super_admin/admin/manager` vía
`User::FULL_ACCESS_ROLES`). Lo consumen `AgendaService::visibleQuery()`, `AppointmentPolicy`
(`viewAny/manage/canAccess/canManage`) y `AppointmentController` (variable `globalAgenda`).

Ownership estricto del técnico (D019): `User::isTechnician()` = NO rol de acceso total Y (rol
`technician` O usuario con especialista vinculado `specialists.user_id`). Para un técnico,
`visibleQuery()` devuelve sólo los turnos cuyo servicio tenga `service_assignments` vigente
(`unassigned_at IS NULL`) hacia SUS especialistas: sin `created_by` y sin grants, por requisito
literal de no ver servicios sin técnico ni de otro técnico aunque el turno lo haya creado él.
`ServicePolicy::view/update` exige el mismo ownership (anti-IDOR en `services.show/edit/update/status`);
el resto de usuarios sigue resolviéndose por permisos granulares (V1 single-tenant).

Edición limitada del técnico: `UpdateServiceRequest` sólo admite `observations` y, en `after()`,
RECHAZA cualquier otro campo presente en el input (no se confía en la UI); `ServiceController@update`
filtra además con `Arr::only($validated, ['observations'])` y omite la sincronización de equipos
(`equipmentIds = null`). `services/edit` renderiza el resto de los campos sólo con `$fullEdit`
(no técnico). El técnico sigue pudiendo transicionar el estado de SUS servicios
(middleware `services.update` + `ChangeServiceStatusRequest`, que suma `can('update')` como ownership),
pero no `assign/reassign` (middleware `services.assign`). `super_admin/admin/manager` mantienen
edición completa y reasignación.

Encabezado de `appointments/index`: "Mi Agenda — Todos los servicios" / "Mi Agenda — Mis servicios
asignados" / "Mi Agenda", con aviso contextual del alcance. Cubierto por `MiAgendaTest` y
`TechnicianServiceOwnershipTest` (suite completa + Pint en verde).

---

## Decisiones SEPARACIÓN SERVICIOS / AGENDA — registradas

Bloque que implementa y cierra la separación entre el módulo **Servicios** (órdenes de trabajo) y el
módulo **Agenda** (turnos). Verificado por `tests/Feature/Services/AgendaIndexTest.php` y
`tests/Feature/Services/ServiceCreationFlowTest.php` (nuevos) más `AgendaConflictTest`,
`AgendaVisibilityTest`, `MiAgendaTest` y `TechnicianServiceOwnershipTest` actualizados.

### D071 — La Agenda lista SÓLO turnos programados + filtro por rango de fechas — CERRADA

Nuevo `AgendaService::agendaQuery($user, ?from, ?to)`: parte de `visibleQuery($user)` (ownership por
rol/técnico/D019/delegación) y suma `status = AppointmentStatus::Scheduled` (los turnos
Realizado/Cancelado/Reprogramado quedan FUERA del listado operativo) y el filtro opcional de rango de
fechas **sobre `starts_at`** (la fecha de agendamiento real del turno, requisito literal), ambos
extremos inclusivos. Un turno **reprogramado no se lista**; sí se lista su **nuevo** turno programado
(`rescheduled_from_id`), que es el que tiene estado Scheduled. `visibleQuery()` NO se modifica
(SIGUE sin filtrar por estado, para no romper `canSee`/Policy ni las acciones de estado existentes).
`AppointmentController::index` delega en `agendaQuery` y ya no aplica los filtros ad-hoc `date`/`status`
(el selector de estado del formulario se elimina: no tiene sentido operativo). Nuevo FormRequest
`AgendaIndexRequest` (authorize `viewAny` + `from`/`to` `nullable|date`) que valida en `after()` que
`from <= to`. **Tipo.** Servicio + controlador + request.

### D072 — Nombre visible del módulo pasa a "Agenda" (SUPERSEDE el label de D070) — CERRADA

SUPERSEDE el label visible "Mi Agenda" de D070: el módulo `appointments` se muestra como **"Agenda"**
(`ModuleSeeder` name + UPDATE defensivo de filas ya existentes). La clave técnica `appointments`
(`modules.key`, rutas `appointments.*`, permisos `appointments.*`, relaciones) sigue sin cambios,
respetando el precedente D035 (label visible ≠ clave). Los encabezados de `appointments/index` y las
pruebas asociadas (`MiAgendaTest`, ahora con nombre "Agenda" en los textos) se ajustan; el sidebar ya
renderiza `{{ $module->name }}`, por lo que el cambio es único y centralizado. **Tipo.** Labels/UI.

### D073 — Programar un servicio crea/actualiza su turno en la Agenda (una sola operación) — CERRADA

Decisión explícita del usuario: `Service` y `Appointment` NO se fusionan en una sola entidad, pero
**al programar un servicio se crea automáticamente su turno en la Agenda** para que un servicio
recién creado/programado efectivamente aparezca en ella. Implementado en `ServiceService::schedule()`
mediante el nuevo `syncAgendaTurno()`, dentro de la MISMA transacción que la transición de estado:
si el servicio ya tiene un turno activo y la fecha/hora cambió, se REPROGRAMA
(`AgendaService::reschedule`, marca el anterior `rescheduled` y crea el nuevo vinculado); si no tiene
turno, se crea (`AgendaService::schedule`). La hora por defecto cuando no se informa
`scheduled_time` es **09:00** (supuesto técnico, reversible). La detección de solapamiento sigue
delegada en `AgendaService::assertNoConflict` (protección técnica defensiva). **No** se duplica el
turno al asignar el especialista (la asignación no crea turnos). **Tipo.** Servicio de dominio.

### D074 — Alta COMPLETA del servicio: estado inicial derivado de fecha/técnico — CERRADA

Requisito #10: crear → programar → asignar → guardar deja de ser una secuencia de 4 operaciones.
`ServiceService::create()` acepta ahora un especialista opcional (`?Specialist $specialist = null`
agregado al final de la firma, conservando la compatibilidad con las 3 llamadas posicionales
existentes) y, dentro de la misma transacción, programa (si hay `scheduled_date`) y asigna (si hay
especialista). El **estado inicial se deriva** de los datos, respetando la máquina de estados
(STATE-MACHINES.md): sin fecha → `pending`; con fecha → `scheduled`; con fecha + especialista →
`assigned`. `services.update` (programar) y `services.assign` (asignar) se ejecutan como
transiciones internas; las acciones post-alta siguen disponibles en el detalle (programar desde
`pending`, asignar/reasignar, cambiar estado, editar). El detalle redirige a `services.show`
(`ServiceTestCase::createServiceViaHttp` actualizado). Nuevas validaciones en `StoreServiceRequest::after()`:
`specialist_id` **exige** `scheduled_date` (asignar sin programar es transición inválida) y exige el
permiso `services.assign` en servidor (no se confía en la UI, que sólo muestra el campo si
`$canAssign`). Nuevos campos en la vista de alta: hora programada (`scheduled_time`), especialista
(sólo si `canAssign`), observaciones, y un indicador del estado resultante. **Tipo.** Servicio +
request + vistas.

### D075 — Corregido el método HTTP del formulario de programación del detalle (405) — CERRADA

Bug confirmado: `resources/views/services/show.blade.php` enviaba `method="POST"` a
`route('services.schedule')` sin `@method('PATCH')`, mientras la ruta está declarada como `PATCH`
(`routes/modules/services.php`), lo que producía `MethodNotAllowedHttpException ... Supported methods:
PATCH`. Se añade `@method('PATCH')` (método spoofing de Laravel) y el campo `scheduled_time` al
mismo formulario. Regresión cubierta por `ServiceCreationFlowTest::test_schedule_route_accepts_the_patch_form`
(envía exactamente lo que el formulario envía) y
`test_service_detail_schedule_form_declares_patch_method` (afirma el input `value="PATCH"` en el HTML).
**Tipo.** Vista + regresión.

## Decisiones FASE 10 — registradas

Bloque que incorpora mesa de ayuda, solicitudes/cambios, sedes, inventario operativo, reportes de
inventario y asistente de Google Chat. Fecha: 2026-12-19. Todas las mutaciones están dentro de
transacciones, auditan al actor real (usuario web o sistema) y conservan el historial append-only.

### D076 — Módulos nuevos activos por defecto, sin tocar instalaciones existentes — CERRADA

`ModuleSeeder` registra `tickets`, `requests`, `changes`, `sites` y `chat` (además de `inventory`,
ya existente) con `firstOrCreate`: una instalación nueva los habilita; una instalación existente
conserva el valor que el administrador hubiera elegido. Desactivar un módulo oculta su navegación y
bloquea sus rutas mediante `module.active:{key}` (403), sin borrar datos ni romper FK. Los permisos
nuevos (`tickets.*`, `requests.*`, `changes.*`, `sites.*`, `chat.*`, `inventory.*`) se agregan al
seeder canónico por rol; `super_admin` los recibe explícitamente porque el middleware `permission:`
no aplica bypass. Se agrega el gate `implement` a la convención `{module}.{action}` y las secuencias
`TKT`, `REQ`, `CHG` y `SIT` al `DocumentSequenceSeeder`. **Tipo.** Módulos/RBAC/numeración.

### D077 — Detección e identificación de inventario — CERRADA

`inventory_detections` registra cada avistamiento con `source`, `detected_at`, `raw_identifier`,
`sede`, `cliente` y `equipment_id` **nullable**. Un activo detectado pero no identificado se conserva
con `equipment_id = NULL` y cuenta como detectado, no como cubierto. La identificación
(`InventoryService::identify()`) es una corrección auditada sobre la detección; no se
reescribe el hecho de la detección. **Tipo.** Dominio + servicio.

### D078 — Responsables de activos: `equipment_responsibilities` append-only — CERRADA

El responsable vigente de un equipo es la fila con `unassigned_at IS NULL`; asignar cierra la fila
anterior y abre una nueva. No existe columna `responsible_user_id` en `equipment` como fuente de
verdad. La misma regla rige para los tickets (`ticket_assignments`). Gestionar responsables de
inventario exige `inventory.update`, **no** `equipment.update`, porque el dato pertenece al
inventario operativo (se corrigió el FormRequest `AssignResponsibleRequest` y
`InventoryController::unassignResponsible` para alinearlos con la ruta y la UI). **Tipo.** Dominio +
autorización.

### D079 — Cobertura de inventario = identificados con responsable / detecciones — CERRADA

`InventoryService::coverage()` calcula:
`total = COUNT(inventory_detections)`, `identified = COUNT(equipment_id NOT NULL)`,
`covered = COUNT(equipment con responsable vigente)` y `percent = covered / total * 100` (0 cuando
`total = 0`). Filtros opcionales: rango `from`/`to` sobre `detected_at`, `site_id`, `client_id` y
`responsible_user_id`. La cobertura se expone también en reportes (`inventory_coverage`) y en el
comando de chat `inventario cobertura [YYYY-MM]`. **Tipo.** Regla de negocio + reporte.

### D080 — Inventario inicial (baseline) mensual e idempotente — CERRADA (revisada por D093)

`InventoryService::createBaseline('YYYY-MM', ?siteId)` congela en `inventory_baseline_equipment` un
snapshot del equipo, sede, cliente y responsable vigente. La unicidad
`(month, site_key)` —donde `site_key = global` o `site_{id}`— evita la semántica `NULL` de los índices
únicos y hace que repetir la operación devuelva el mismo baseline: es idempotente y no duplica
snapshots. El resumen incluye total de equipos y equipos con responsable. **Tipo.** Servicio + esquema.

### D081 — Mapa de dependencias con morphMap estable — CERRADA

`dependencies` relaciona origen/destino de `equipment`, `site`, `service` o `ticket` mediante
`source_type`/`target_type` y un `kind` (`depends_on`, `supports`, `relates_to`). Se registran alias
cortos en el morphMap de `AppServiceProvider` para no persistir nombres de clase PHP. La unicidad
compuesta evita duplicados y la creación exige `inventory.update`. **Tipo.** Dominio + esquema.

### D082 — Inventario mensual y nuevos reportes — CERRADA (revisada por D094)

`InventoryService::monthly()` produce una fila por mes con equipos, detecciones, servicios, sedes,
identificados y cubiertos, combinando registros reales (no tablas de agregación). `ReportService`
registra `inventory_coverage` e `inventory_monthly` con columnas de display, resumen y filtros
reproducibles, reutilizando el mismo envelope de los reportes de Fase 8. **Tipo.** Reportes.

### D083 — Webhook de Google Chat: capacidad limitada, autenticado e idempotente — CERRADA (autenticación y comandos revisados por D088/D089)

Ruta `POST /api/v1/chat/google-chat`, fuera de `auth:sanctum`, con `throttle:30,1` y
`module.active:chat`. Autenticación: si `CHAT_GOOGLE_SIGNING_SECRET` está configurado se valida el
header `X-Goog-Signature` con HMAC-SHA256 y `hash_equals`; si no, se exige
`Authorization: Bearer <CHAT_GOOGLE_BOT_TOKEN>`. Ningún secreto se registra en logs ni se devuelve.
Comandos aceptados: `ayuda`, `mis tickets`, `ticket estado TKT-000001`,
`ticket nuevo asunto | descripción`, `ticket cerrar TKT-000001`,
`inventario cobertura [YYYY-MM]` y `activo EQ-0000001`. El remitente debe estar mapeado en
`chat_identities` (usuario interno y, para crear tickets, `client_id`); la identidad inactiva se
rechaza. Cada mensaje se guarda una sola vez por `google_message_id` (idempotencia) y la respuesta
reutiliza el texto anterior en replay. El bot **nunca** devuelve finanzas, credenciales, tokens QR
ni datos de terceros. Se agrega UI administrativa de `chat_identities` porque sin mapeo el bot no
puede operar. **Tipo.** Integración + seguridad.

### D084 — Mesa de ayuda: ticket como entrada, historial inmutable — CERRADA

`tickets` es la entrada de mesa de ayuda con número `TKT-`, estado de **proceso** separado de las
dimensiones contractual/financiera/operativa, prioridad, SLA y origen (`manual`, `google_chat`, …).
El responsable se resuelve desde `ticket_assignments` (D078). `ticket_events` registra creación,
cambios de estado, asignaciones y comentarios; los comentarios internos se ocultan al técnico en
`TicketController::show()`. Un ticket puede vincularse a un `Service` ya existente mediante
`tickets.service_id`: **no** se duplica la lógica de mantenimiento ni se crea un servicio
automáticamente. Transiciones inválidas se rechazan con `ValidationException` y exigen el permiso
exacto de la acción. **Tipo.** Dominio + servicio + UI.

### D085 — Solicitudes y cambios con aprobación auditada — CERRADA

`service_requests` (`REQ-`) siguen `pending → approved|rejected → implemented`; el rechazo
**exige motivo** (`DecideRequestRequest::after()`), al igual que el rechazo de cambios. Los cambios
(`CHG-`) siguen `draft → pending → approved|rejected → implemented`, con `risk`; el alta actual emite
directamente `pending` y `draft` queda reservado para propuestas aún no enviadas. La aprobación de
riesgo **alto** requiere el rol exacto `admin` o `super_admin`
(`ChangeService::assertCanApprove()`), aunque el actor tenga `changes.approve`; se auditan la
decisión (`changes.decided`) y la implementación (`requests.implemented`/`changes.implemented`).
Los estados terminales bloquean nuevas decisiones. **Tipo.** Servicio + autorización + UI.

### D086 — Sedes y módulo Cases operativo — CERRADA (Cases ampliado por D097)

`sites` (`SIT-` cuando no se informa código) es la sede física; `equipment.site_id` y
`services.site_id` son nuevos campos opcionales con FK `SET NULL`. `services.visit_address` se
conserva por compatibilidad como dirección puntual del servicio. El módulo `cases` deja de ser
scaffold: alta, listado y detalle con `cases.view/create`. No se eliminan casos históricos.
**Tipo.** Esquema + módulo.

### D087 — Endurecimiento HTTP/UI de la Fase 10 — CERRADA

Recursos nuevos con binding ULID en rutas web. `AuthorizationException` se renderiza como JSON 403
bajo `/api/*` (necesario para el webhook); el resto conserva el envelope de Fase 8. Los mensajes
flash usan la clave `success` ya presente en el layout. Las validaciones de coherencia
(cliente ↔ equipo/sede) se repiten en FormRequest y servicio. Las vistas nuevas siguen el patrón
`index/create/show/edit` del proyecto y muestran sólo acciones permitidas por permiso.
**Tipo.** HTTP + UI + regresión.

## Decisiones FASE 10 — verificación ejecutada y cierre de brechas (2026-12-21)

Revisión de la Fase 10 contra el alcance solicitado, **esta vez con PHP 8.4, Composer, PostgreSQL 16
y PHPUnit ejecutados**. La línea base del v9 entregado tenía 9 tests de Fase 10 fallando (el
webhook de Google Chat respondía 500 a todo mensaje; el alta y la ficha de casos daban 500) y Pint
fallaba en 12 archivos. Las decisiones siguientes corrigen eso y cierran las brechas detectadas.

### D088 — Autenticación de Google Chat según la documentación oficial — CERRADA

Google Chat **no** firma con HMAC ni envía `X-Goog-Signature`: envía un *bearer token* firmado por
Google en `Authorization` ([Verify requests from Google Chat](https://developers.google.com/workspace/chat/verify-requests-from-chat)).
`GoogleChatTokenVerifier` lo valida sin dependencias nuevas (RS256 con OpenSSL contra los
certificados públicos de Google, cacheados según `Cache-Control`):

- `CHAT_GOOGLE_AUDIENCE` = número de proyecto → JWT autofirmado; exige `iss = chat@system.gserviceaccount.com` y `aud` = número de proyecto.
- `CHAT_GOOGLE_AUDIENCE` = URL del endpoint → ID token OIDC; exige `iss = accounts.google.com`, `aud` = URL, `email` = `chat@system.gserviceaccount.com` (o `CHAT_GOOGLE_ISSUER_EMAIL` para apps como complemento de Workspace) y `email_verified = true`.
- Se rechazan `alg` distinto de RS256 (sin downgrade a `none`/HS256), `kid` desconocido, firma inválida, `exp` vencido, `iat`/`nbf` futuros (60 s de tolerancia).

`CHAT_GOOGLE_AUTH_MODE=bearer` queda sólo para un relay propio (token compartido en claro o
`sha256:<hex>`, comparado con `hash_equals` sobre hashes). Fallo → **401** `{"message":"No autorizado."}`
(antes 403), como pide la documentación. Sin audiencia configurada el endpoint falla cerrado. Se
**elimina** el modo HMAC (`CHAT_GOOGLE_SIGNING_SECRET`): no era un mecanismo de Google, nunca se
desplegó (el webhook no funcionaba) y mantenerlo ampliaba la superficie de ataque. El token y el
payload crudo nunca se registran. **Tipo.** Integración + seguridad.

### D089 — Comandos del chat: lista blanca cerrada y alcance propio — CERRADA

Cada comando es una Action (`app/Actions/Chat/*Command`) y `GoogleChatService` sólo orquesta
(verificación, idempotencia, despacho). Comandos: `ayuda`, `mis tickets`, `ticket estado TKT-000001`,
`ticket nuevo <asunto> | <descripción>`, `ticket cerrar TKT-000001`, `inventario cobertura [YYYY-MM]`.
Se **quita** `activo EQ-…`, que no estaba en la lista permitida. "Propios" = creados por el
usuario, asignados a él (asignación vigente) o del cliente vinculado a su identidad: aunque el rol
pueda ver todos los tickets en la web, el chat no expone tickets de otros usuarios. "No existe" y
"sin permiso" devuelven el mismo texto. Todo comando desconocido o prohibido (finanzas, credenciales,
QR, planes, borrados) responde un texto fijo y audita `chat.query.denied`. Se auditan
`chat.ticket.created`, `chat.ticket.status_changed` y `chat.command.executed`. Se usa
`message.argumentText` (texto sin la mención al bot). Eventos `ADDED_TO_SPACE` → ayuda; otros → `{}`.
Un `MESSAGE` sin `message.name` se rechaza (422): el antiguo *fallback* por hash de usuario+texto
congelaba respuestas (dos "mis tickets" iguales devolvían siempre la primera). **Tipo.** Integración.

### D090 — Formato de respuesta del chat: texto simple — CERRADA

Respuesta síncrona `{"text": "..."}` (formato de mensaje de Chat API), con saltos de línea y viñetas.
Se descartan cards: no aportan a un asistente de consulta y complican la compatibilidad entre apps
HTTP y complementos de Workspace. **Tipo.** Integración.

### D091 — Un ticket cerrado no reescribe su historia — CERRADA

`TicketService::assertMutable()` bloquea edición, comentarios, asignación/desasignación y vínculo a
servicio en tickets `closed`/`cancelled` (422). `ticket_events` es append-only en modelo
(`AppendOnly`: `LogicException` al actualizar/borrar) y en PostgreSQL (trigger
`ticket_events_append_only`). Las asignaciones (`ticket_assignments`, `equipment_responsibilities`)
sólo pueden **cerrarse** (`unassigned_at` NULL → fecha); reabrirlas o cambiar su titular lo impide un
trigger. Los borrados en cascada por FK se permiten (`pg_trigger_depth() > 1`) para no romper
relaciones. **Tipo.** Dominio + esquema.

### D092 — Detecciones de inventario append-only — CERRADA

Una detección sólo puede pasar una vez de "no identificada" a "identificada"
(`equipment_id` NULL → valor). Reidentificar con otro activo, editar o borrar se rechaza en el
servicio (422), en el modelo y por trigger PostgreSQL. Para corregir un error se registra una nueva
detección. Se agregan `Equipment::detections()` y el scope `Equipment::identified()` (activos con al
menos una detección), junto al ya existente `withCurrentResponsible()`. **Tipo.** Dominio + esquema.

### D093 — Baseline congelado (revisa D080) — CERRADA

Se pidió `updateOrCreate` por (sede, mes), pero actualizar un baseline existente reescribiría un
registro histórico append-only (y la versión anterior agregaba activos nuevos al baseline viejo,
dejando el resumen inconsistente con sus filas). Decisión: la clave (mes, `site_key`) es única; si ya
existe, `createBaseline()` lo devuelve **sin modificarlo** (idempotente: repetir no cambia nada). Se
inserta en bloque, el resumen agrega `responsibles`, `by_type`, `site` y `taken_at`, y las filas de
`inventory_baseline_equipment` son inmutables (modelo + trigger). Nuevo comando
`php artisan inventory:baseline [--site=SIT-000001|ULID|all] [--month=YYYY-MM]`. **Reversible:**
si el negocio quiere "refrescar" un baseline, debe hacerse como nueva versión, no como update.
**Tipo.** Servicio + comando.

### D094 — Inventario mensual = foto al cierre de cada mes (revisa D082) — CERRADA

La versión anterior contaba detecciones y "responsables asignados durante el mes que siguen vigentes
hoy", por lo que un mes pasado cambiaba al reasignar hoy. Ahora, por mes `YYYY-MM`: activos
registrados al cierre, activos con responsable **vigente al cierre** (desde el historial
append-only), servicios solicitados en el mes, sedes activas al cierre, responsables distintos al
cierre, y detectados/identificados/cubiertos/% del mes (fórmula D079). Filtros `month`, `from`/`to`
(máx. 36 meses), `site_id`, `client_id`. Suposición no bloqueante: "activos" incluye equipos en
cualquier estado registrados hasta el cierre (las bajas lógicas de equipment se excluyen por
SoftDeletes). **Tipo.** Reporte.

### D095 — Anti-IDOR, ULID públicos e índices — CERRADA

`inventory_detections`, `dependencies` y `chat_identities` reciben `ulid` (con *backfill*) y se
enrutan por ULID; la PK interna no es enrutable. Un ticket fuera del alcance del usuario (técnico
sin asignación vigente) responde **404**, no 403 (`Response::denyAsNotFound()`; los FormRequests
devuelven la `Response` del Gate para conservarlo). Índices nuevos: `tickets(status, created_at)`,
`inventory_detections(site_id, detected_at)` y `(client_id, detected_at)`,
`services(site_id, requested_at)`, `equipment_responsibilities(user_id, unassigned_at)`.
**Tipo.** Seguridad + rendimiento.

### D096 — Ticket → orden de mantenimiento — CERRADA

`POST /tickets/{ulid}/service` crea la orden con `ServiceService::create()` (sin duplicar lógica de
servicios) y la vincula con `tickets.service_id` + evento `service_linked`. "Mantenimiento" se mapea
a los tipos existentes `corrective` o `preventive` (no se agrega `mantenimiento` al enum de servicios
para no alterar el contrato de Fase 4). Requiere `tickets.update` y `services.create`; un ticket ya
vinculado o cerrado no se convierte de nuevo. **Tipo.** Dominio + UI.

### D097 — Cases como contenedor de seguimiento — CERRADA

`cases` se mantiene como módulo propio que **agrupa** tickets del mismo cliente (y, por ellos, sus
órdenes de servicio). La pertenencia vive en `case_tickets`; `tickets.case_id` se sincroniza como
caso principal (antes había dos fuentes desincronizadas y la relación usaba la clave pivote
inexistente `technical_case_id`, lo que rompía la ficha). `CaseService`: alta (FormRequest; antes
`$this->validate()` inexistente → 500), vincular ticket por número, cerrar con resumen sólo si todos
sus tickets están cerrados/cancelados. Un caso cerrado no admite nuevos vínculos. **Tipo.** Dominio.

### D098 — Matriz de permisos de Fase 10 — CERRADA

`HelpdeskPermissionSeeder` (tickets, requests, changes, sites, inventory, cases) y
`ChatPermissionSeeder` (chat) materializan **exactamente** la matriz: conceden lo listado y retiran
lo no listado en esos módulos; idempotentes; no tocan otros módulos. `RolePermissionSeeder` toma
esos permisos de los mismos seeders (una sola fuente). Matriz: super_admin todo; admin todo;
manager `tickets.view/create/update/assign`, solicitudes y cambios (aprobar riesgo alto sigue
reservado a admin por D085), inventario y reportes; technician `tickets.view/update/close` sobre sus
tickets asignados, `inventory.view/update`, `sites.view`, sin aprobaciones; operator crear/ver
tickets y solicitudes, sin cierres ni auditoría; viewer sólo `view`. `chat.*` (identidades) sólo
admin: expone el vínculo usuario externo ↔ interno. Suposiciones reversibles: manager deja de cerrar
tickets y technician deja de crearlos (la matriz pedida no los incluye). Para que el técnico pueda
trabajar su ticket con `update/close`, `→ in_progress` (inicio y reapertura) exige `tickets.update`
en lugar de `tickets.assign` (`TicketStatus::actionFor()`). **Tipo.** RBAC.

### D099 — Numeración de 6 dígitos para prefijos de Fase 10 — CERRADA

El requisito pide `TKT-000001`, `REQ-000001`, `CHG-000001`, `SIT-000001`; el sistema usaba 7
dígitos para todo. `DocumentSequence::PADDING` fija 6 dígitos sólo para esos prefijos; el resto
(`EQ`, `OS`, `CAS`, …) conserva 7 para no alterar códigos ya emitidos. Seguro porque la Fase 10 no
había llegado a producción. **Tipo.** Numeración.

### D100 — Cambios de sede y responsable siempre auditados — CERRADA

No existía forma de asignar `equipment.site_id`. `PATCH /equipment/{ulid}/site`
(`inventory.update`) cambia la sede con motivo obligatorio y audita `inventory.site_changed`
(origen, destino, motivo). Tanto el cambio de sede como el de responsable aceptan opcionalmente el
número de un cambio (`CHG-…`) **aprobado o implementado**, que queda en la auditoría. El código de
una sede no se edita tras el alta. **Tipo.** Dominio + auditoría.

### D101 — Tipos cerrados de solicitud — CERRADA

`service_requests.type` era texto libre; ahora `RequestType`: `new_asset` (alta), `change`,
`responsible`, `access`, validado en el FormRequest y con CHECK en PostgreSQL (`NOT VALID`: no
invalida filas previas). **Tipo.** Dominio + esquema.

### D102 — Memoización de roles y permisos por petición — CERRADA

`User::hasPermissionTo()`/`hasRole()`/`isTechnician()` consultaban la base en cada llamada, de modo
que cada `@can` dentro de un listado era un N+1 en toda la aplicación (lo detectó el test de
dependencias). Ahora se cargan una vez por instancia (la del usuario autenticado vive lo que dura la
petición); `flushAuthorizationCache()` invalida si se cambian roles en caliente. Los 771 tests
previos siguen pasando. **Tipo.** Rendimiento.

### D103 — Reportes de un módulo desactivado — CERRADA

`ReportPolicy` exige además que el módulo fuente esté activo para los reportes de inventario:
desactivar `inventory` bloquea también `inventory_coverage`/`inventory_monthly` (vista y
exportación) sin borrar datos. Los reportes previos conservan su comportamiento. **Tipo.** Módulos.

### D104 — Errores 500 de la API sin detalles internos — CERRADA

El envelope JSON de `/api/*` devolvía `$e->getMessage()` también en errores 500 (SQL, rutas,
clases). Fuera de `APP_DEBUG` ahora responde `Error interno del servidor.`. Nunca hubo stack traces.
**Tipo.** Seguridad.

### Dudas abiertas (no bloqueantes, documentadas)

- **Autoaprobación de cambios:** hoy quien crea un cambio de riesgo bajo/medio puede aprobarlo si
  tiene `changes.approve`. No se inventó una regla de segregación de funciones; confirmar con negocio.
- **Cierre por manager / alta por técnico:** ver D098; revertir es agregar el permiso a la matriz.
- **Cuándo se cierra un ticket:** sólo desde `resolved` (máquina de estados de D084). El chat informa
  el estado actual si no se puede cerrar.
