# AGENTS.md — Instrucciones para OpenCode

## 1. Misión

Implementar el sistema definido en `Requerimientos.txt` siguiendo los documentos de `docs/` y las tareas de `tasks/`.

No tratar este proyecto como un prototipo. Todo código debe quedar preparado para uso real, pruebas, mantenimiento y evolución.

## 2. Orden obligatorio antes de programar

Antes de una implementación importante:

1. Leer `Requerimientos.txt`.
2. Leer `docs/ARCHITECTURE.md`.
3. Leer `docs/DOMAIN.md`.
4. Leer `docs/DATABASE.md`.
5. Leer `docs/MODULES.md`.
6. Leer `docs/DECISIONS.md`.
7. Identificar qué fase/tarea corresponde.
8. Inspeccionar el código existente antes de modificarlo.
9. Ejecutar las pruebas relevantes antes y después del cambio.

No generar grandes cantidades de código sin haber validado primero arquitectura, relaciones y reglas de negocio.

## 3. Reglas de modificación

- No reemplazar archivos completos innecesariamente.
- No borrar comportamiento existente sin justificarlo.
- Antes de modificar una funcionalidad existente, analizar dependencias y efectos secundarios.
- Mantener cambios pequeños, coherentes y revisables.
- No introducir una dependencia si puede resolverse de forma simple con Laravel/PHP o una dependencia ya instalada.
- No introducir patrones por moda.
- Repositories solo cuando aporten valor real.
- Preferir Services/Actions para lógica de negocio compleja.
- Usar Form Requests para validación.
- Usar Policies/Gates para autorización.
- Usar Events/Listeners/Jobs cuando exista un beneficio claro.
- Mantener controladores delgados.
- Mantener componentes Livewire enfocados.

## 4. Reglas de dominio críticas

### Finanzas

La cuenta corriente es un sistema basado en movimientos. El saldo y la morosidad deben poder reconstruirse desde cargos, pagos, créditos, débitos, reintegros y ajustes.

Nunca usar un campo `moroso` como fuente única de verdad.

Los movimientos financieros no se eliminan físicamente. Corregir mediante reversión, anulación o ajuste auditado.

Los pagos pueden aplicarse parcial o totalmente a uno o varios cargos mediante una entidad de asignación.

### Afiliaciones

El precio histórico de una afiliación debe conservarse aunque posteriormente cambie el precio del plan.

Los límites de equipos se modelan como `plan_items`, no como columnas rígidas por tipo.

### Equipos

Cada equipo tiene identidad permanente. El código interno nunca cambia por cambiar cliente, empresa, ubicación, marca, modelo o estado.

El QR identifica al equipo mediante URL/identificador seguro; no incrustar información sensible en el QR.

### Historial técnico

El historial se genera desde registros reales. Un servicio/caso cerrado no debe poder alterar silenciosamente su historia.

El equipo debe poder presentar una línea de tiempo consolidada de servicios, casos, intervenciones, laboratorio, relevamientos, garantías y cambios técnicos relevantes.

### Módulos

Desactivar un módulo oculta y bloquea acceso, pero no elimina datos ni rompe relaciones.

## 5. Seguridad

Nunca exponer:

- contraseñas;
- tokens;
- secretos;
- variables de entorno;
- credenciales sensibles;
- datos privados en QR público.

Las credenciales de equipos deben cifrarse y su consulta requiere permiso específico y auditoría.

Aplicar validación, autorización, CSRF, protección XSS, rate limiting, hashing de contraseñas y protección de archivos.

## 6. Rendimiento

Prioridad alta:

- evitar N+1;
- índices adecuados;
- paginación;
- eager loading;
- consultas selectivas;
- caché solo cuando aporte valor;
- OPcache;
- PHP-FPM;
- assets compilados;
- no agregar servicios residentes innecesarios.

Redis es opcional.

## 7. Scheduler

Los procesos automáticos deben ser idempotentes.

Usar Laravel Scheduler y un cron del sistema. No crear workers permanentes si la funcionalidad no los necesita.

## 8. Calidad

Cada funcionalidad crítica debe tener pruebas.

Mínimo:

- autenticación;
- permisos;
- afiliaciones;
- límites de planes;
- generación de cargos;
- pagos parciales;
- créditos;
- morosidad;
- servicios;
- presupuestos;
- laboratorio;
- QR;
- historial técnico.

## 9. Criterio de finalización

Una tarea no está terminada si:

- no tiene validaciones;
- rompe permisos;
- no contempla errores;
- deja consultas N+1 evidentes;
- carece de pruebas cuando la lógica es crítica;
- modifica datos históricos incorrectamente;
- rompe migraciones;
- no está documentada cuando introduce una decisión arquitectónica.

## 10. Si falta información

No inventar reglas de negocio críticas. Registrar la duda en `docs/DECISIONS.md` y, si es bloqueante, detener esa parte de la implementación hasta resolverla.

Si la duda no bloquea, implementar una solución reversible y documentar la suposición.

## 11. Idioma

Código, nombres técnicos y base de datos: inglés consistente.

Interfaz, mensajes funcionales y documentación funcional: español.

No mezclar convenciones de nombres.

## 12. Flujo de trabajo

Para cada tarea:

1. Analizar.
2. Planificar.
3. Implementar.
4. Migrar.
5. Probar.
6. Revisar seguridad.
7. Revisar rendimiento.
8. Actualizar documentación.
9. Ejecutar lint/tests.
10. Resumir cambios y riesgos.
