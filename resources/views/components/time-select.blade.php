@props(['name', 'value' => null, 'required' => false])

@php
    $selected = is_string($value) ? substr($value, 0, 5) : '';
@endphp

<select name="{{ $name }}" @if($required) required @endif {{ $attributes->merge(['class' => 'form-input']) }}>
    <option value="">Pilih jam</option>
    @for ($hour = 0; $hour < 24; $hour++)
        @for ($minute = 0; $minute < 60; $minute++)
            @php $time = sprintf('%02d:%02d', $hour, $minute); @endphp
            <option value="{{ $time }}" @selected($selected === $time)>{{ $time }}</option>
        @endfor
    @endfor
</select>
