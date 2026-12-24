# ERD conceptual

```mermaid
erDiagram
    ORGANIZATIONS ||--o{ USERS : "employs (contexto)"
    ROLES ||--o{ ROLE_USER : ""
    USERS ||--o{ ROLE_USER : ""
    PERMISSIONS ||--o{ PERMISSION_ROLE : ""
    ROLES ||--o{ PERMISSION_ROLE : ""

    CLIENTS ||--o{ CLIENT_CONTACTS : has
    PLANS ||--o{ PLAN_ITEMS : contains
    EQUIPMENT_TYPES ||--o{ PLAN_ITEMS : limits
    CLIENTS ||--o{ AFFILIATIONS : contracts
    AFFILIATIONS ||--o{ AFFILIATION_STATUS_HISTORIES : records
    PLANS ||--o{ AFFILIATIONS : "priced at contract time"

    CLIENTS ||--o{ EQUIPMENT : owns
    EQUIPMENT_TYPES ||--o{ EQUIPMENT : classifies
    EQUIPMENT_TYPES ||--o{ EQUIPMENT_ATTRIBUTE_DEFINITIONS : defines
    EQUIPMENT ||--o{ EQUIPMENT_ATTRIBUTE_VALUES : has
    EQUIPMENT ||--|| QR_IDENTITIES : identifies
    EQUIPMENT ||--o{ EQUIPMENT_SNAPSHOTS : snapshots
    EQUIPMENT ||--o{ EQUIPMENT_HISTORY : "records (con origen obligatorio)"
    EQUIPMENT ||--o{ LABORATORY_CREDENTIALS : "encrypted"

    SPECIALISTS ||--o{ SERVICE_ASSIGNMENTS : receives
    SERVICES ||--o{ SERVICE_ASSIGNMENTS : "append-only"
    SERVICES ||--o{ SERVICE_EQUIPMENT : affects
    EQUIPMENT ||--o{ SERVICE_EQUIPMENT : affected_by
    CLIENTS ||--o{ CASES : has
    CASES ||--o{ CASE_EQUIPMENT : concerns
    EQUIPMENT ||--o{ CASE_EQUIPMENT : in_case
    CASES ||--o{ CASE_EVENTS : tracks
    TECHNICAL_ACTIONS ||--o{ SERVICE_ACTIONS : standardizes
    SERVICES ||--o{ SERVICE_ACTIONS : performed
    SERVICES ||--o{ SERVICE_EVENTS : logs
    SERVICES ||--o{ APPOINTMENTS : schedules

    CLIENTS ||--o{ LABORATORY_ENTRIES : brings
    LABORATORY_ENTRIES ||--o{ LABORATORY_ENTRY_EQUIPMENT : includes
    EQUIPMENT ||--o{ LABORATORY_ENTRY_EQUIPMENT : "intake/out per device"
    LABORATORY_ENTRY_EQUIPMENT ||--o{ LABORATORY_ENTRY_ITEMS : accessories
    LABORATORY_ENTRIES ||--o{ LABORATORY_ENTRY_STATUS_HISTORIES : records

    CLIENTS ||--o{ BUDGETS : receives
    BUDGETS ||--o{ BUDGET_ITEMS : contains
    SPARE_PARTS ||--o{ BUDGET_ITEMS : "snapshot pricing"
    SUPPLIERS ||--o{ SPARE_PARTS : supplies
    SERVICES ||--o{ GUARANTEES : creates
    EQUIPMENT ||--o{ GUARANTEES : covered_by

    CLIENTS ||--o{ FINANCIAL_MOVEMENTS : "cuenta corriente"
    AFFILIATIONS ||--o{ FINANCIAL_MOVEMENTS : generates_charges
    PAYMENT_METHODS ||--o{ FINANCIAL_MOVEMENTS : used_by
    FINANCIAL_MOVEMENTS ||--o{ PAYMENT_ALLOCATIONS : source
    FINANCIAL_MOVEMENTS ||--o{ PAYMENT_ALLOCATIONS : charge
    FINANCIAL_MOVEMENTS ||--o{ FINANCIAL_MOVEMENTS : corrects
    REFUNDS ||--o| FINANCIAL_MOVEMENTS : executes_into
    CLIENTS ||--o{ REFUNDS : requests
    CLIENTS ||--o{ FINANCIAL_STATE_HISTORIES : records

    LABEL_TEMPLATES ||--o{ LABEL_GENERATIONS : formats
    LABEL_GENERATIONS ||--o{ LABEL_GENERATION_ITEMS : for
    DOCUMENT_SEQUENCES ||..o{ EQUIPMENT : numbers
    DOCUMENT_SEQUENCES ||..o{ SERVICES : numbers
    DOCUMENT_SEQUENCES ||..o{ CASES : numbers
    DOCUMENT_SEQUENCES ||..o{ BUDGETS : numbers
    DOCUMENT_SEQUENCES ||..o{ LABORATORY_ENTRIES : numbers

    CLIENTS ||--o{ SITES : has
    SITES ||--o{ EQUIPMENT : "located at (nullable)"
    SITES ||--o{ SERVICES : "located at (nullable)"

    CASES ||--o{ CASE_TICKETS : links
    TICKETS ||--o{ CASE_TICKETS : linked_to
    CLIENTS ||--o{ TICKETS : reports
    SITES ||--o{ TICKETS : "location (nullable)"
    EQUIPMENT ||--o{ TICKETS : "involved (nullable)"
    SERVICES ||--o{ TICKETS : "converted to (nullable)"
    USERS ||--o{ TICKET_ASSIGNMENTS : "responsible history"
    TICKETS ||--o{ TICKET_ASSIGNMENTS : "append-only"
    USERS ||--o{ TICKET_COMMENTS : writes
    TICKETS ||--o{ TICKET_COMMENTS : has
    TICKETS ||--o{ TICKET_EVENTS : "append-only history"

    TICKETS ||--o{ SERVICE_REQUESTS : may_generate
    CLIENTS ||--o{ SERVICE_REQUESTS : "requested for (nullable)"
    SITES ||--o{ SERVICE_REQUESTS : "location (nullable)"
    SERVICE_REQUESTS ||--o{ CHANGE_REQUESTS : may_generate
    TICKETS ||--o{ CHANGE_REQUESTS : may_generate
    CLIENTS ||--o{ CHANGE_REQUESTS : "requested for (nullable)"
    SITES ||--o{ CHANGE_REQUESTS : "location (nullable)"
    EQUIPMENT ||--o{ CHANGE_REQUESTS : "target (nullable)"

    CLIENTS ||--o{ INVENTORY_DETECTIONS : detects
    SITES ||--o{ INVENTORY_DETECTIONS : "detected at (nullable)"
    EQUIPMENT ||--o{ INVENTORY_DETECTIONS : "identified as (nullable)"
    USERS ||--o{ EQUIPMENT_RESPONSIBILITIES : "responsible history"
    EQUIPMENT ||--o{ EQUIPMENT_RESPONSIBILITIES : "append-only"
    SITES ||--o{ INVENTORY_BASELINES : "scopes (nullable)"
    INVENTORY_BASELINES ||--o{ INVENTORY_BASELINE_EQUIPMENT : snapshots
    EQUIPMENT ||--o{ INVENTORY_BASELINE_EQUIPMENT : snapshotted
    USERS ||--o{ CHAT_IDENTITIES : maps
    CLIENTS ||--o{ CHAT_IDENTITIES : "acts for (nullable)"
    USERS ||--o{ CHAT_MESSAGES : "resolved as (nullable)"
    TICKETS ||--o{ CHAT_MESSAGES : "created/tracked (nullable)"

    DOCUMENT_SEQUENCES ||..o{ TICKETS : numbers
    DOCUMENT_SEQUENCES ||..o{ SERVICE_REQUESTS : numbers
    DOCUMENT_SEQUENCES ||..o{ CHANGE_REQUESTS : numbers
```

Notas:

- `FINANCIAL_ACCOUNTS` NO existe en V1: la cuenta corriente es la proyección de `financial_movements` por cliente (D012).
- `EQUIPMENT_LOCATIONS` NO existe en V1 (D020): ubicación descriptiva en equipment + eventos de historial. Fase 10 agrega `sites` como sede enumerable y `site_id` nullable en `equipment`/`services` (D076).
- El puente `LABORATORY_ENTRY_EQUIPMENT` resuelve la cardinalidad real ingreso↔equipos (D011).
- `SERVICE_ASSIGNMENTS` es fuente de verdad del especialista vigente; `services` no duplica esa columna (D019). Igual patrón aplica a `TICKET_ASSIGNMENTS` y `EQUIPMENT_RESPONSIBILITIES`: fila vigente = `unassigned_at IS NULL`, historial append-only (D076/D079).
- `TICKET_EVENTS`, `CASE_EVENTS`, `TICKET_COMMENTS` y `CASE_TICKETS` permiten la línea de tiempo consolidada sin reescribir estados cerrados.
- `INVENTORY_DETECTIONS` admite `equipment_id NULL`: cobertura = detecciones con equipo identificado **y** responsable vigente / total de detecciones (D077/D078). `INVENTORY_BASELINES` guarda el inventario inicial mensual y sus instantáneas por activo (D080).
- `DEPENDENCIES` es polimórfica (`source_type/source_id` → `target_type/target_id`, `kind`) y no usa FK: el mapa de dependencias se valida por aplicación (D081).
- `CHAT_IDENTITIES`/`CHAT_MESSAGES` guardan identidad externa, comando y respuesta, nunca token, secretos ni payload crudo; `google_message_id` da idempotencia (D083).
- Diagrama conceptual: la fuente técnica de verdad son las migraciones y `docs/DATABASE.md`.
