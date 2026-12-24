@php($indent = $level * 8)
<div class="ml-{{ min($indent, 48) }} bg-white rounded-lg shadow overflow-hidden">
    <div class="flex flex-col sm:flex-row sm:items-center gap-3 px-4 py-3 border-b border-gray-100">
        <div class="flex-1 min-w-0">
            <a href="{{ route('equipment.show', $node) }}" class="font-medium text-blue-700 hover:underline">{{ $node->internal_code }}</a>
            <span class="ml-2 text-sm text-gray-600">
                {{ $node->equipmentType?->name }} ·
                {{ trim(($node->brand ?? '').' '.($node->model ?? '')) ?: '—' }}
            </span>
            @if ($node->parent_id)
                <span class="ml-2 rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-600">↑ {{ $node->parent?->internal_code }}</span>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <form method="POST" action="{{ route('equipment.parent.set', $node) }}" class="flex items-center gap-2">
                @csrf
                <select name="parent_equipment_id" class="rounded border border-gray-300 px-2 py-1 text-xs">
                    <option value="">— Sin padre —</option>
                    @foreach ($equipment as $candidate)
                        @if ($candidate->ulid !== $node->ulid)
                            <option value="{{ $candidate->ulid }}" @selected($candidate->id === $node->parent_id)>
                                {{ $candidate->internal_code }} ({{ $candidate->equipmentType?->name }})
                            </option>
                        @endif
                    @endforeach
                </select>
                <button class="rounded bg-blue-600 px-3 py-1 text-xs text-white hover:bg-blue-700">Vincular</button>
            </form>
            @if ($node->parent_id)
                <form method="POST" action="{{ route('equipment.parent.remove', $node) }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button class="text-xs text-red-600 hover:underline">Desvincular</button>
                </form>
            @endif
        </div>
    </div>

    @if ($node->children->isNotEmpty())
        <div class="pl-4 pb-2 space-y-2">
            @foreach ($node->children as $child)
                @include('equipment._tree_node', ['node' => $child, 'equipment' => $equipment, 'level' => $level + 1])
            @endforeach
        </div>
    @endif
</div>