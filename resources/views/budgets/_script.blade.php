{{--
    Componente Alpine del formulario de presupuesto (POST-F9 UI/Budgets).
    Se incluye desde budgets/create y budgets/edit vía @push('scripts'), que es
    el slot que el layout realmente renderiza (`@stack('scripts')`). Usar
    @section('scripts') aquí dejaba la función budgetForm() SIN cargar en el
    navegador (POST-F9 A.2 roto: no se podían agregar/quitar ítems).

    - Destinatario genérico: búsqueda de cliente O texto libre, mutuamente excluyentes (D066).
    - Ítems genéricos N con subtotal en vivo y totales calculados en el navegador
      (el servidor los vuelve a calcular y es la fuente de verdad: BudgetService).
--}}
<script>
    function budgetForm(config) {
        return {
            rows: (config.rows || []).map((row) => ({ ...row })),
            clients: config.clients || [],
            spareParts: config.spareParts || [],

            // Destinatario (D066)
            mode: config.mode || 'client',
            clientQuery: '',
            selectedClientId: config.client_id || '',
            selectedLabel: config.client_label || '',
            freeText: config.client_name || '',

            // Cabecera
            currency: config.currency || 'ARS',
            discountTotal: Number(config.discount_total || 0),
            taxRate: Number(config.tax_rate || 0),

            /**
             * Búsqueda de clientes: filtrado por etiqueta (nombre o razón social), insensible a mayúsculas.
             */
            get filteredClients() {
                const term = this.clientQuery.trim().toLowerCase();

                if (!term) {
                    return this.clients.slice(0, 8);
                }

                return this.clients.filter((client) => client.label.toLowerCase().includes(term)).slice(0, 8);
            },

            selectClient(client) {
                this.selectedClientId = client.id;
                this.selectedLabel = client.label;
                this.clientQuery = client.label;
                // Las modalidades son excluyentes: elegir un cliente descarta el texto libre.
                this.freeText = '';
            },

            clearSelection() {
                this.selectedClientId = '';
                this.selectedLabel = '';
            },

            addRow() {
                this.rows.push({
                    uuid: (window.crypto && crypto.randomUUID)
                        ? crypto.randomUUID()
                        : Math.random().toString(36).slice(2),
                    kind: 'product',
                    spare_part_id: '',
                    equipment_id: '',
                    description: '',
                    currency: '',
                    scheduled_date: '',
                    duration_minutes: '',
                    quantity: 1,
                    unit_price: 0,
                    discount_pct: 0,
                });
            },

            removeRow(index) {
                // Nunca dejamos cero filas: `items` es required|min:1 en el servidor.
                if (this.rows.length <= 1) {
                    return;
                }

                this.rows.splice(index, 1);
            },

            /**
             * Al elegir un repuesto se completan descripción y precio con el catálogo
             * (snapshot: el servidor vuelve a resolver el precio guardado del repuesto).
             */
            applySparePart(index) {
                const row = this.rows[index];
                const part = this.spareParts.find((candidate) => String(candidate.id) === String(row.spare_part_id));

                if (!part) {
                    return;
                }

                row.description = part.name;
                row.unit_price = part.price;
            },

            lineSubtotal(row) {
                const quantity = Number(row.quantity || 0);
                const unitPrice = Number(row.unit_price || 0);
                const discountPct = Number(row.discount_pct || 0);
                const factor = 1 - (discountPct / 100);

                return Math.round(quantity * unitPrice * factor * 100) / 100;
            },

            get subtotal() {
                return this.rows.reduce((total, row) => total + this.lineSubtotal(row), 0);
            },

            get effectiveDiscount() {
                return Math.min(Math.max(Number(this.discountTotal || 0), 0), this.subtotal);
            },

            get taxAmount() {
                const rate = Number(this.taxRate || 0);

                if (rate <= 0) {
                    return 0;
                }

                return Math.round((this.subtotal - this.effectiveDiscount) * (rate / 100) * 100) / 100;
            },

            get total() {
                return Math.round((this.subtotal - this.effectiveDiscount + this.taxAmount) * 100) / 100;
            },

            formatMoney(value) {
                return new Intl.NumberFormat('es-AR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                }).format(Number(value || 0));
            },
        };
    }
</script>
