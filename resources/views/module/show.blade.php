@extends('base')
@section('title', $module->intitule)
@section('content')
<section class="space-y-6">
    <a href="{{ route('module.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux modules</a>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[.2em] text-atelier-blue">Module</p>
            <h1 class="mt-2 font-serif text-4xl font-bold tracking-tight text-atelier-ink">{{ $module->intitule }}</h1>
            @if ($module->description)<p class="mt-2 max-w-2xl text-sm text-slate-500">{{ $module->description }}</p>@endif
        </div>
        <div class="flex gap-3">
            <a href="{{ route('module.edit', $module) }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-atelier-ink shadow-sm hover:bg-slate-50"><i data-lucide="pencil" class="h-4 w-4"></i> Modifier</a>
            {{-- Bouton pour enregistrer un parcours : le module est présélectionné dans le formulaire --}}
            <a href="{{ route('parcours.create', ['module' => $module->id_module]) }}" class="inline-flex items-center gap-2 rounded-xl bg-atelier-blue px-5 py-3 text-sm font-semibold text-white shadow-soft hover:bg-blue-700"><i data-lucide="plus" class="h-4 w-4"></i> Ajouter un parcours</a>
        </div>
    </div>

    @include('partials.alerts')

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4"><h2 class="font-semibold text-slate-800">Parcours <span class="ml-2 rounded-full bg-blue-100 px-2 py-1 text-xs text-blue-700">{{ $module->parcours->count() }}</span></h2></div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] border-collapse text-left text-sm">
                <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr><th class="px-4 py-3">Parcours</th><th class="px-4 py-3">Durée</th><th class="px-4 py-3">Tarif total</th><th class="px-4 py-3">Inscriptions</th><th class="px-4 py-3 text-center">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($module->parcours as $parcours)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $parcours->intitule }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $parcours->duree_mois }} mois</td>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">{{ number_format($parcours->prix, 0, ',', ' ') }} FCFA</td>
                        <td class="px-4 py-3 text-slate-600">{{ $parcours->lignes_count }}</td>
                        <td class="px-4 py-3"><div class="flex items-center justify-center gap-2">
                            <a href="{{ route('parcours.edit', $parcours) }}" title="Modifier" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-blue-300 hover:text-blue-600"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                            @if ($parcours->lignes_count === 0)
                                <form action="{{ route('parcours.destroy', $parcours) }}" method="POST" onsubmit="return confirm('Supprimer ce parcours ?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Supprimer" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-rose-300 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                </form>
                            @else
                                <span title="Utilisé par des inscriptions : suppression impossible" class="rounded-lg border border-slate-100 p-2 text-slate-300"><i data-lucide="trash-2" class="h-4 w-4"></i></span>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">Aucun parcours pour ce module. Utilise « Ajouter un parcours ».</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
