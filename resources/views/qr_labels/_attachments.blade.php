@php
    $attachments ??= collect();
    $attachableType ??= 'equipment';
    $attachableId ??= null;
@endphp
<div class="bg-white rounded-lg shadow p-6">
    <h3 class="font-semibold text-gray-900 mb-3">Archivos adjuntos</h3>

    <form method="POST" action="{{ route('attachments.store') }}" enctype="multipart/form-data" class="mb-4 flex flex-wrap items-end gap-2">
        @csrf
        <input type="hidden" name="attachable_type" value="{{ $attachableType }}">
        <input type="hidden" name="attachable_id" value="{{ $attachableId }}">
        <input type="file" name="file" accept=".jpg,.jpeg,.png,.pdf"
               class="rounded border border-gray-300 px-3 py-2 text-sm"
               title="Extensiones permitidas: {{ \Illuminate\Support\Arr::join((array) \App\Models\Setting::get('files.allowed_mimes', ['jpg','png','pdf']), ', ') }} — máx. {{ (int) \App\Models\Setting::get('files.max_size_kb', 8192) }} KB">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Adjuntar</button>
    </form>
    @error('file')<p class="text-red-600 text-xs mb-3">{{ $message }}</p>@enderror

    @if ($attachments->isEmpty())
        <p class="text-sm text-gray-500">Sin archivos.</p>
    @else
        <ul class="divide-y divide-gray-100 text-sm">
            @foreach ($attachments as $attachment)
                <li class="py-2 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium text-gray-900 truncate">{{ $attachment->original_name }}</p>
                        <p class="text-xs text-gray-500">
                            {{ strtoupper(pathinfo($attachment->original_name, PATHINFO_EXTENSION)) }} ·
                            {{ number_format($attachment->size / 1024, 1) }} KB ·
                            {{ $attachment->created_at?->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('attachments.download', $attachment) }}"
                           class="rounded bg-gray-600 px-3 py-1 text-xs text-white hover:bg-gray-700">Descargar</a>
                        @can('delete', $attachment)
                            <form method="POST" action="{{ route('attachments.destroy', $attachment) }}"
                                  onsubmit="return confirm('¿Eliminar este archivo?')">
                                @csrf
                                @method('DELETE')
                                <button class="rounded bg-red-600 px-3 py-1 text-xs text-white hover:bg-red-700">Eliminar</button>
                            </form>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>