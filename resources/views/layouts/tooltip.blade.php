@php $text = $text ?? ''; @endphp
<span class="relative inline-flex group" @if($text !== '') tabindex="0" aria-label="{{ $text }}" @endif>
    {{ $slot ?? '' }}
    @if($text !== '')
        <span class="pointer-events-none absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white opacity-0 shadow-sm transition group-hover:opacity-100 group-focus-visible:opacity-100 z-30">
            {{ $text }}
        </span>
    @endif
</span>