@extends('base')
@section('title', 'Créer une cohorte')
@section('content')
@php
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
    $min = \App\Service\CohorteService::TAILLE_MIN_COHORTE;
@endphp
<section class="mx-auto max-w-3xl space-y-6">
    <a href="{{ route('cohorte.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux cohortes</a>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-3xl font-bold text-slate-800">Créer une cohorte</h1>
        <p class="mt-2 text-sm text-slate-500">Choisis le parcours et la période. La cohorte est créée <strong>en attente</strong>, sans minimum d'inscrits : elle passera en cours dès qu'elle comptera {{ $min }} inscrits et que sa date de début sera arrivée. Sans démarrage avant sa date de fin, elle passera en échec.</p>
        @include('partials.alerts')

        <form action="{{ route('cohorte.store') }}" method="POST" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">Parcours <span class="text-rose-500">*</span>
                <select name="id_parcours" required class="{{ $champ }}">
                    <option value="">Choisir un parcours</option>
                    @foreach ($modules as $module)
                        <optgroup label="{{ $module->intitule }}">
                            @foreach ($module->parcours as $p)
                                <option value="{{ $p->id_parcours }}" @selected(old('id_parcours') === $p->id_parcours)>{{ $p->intitule }} — {{ $p->duree_mois }} mois</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('id_parcours') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-slate-700">Date de début <span class="text-rose-500">*</span>
                <input type="date" name="date_debut" value="{{ old('date_debut') }}" min="{{ today()->toDateString() }}" required class="{{ $champ }}">
                @error('date_debut') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-slate-700">Date de fin <span class="text-rose-500">*</span>
                <input type="date" name="date_fin" value="{{ old('date_fin') }}" min="{{ today()->toDateString() }}" required class="{{ $champ }}">
                @error('date_fin') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>

            <p class="text-xs text-slate-400 sm:col-span-2">L'échéance de paiement de chaque inscrit sera : date de début de la cohorte + durée du parcours (en mois) × 30 jours.</p>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5 sm:col-span-2">
                <a href="{{ route('cohorte.index') }}" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Créer la cohorte</button>
            </div>
        </form>
    </div>
</section>
@endsection
