@props(['field', 'class' => ''])
@if ($errors->has($field))
    <p id="field-{{ str_replace('.', '-', $field) }}"
       class="mt-1 text-xs text-red-600 {{ $class }}">
        {{ $errors->first($field) }}
    </p>
@endif