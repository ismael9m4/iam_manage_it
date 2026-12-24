# Estándares de código

## PHP/Laravel

- PSR-12.
- Tipos explícitos cuando aporten claridad.
- Métodos pequeños.
- Nombres expresivos.
- Evitar `mixed` innecesario.
- Enums para estados cerrados.
- Value Objects cuando exista una regla reutilizable y compleja.

## Controllers

Solo coordinación HTTP.

No colocar lógica financiera o reglas complejas directamente.

## Services/Actions

Usarlos para operaciones de negocio con varios pasos o transacciones.

Ejemplos:

```text
CreateAffiliation
GenerateAffiliationCharges
RegisterPayment
AllocatePayment
CalculateFinancialStatus
CloseService
ReceiveLaboratoryEntry
ApproveBudget
GenerateEquipmentQr
CreateEquipmentSnapshot
```

## Transacciones

Usar transacciones para operaciones que deban ser atómicas.

Especialmente:

- pagos;
- asignaciones financieras;
- aprobación de presupuestos;
- egreso de laboratorio;
- cierre de servicios con historial;
- cambios de estado sensibles.

## Eloquent

Evitar N+1.

Usar:

- eager loading;
- scopes;
- casts;
- relaciones explícitas.

No esconder consultas complejas en accessors que generen queries inesperadas.

## Livewire

- Componentes pequeños.
- Validación server-side.
- No confiar en estado enviado por navegador.
- Paginación.
- Debounce en búsquedas.

## Migraciones

No modificar migraciones ya aplicadas en producción para corregir datos históricos. Crear nuevas migraciones.

## Commits

Preferir commits pequeños y enfocados.

Ejemplo:

```text
feat(equipment): add dynamic attribute definitions
fix(finance): prevent duplicate payment allocation
test(finance): cover partial payment allocation
```
