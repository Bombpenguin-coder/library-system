@php
    $rows = $rows ?? 5;
    $cols = $cols ?? 4;
@endphp

<div class="animate-pulse space-y-2.5 rounded-xl border border-slate-200 bg-white p-4">
    @for($r = 0; $r < $rows; $r++)
        <div class="grid gap-3" style="grid-template-columns: repeat({{ $cols }}, minmax(0, 1fr));">
            @for($c = 0; $c < $cols; $c++)
                <div class="h-4 rounded bg-slate-200/80"></div>
            @endfor
        </div>
    @endfor
</div>