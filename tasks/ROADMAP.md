# Roadmap de implementación

## Fase 0 — Análisis y fundación

- [ ] Crear proyecto Laravel.
- [ ] Configurar Docker.
- [ ] PostgreSQL.
- [ ] Nginx.
- [ ] `.env.example`.
- [ ] Autenticación.
- [ ] Roles/permisos.
- [ ] Módulos.
- [ ] Settings.
- [ ] Organization.
- [ ] Auditoría base.
- [ ] Tests base.

## Fase 1 — Clientes y afiliaciones

- [ ] Clients.
- [ ] Companies/Organizations de clientes según decisión.
- [ ] Plans.
- [ ] PlanItems.
- [ ] Affiliations.
- [ ] Historial de estado.
- [ ] Cobertura de equipos.
- [ ] Validaciones y permisos.
- [ ] Tests.

## Fase 2 — Finanzas

- [ ] FinancialAccount.
- [ ] Charges.
- [ ] Payments.
- [ ] PaymentAllocations.
- [ ] Credits.
- [ ] Debits.
- [ ] Refunds.
- [ ] Adjustments.
- [ ] Payment methods.
- [ ] Comprobantes.
- [ ] Morosidad configurable.
- [ ] Scheduler idempotente.
- [ ] Tests exhaustivos.

## Fase 3 — Equipos

- [ ] EquipmentTypes.
- [ ] Dynamic attributes.
- [ ] Equipment.
- [ ] Estados.
- [ ] Ubicaciones.
- [ ] Asociación con cliente/organización.
- [ ] Límites de afiliación.
- [ ] Snapshots.
- [ ] Historial base.

## Fase 4 — Servicios y casos

- [ ] Specialists.
- [ ] Services.
- [ ] ServiceEquipment.
- [ ] Assignments.
- [ ] Appointments.
- [ ] Cases.
- [ ] CaseEvents.
- [ ] ServiceActions.
- [ ] Historial técnico.
- [ ] Modo remoto.

## Fase 5 — Laboratorio

- [ ] LaboratoryEntry.
- [ ] Accesorios.
- [ ] Fotografías.
- [ ] Credenciales cifradas.
- [ ] Egreso.
- [ ] Comprobante PDF.
- [ ] Integración con casos/servicios.

## Fase 6 — Presupuestos

- [ ] Budgets.
- [ ] Items.
- [ ] SpareParts.
- [ ] Aprobaciones.
- [ ] Conversión controlada a trabajo.
- [ ] Garantías.

## Fase 7 — Inventario, QR y relevamiento

- [ ] QR persistente.
- [ ] Escaneo web.
- [ ] Etiquetas.
- [ ] Stickers.
- [ ] Generación masiva.
- [ ] Modo rápido.
- [ ] Import CSV/XLSX.
- [ ] Export CSV/XLSX/PDF.
- [ ] Certificado de relevamiento.

## Fase 8 — Reportes y endurecimiento

> **Estado: CERRADA** — 2026-09-23. Detalle y evidencia: `docs/PHASE-8-CLOSURE.md`.

- [x] Dashboard.
- [x] Reportes.
- [x] Búsqueda global.
- [x] Notificaciones.
- [x] API v1.
- [x] Auditoría completa.
- [x] Performance.
- [x] Seguridad.
- [x] Backup/restore.
- [x] Documentación operativa.

## Correcciones POST-F9 — CERRADO

> **Estado: CERRADO** — 2026-09-29. Detalle y evidencia: `docs/POST-F9-CORRECTIONS-CLOSURE.md`. NO
> comienza Fase 10; estas correcciones son parte del cierre de F9.

- [x] #1 Presupuestos con conceptos que no sean equipos (cantidad, precio, moneda, fecha/duración).
- [x] #2 CRUD completo de Planes de afiliación.
- [x] #3 Editar y dar de baja Afiliaciones (baja lógica terminal).
- [x] #4 Módulo Organizations determinado e implementado como CRUD administrado por admin (D056).
- [x] #5 CRUD de Tipos de Equipo con guarda de borrado.
- [x] #6 Nombre y teléfono/móvil obligatorios para Técnicos.
- [x] #7 Servicios: mostrar solo equipos del cliente seleccionado.
- [x] #8 Corregir rechazo erróneo de equipos que sí pertenecen al cliente.
- [x] #9 Mostrar el técnico que realizó el servicio en los reportes.
- [x] #10 Menú lateral agrupado por categorías/módulos y colapsable.

## Fase 10 — mesa de ayuda, inventario operativo y Google Chat

> **Estado: CERRADA Y VERIFICADA — 2026-12-21.** Implementada el 2026-12-19 (D076–D087); verificada
> con PHP 8.4 + PostgreSQL y brechas cerradas el 2026-12-21 (D088–D104). Detalle:
> `docs/PHASE-10-CLOSURE.md` §8, `docs/DECISIONS.md` y `docs/TESTING.md`.

- [x] Tickets (`TKT-`), responsable append-only, eventos, comentarios internos y SLA.
- [x] Solicitudes (`REQ-`) y cambios (`CHG-`) con aprobación/rechazo auditados y motivo obligatorio.
- [x] Riesgo alto de cambios restringido a `admin`/`super_admin`.
- [x] Sedes (`sites`) y `site_id` en equipos/servicios; módulo Cases operativo.
- [x] Detecciones, identificación, responsables, cobertura y responsabilidad por equipo.
- [x] Inventario mensual, inventario inicial (baseline) y mapa de dependencias.
- [x] Reportes `inventory_coverage` e `inventory_monthly`.
- [x] Webhook acotado de Google Chat con autenticación oficial (bearer firmado por Google), mapeo e idempotencia.
- [x] Módulos, permisos (matriz por rol D098), seeds de secuencias, vistas, FormRequests y Policies.
- [x] Ticket → orden de mantenimiento trazable; Cases como contenedor de tickets.
- [x] Historial inmutable (modelo + triggers PostgreSQL); anti-IDOR por ULID (404).
- [x] Comando `inventory:baseline` idempotente; mapa de dependencias filtrable y jerárquico.
- [x] Tests ejecutados: 819 Unit+Feature y 82 de integración PostgreSQL en verde; Pint en verde.

## Regla de avance

No avanzar de fase si existen fallos críticos de integridad, seguridad o datos en la fase anterior.
