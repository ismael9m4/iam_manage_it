# UX

## Principios

- rápido;
- claro;
- responsive;
- accesible;
- poca animación;
- formularios cortos;
- feedback inmediato;
- acciones peligrosas confirmadas.

## Navegación

Sidebar modular.

Breadcrumbs.

Tablas:

- filtros;
- búsqueda;
- paginación;
- ordenamiento cuando sea útil.

## Equipo

La ficha debe priorizar:

1. Estado actual.
2. Identificación/QR.
3. Cliente/propietario.
4. Datos principales.
5. Alertas.
6. Historial técnico.
7. Servicios.
8. Laboratorio.
9. Presupuestos.
10. Garantías.
11. Archivos.

## Modo Relevamiento Rápido

Optimizado para móvil:

```text
Escanear QR
 -> revisar
 -> estado
 -> observación opcional
 -> foto opcional
 -> guardar
 -> volver al escáner
```

## Finanzas

Mostrar siempre:

- saldo;
- deuda;
- créditos;
- cuotas;
- pagos;
- estado financiero.

No ocultar la diferencia entre afiliación y situación financiera.

## Fase 10 — Sedes, mesa de ayuda e inventario

El sidebar agrupa los nuevos accesos en **Operaciones** (`sites`, inventario) y **Mesa de ayuda** (`tickets`, `requests`, `changes`, `chat`). Todo el contenido sensible sigue protegido por permisos y módulo activo; si el módulo está desactivado, el enlace no se muestra y la ruta se bloquea sin borrar datos.

### Sedes

- Listado con búsqueda, filtro por cliente, estado activo/inactivo y paginación.
- La ficha muestra cliente, dirección, equipos y servicios ubicados allí.
- `active = 0` se edita con checkbox explícito: al desmarcarlo se oculta la sede de los selectores, no se elimina.

### Tickets

- Listado prioriza estado, prioridad, cliente, equipo/sede, responsable vigente y vencimiento (SLA). Los técnicos ven sólo sus tickets asignados.
- La ficha separa: datos, responsable (historial append-only), comentarios, eventos y servicio vinculado.
- Los comentarios internos se evitarán al técnico; el agent/operador ve la diferencia visual y el texto `Interno`.
- Las acciones (asignar, cambiar estado, comentar, editar) confirman cambios sensibles y muestran feedback con clave `success`.
- Un ticket puede vincularse a un `Service` existente; la pantalla deja claro que es un enlace, no un servicio nuevo.

### Solicitudes y cambios

- Las solicitudes muestran estado (`pending`/`approved`/`rejected`/`implemented`), solicitante, cliente/sede y motivo de rechazo.
- Aprobar y rechazar son acciones distintas: el formulario pide motivo obligatorio al rechazar.
- Los cambios resaltan `risk`; los de riesgo alto sólo pueden aprobarse por `admin`/`super_admin` y la interfaz lo indica antes de enviar.
- La implementación es una acción separada y auditable; los estados terminales no ofrecen botones de transición.

### Inventario y cobertura

- El panel de inventario filtra por rango de fechas, sede y responsable; muestra detectados, identificados, cubiertos y `%` de cobertura con la fórmula visible.
- La vista de detecciones permite identificar un equipo y asignar/cambiar responsable sin borrar el historial (`unassigned_at` cierra la fila anterior).
- `Inventario inicial` agrupa por mes (`YYYY-MM`) y sede; `Dependencias` presenta origen → destino con tipo y notas, validando que ambos extremos existan.
- Los reportes `inventory_coverage` e `inventory_monthly` se abren desde el mismo panel si el usuario tiene `reports.view`.

### Google Chat

- El formulario de identidades mapea `external_user_id` con usuario local y/o cliente; la tabla de mensajes se usa para idempotencia y trazabilidad, nunca para mostrar secretos.
- Las respuestas del bot se limitan a consultas/creación/seguimiento de tickets y consultas de inventario. Nunca muestran finanzas, credenciales, tokens QR ni datos privados de otros usuarios.
- Comandos visibles en la ayuda del bot: `ayuda`, `mis tickets`, `ticket estado TKT-000001`, `ticket nuevo <asunto> | <descripción>`, `ticket cerrar TKT-000001` e `inventario cobertura [YYYY-MM]` (D089). Las respuestas sólo incluyen tickets propios y agregados de inventario.
