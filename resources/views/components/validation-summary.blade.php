@props(['entity' => 'el formulario'])
@php
    $bag = collect($errors->getMessages());
    $count = $bag->count();
@endphp
@if ($errors->any())
    <div role="alert" aria-live="assertive"
         class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
        <p class="font-semibold">No se pudo registrar {{ $entity }}.</p>
        <p class="mt-1">
            Hay {{ $count }} {{ $count === 1 ? 'campo que requiere' : 'campos que requieren' }} atención:
        </p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            @foreach ($bag as $field => $messages)
                <li>
                    <a href="#field-{{ str_replace('.', '-', $field) }}" class="underline hover:text-red-900">
                        {{ $messages[0] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif