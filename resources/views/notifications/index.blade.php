@extends('layouts.app')

@section('title', 'Notificaciones - ' . config('app.name'))
@section('header-title', 'Notificaciones')

@section('content')
    <div class="flex items-center justify-between mb-4">
        <p class="text-sm text-gray-500">
            {{ $notifications->total() }} notificaciones
            ({{ $notifications->where('read_at', null)->count() }} sin leer en esta página)
        </p>
        @if ($notifications->where('read_at', null)->count() > 0)
            <form method="POST" action="{{ route('notifications.markAllRead') }}">
                @csrf
                <button type="submit" class="text-sm bg-gray-800 text-white px-4 py-1 rounded hover:bg-gray-900">
                    Marcar todas como leídas
                </button>
            </form>
        @endif
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <ul class="divide-y divide-gray-200">
            @forelse ($notifications as $notification)
                <li class="{{ $notification->read_at ? '' : 'bg-blue-50' }}">
                    <a href="{{ route('notifications.show', $notification->id) }}"
                       class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50">
                        <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $notification->read_at ? 'bg-gray-300' : 'bg-blue-600' }}"></span>
                        <span>
                            <span class="block font-medium text-gray-800">{{ $notification->data['title'] ?? 'Notificación' }}</span>
                            <span class="block text-sm text-gray-600">{{ $notification->data['text'] ?? '' }}</span>
                            <span class="block text-xs text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</span>
                        </span>
                    </a>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-gray-500">No tiene notificaciones.</li>
            @endforelse
        </ul>
    </div>

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>
@endsection