@php($pendingItems = $entry->items->whereNull('returned_at'))
<div class="bg-white rounded-lg shadow p-6">
    <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Registrar egreso (#26)</h3>
    <form method="POST" action="{{ route('laboratory.egress', ['entry' => $entry]) }}" class="space-y-2">
        @csrf
        <div>
            <label class="block text-xs font-medium text-gray-500 uppercase">Técnico responsable *</label>
            <select name="exit_technician" required class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                <option value="">Seleccione...</option>
                @foreach ($specialists as $s)
                    <option value="{{ $s->id }}">{{ $s->displayName() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 uppercase">Diagnóstico</label>
            <textarea name="diagnosis" rows="2" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">{{ old('diagnosis') }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 uppercase">Trabajo realizado</label>
            <textarea name="work_performed" rows="2" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">{{ old('work_performed') }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 uppercase">Condición final</label>
            <input type="text" name="final_condition" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 uppercase">Notas de egreso</label>
            <textarea name="exit_notes" rows="2" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm"></textarea>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-500 uppercase">Condición de salida por equipo *</label>
            @foreach ($entry->entryEquipment as $row)
                <div class="flex items-center gap-2 mt-1">
                    <span class="text-sm w-40">{{ $row->equipment->internal_code }}</span>
                    <input type="text" name="equipment_conditions[{{ $row->equipment_id }}]" required
                           class="flex-1 rounded border border-gray-300 px-2 py-1.5 text-sm" placeholder="Condición de salida">
                </div>
            @endforeach
        </div>

        @if ($pendingItems->isNotEmpty())
            <div>
                <label class="block text-xs font-medium text-gray-500 uppercase">Accesorios devueltos *</label>
                @foreach ($pendingItems as $item)
                    <div class="flex items-center gap-2 mt-1">
                        <input type="checkbox" name="returned_items[]" value="{{ $item->id }}" class="rounded">
                        <span class="text-sm">{{ $item->name }} ({{ $item->quantity }})</span>
                    </div>
                @endforeach
            </div>
        @endif

        <button class="w-full rounded bg-green-600 px-3 py-1.5 text-sm text-white hover:bg-green-700">Cerrar y registrar egreso</button>
    </form>
</div>