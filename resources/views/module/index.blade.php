@extends('base')
@section('title', 'Modules')
@section('content')
<section class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_auto] xl:items-end">
    <div>
        <p class="mb-3 text-[11px] font-bold uppercase tracking-[.2em] text-atelier-blue">{{ now()->translatedFormat('l d F Y') }}</p>
        <h1 class="font-serif text-4xl font-bold tracking-tight text-atelier-ink sm:text-5xl">Modules</h1>
        <p class="mt-2 text-sm text-slate-500">Chaque module regroupe plusieurs parcours (intitulé, durée en mois, tarif).</p>
    </div>
    <div class="flex flex-wrap gap-3 xl:justify-end">
        <a href="{{ route('parcours.create') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-atelier-ink shadow-sm transition hover:bg-slate-50">
            <i data-lucide="route" class="h-4 w-4"></i> Ajouter un parcours
        </a>
        <a href="{{ route('module.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-atelier-blue px-5 py-3 text-sm font-semibold text-white shadow-soft transition hover:bg-blue-700">
            <i data-lucide="plus" class="h-4 w-4"></i> Nouveau module
        </a>
    </div>
</section>

@include('partials.alerts')

<section class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-2" aria-label="Statistiques">
    <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Modules</p><p class="mt-2 font-serif text-3xl font-bold text-atelier-ink">{{ $count }}</p></article>
    <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Parcours (page actuelle)</p><p class="mt-2 font-serif text-3xl font-bold text-atelier-ink">{{ $modules->sum('parcours_count') }}</p></article>
</section>

<form action="{{ route('module.index') }}" method="GET" class="mt-5 flex flex-wrap items-center gap-3">
    <input type="search" name="search" value="{{ request('search') }}" placeholder="Rechercher un module..." class="min-w-[240px] rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500">
    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">Rechercher</button>
    <a href="{{ route('module.index') }}" class="rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-600 hover:bg-slate-50">Réinitialiser</a>
</form>

<section class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"><div class="overflow-x-auto">
<table class="w-full min-w-[700px] border-collapse text-left text-sm">
    <thead class="bg-slate-50 text-[10px] uppercase tracking-[.2em] text-slate-500">
        <tr><th class="px-4 py-4">Module</th><th class="px-4 py-4">Description</th><th class="px-4 py-4">Parcours</th><th class="px-4 py-4">Créé le</th><th class="px-4 py-4 text-center">Actions</th></tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
    @forelse ($modules as $module)
        <tr class="transition hover:bg-slate-50">
            <td class="px-4 py-4 font-semibold text-blue-700">{{ $module->intitule }}</td>
            <td class="max-w-sm px-4 py-4 text-xs leading-5 text-slate-500">{{ \Illuminate\Support\Str::limit($module->description, 110) }}</td>
            <td class="px-4 py-4 font-semibold text-slate-700">{{ $module->parcours_count }}</td>
            <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-500">{{ $module->created_at?->format('d/m/Y') ?? '—' }}</td>
            <td class="px-4 py-3"><div class="flex items-center justify-center gap-2">
                <a href="{{ route('module.show', $module) }}" title="Voir les parcours" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-blue-300 hover:text-blue-600"><i data-lucide="eye" class="h-4 w-4"></i></a>
                <a href="{{ route('module.edit', $module) }}" title="Modifier" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-blue-300 hover:text-blue-600"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                <form action="{{ route('module.destroy', $module) }}" method="POST" onsubmit="return confirm('Supprimer ce module ?');">
                    @csrf @method('DELETE')
                    <button type="submit" title="Supprimer" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-rose-300 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                </form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="5" class="px-4 py-12 text-center">
            <p class="font-semibold text-slate-700">Aucun module enregistré</p>
            <p class="mt-1 text-xs text-slate-400">Crée un module, puis ajoute-lui des parcours.</p>
            <a href="{{ route('module.create') }}" class="mt-3 inline-block rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white">+ Nouveau module</a>
        </td></tr>
    @endforelse
    </tbody>
</table></div>
@if ($modules->hasPages())<div class="border-t border-slate-100 px-4 py-4 text-xs text-slate-500">{{ $modules->links() }}</div>@endif
</section>
@endsection
