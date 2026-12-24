# Cierre de Tarea 00 — Análisis previo

Fecha de cierre: 2026-08-25 (fase 1 del cierre; pendiente revisión humana final)
Alcance: cierre de diseño y decisiones. NO se instaló software ni se escribió código.

## Decisiones cerradas

| ID | Decisión | Resuelve |
|---|---|---|
| D011 | Laboratorio: laboratory_entries + laboratory_entry_equipment + items por equipo | I1 |
| D012 | Sin `financial_accounts` en V1; movimientos con client_id directo | I2 |
| D013 | Signos, fórmula de saldo, reconstrucción, concurrencia e idempotencia financieras | Fórmula Tarea 00 |
| D014 | Estado de cargo derivado de allocations (caché recalculada) | I6 |
| D015 | RBAC propio (comparativa documentada + ruta de reversión a spatie) | I3 |
| D016 | Modelo audit_logs append-only + taxonomía de eventos V1 | Auditoría |
| D017 | Identificadores: BIGSERIAL interno + ULID público + códigos secuenciales + token QR opaco | Identificadores |
| D018 | Historial técnico con origen obligatorio y correcciones append-only | Historial |
| D019 | service_assignments como fuente de verdad del especialista | I8 |
| D020 | Ubicación como campo de equipment + eventos; equipment_locations fuera de V1 | I7 |
| D021 | Máquinas: LaboratoryEntry, Guarantee (derivados por fecha), Refund, Equipment.status, PaymentMethod; LabelGeneration sin máquina | I4 |
| D022 | Afiliación sin estado "Morosa"; morosidad solo en dimensión financiera | I5 |
| D023 | Reglas de afiliación formalizadas (precio histórico, cobertura V1, cobros) | Entregable Tarea 00 |
| D024 | clients.type person/company; organizations solo prestadora | Empresas cliente |
| D025 | Metadata de métodos de pago: schema jsonb declarativo | Métodos de pago |
| D026 | Attachments polimórficos en disco privado con descarga autorizada | Archivos |
| D027 | PHPUnit (+Pest opcional), Pint, Larastan | Tooling calidad |
| D028 | PDF/QR/import-export: criterios fijados, elección al iniciar fase correspondiente | Librerías |

## Decisiones pendientes (requieren confirmación humana)

Ver `docs/DECISIONS.md` → "Puntos pendientes de confirmación HUMANA". Críticos para no inventar:

1. IVA/alícuotas — BLOQUEANTE PARCIAL para reglas fiscales definitivas (Fase 2/6).
2. Numeración fiscal vs interna (V1 asume interna).
3. AFIP/ARCA (fuera de V1 salvo indicación).
4. Moneda única (supuesto reversible) / multi-moneda futura.
5. Redondeos — BLOQUEANTE PARCIAL para recargos/descuentos automáticos.
6. Zona horaria (supuesto reversible AR).
7. Cobertura de servicios adicional por plan (V1: cantidades).
8. Cadena de propiedad histórica de equipos (V1: propietario vigente único).
9. Privacidad equipos médicos (si aplica).
10. Backup/retención operativa (antes de producción).
11. Proveedor email productivo; WhatsApp oficial futuro; firma digital; portal cliente; multi-sucursal (fuera de V1).

## Inconsistencias resueltas

I1 laboratorio (D011) · I2 financial_accounts (D012) · I3 RBAC (D015) · I4 state machines (D021) · I5 afiliación morosa (D022) · I6 estado de cargo (D014) · I7 ubicaciones (D020) · I8 asignaciones (D019) · I9 QR 1—1 vs regeneraciones (aclarado: identidad estable en qr_identities; regeneraciones gráficas/improntas en label_generations — reflejado en DATABASE/DOMAIN).

## Inconsistencias pendientes

Ninguna de las I1–I9 originalmente detectadas. Riesgo residual de nuevas inconsistencias se controla con revisión cruzada (ver abajo) y regla: todo cambio de modelo exige actualizar DATABASE+DOMAIN+ERD+STATE-MACHINES en el mismo cambio.

## Documentos modificados

| Documento | Cambio |
|---|---|
| docs/DECISIONS.md | D011–D028 agregadas; pendientes humanos reclasificados |
| docs/DATABASE.md | Modelo completo por tablas: laboratorio D011, finanzas D012/D013/D014, RBAC propio, document_sequences, audit_logs, QR tokens, índices e idempotencia |
| docs/DOMAIN.md | Entidades nuevas (LaboratoryEntryEquipment, ServiceAssignment, TechnicalAction…), identificadores, finanzas inmutables, separación de dimensiones |
| architecture/ERD.md | Diagrama actualizado (puente laboratorio, allocations bidireccional, refunds, secuencias; notas de entidades excluidas V1) |
| architecture/STATE-MACHINES.md | Máquinas completas con transiciones válidas/inválidas, permisos y auditoría |
| docs/ARCHITECTURE.md | Secciones Autorización, Identificadores, Auditoría transversal |
| docs/MODULES.md | Matriz de dependencias entre módulos + convención de permisos + matriz rol×alcance |
| docs/TRACEABILITY.md | NUEVO: 42 dominios trazados requerimiento→test |
| docs/INITIAL-AUDIT.md | Addendum de cierre de Tarea 00 |
| tasks/00-analysis.md | Entregables marcados según estado |

## Riesgos restantes

1. **Entorno local sin PHP/Composer/Docker** — bloqueante operativo para Fase 0 (instalación pendiente, autorizada recién entonces).
2. **Decisiones fiscales humanas abiertas** — el núcleo financiero avanza neutral; recargos/descuentos automáticos e impuestos definitivos esperan decisión.
3. **Concurrencia financiera** — diseño definido (FOR UPDATE + invariantes + idempotencia); su correcta implementación DEBE probarse exhaustivamente en Fase 2 antes de habilitar scheduler.
4. **APP_KEY y credenciales cifradas** — exigir política de respaldo seguro desde Fase 0.
5. **Backups tempranos** — definir procedimiento mínimo operativo en Fase 0 aunque sea manual.
6. **Matriz de permisos fina** — la de MODULES.md es rol×alcance; el seeder canónico permiso-por-permiso de Fase 0 debe validarla con tests.

## Cuestiones bloqueantes

- Ninguna bloqueante de DISEÑO.
- Bloqueante OPERATIVO para escribir código: entorno de ejecución ausente (PHP/Composer/Docker/PostgreSQL). No instalar hasta que el usuario lo autorice explícitamente (regla vigente).
- Bloqueantes PARCIALES futuros (no detienen Fase 0): puntos fiscales 1–5 arriba cuando se llegue a automatismos financieros (Fase 2 avanzada) o presupuestos con impuestos (Fase 6).

## Condiciones para comenzar Fase 0

1. ✅ Diseño cerrado (este documento + decisiones D011–D028).
2. ⬜ Revisión humana del cierre (opcional pero recomendada: D015 RBAC propio, D024 empresas cliente, D021 estados de proceso de laboratorio).
3. ⬜ Autorización explícita para instalar entorno (Docker Desktop preferente) o stack PHP nativo.
4. ⬜ Al iniciar: scaffold Laravel 12 + Docker + PostgreSQL + migraciones base en el orden de DATABASE.md + seeders canónicos (roles/permisos/módulos/admin) + tests base verdes.

La Fase 0 NO comienza hasta cumplir 2–4.
