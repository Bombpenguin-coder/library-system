@php
    $variant = $variant ?? 'primary';
    $type = $type ?? 'button';
    $classes = match ($variant) {
        'secondary' => 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50',
        'danger'    => 'bg-rose-600 text-white hover:bg-rose-700',
        'success'   => 'bg-emerald-600 text-white hover:bg-emerald-700',
        default     => 'bg-indigo-600 text-white hover:bg-indigo-700',
    };
@endphp

@if(!empty($href))
    <a href="{{ $href }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-sm font-medium transition {{ $classes }} {{ $class ?? '' }}">
        {{ $slot ?? ($label ?? '') }}
    </a>
@else
    <button type="{{ $type }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-sm font-medium transition cursor-pointer {{ $classes }} {{ $class ?? '' }}">
        {{ $slot ?? ($label ?? '') }}
    </button>
@endif