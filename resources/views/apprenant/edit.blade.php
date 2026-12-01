@extends('base')
@section('title', 'Modifier un apprenant')
@section('content')
@php $inscription = $apprenant->inscriptionActive; @endphp
<section class="mx-auto max-w-3xl space-y-6">
    <a href="{{ route('apprenant.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux apprenants</a>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-bold uppercase tracking-widest text-atelier-blue">{{ $apprenant->matricule }}</p><h1 class="mt-1 font-serif text-3xl font-bold text-atelier-ink">Modifier l’apprenant</h1><p class="mt-2 text-sm text-slate-500">Les parcours se gèrent depuis « Parcours » dans la liste des apprenants.</p></div>
        <div class="px-6">@include('partials.alerts')</div>
        <form action="{{ route('apprenant.update', $apprenant) }}" method="POST" enctype="multipart/form-data" class="p-6">
            @include('apprenant.partials.form', ['formMode' => 'edit', 'apprenant' => $apprenant])
            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><a href="{{ route('apprenant.index') }}" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a><button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Enregistrer les modifications</button></div>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-slate-800">Inscription active</h2>
            <a href="{{ route('apprenant.inscription.create', $apprenant) }}" class="text-sm font-semibold text-blue-600 hover:underline">{{ $inscription ? 'Ajouter des parcours' : 'Nouvelle inscription' }}</a>
        </div>
        @if ($inscription)
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @foreach ($inscription->lignes as $ligne)
                    <li class="flex items-center justify-between py-2"><span>{{ $ligne->parcours->intitule }}</span>@include('partials.badge', ['statut' => $ligne->statut])</li>
                @endforeach
            </ul>
            <p class="mt-3 text-sm text-slate-600">Total : <strong>{{ number_format($inscription->montant_total, 0, ',', ' ') }} FCFA</strong> · Reste : <strong>{{ number_format($inscription->reste_a_payer, 0, ',', ' ') }} FCFA</strong></p>
        @else
            <p class="mt-3 text-sm text-slate-500">Aucune inscription active.</p>
        @endif
    </div>
</section>
@endsection
