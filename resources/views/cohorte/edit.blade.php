@extends('base')
@section('title', 'Modifier la cohorte')
@section('content')
@php
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
    $min = \App\Service\CohorteService::TAILLE_MIN_COHORTE;
    $parcoursChoisi = (string) old('id_parcours', $cohorte->id_parcours);
@endphp
<section class="mx-auto max-w-3xl space-y-6">
    <a href="{{ route('cohorte.show', $cohorte) }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour à la cohorte</a>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-atelier-blue">Mise à jour</p>
                <h1 class="mt-1 text-3xl font-bold text-slate-800">Modifier la cohorte</h1>
                <p class="mt-1 text-xs text-slate-400">{{ $cohorte->slug }} · {{ $nombreInscrits }} inscription(s)</p>
            </div>
            @include('partials.badge', ['statut' => $cohorte->statut])
        </div>

        @include('partials.alerts')

        <form action="{{ route('cohorte.update', $cohorte) }}" method="POST" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            @method('PUT')

            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">Parcours <span class="text-rose-500">*</span>
                <select name="id_parcours" required @disabled(! $parcoursModifiable) class="{{ $champ }} disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500">
                    @foreach ($modules as $module)
                        <optgroup label="{{ $module->intitule }}">
                            @foreach ($module->parcours as $p)
                                <option value="{{ $p->id_parcours }}" @selected($parcoursChoisi === (string) $p->id_parcours)>{{ $p->intitule }} — {{ $p->duree_mois }} mois</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                {{-- Un champ désactivé n'est pas envoyé : on renvoie le parcours actuel --}}
                @unless ($parcoursModifiable)
                    <input type="hidden" name="id_parcours" value="{{ $cohorte->id_parcours }}">
                    <span class="mt-1 block text-xs font-normal text-amber-700">Le parcours ne peut plus être changé : la cohorte contient déjà des inscriptions. Retire-les d'abord pour le modifier.</span>
                @endunless
                @error('id_parcours') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-slate-700">Date de début <span class="text-rose-500">*</span>
                <input type="date" name="date_debut" value="{{ old('date_debut', $cohorte->date_debut->toDateString()) }}" required class="{{ $champ }}">
                @error('date_debut') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-slate-700">Date de fin <span class="text-rose-500">*</span>
                <input type="date" name="date_fin" value="{{ old('date_fin', $cohorte->date_fin->toDateString()) }}" min="{{ today()->toDateString() }}" required class="{{ $champ }}">
                @error('date_fin') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 text-xs leading-5 text-slate-500 sm:col-span-2">
                <p class="font-semibold text-slate-600">À savoir</p>
                <ul class="mt-1 list-inside list-disc space-y-1">
                    <li>Seule une cohorte en attente peut être modifiée.</li>
                    <li>Si la date de début change, le nom de la cohorte est régénéré et l'échéance de paiement des inscrits est recalculée (début + durée du parcours en mois × 30 jours).</li>
                    <li>Une date de début qui change ne peut pas être dans le passé ; la date de fin ne peut pas l'être non plus (tu peux ainsi prolonger la période d'une cohorte dont la date de début est dépassée).</li>
                    <li>La cohorte démarre aussitôt si, après modification, elle compte {{ $min }} inscrits et que sa date de début est arrivée.</li>
                </ul>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5 sm:col-span-2">
                <a href="{{ route('cohorte.show', $cohorte) }}" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Enregistrer les modifications</button>
            </div>
        </form>
    </div>
</section>
@endsection
