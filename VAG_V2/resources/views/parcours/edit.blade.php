@extends('base')
@section('title', 'Modifier un parcours')
@section('content')
<section class="mx-auto max-w-3xl">
    <a href="{{ route('module.show', $parcours->id_module) }}" class="mb-5 inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour au module</a>
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-bold uppercase tracking-widest text-atelier-blue">Mise à jour</p><h1 class="mt-1 font-serif text-3xl font-bold text-atelier-ink">Modifier le parcours</h1><p class="mt-2 text-sm text-slate-500">Les inscriptions déjà enregistrées gardent le prix qu'elles ont au moment de l'inscription.</p></div>
        <div class="px-6">@include('partials.alerts')</div>
        <form action="{{ route('parcours.update', $parcours) }}" method="POST" class="p-6">
            @include('parcours.partials.form', ['formMode' => 'edit', 'parcours' => $parcours])
            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><a href="{{ route('module.show', $parcours->id_module) }}" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a><button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Enregistrer les modifications</button></div>
        </form>
    </div>
</section>
@endsection
