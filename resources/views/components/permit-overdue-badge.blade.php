@props(['permit'])

@if($permit->is_overdue)
    <span {{ $attributes->merge(['class' => 'badge bg-amber-50 text-amber-700 border-amber-200/70']) }}>Lewat masa berlaku</span>
@endif
