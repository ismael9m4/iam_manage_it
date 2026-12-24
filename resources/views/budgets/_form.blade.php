{{--
    Formulario GENÉRICO de presupuesto (POST-F9 UI/Budgets), compartido por create/edit.

    - Destinatario: cliente registrado (con búsqueda) O texto libre (D066). Exactamente uno.
    - Número PRE-XXXXXX: automático, nunca escrito por el usuario (D017).
    - Fecha: `issue_date` como "Fecha" del presupuesto (columna existente reutilizada).
    - Ítems genéricos N: producto / repuesto / mano de obra / servicio, con subtotal en vivo.
    - "Ingreso de laboratorio" NO se ofrece (#2.4): budgets.laboratory_entry_id se conserva
      en base por compatibilidad histórica, pero no forma parte del formulario.

    Variables esperadas: $budget (null en create), $clients, $equipment, $services, $spareParts.
--}}
@php
    $isEdit = isset($budget) && $budget !== null;

    // ---------- Destinatario: estado inicial ----------
    $initialClientId = old('client_id', $isEdit ? $budget->client_id : null);
    $initialClientName = old('client_name', $isEdit ? $budget->client_name : null);

    $initialClientId = ($initialClientId === null || $initialClientId === '') ? null : (string) $initialClientId;

    $clientOptions = collect($clients)->map(fn (array $c) => [
        'id' => (string) $c['id'],
        'label' => $c['label'],
    ])->values();

    $initialClientLabel = $initialClientId
        ? ($clientOptions->firstWhere('id', $initialClientId)['label'] ?? '')
        : '';

    $initialMode = $initialClientId ? 'client' : (($initialClientName !== null && trim($initialClientName) !== '') ? 'free' : 'client');

    // ---------- Ítems: estado inicial (old() > persisted > 1 línea en blanco) ----------
    $blankRow = fn () => [
        'uuid' => 'row-'.uniqid(),
        'kind' => 'product',
        'spare_part_id' => '',
        'equipment_id' => '',
        'description' => '',
        'currency' => '',
        'scheduled_date' => '',
        'duration_minutes' => '',
        'quantity' => 1,
        'unit_price' => 0,
        'discount_pct' => 0,
    ];

    $fromInput = fn (array $row, int $index) => [
        'uuid' => 'old-'.$index,
        'kind' => $row['kind'] ?? 'product',
        'spare_part_id' => (string) ($row['spare_part_id'] ?? ''),
        'equipment_id' => (string) ($row['equipment_id'] ?? ''),
        'description' => (string) ($row['description'] ?? ''),
        'currency' => (string) ($row['currency'] ?? ''),
        'scheduled_date' => (string) ($row['scheduled_date'] ?? ''),
        'duration_minutes' => (string) ($row['duration_minutes'] ?? ''),
        'quantity' => (string) ($row['quantity'] ?? '1'),
        'unit_price' => (string) ($row['unit_price'] ?? '0'),
        'discount_pct' => (string) ($row['discount_pct'] ?? '0'),
    ];

    $oldItems = old('items');

    if ($oldItems !== null) {
        $initialRows = collect($oldItems)->values()->map($fromInput)->all();
    } elseif ($isEdit) {
        $initialRows = $budget->items->map(fn ($item, $index) => [
            'uuid' => 'item-'.$index,
            'kind' => $item->kind->value,
            'spare_part_id' => (string) ($item->spare_part_id ?? ''),
            'equipment_id' => (string) ($item->equipment_id ?? ''),
            'description' => (string) $item->description,
            'currency' => (string) ($item->currency ?? ''),
            'scheduled_date' => (string) ($item->scheduled_date?->toDateString() ?? ''),
            'duration_minutes' => (string) ($item->duration_minutes ?? ''),
            'quantity' => (string) $item->quantity,
            'unit_price' => (string) $item->unit_price,
            'discount_pct' => (string) $item->discount_pct,
        ])->values()->all();
    } else {
        // Siempre al menos una fila visible: `items` es required|min:1 (POST-F9 #2.2).
        $initialRows = [$blankRow()];
    }

    // ---------- Payload Alpine ----------
    $budgetFormConfig = [
        'rows' => $initialRows,
        'clients' => $clientOptions,
        'mode' => $initialMode,
        'client_id' => $initialClientId ?? '',
        'client_label' => $initialClientLabel,
        'client_name' => (string) ($initialClientName ?? ''),
        'spareParts' => $spareParts->map(fn ($part) => [
            'id' => (string) $part->id,
            'name' => $part->name,
            'price' => (float) $part->price,
        ])->values(),
        'discount_total' => (float) old('discount_total', $isEdit ? $budget->discount_total : 0),
        'tax_rate' => (float) old('tax_rate', $isEdit ? ($budget->tax_rate ?? 0) : 21),
        'currency' => (string) old('currency', $isEdit ? ($budget->currency ?? 'ARS') : 'ARS'),
    ];

    $budgetFormAction = $isEdit ? route('budgets.update', $budget) : route('budgets.store');
@endphp

<form method="POST" action="{{ $budgetFormAction }}" class="space-y-6" x-data="budgetForm(@js($budgetFormConfig))">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-validation-summary entity="el presupuesto" />

    {{-- ============================ Destinatario ============================ --}}
    <fieldset class="space-y-4 rounded-lg bg-white p-6 shadow">
        <legend class="text-lg font-semibold text-gray-800">Destinatario</legend>
        <p class="-mt-2 text-sm text-gray-500">
            Busque un cliente existente o escriba el destinatario directamente. No es obligatorio
            tener el cliente registrado en el sistema.
        </p>

        {{-- Selector de modalidad --}}
        <div class="flex flex-wrap gap-4" role="radiogroup" aria-label="Modalidad de destinatario">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="radio" name="recipient_mode" value="client" x-model="mode"
                       class="border-gray-300 text-blue-600 focus:ring-blue-500">
                <span>Buscar cliente existente</span>
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="radio" name="recipient_mode" value="free" x-model="mode"
                       class="border-gray-300 text-blue-600 focus:ring-blue-500">
                <span>Escribir en texto libre</span>
            </label>
        </div>

        {{-- Búsqueda de cliente --}}
        <div x-show="mode === 'client'" class="space-y-2">
            <label for="client_search" class="block text-sm font-medium text-gray-700">
                Buscar cliente <span class="font-normal text-gray-500">(por nombre o razón social)</span>
            </label>

            <div class="relative">
                <input id="client_search" type="text" x-model="clientQuery" @input="clearSelection()"
                       autocomplete="off" placeholder="Escriba para filtrar clientes..."
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
            </div>

            {{-- Resultados --}}
            <div x-show="mode === 'client' && ! selectedClientId && clientQuery.trim().length > 0"
                 class="max-h-56 overflow-y-auto rounded border border-gray-200 bg-white shadow">
                <template x-for="client in filteredClients" :key="client.id">
                    <button type="button" @click="selectClient(client)"
                            class="block w-full border-b border-gray-100 px-3 py-2 text-left text-sm last:border-0 hover:bg-blue-50">
                        <span x-text="client.label"></span>
                    </button>
                </template>
                <p x-show="filteredClients.length === 0" class="px-3 py-2 text-sm text-gray-500">
                    No hay clientes que coincidan. Puede cambiar a "Escribir en texto libre".
                </p>
            </div>

            {{-- Cliente seleccionado --}}
            <div x-show="selectedClientId"
                 class="flex flex-wrap items-center justify-between gap-2 rounded border border-green-300 bg-green-50 px-3 py-2">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 text-green-700" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/>
                    </svg>
                    <span class="text-sm text-green-900" x-text="selectedLabel"></span>
                </div>
                <button type="button" @click="clearSelection()" class="text-sm text-green-800 underline hover:text-green-900">
                    Cambiar
                </button>
            </div>

            <input type="hidden" name="client_id" x-model="selectedClientId">
        </div>

        {{-- Texto libre --}}
        <div x-show="mode === 'free'">
            <label for="client_name" class="block text-sm font-medium text-gray-700">Destinatario en texto libre *</label>
            <input id="client_name" type="text" name="client_name" x-model="freeText" maxlength="255"
                   placeholder="Nombre del destinatario o empresa"
                   class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
            <p class="mt-1 text-xs text-gray-500">Se guarda como texto en el presupuesto; no se crea ni se vincula un cliente.</p>
        </div>

        @error('client_id')
            <p class="text-xs text-red-600">{{ $message }}</p>
        @enderror
        @error('client_name')
            <p class="text-xs text-red-600">{{ $message }}</p>
        @enderror
    </fieldset>

    {{-- ============================ Datos del presupuesto ============================ --}}
    <fieldset class="space-y-4 rounded-lg bg-white p-6 shadow">
        <legend class="text-lg font-semibold text-gray-800">Datos del presupuesto</legend>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            {{-- Número: automático (D017), no editable --}}
            <div>
                <span class="block text-sm font-medium text-gray-700">Número</span>
                @if ($isEdit)
                    <p class="mt-1 rounded border border-gray-200 bg-gray-50 px-3 py-2 font-mono text-sm text-gray-700">
                        {{ $budget->number }}
                    </p>
                @else
                    <p class="mt-1 rounded border border-dashed border-gray-300 bg-gray-50 px-3 py-2 font-mono text-sm text-gray-500">
                        Se asigna automáticamente
                    </p>
                    <p class="mt-1 text-xs text-gray-500">Al guardar se genera el número correlativo <span class="font-mono">PRE-000001</span>.</p>
                @endif
            </div>

            <div>
                <label for="issue_date" class="block text-sm font-medium text-gray-700">Fecha</label>
                <input id="issue_date" type="date" name="issue_date"
                       value="{{ old('issue_date', $isEdit ? $budget->issue_date?->toDateString() : now()->toDateString()) }}"
                       class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                @error('issue_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            {{-- Vencimiento: budgets.valid_until (columna existente, reutilizada) --}}
            <div>
                <label for="valid_until" class="block text-sm font-medium text-gray-700">Vencimiento <span class="font-normal text-gray-500">(opcional)</span></label>
                <input id="valid_until" type="date" name="valid_until" min="{{ old('issue_date', $isEdit ? $budget->issue_date?->toDateString() : now()->toDateString()) }}"
                       value="{{ old('valid_until', $isEdit ? $budget->valid_until?->toDateString() : '') }}"
                       class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                <p class="mt-1 text-xs text-gray-500">No puede ser anterior a la fecha del presupuesto.</p>
                @error('valid_until')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            {{-- Condiciones de pago: texto libre (columna budgets.payment_terms) --}}
            <div class="md:col-span-2 lg:col-span-3">
                <label for="payment_terms" class="block text-sm font-medium text-gray-700">Condiciones de pago <span class="font-normal text-gray-500">(opcional)</span></label>
                <input id="payment_terms" type="text" name="payment_terms" maxlength="500"
                       value="{{ old('payment_terms', $isEdit ? $budget->payment_terms : '') }}"
                       placeholder="Contado · 50% anticipo / 50% contra entrega · Transferencia bancaria a 30 días"
                       class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                <p class="mt-1 text-xs text-gray-500">Texto libre: describa el acuerdo de pago con el destinatario.</p>
                @error('payment_terms')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="equipment_id" class="block text-sm font-medium text-gray-700">Equipo asociado <span class="font-normal text-gray-500">(opcional)</span></label>
                <select id="equipment_id" name="equipment_id"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    <option value="">— Sin equipo —</option>
                    @foreach ($equipment as $item)
                        <option value="{{ $item->id }}" @selected((string) old('equipment_id', $isEdit ? $budget->equipment_id : null) === (string) $item->id)>
                            {{ $item->internal_code }} — {{ $item->brand }} {{ $item->model }}
                        </option>
                    @endforeach
                </select>
                @error('equipment_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="service_id" class="block text-sm font-medium text-gray-700">Servicio asociado <span class="font-normal text-gray-500">(opcional)</span></label>
                <select id="service_id" name="service_id"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    <option value="">— Sin servicio —</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected((string) old('service_id', $isEdit ? $budget->service_id : null) === (string) $service->id)>
                            {{ $service->number }}
                        </option>
                    @endforeach
                </select>
                @error('service_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="currency" class="block text-sm font-medium text-gray-700">Moneda</label>
                <input id="currency" type="text" name="currency" maxlength="3" x-model="currency"
                       class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm uppercase focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                @error('currency')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="discount_total" class="block text-sm font-medium text-gray-700">Descuento total</label>
                <input id="discount_total" type="number" name="discount_total" step="0.01" min="0" x-model.number="discountTotal"
                       class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                @error('discount_total')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="tax_rate" class="block text-sm font-medium text-gray-700">IVA / Impuesto (%)</label>
                <input id="tax_rate" type="number" name="tax_rate" step="0.01" min="0" max="100" x-model.number="taxRate"
                       class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                @error('tax_rate')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="notes" class="block text-sm font-medium text-gray-700">Notas <span class="font-normal text-gray-500">(opcional)</span></label>
            <textarea id="notes" name="notes" rows="2"
                      class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">{{ old('notes', $isEdit ? $budget->notes : '') }}</textarea>
            @error('notes')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
    </fieldset>

    {{-- ============================ Ítems ============================ --}}
    <fieldset class="space-y-4 rounded-lg bg-white p-6 shadow">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <legend class="text-lg font-semibold text-gray-800">Ítems <span class="text-sm font-normal text-gray-500">(mínimo 1)</span></legend>
            <button type="button" @click="addRow()"
                    class="inline-flex items-center gap-1 rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <span aria-hidden="true">+</span> Agregar ítem
            </button>
        </div>

        <p class="-mt-2 text-sm text-gray-500">
            Agregá los conceptos genéricos del presupuesto. Todos los campos son opcionales
            salvo la descripción (o el repuesto) y la cantidad.
        </p>

        <div x-show="rows.length === 0" x-cloak
             class="rounded border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            El presupuesto necesita al menos un ítem.
        </div>

        <template x-for="(row, index) in rows" :key="row.uuid">
            <div class="mb-3 rounded border border-gray-200 bg-gray-50/50 p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="grid flex-1 grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-6">
                        <div>
                            <label class="block text-xs font-medium uppercase text-gray-500" :for="'kind-' + row.uuid">Tipo *</label>
                            <select :id="'kind-' + row.uuid" x-model="row.kind" :name="'items[' + index + '][kind]'"
                                    class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                                <option value="product">Producto</option>
                                <option value="spare_part">Repuesto</option>
                                <option value="labor">Mano de obra</option>
                                <option value="service">Servicio</option>
                            </select>
                        </div>

                        <div x-show="row.kind === 'spare_part'">
                            <label class="block text-xs font-medium uppercase text-gray-500" :for="'spare-' + row.uuid">Repuesto *</label>
                            <select :id="'spare-' + row.uuid" x-model="row.spare_part_id" @change="applySparePart(index)"
                                    :name="'items[' + index + '][spare_part_id]'"
                                    class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                                <option value="">— Elegir —</option>
                                @foreach ($spareParts as $part)
                                    <option value="{{ $part->id }}">{{ $part->code }} — {{ $part->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium uppercase text-gray-500" :for="'desc-' + row.uuid">Descripción *</label>
                            <input :id="'desc-' + row.uuid" type="text" x-model="row.description"
                                   :name="'items[' + index + '][description]'" maxlength="500"
                                   placeholder="Concepto facturado"
                                   class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        </div>

                        <div>
                            <label class="block text-xs font-medium uppercase text-gray-500" :for="'qty-' + row.uuid">Cantidad *</label>
                            <input :id="'qty-' + row.uuid" type="number" min="1" x-model.number="row.quantity"
                                   :name="'items[' + index + '][quantity]'"
                                   class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        </div>

                        <div>
                            <label class="block text-xs font-medium uppercase text-gray-500" :for="'price-' + row.uuid">P. unitario *</label>
                            <input :id="'price-' + row.uuid" type="number" step="0.01" min="0" x-model.number="row.unit_price"
                                   :name="'items[' + index + '][unit_price]'"
                                   class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        </div>
                    </div>

                    <div class="flex flex-col items-end gap-2">
                        <span class="whitespace-nowrap rounded bg-white px-2 py-1 font-mono text-sm text-gray-700 ring-1 ring-gray-200"
                              x-text="formatMoney(lineSubtotal(row))"></span>
                        <button type="button" x-show="rows.length > 1" @click="removeRow(index)"
                                class="text-sm text-red-600 hover:underline">Quitar</button>
                    </div>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-4">
                    <div>
                        <label class="block text-xs font-medium uppercase text-gray-500" :for="'ieq-' + row.uuid">Equipo <span class="normal-case">(opcional)</span></label>
                        <select :id="'ieq-' + row.uuid" x-model="row.equipment_id"
                                :name="'items[' + index + '][equipment_id]'"
                                class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            <option value="">— Sin equipo —</option>
                            @foreach ($equipment as $itemEquip)
                                <option value="{{ $itemEquip->id }}">{{ $itemEquip->internal_code }} — {{ $itemEquip->brand }} {{ $itemEquip->model }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium uppercase text-gray-500" :for="'icur-' + row.uuid">Moneda <span class="normal-case">(opcional)</span></label>
                        <input :id="'icur-' + row.uuid" type="text" maxlength="3" x-model="row.currency"
                               :name="'items[' + index + '][currency]'" placeholder="Hereda"
                               class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm uppercase focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    </div>

                    <div>
                        <label class="block text-xs font-medium uppercase text-gray-500" :for="'idate-' + row.uuid">Fecha <span class="normal-case">(opcional)</span></label>
                        <input :id="'idate-' + row.uuid" type="date" x-model="row.scheduled_date"
                               :name="'items[' + index + '][scheduled_date]'"
                               class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    </div>

                    <div>
                        <label class="block text-xs font-medium uppercase text-gray-500" :for="'idur-' + row.uuid">Duración (min) <span class="normal-case">(opcional)</span></label>
                        <input :id="'idur-' + row.uuid" type="number" min="0" x-model.number="row.duration_minutes"
                               :name="'items[' + index + '][duration_minutes]'"
                               class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    </div>
                </div>

                <div class="mt-3">
                    <label class="block text-xs font-medium uppercase text-gray-500" :for="'idisc-' + row.uuid">Descuento % <span class="normal-case">(opcional)</span></label>
                    <input :id="'idisc-' + row.uuid" type="number" step="0.01" min="0" max="100" x-model.number="row.discount_pct"
                           :name="'items[' + index + '][discount_pct]'"
                           class="w-32 rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                </div>
            </div>
        </template>

        @error('items')
            <p class="text-xs text-red-600">{{ $message }}</p>
        @enderror
        @error('items.*')
            <p class="text-xs text-red-600">{{ $message }}</p>
        @enderror
    </fieldset>

    {{-- ============================ Totales ============================ --}}
    <div class="flex flex-col items-end gap-1 rounded-lg bg-white p-6 shadow">
        <div class="w-full max-w-xs space-y-1 text-sm">
            <div class="flex items-center justify-between">
                <span class="text-gray-600">Subtotal</span>
                <span class="font-mono text-gray-900" x-text="formatMoney(subtotal)"></span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-600">Descuento</span>
                <span class="font-mono text-gray-900" x-text="'-' + formatMoney(effectiveDiscount)"></span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-600">IVA</span>
                <span class="font-mono text-gray-900" x-text="formatMoney(taxAmount)"></span>
            </div>
            <div class="flex items-center justify-between border-t border-gray-200 pt-1 text-base font-semibold">
                <span>Total</span>
                <span class="font-mono" x-text="formatMoney(total) + ' ' + (currency || '')"></span>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $isEdit ? route('budgets.show', $budget) : route('budgets.index') }}"
           class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        <button type="submit"
                class="rounded bg-green-600 px-6 py-2 text-sm text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
            {{ $isEdit ? 'Guardar cambios' : 'Registrar presupuesto' }}
        </button>
    </div>
</form>
