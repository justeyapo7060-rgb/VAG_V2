@extends('base')
@section('title', 'Cohorte ' . $cohorte->slug)
@section('content')
@php
    $attente = $cohorte->statut === \App\Enum\CohorteStatut::EN_ATTENTE;
    $enCours = $cohorte->statut === \App\Enum\CohorteStatut::EN_COURS;
    $max = \App\Service\CohorteService::TAILLE_COHORTE;
@endphp
<section class="space-y-6">
    <a href="{{ route('cohorte.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux cohortes</a>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[.2em] text-atelier-blue">{{ $parcours->module->intitule }}</p>
            <h1 class="mt-2 font-serif text-4xl font-bold tracking-tight text-atelier-ink">{{ $parcours->intitule }}</h1>
            <p class="mt-1 text-xs text-slate-400">{{ $cohorte->slug }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @include('partials.badge', ['statut' => $cohorte->statut])
            @if ($cohorte->est_ouverte && $placesRestantes > 0)
                <a href="{{ route('cohorte.inscription.create', $cohorte) }}" class="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-100"><i data-lucide="user-plus" class="h-4 w-4"></i> Ajouter des inscriptions</a>
            @endif
            @if ($enCours)
                <form action="{{ route('cohorte.terminer', $cohorte) }}" method="POST" onsubmit="return confirm('Terminer cette cohorte ? Les parcours de ses inscriptions passeront à « Terminée ».');">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-rose-700"><i data-lucide="flag" class="h-4 w-4"></i> Terminer la cohorte</button>
                </form>
            @endif
            @if ($lignes->isEmpty())
                <form action="{{ route('cohorte.destroy', $cohorte) }}" method="POST" onsubmit="return confirm('Supprimer cette cohorte vide ?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 hover:border-rose-300 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i> Supprimer</button>
                </form>
            @endif
        </div>
    </div>

    @include('partials.alerts')

    {{-- Situation de démarrage (cohorte en attente) --}}
    @if ($attente)
        @if ($enAttente >= $tailleMin && $cohorte->date_debut->gt(today()))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Cohorte prête : {{ $enAttente }} inscrits. Elle démarrera automatiquement le {{ $cohorte->date_debut->format('d/m/Y') }}.</div>
        @elseif ($cohorte->debut_depasse)
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">Date de début dépassée : il manque {{ $manque }} inscrit(s). Sans démarrage avant le {{ $cohorte->date_fin->format('d/m/Y') }}, la cohorte passera en échec.</div>
        @else
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $enAttente }}/{{ $tailleMin }} inscrits : il en manque {{ $manque }} pour démarrer (à partir du {{ $cohorte->date_debut->format('d/m/Y') }}).</div>
        @endif
    @elseif ($cohorte->statut === \App\Enum\CohorteStatut::ECHEC)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">Cohorte en échec : sa date de fin est dépassée sans avoir démarré. Ses inscriptions ont été libérées et peuvent rejoindre une autre cohorte.</div>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Parcours</p><p class="mt-2 text-sm font-semibold text-slate-800">{{ $parcours->intitule }} · {{ $parcours->duree_mois }} mois</p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Période prévue</p><p class="mt-2 text-sm font-semibold text-slate-800">{{ $cohorte->date_debut->format('d/m/Y') }} → {{ $cohorte->date_fin->format('d/m/Y') }}</p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Démarrage / fin réels</p><p class="mt-2 text-sm font-semibold text-slate-800">{{ $cohorte->lancee_le?->format('d/m/Y') ?? '—' }}@if ($cohorte->terminee_le) <span class="text-slate-400">→ {{ $cohorte->terminee_le->format('d/m/Y') }}</span>@endif</p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Effectif</p><p class="mt-2 font-serif text-3xl font-bold text-atelier-ink">{{ $effectif }} <span class="text-base font-normal text-slate-400">/ {{ $max }}</span></p></article>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"><div class="overflow-x-auto">
        <table class="w-full min-w-[800px] border-collapse text-left text-sm">
            <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr>
                <th class="px-4 py-4">Matricule</th><th class="px-4 py-4">Apprenant</th><th class="px-4 py-4">Contact</th><th class="px-4 py-4">Inscrit le</th><th class="px-4 py-4">Échéance de paiement</th><th class="px-4 py-4">Statut</th>@if ($attente)<th class="px-4 py-4 text-center">Action</th>@endif
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($lignes as $ligne)
                @php $apprenant = $ligne->inscription->apprenant; @endphp
                <tr class="transition hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-4 font-semibold text-blue-700">{{ $apprenant->matricule }}</td>
                    <td class="px-4 py-4 font-semibold text-slate-800">{{ $apprenant->nom }} {{ $apprenant->prenoms }}</td>
                    <td class="px-4 py-4 text-xs text-slate-500">{{ $apprenant->email }}<br>{{ $apprenant->telephone }}</td>
                    <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600">{{ $ligne->created_at->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600">{{ $ligne->date_limite_paiement?->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-4">@include('partials.badge', ['statut' => $ligne->statut])</td>
                    @if ($attente)
                        <td class="px-4 py-4 text-center">
                            <form action="{{ route('cohorte.inscription.destroy', [$cohorte, $ligne->id]) }}" method="POST" onsubmit="return confirm('Retirer cette inscription de la cohorte ?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-rose-300 hover:text-rose-600">Retirer</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $attente ? 7 : 6 }}" class="px-4 py-12 text-center text-sm text-slate-500">Aucune inscription dans cette cohorte.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
</section>
@endsection
