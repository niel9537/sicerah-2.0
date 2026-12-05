@php
    $sections = config('planning_navigation');
    $currentSection = collect($sections)->first(fn ($section) => request()->routeIs(...$section['matches']));
    $role = auth()->user()?->role;
@endphp
@if($currentSection && $role !== 'inspektorat')
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-3 sm:p-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 px-1">
            <p class="text-lg font-bold text-slate-900">Perencanaan</p>
            <span class="text-xs text-slate-500">RPJMD · Renstra · RKPD</span>
        </div>
        <nav aria-label="Menu perencanaan" class="flex flex-wrap gap-2">
            @foreach($sections as $section)
                @continue(isset($section['roles']) && !in_array($role, $section['roles'], true))
                @php
                    $active = request()->routeIs(...$section['matches']);
                    $params = request()->only('tahun');
                @endphp
                <a href="{{ route($section['route'], $params) }}"
                   @if($active) aria-current="page" @endif
                   class="rounded-xl px-3 py-2 text-sm font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 {{ $active ? 'bg-amber-100 text-amber-950' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    {{ $section['label'] }}
                </a>
            @endforeach
        </nav>
    </div>
@endif
