{{-- Nodo del árbol de dependencias (recursivo, profundidad acotada en InventoryService::dependencyTree). --}}
<div class="{{ $depth > 0 ? 'ml-5 border-l border-gray-200 pl-3' : '' }} py-0.5">
    <div class="flex items-center gap-2 text-sm">
        @if ($node['kind'])
            <span class="rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-600">{{ $node['kind'] }}</span>
        @endif
        <span class="{{ $depth === 0 ? 'font-medium' : '' }}">{{ $node['label'] }}</span>
        @if ($node['cycle'])
            <span class="rounded bg-yellow-100 px-1.5 py-0.5 text-xs text-yellow-700">ciclo</span>
        @endif
    </div>
    @foreach ($node['children'] as $child)
        @include('inventory._dependency_node', ['node' => $child, 'depth' => $depth + 1])
    @endforeach
</div>
