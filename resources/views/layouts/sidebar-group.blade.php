@php
    $title = $title ?? '';
    $items = $items ?? [];
@endphp

@if(count($items))
    <div>
        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
            {{ $title }}
        </p>
        <div class="space-y-1">
            @foreach($items as $item)
                @if(!empty($item['soon']))
                    <span class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-400 cursor-default">
                        <span>{{ $item['label'] }}</span>
                        <span class="text-[10px] uppercase tracking-wide">Soon</span>
                    </span>
                @else
                    @php $active = !empty($item['active']); @endphp
                    <a href="{{ $item['href'] ?? '#' }}"
                       class="flex items-center justify-between px-3 py-2 rounded-lg font-medium {{ $active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
@endif