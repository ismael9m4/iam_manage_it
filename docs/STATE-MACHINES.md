# STATE-MACHINES — Máquinas de estado (Fase 7)

> **Alcance y limitación.** Este documento se crea como parte del cierre de la Fase 7
> (QR/Labels/Documents). No existía previamente `docs/architecture/STATE-MACHINES.md` ni
> `docs/STATE-MACHINES.md`; las máquinas de fases anteriores están documentadas de forma dispersa
> (DECISIONS.md, DOMAIN.md, closures). Este documento cubre las entidades de la Fase 7 con su
> máquina de estados / ciclo de vida. No reescribe la documentación previa del sistema. Las
> máquinas de Fase 10 (Ticket/ServiceRequest/ChangeRequest) están en `architecture/STATE-MACHINES.md`.

## 1. Guarantee (garantía de servicio) — #54–#58, D021

Fila canónica en `guarantees`; `end_date` SE CALCULA (fin del servicio + período) y se almacena.
Los estados "próxima a vencer" (`isExpiring`) y "vencida" (`isExpired`) son **DERIVADOS de fecha**,
nunca valores persistidos en `status`.

### Estados persistentes (`status`)

| Estado | Significado | Entrada | Salida |
|---|---|---|---|
| `active` | Vigente desde `start_date` hasta `end_date` | alta vía `GuaranteeService::create` (exige servicio FINALIZADO) | → `annulled`; caducidad derivada |
| `annulled` | Anulada por decisión administrativa (permiso `guarantees.annul`) | `GuaranteeService::annul` (motivo obligatorio) | TERMINAL |

### Transiciones

```text
  [servicio FINALIZADO]
      │  guarantees.create
      ▼
  ┌─────────┐   guarantees.annul (motivo obligatorio)   ┌───────────┐
  │  active │ ───────────────────────────────────────▶ │ annulled  │  (terminal)
  └─────────┘                                          └───────────┘
      │
      └──▶ (derivados, nunca persistidos): isExpiring(end<=hoy+30d) / isExpired(end<hoy)
```

### Reglas

1. `GuaranteeService::create` exige `Service.status === Finished`; `start_date` = `finished_at`
   (o hoy si falta); `end_date` = start + período (`period_unit`: months/days/years;
   `period_value > 0`, CHECK PG).
2. `GuaranteeService::annul` exige motivo (validación controller: required, min:5, max:500),
   registra `annulled_at`, `annulled_reason`, `annulled_by` y audita `guarantees.annul`.
3. `isExpired()`/`isExpiring()` solo aplican a `active` (una garantía anulada nunca es "vencida").
4. `sticker_generated_at` se puebla al generar el sticker de garantía
   (`LabelGenerationService::stampWarrantySticker`); no cambia el estado.

## 2. LabelGeneration (generación de etiquetas) — #49–#52, #65

**APPEND-ONLY**: cada solicitud de etiquetas crea una fila `label_generations` con una o más líneas
en `label_generation_items`. No hay estados: el registro es un hecho de auditoría.

- `LabelGeneration` nunca se actualiza ni se borra (`UPDATED_AT = null`; `update`/`delete` lanzan
  `LogicException` en el modelo).
- `items`: 1+ por generación, cada uno referencia `equipment_id` y/o `service_id` (nullable; FK
  `generation_id` cascade).
- Descarga repetida del archivo generado (pdf/svg/png) audita `qr_labels.downloaded` por intento
  (el archivo se regenera, invariante: la generación es un registro, no un artefacto).

```text
  usuario (qr_labels.create)
      │ POST /qr_labels  (kind + equipment_ids[] + copies + size_preset + output_format)
      ▼
  label_generations (INSERT, append-only) ──▶ 1..n label_generation_items (INSERT)
      │
      ▼
  respuesta = redirect a /qr_labels/{generation}/download/{format}  (PDF/SVG/PNG)
```

## 3. LabelTemplate (plantilla) — #52, #55

Sin máquina de estados: `active` booleano (alta/baja). CRUD con permisos `qr_labels.*`; creación y
actualización auditan `label_templates.created`/`label_templates.updated`. Binding por ULID.

## 4. Anexo: dependencias de estado en otras fases (no reescritas aquí)

- `Equipment.status` (Fase 3), `Service.status` (Fase 4), `LaboratoryEntry.status` (Fase 5),
  `BudgetStatus` (Fase 6): ver closures / DECISIONS.md / DOMAIN.md de cada fase. La garantía consume
  `Service.status === Finished` y `laboratory`/`budgets` pueden encadenar `equipment_history`
  (D018), que no se modifica en esta fase.
- **F9-F (topología, D054):** NO añade estados nuevos. `EquipmentTopologyService::validate` se apoya
  en la máquina existente de `Equipment.status`: los equipos en estado terminal
  (`retired|sold|lost|other`) o eliminados NO pueden integrar la red (ni como padre ni como hijo
  candidato); operativas sí. La transición `status` sigue gobernada por `EquipmentService` — la
  topología nunca cambia estados, solo `parent_id`.
- **POST-F9 (correcciones):**
  - `Affiliation.status`: la BAJA es una transición lógica a `cancelled` (terminal) desde `active` o
    `suspended` (`AffiliationService::destroy` → `changeStatus('cancelled')`); nunca borrado físico.
    `Suspended→Cancelled` ya era válida (POST-F9 #3, D062); `isTerminal()` impide reactivaciones y
    borrar una afiliación terminal. No se toca la máquina de `Service.status` (los servicios siguen
    cerrando con `finished|cancelled` terminales; la columna Técnico del reporte los lee vía
    `service_assignments` vigente, D019).
  - `Plan`: la eliminación está bloqueada a nivel de modelo (`Plan::deleting`) cuando existen
    afiliaciones que lo referencian (POST-F9 #2).