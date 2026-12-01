@extends('base')
@section('title', 'Nouveau parcours')
@section('content')
<section class="mx-auto max-w-3xl">
    <a href="{{ $moduleId ? route('module.show', $moduleId) : route('module.index') }}" class="mb-5 inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour</a>
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-bold uppercase tracking-widest text-atelier-blue">Catalogue</p><h1 class="mt-1 font-serif text-3xl font-bold text-atelier-ink">Nouveau parcours</h1><p class="mt-2 text-sm text-slate-500">Choisis le module, puis renseigne l'intitulé, le prix total et la durée en mois.</p></div>
        <div class="px-6">@include('partials.alerts')</div>
        @if ($modules->isEmpty())
            <p class="p-6 text-sm text-amber-700">Aucun module n'existe encore. <a href="{{ route('module.create') }}" class="font-semibold underline">Crée d'abord un module.</a></p>
        @else
        <form action="{{ route('parcours.store') }}" method="POST" class="p-6">
            @include('parcours.partials.form', ['formMode' => 'create'])
            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><a href="{{ route('module.index') }}" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a><button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Enregistrer le parcours</button></div>
        </form>
        @endif
    </div>
</section>
@endsection
