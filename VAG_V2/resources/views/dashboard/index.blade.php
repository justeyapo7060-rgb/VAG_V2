@extends('base')
@section('title', 'Tableau de bord')

@push('styles')
<style>
    @media print {
        #sidebar, #sidebarOverlay, body > div > div > header, footer, .no-print { display: none !important; }
        body > div { display: block !important; }
        main { padding: 0 !important; }
        .avoid-break { break-inside: avoid; }
        body { background: #fff !important; }
    }
</style>
@endpush

@section('content')
@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
    $paiements = $indicateurs['paiements'];
    $reste = $indicateurs['reste'];
    $palette = ['#3478e5', '#e7b83f', '#12263f', '#2fa37c', '#e5733a', '#8b5cf6', '#d9467b', '#0ea5b7', '#84a233', '#94a3b8'];
    $periode = $du || $au
        ? trim(($du ? 'du ' . $du->format('d/m/Y') : 'depuis le début') . ' ' . ($au ? 'au ' . $au->format('d/m/Y') : 'jusqu\'à aujourd\'hui'))
        : 'depuis le début';
    $parametres = array_filter(['du' => $du?->toDateString(), 'au' => $au?->toDateString()]);
    $champ = 'mt-1 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-normal outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
@endphp

<section class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="mb-3 text-[11px] font-bold uppercase tracking-[.2em] text-atelier-blue">{{ now()->translatedFormat('l d F Y') }}</p>
        <h1 class="font-serif text-4xl font-bold tracking-tight text-atelier-ink sm:text-5xl">Tableau de bord</h1>
        <p class="mt-2 text-sm text-slate-500">Apprenants, paiements et choix de parcours en un coup d'œil.</p>
    </div>
    <div class="no-print flex flex-wrap gap-3">
        <a href="{{ route('dashboard.export', $parametres) }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-atelier-ink shadow-sm transition hover:bg-slate-50"><i data-lucide="download" class="h-4 w-4"></i> Exporter (CSV)</a>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl bg-atelier-blue px-5 py-3 text-sm font-semibold text-white shadow-soft transition hover:bg-blue-700"><i data-lucide="printer" class="h-4 w-4"></i> Imprimer</button>
    </div>
</section>

@include('partials.alerts')

{{-- Période des paiements reçus, au choix du gestionnaire --}}
<form method="GET" action="{{ route('dashboard') }}" class="no-print mt-6 flex flex-wrap items-end gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
    <p class="w-full text-xs font-bold uppercase tracking-[.15em] text-slate-500">Période des paiements reçus</p>
    <label class="block text-sm font-medium text-slate-700">Du
        <input type="date" name="du" value="{{ $du?->toDateString() }}" class="{{ $champ }} block">
    </label>
    <label class="block text-sm font-medium text-slate-700">Au
        <input type="date" name="au" value="{{ $au?->toDateString() }}" class="{{ $champ }} block">
    </label>
    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Appliquer</button>
    @if ($du || $au)<a href="{{ route('dashboard') }}" class="pb-2.5 text-sm text-slate-500 hover:text-blue-600">Tout l'historique</a>@endif
</form>

{{-- Les trois chiffres demandés --}}
<section class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3" aria-label="Chiffres clés">
    <article class="avoid-break rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between"><p class="text-xs font-semibold uppercase tracking-[.13em] text-slate-500">Apprenants</p><i data-lucide="users-round" class="h-5 w-5 text-atelier-blue"></i></div>
        <p class="mt-3 font-serif text-4xl font-bold text-atelier-ink">{{ number_format($indicateurs['apprenants']['total'], 0, ',', ' ') }}</p>
        <p class="mt-1 text-xs text-slate-500">dont {{ number_format($indicateurs['apprenants']['actifs'], 0, ',', ' ') }} avec une inscription active</p>
    </article>

    <article class="avoid-break rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between"><p class="text-xs font-semibold uppercase tracking-[.13em] text-slate-500">Paiements reçus</p><i data-lucide="banknote" class="h-5 w-5 text-emerald-600"></i></div>
        <p class="mt-3 font-serif text-3xl font-bold text-emerald-700">{{ $fmt($paiements['montant']) }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $paiements['nombre'] }} versement(s) validé(s) · {{ $periode }}</p>
        @if ($paiements['exclus_nombre'] > 0)
            <p class="mt-1 text-[11px] text-slate-400">Non comptés : {{ $paiements['exclus_nombre'] }} annulé(s) ou refusé(s) ({{ $fmt($paiements['exclus_montant']) }})</p>
        @endif
    </article>

    <article class="avoid-break rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between"><p class="text-xs font-semibold uppercase tracking-[.13em] text-slate-500">Restes à payer</p><i data-lucide="wallet" class="h-5 w-5 text-rose-600"></i></div>
        <p class="mt-3 font-serif text-3xl font-bold text-rose-700">{{ $fmt($reste['montant']) }}</p>
        <p class="mt-1 text-xs {{ $reste['en_retard_montant'] > 0 ? 'font-semibold text-rose-600' : 'text-slate-500' }}">

            dont {{ $fmt($reste['en_retard_montant']) }} en retard 
            @if($reste['en_retard_nombre'] > 0) 
            ({{ $reste['en_retard_nombre'] }} inscription(s))
            @endif
        </p>
        <a href="{{ route('versement.impayes') }}" class="no-print mt-2 inline-block text-xs font-semibold text-blue-600 hover:underline">Voir les impayés</a>
    </article>
</section>

{{-- Cohortes --}}
<section class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="Cohortes">
    <a href="{{ route('cohorte.index', ['statut' => 'en_cours']) }}" class="avoid-break flex items-center justify-between rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm transition hover:border-blue-300">
        <div><p class="text-xs text-slate-500">Cohortes en cours</p><p class="mt-1 font-serif text-3xl font-bold text-atelier-ink">{{ $indicateurs['cohortes']['en_cours'] }}</p></div>
        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">En cours</span>
    </a>
    <a href="{{ route('cohorte.index', ['statut' => 'en_attente']) }}" class="avoid-break flex items-center justify-between rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm transition hover:border-blue-300">
        <div><p class="text-xs text-slate-500">Cohortes en attente</p><p class="mt-1 font-serif text-3xl font-bold text-atelier-ink">{{ $indicateurs['cohortes']['en_attente'] }}</p></div>
        <span class="rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-[11px] font-semibold text-amber-700">En attente</span>
    </a>
</section>

{{-- Répartition des choix de parcours, un diagramme circulaire par module --}}
<section class="mt-10" aria-labelledby="repartition-titre">
    <h2 id="repartition-titre" class="font-serif text-2xl font-bold text-atelier-ink">Parcours choisis, module par module</h2>
    <p class="mt-1 text-sm text-slate-500">Part de chaque parcours dans les choix des apprenants (inscriptions non archivées, parcours terminés compris). Clique sur une part pour voir les apprenants concernés.</p>

    <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-2">
        @forelse ($modules as $m)
            <article class="avoid-break rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div><h3 class="text-lg font-semibold text-atelier-ink">{{ $m->module->intitule }}</h3>
                        <p class="text-xs text-slate-500">{{ $m->total }} choix de parcours · {{ $m->apprenants }} apprenant(s)</p></div>
                    <a href="{{ route('module.show', $m->module) }}" class="no-print text-xs font-semibold text-blue-600 hover:underline">Voir le module</a>
                </div>

                @if ($m->total === 0)
                    <p class="mt-6 rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center text-sm text-slate-400">Aucun apprenant pour ce module.</p>
                @else
                    <div class="relative mx-auto mt-4 h-64 max-w-xs" data-chart-zone>
                        <canvas id="chart-{{ $loop->index }}" role="img" aria-label="Diagramme circulaire des parcours choisis du module {{ $m->module->intitule }}"></canvas>
                    </div>
                @endif

                {{-- Tableau : légende, chiffres exacts et liens vers les apprenants --}}
                @if ($m->parcours->isNotEmpty())
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm">
                            <caption class="sr-only">Répartition des choix de parcours du module {{ $m->module->intitule }}</caption>
                            <thead class="text-[10px] uppercase tracking-[.13em] text-slate-500"><tr><th class="py-2 pr-2">Parcours</th><th class="px-2 py-2 text-right">Choix</th><th class="px-2 py-2 text-right">Part</th><th class="py-2 pl-2 text-right">Apprenants</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($m->parcours as $p)
                                    <tr>
                                        <td class="py-2 pr-2">
                                            <span class="inline-block h-2.5 w-2.5 rounded-full align-middle" style="background: {{ $palette[$loop->index % count($palette)] }}"></span>
                                            <a href="{{ route('apprenant.index', ['parcours' => $p->parcours->id_parcours]) }}" class="ml-1 font-medium text-slate-700 hover:text-blue-600 hover:underline">{{ $p->parcours->intitule }}</a>
                                        </td>
                                        <td class="px-2 py-2 text-right text-slate-600">{{ $p->choix }}</td>
                                        <td class="px-2 py-2 text-right font-semibold text-slate-800">{{ $p->pourcentage }} %</td>
                                        <td class="py-2 pl-2 text-right text-slate-600">{{ $p->apprenants }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="mt-4 text-xs text-slate-400">Ce module n'a pas encore de parcours.</p>
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500 xl:col-span-2">Aucun module pour le moment. <a href="{{ route('module.create') }}" class="font-semibold text-blue-600 underline">Crée un module</a>, puis ajoute-lui des parcours.</p>
        @endforelse
    </div>
</section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
    const modules = {{ Js::from($modules->values()->map(fn ($m, $i) => [
        'canvas' => 'chart-' . $i,
        'total' => $m->total,
        'labels' => $m->parcours->map(fn ($p) => $p->parcours->intitule)->all(),
        'choix' => $m->parcours->map(fn ($p) => $p->choix)->all(),
        'pourcentages' => $m->parcours->map(fn ($p) => $p->pourcentage)->all(),
        'urls' => $m->parcours->map(fn ($p) => route('apprenant.index', ['parcours' => $p->parcours->id_parcours]))->all(),
    ])->all()) }};

    const palette = {{ Js::from($palette) }};

    // Sans Chart.js (hors ligne) : on masque les canvas, le tableau sous chaque diagramme reste lisible.
    if (typeof Chart === 'undefined') {
        document.querySelectorAll('[data-chart-zone]').forEach(zone => zone.classList.add('hidden'));
        return;
    }

    modules.forEach(cfg => {
        const canvas = document.getElementById(cfg.canvas);
        if (!canvas || cfg.total === 0) return;

        new Chart(canvas, {
            type: 'pie',
            data: {
                labels: cfg.labels,
                datasets: [{
                    data: cfg.choix,
                    backgroundColor: cfg.labels.map((_, i) => palette[i % palette.length]),
                    borderColor: '#ffffff',
                    borderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 400 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ` ${ctx.label} : ${ctx.raw} choix (${cfg.pourcentages[ctx.dataIndex]} %)`,
                        },
                    },
                },
                // Clic sur une part : liste des apprenants de ce parcours.
                onClick: (event, elements) => { if (elements.length) window.location.href = cfg.urls[elements[0].index]; },
                onHover: (event, elements) => { event.native.target.style.cursor = elements.length ? 'pointer' : 'default'; },
            },
        });
    });
})();
</script>
@endpush
