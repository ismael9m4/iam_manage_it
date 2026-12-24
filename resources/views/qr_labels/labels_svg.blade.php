<svg xmlns="http://www.w3.org/2000/svg" width="{{ count($sections) ? count($sections) * 212 : 212 }}" height="264">
@php $x = 4; @endphp
@forelse ($sections as $section)
    @if ($section !== '')
        <g transform="translate({{ $x }}, 4)">{!! $section !!}</g>
        @php $x += 204; @endphp
    @endif
@empty
    <text x="8" y="20" font-size="12" fill="#666">Sin equipos con QR para esta generación.</text>
@endforelse
</svg>