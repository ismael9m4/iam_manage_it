# Fase 6 — Presupuestos y Repuestos: Diseño de la Revisión

> Estado: DISEÑO (previo a implementación).
> Autoridades citadas: `DECISIONS.md` (D010/D012/D015/D016/D017/D018/D021/D024/D026/D028),
> `DOMAIN.md` (§Budget/BudgetItem, §SparePart/Supplier, §Guarantee), `DATABASE.md`
> (§Presupuestos, repuestos y garantías), `MODULES.md` (matriz V1, convención `{module}.{action}`),
> `SECURITY.md` (§Auditoría, ejemplos `budgets.approve`), `architecture/STATE-MACHINES.md` (§Budget),
> `architecture/ERD.md` (CLIENTS—BUDGETS—BUDGET_ITEMS—SPARE_PARTS—SUPPLIERS),
> `Requerimientos.txt` (#27 presupuestos, #28 repuestos, #29 relación presupuesto→reparación),
> `docs/TRACEABILITY.md` (filas 34–35). Fases 0–5 quedan CERRADAS y NO se modifican salvo
> regresión estrictamente necesaria.

---

## 1. Alcance (SOLO lo documentado)

Implementar los módulos **Budgets** y **SpareParts** según la documentación vigente:

| Entidad | Rol |
|---|---|
| `budgets` | Presupuesto `PRE-000001` (D017), asociable a cliente/equipo/servicio/ingreso de laboratorio (#27), con estados según §Budget de STATE-MACHINES y valores snapshot. |
| `budget_items` | Items SNAPSHOT históricos inmutables (#27/#29, DATABASE.md §222): kind (product/spare_part/labor/service), descripción, cantidad, precio unitario, descuento, line_total. |
| `budget_status_histories` | Historial de estados del presupuesto, APPEND-ONLY (D016). |
| `spare_parts` | Catálogo simple de repuestos con stock básico SIN movimientos V1 (#28, DECISIONS P19). |
| `suppliers` | Proveedores de repuestos (catálogo simple, módulo SpareParts). |

**Fuera de alcance de esta entrega (documentada, NO implementada):**
- **Guarantees (#57, TRACEABILITY fila 36)**: depende de `services.close` + `label_generations` (QR/Labels, Fase 7) y sticker de garantía. El alcance autorizado de esta entrega es Budgets/SpareParts; garantías quedan PENDIENTES de entrega futura, con su modelo ya documentado en DATABASE.md §215–219.
- **PDF de presupuesto** (#27 "impresión"): D028 difiere PDF a fase de documentos; las columnas quedan listas.
- **Impuestos/fiscalidad definitiva** (#1–#5 DECISIONS): impuesto genérico configurable (tax_rate) sin pretensión fiscal; redondeo estándar a 2 decimales documentado como interpretación V1 (reglas de redondeo reales pendientes humanas).
- **Asociación repuestos→servicio** (#29.1): no existe entidad documentada (DATABASE.md no define `service_spare_parts`). La conversión registra los códigos de repuesto del presupuesto en `service_events.data` del servicio creado (sin tabla inventada); la entidad formal queda PENDIENTE humana.

## 2. Entidades y relaciones

```text
Client 1---N Budget
Equipment 1---0..N Budget          (equipment_id NULL)
Service 1---0..N Budget            (service_id NULL, contexto #27)
LaboratoryEntry 1---0..N Budget    (laboratory_entry_id NULL)
Budget 1---N BudgetItem            (snapshot inmutable)
SparePart 1---0..N BudgetItem      (spare_part_id NULL; kind=spare_part)
Supplier 1---N SparePart           (supplier_id NULL)
Budget 1---N BudgetStatusHistory   (append-only, D016)
Service 1---0..1 Budget            (converted_service_id: conversión #29)
```

- Root pública: `budgets` (ULID, D017). `spare_parts`/`suppliers` no son raíces públicas (sin ULID en DATABASE.md §211–214).
- `budgets.number` UNIQUE (PRE-000001 vía `document_sequences`, D017); `spare_parts.code` UNIQUE.
- Indexado: budgets(client_id), budgets(status), budgets(valid_until), budgets(number) UNIQUE, budget_items(budget_id), spare_parts(supplier_id). (DATABASE.md §287–299)

## 3. Migraciones (2026_08_29_000009_create_budget_tables.php)

Patrón Fase 5: PK `id()`; `ulid` CHAR(26) nullable unique en `budgets` (raíz); binding `{budget:ulid}`.

### suppliers
- `id`, `name` STRING (NOT NULL), `tax_id` NULL, `contact` NULL, `phone` NULL, `email` NULL, `notes` TEXT NULL, `timestamps`. Índice `name`.

### spare_parts
- `id`, `code` STRING UNIQUE, `name` STRING, `category` NULL, `compatible_brand` NULL,
- `cost` DECIMAL(14,2), `price` DECIMAL(14,2), `stock` INT NULL, `min_stock` INT NULL,
- `supplier_id` FK→suppliers NULL `nullOnDelete`, `active` BOOL DEFAULT true, `timestamps`.
- Índices: `supplier_id`, `category`.

### budgets
- `id`, `ulid` CHAR(26) UNIQUE, `number` STRING UNIQUE (PRE-, D017).
- `client_id` FK→clients `restrictOnDelete`.
- `equipment_id` FK→equipment NULL `nullOnDelete`; `service_id` FK→services NULL `nullOnDelete`;
  `laboratory_entry_id` FK→laboratory_entries NULL `nullOnDelete` (referencias opcionales, #27).
- `issue_date` DATE (NOT NULL), `valid_until` DATE NULL (#27 "validez").
- `status` STRING DEFAULT `'draft'` (draft|sent|approved|rejected|expired|converted).
- `currency` CHAR(3) NULL (NO inventar default: DECISIONS P4 moneda única asumida; el DEFAULT de
  configuración lo resuelve la app desde `setting app.currency`, DATABASE.md §201 "DEFAULT config").
- `subtotal` DECIMAL(14,2) DEFAULT 0, `discount_total` DECIMAL(14,2) DEFAULT 0,
  `tax_rate` DECIMAL(5,2) NULL (pct configurable; NULL = sin impuesto), `tax_amount` DECIMAL(14,2) DEFAULT 0,
  `total` DECIMAL(14,2) DEFAULT 0.
- `notes` TEXT NULL.
- `created_by` FK→users NULL, `approved_by` FK→users NULL, `approved_at` DATETIME NULL,
  `converted_service_id` FK→services NULL (conversión #29), `updated_by` FK→users NULL (patrón services), `timestamps`.
- Índices: `client_id`, `status`, `valid_until`, `equipment_id`, `service_id`, `laboratory_entry_id`, `issue_date`.

### budget_items (snapshot, #27/#29)
- `id`, `budget_id` FK→budgets `cascadeOnDelete`.
- `kind` STRING (product|spare_part|labor|service), `spare_part_id` FK→spare_parts NULL `restrictOnDelete`
  (integridad del snapshot: no borrar repuesto referenciado).
- `description` STRING, `quantity` unsignedInteger (CHECK `quantity > 0`), `unit_price` DECIMAL(14,2),
  `discount_pct` DECIMAL(5,2) DEFAULT 0, `line_total` DECIMAL(14,2).
- Índice `budget_id`.

### budget_status_histories
- `id`, `budget_id` FK→budgets `cascadeOnDelete`, `from_status`, `to_status` STRING,
  `reason` TEXT NULL, `user_id` FK→users NULL `nullOnDelete`, `created_at` useCurrent.
- Índices: `budget_id`, `to_status`. APPEND-ONLY (modelo bloquea update/delete, patrón LaboratoryEntryStatusHistory).

### Constraints a nivel BD (solo pgsql, patrón services migration)
- `budget_items_quantity_check CHECK (quantity > 0)`
- `budget_items_unit_price_check CHECK (unit_price >= 0)`
- `budget_items_discount_pct_check CHECK (discount_pct >= 0 AND discount_pct <= 100)`
- `budget_items_line_total_check CHECK (line_total >= 0)`
- Integridad de estados/transiciones: en app (enum) + tests (patrón servicios).

## 4. Estados y transiciones (architecture/STATE-MACHINES.md §Budget)

Estados: `draft | sent | approved | rejected | expired | converted`

```text
draft     -> sent          budgets.send                     AUDIT
sent      -> approved      budgets.approve                  AUDIT
sent      -> rejected      budgets.reject                   AUDIT
sent      -> expired       scheduler (valid_until vencido)  AUDIT(system)
approved  -> converted     budgets.convert                  AUDIT
```

- Inválidas: desde `converted`, `rejected`, `expired` hacia cualquier estado (terminales).
- Items INMUTABLES una vez enviado (#29). Aprobación NO modifica el presupuesto original.
- `canTransitionTo`/`actionFor` en el enum (patrón `ServiceStatus`):
  - to=sent → `budgets.send`; to=approved → `budgets.approve`; to=rejected → `budgets.reject`;
    to=expired → `budgets.expire` (SISTEMA, sin usuario); to=converted → `budgets.convert`.
- Edición/borrado SOLO en `draft`. `sent` congela items y datos descriptivos.

## 5. Reglas de negocio

1. Número `PRE-` permanente vía `DocumentSequence::generateFor('PRE')` (D017), UNIQUE, nunca reutilizado.
2. Item snapshot: al guardar (create/update en draft) se calcula `line_total = round(unit_price * quantity * (1 - discount_pct/100), 2)` y se persiste. Jamás se re-calculan retroactivamente (DATABASE.md §222).
3. Totales V1 (impuestos configurables #27; reglas fiscales pendientes #1/#5):
   - `subtotal = Σ line_total`
   - `tax_amount = round((subtotal - discount_total) * tax_rate/100, 2)` si `tax_rate` presente; 0 si NULL.
   - `total = subtotal - discount_total + tax_amount`
   - Redondeo: `round()` estándar PHP a 2 decimales, documentado como interpretación V1 (puede ajustarse con la decisión humana de redondeos).
   - `discount_total`: descuento global opcional (≥ 0, ≤ subtotal).
4. `currency`: columna NULL; al crear se completa con el DEFAULT de configuración `app.currency` (no es regla fiscal: moneda única asumida, P4).
5. Coherencia D024: `equipment_id` con `owner_client_id` debe pertenecer al `client_id` del presupuesto (patrón `ServiceService::syncEquipment`).
6. Al `send`: items congelados (update_item/delete_item rechazados), descripción y valores inmutables.
7. Al `approve`: fija `approved_at/approved_by`; NO muta items ni totales.
8. Al `reject`: registro en historial + auditoría; motivo opcional (STATE-MACHINES no lo exige para budgets; la UX lo ofrece).
9. Al `convert` (#29): crea un `Service` (OS-) vinculado al cliente/equipo del presupuesto con `status=pending`, registra `budget.converted_service_id` y copia en `service_events.data` la referencia `PRE-...` y los códigos de repuesto del snapshot (sin tabla inventada — PENDIENTE humana). El presupuesto original NO se modifica salvo `converted_service_id`.
10. `expired`: solo por scheduler (D010), acción `budgets.expire`, actor sistema, AUDIT.
11. Borrado: SOLO en `draft` (con `budgets.delete`); items e historial se eliminan en cascada; prohibido en estados enviados.
12. Repuestos (#28): `code` UNIQUE; `stock`/`min_stock` opcionales SIN movimientos V1; `active` para baja lógica; no se borra un repuesto referenciado por `budget_items` (`restrictOnDelete` + guard en servicio con mensaje claro).

## 6. Integración con Clients / Equipment / Services / Laboratory

- **Clients:** `budgets.client_id` (FK) + selector. **Equipment:** `equipment_id` opcional con coherencia D024. **Services:** opcional (`service_id`) y vínculo de conversión `converted_service_id`. **Laboratory:** opcional (`laboratory_entry_id`). Nada de esto se crea inline.
- La conversión (#29) crea un Service con número OS- (DocumentSequence) y alimenta `equipment_history` (D018) cuando el presupuesto lleva equipo, con origen `Budget::class` (source obligatorio).
- Stock de repuestos NO se descuenta (sin movimientos V1, DECISIONS P19).

## 7. RBAC (SECURITY.md, MODULES.md, D015)

```text
budgets.view | budgets.create | budgets.update | budgets.delete
budgets.send | budgets.approve | budgets.reject | budgets.convert
spare_parts.view | spare_parts.create | spare_parts.update | spare_parts.delete
```

- Middleware `permission:` usa `hasPermissionTo()` sin bypass de super_admin → seeder otorga `super_admin => all` (patrón `LaboratoryPermissionSeeder`).
- Matriz V1 (MODULES.md): `admin` y `manager` operan presupuestos (send/approve/reject; convert lo conserva admin en V1); `operator` crea/envía; `technician`/`viewer` solo lectura. SpareParts: `admin` y `manager` gestionan; `operator` crea/actualiza; resto lectura.
- Policies `BudgetPolicy`/`SparePartPolicy`/`SupplierPolicy` con métodos por permiso.
- RolePermissionSeeder vigente ya otorga budgets.view/create/update/approve/reject a algunas roles; `BudgetPermissionSeeder` es ADITIVO (syncWithoutDetaching) y agrega send/convert/delete. `spare_parts.*` se crea por primera vez en `SparePartPermissionSeeder`.

## 8. Auditoría y seguridad (D016, SECURITY.md)

- `AuditLogger` en: alta (budgets.create), edición (budgets.update), borrado (budgets.delete, values_before), y CADA transición AUDIT de STATE-MACHINES: `budgets.send/approve/reject/expire/convert`. Conversión audita además la creación del servicio (services.create).
- `budget_status_histories` APPEND-ONLY (modelo bloquea update/delete).
- CRUD de spare_parts/suppliers audita (spare_parts.*/suppliers*).
- IDOR: binding por `ulid` (`{budget:ulid}`); acceso solo por RBAC (mono-tenant V1, patrón Fases 4–5); ULID inexistente → 404. spare_parts/suppliers usan binding por id (no son raíces públicas).

## 9. UI (patrones de Fases 1–5, sin DB en Blade)

- `budgets/index.blade.php`: tabla con filtros por estado/cliente + búsqueda por número; paginación.
- `budgets/create.blade.php` y `edit.blade.php`: cliente, equipo (opcional), valid_until, tax_rate (opcional), discount_total, notas, filas dinámicas de items (kind, repuesto si spare_part, descripción, cantidad, unit_price, discount_pct). CSRF, `old()`, errores, flash.
- `budgets/show.blade.php`: detalle, items snapshot, totales, historial de estados, acciones por estado usando `@can` y `route` transición (enviar/aprobar/rechazar/convertir/borrar). Formularios inline (patrón laboratorio).
- `spare_parts/*` y `spare_parts/suppliers/*`: index/create/edit/show con filtro por categoría/activo; toggle activo.
- Controlador entrega todos los datos; ningún `\App\Models\...::query()` en Blade.

## 10. Decisiones en espera / pendientes humanas (documentadas, NO implementadas)

1. **Garantías y stickers de garantía** (TRACEABILITY fila 36): PENDIENTE de entrega futura; requiere LabelGeneration (Fase 7) y `services.close`. Modelo ya documentado; NO se implementa en esta entrega.
2. **Impuestos/fiscalidad** (P1/P5): tax_rate es impuesto genérico configurable SIN pretensión fiscal; IVA/alícuotas/redondeos → humana. Redondeo V1 = `round()` a 2 decimales.
3. **Moneda** (P4): moneda única asumida; `currency` columna + default config; multi-moneda → humana.
4. **PDF de presupuesto**: diferido (D028) como PAY-/LAB- en fases previas.
5. **Asociación formal repuestos→servicio** (#29.1): sin entidad documentada → no se inventa tabla; la conversión deja el dato en `service_events.data` (repuesto + PRE-) para la decisión futura.
6. **Borrado vs cancelación**: STATE-MACHINES Budget no tiene `cancelled`; se usa borrado solo en draft. Rechazo/vencido son terminales (no hay "cancelled" documentado).

## 11. Estrategia de pruebas (docs/TESTING.md §Presupuestos/Repuestos)

- Feature (SQLite, `tests/Feature/Budgets/`, base `BudgetTestCase` como `LaboratoryTestCase`):
  1. `BudgetCrudTest`: alta (PRE- vía secuencia), items + totals, edición en draft, validaciones, borrado solo en draft.
  2. `BudgetStateMachineTest`: draft→sent (congela items), sent→approved (no muta original), sent→rejected, approved→converted (crea OS-, converted_service_id, historial, auditoría; items sin cambios), transiciones inválidas rechazadas, terminales irreversibles, historial append-only.
  3. `BudgetIdentifierSequenceTest`: PRE-000001/PRE-000002 correlativos; UNIQUE.
  4. `BudgetExpiryCommandTest`: comando marca sent vencidos → expired con AUDIT(system); idempotente.
  5. `BudgetRbacIdorTest`: 403 por HTTP por permiso de cada transición, binding ULID 404, acceso por RBAC no por dueño, módulo deshabilitado bloquea.
  6. `BudgetViewsRenderTest`: index/create/edit/show renderizan con datos reales; acciones condicionales por estado/permiso.
  7. `SparePartCrudTest`: CRUD repuestos/suppliers, code UNIQUE, baja lógica (active), borrado bloqueado si referenciado.
  8. `SparePartRbacIdorTest` + `SparePartViewsRenderTest`.
- Integración PG (`tests/Integration/PostgresBudgetSchemaTest.php`): UNIQUE budgets.number, UNIQUE spare_parts.code, CHECK vitales (quantity>0, unit_price>=0, discount 0..100, line_total>=0), FKs (items→budget, items→spare_part, budget→client/converted_service), migración limpia.
- Regresión: suite completa + `migrate:fresh --seed` en PG dev + Pint.

## 12. Trazabilidad (docs/TRACEABILITY.md)

| Fila | Req | Cubre |
|---|---|---|
| 34 | #27/#29 presupuestos y conversión controlada | Crud + StateMachine (aprobación NO muta; expiración scheduler) + Identifier |
| 35 | #28 repuestos catálogo simple | SparePart Crud + Rbac + Views |

## 13. Cierre

- Al finalizar: `docs/PHASE-6-CLOSURE.md` con resumen, archivos, pruebas, limitaciones, deuda
  técnica (deferidos §10), resultado de validación y checklist manual del navegador. NO se inicia Fase 7.