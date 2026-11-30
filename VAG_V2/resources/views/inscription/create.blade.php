@extends('base')
@section('title', 'Parcours de l\'apprenant')
@section('content')
@php
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
@endphp
<section class="mx-auto max-w-3xl space-y-6">
    <a href="{{ route('apprenant.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux apprenants</a>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5">
            <p class="text-xs font-bold uppercase tracking-widest text-atelier-blue">{{ $apprenant->matricule }}</p>
            <h1 class="mt-1 font-serif text-3xl font-bold text-atelier-ink">{{ $inscription ? 'Ajouter des parcours' : 'Nouvelle inscription' }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ $apprenant->nom }} {{ $apprenant->prenoms }} —
                {{ $inscription ? 'les parcours rejoignent son inscription active ; chacun a son prix et son échéance.' : 'aucune inscription active : une nouvelle inscription sera ouverte (acompte obligatoire).' }}</p>
        </div>

        @if ($inscription)
            <div class="border-b border-slate-100 px-6 py-4 text-sm">
                <p class="mb-2 font-semibold text-slate-700">Parcours actuels</p>
                @foreach ($inscription->lignes as $ligne)
                    <p class="flex items-center justify-between py-1"><span>{{ $ligne->parcours->intitule }}</span>@include('partials.badge', ['statut' => $ligne->statut])</p>
                @endforeach
            </div>
        @endif

        <div class="px-6">@include('partials.alerts')</div>
        <form action="{{ route('apprenant.inscription.store', $apprenant) }}" method="POST" class="space-y-5 p-6">
            @csrf
            <div class="grid grid-cols-1 gap-4">
                @include('inscription.partials.choix-parcours', ['modules' => $modules, 'selectedParcours' => collect(old('parcours', []))->map(fn ($id) => (string) $id)->all()])
            </div>

            @unless ($inscription)
                <fieldset class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
                    <legend class="px-2 text-sm font-semibold text-slate-700">Paiement à l’inscription (versement n°1)</legend>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="block text-sm font-medium text-slate-700">Acompte (FCFA) <span class="text-rose-500">*</span>
                            <input type="number" name="acompte" min="1" step="1" value="{{ old('acompte') }}" required class="{{ $champ }}">
                            @error('acompte') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm font-medium text-slate-700">Mode de paiement
                            <select name="mode_paiement" class="{{ $champ }}">
                                @foreach (\App\Enum\ModePaiement::cases() as $mode)
                                    <option value="{{ $mode->value }}" @selected(old('mode_paiement', 'espece') === $mode->value)>{{ $mode->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                </fieldset>
            @endunless

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('apprenant.index') }}" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">{{ $inscription ? 'Ajouter les parcours' : 'Créer l\'inscription' }}</button>
            </div>
        </form>
    </div>
</section>
@endsection
