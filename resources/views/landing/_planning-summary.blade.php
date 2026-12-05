<section id="kinerja" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6" aria-labelledby="judul-ringkasan-perencanaan">
    <h3 id="judul-ringkasan-perencanaan" class="text-lg font-extrabold text-[#191716]">{{ $planningContent['title'] }}</h3>
    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $planningContent['body'] }}</p>
    @if($planningPeriod)
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900">
            Periode evaluasi RKPD {{ $planningPeriod['year'] }} tercatat hingga Triwulan {{ [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'][$planningPeriod['quarter']] }}.
        </p>
    @endif
    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-[#861827]">
        <a class="underline underline-offset-4" href="{{ route('publik.rpjmd') }}">Visi, misi, dan sasaran</a>
        <a class="underline underline-offset-4" href="{{ route('publik.publikasi') }}">Publikasi daerah</a>
    </div>
</section>
