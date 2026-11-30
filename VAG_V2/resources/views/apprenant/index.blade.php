@extends('base')
@section('title', 'Apprenants')
@section('content')
<section class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_auto] xl:items-end">
    <div>
        <p class="mb-3 text-[11px] font-bold uppercase tracking-[.2em] text-atelier-blue">{{ now()->translatedFormat('l d F Y') }}</p>
        <h1 class="font-serif text-4xl font-bold tracking-tight text-atelier-ink sm:text-5xl">Apprenants</h1>
        <p class="mt-2 text-sm text-slate-500">Un suivi clair des inscriptions, des parcours et des paiements.</p>
    </div>
    <a href="{{ route('apprenant.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-atelier-blue px-5 py-3 text-sm font-semibold text-white shadow-soft transition hover:bg-blue-700"><i data-lucide="plus" class="h-4 w-4"></i> Nouvel apprenant</a>
</section>

@include('partials.alerts')

<section class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-2" aria-label="Statistiques">
    <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Apprenants (selon filtres)</p><p class="mt-2 font-serif text-3xl font-bold text-atelier-ink">{{ $count }}</p></article>
    <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Page</p><p class="mt-2 font-serif text-3xl font-bold text-atelier-ink">{{ $apprenants->currentPage() }}</p></article>
</section>

<form method="GET" action="{{ route('apprenant.index') }}" class="mt-5 flex flex-wrap items-center gap-3">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Rechercher un apprenant..." class="min-w-[220px] rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500">
    <select name="status" onchange="this.form.submit()" aria-label="Filtrer par statut d'inscription" class="min-w-[190px] rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-blue-500">
        <option value="all">Tous les statuts</option>
        @foreach (\App\Enum\InscriptionStatut::cases() as $cas)
            <option value="{{ $cas->value }}" @selected(request('status') === $cas->value)>{{ $cas->label() }}</option>
        @endforeach
    </select>
    <select name="parcours" onchange="this.form.submit()" aria-label="Filtrer par parcours" class="min-w-[210px] rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-blue-500">
        <option value="">Tous les parcours</option>
        @foreach ($modules as $module)
            @if ($module->parcours->isNotEmpty())
                <optgroup label="{{ $module->intitule }}">
                    @foreach ($module->parcours as $p)
                        <option value="{{ $p->id_parcours }}" @selected(request('parcours') === $p->id_parcours)>{{ $p->intitule }}</option>
                    @endforeach
                </optgroup>
            @endif
        @endforeach
    </select>
    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">Rechercher</button>
    <a href="{{ route('apprenant.index') }}" class="rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-600 hover:bg-slate-50">Réinitialiser</a>
</form>

<section class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"><div class="overflow-x-auto">
<table class="w-full min-w-[1100px] border-collapse text-left text-sm">
    <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr>
        <th class="px-4 py-4">Matricule</th><th class="px-4 py-4">Apprenant</th><th class="px-4 py-4">Contact</th>
        <th class="px-4 py-4">Parcours</th><th class="px-4 py-4">Documents</th><th class="px-4 py-4">Inscription</th><th class="px-4 py-4">Reste à payer</th><th class="px-4 py-4 text-center">Actions</th>
    </tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse ($apprenants as $apprenant)
        @php $inscription = $apprenant->inscriptionActive; @endphp
        <tr class="transition hover:bg-slate-50">
            <td class="whitespace-nowrap px-4 py-4 font-semibold text-blue-700">{{ $apprenant->matricule }}</td>
            <td class="px-4 py-4">
                <div class="flex items-center gap-3">
                    @if ($photo = $apprenant->urlFichier('photo'))
                        <img src="{{ $photo }}" alt="Photo de {{ $apprenant->prenoms }} {{ $apprenant->nom }}" loading="lazy" class="h-11 w-11 shrink-0 rounded-full border border-slate-200 object-cover">
                    @else
                        <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold uppercase text-slate-500">{{ mb_substr($apprenant->prenoms, 0, 1) }}{{ mb_substr($apprenant->nom, 0, 1) }}</span>
                    @endif
                    <p class="font-semibold text-slate-800">{{ $apprenant->nom }} {{ $apprenant->prenoms }}</p>
                </div>
            </td>
            <td class="px-4 py-4 text-xs text-slate-500">{{ $apprenant->email }}<br>{{ $apprenant->telephone }}</td>
            <td class="px-4 py-4 text-xs text-slate-600">
                @if ($inscription)
                    @foreach ($inscription->lignes as $ligne)<span class="block">{{ $ligne->parcours->intitule }}</span>@endforeach
                @else — @endif
            </td>
            <td class="px-4 py-4">
                <div class="flex flex-col items-start gap-1.5">
                    @foreach (['extrait_naissance' => 'Extrait de naissance', 'carte_identite' => 'Carte d’identité'] as $champ => $libelle)
                        @if ($lien = $apprenant->urlFichier($champ, 60, true))
                            <a href="{{ $lien }}" download class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 transition hover:bg-blue-100">
                                <i data-lucide="download" class="h-3.5 w-3.5"></i> {{ $libelle }}
                            </a>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-100 px-2.5 py-1 text-[11px] text-slate-400">{{ $libelle }} : manquant</span>
                        @endif
                    @endforeach
                </div>
            </td>
            <td class="px-4 py-4">@include('partials.badge', ['statut' => $inscription?->statut, 'vide' => 'Sans inscription'])</td>
            <td class="whitespace-nowrap px-4 py-4 text-xs font-semibold {{ $inscription && $inscription->reste_a_payer > 0 ? 'text-rose-700' : 'text-slate-600' }}">
                {{ $inscription ? number_format($inscription->reste_a_payer, 0, ',', ' ').' FCFA' : '—' }}
            </td>
            <td class="px-4 py-3"><div class="flex items-center justify-center gap-2">
                <a href="{{ route('apprenant.inscription.create', $apprenant) }}" title="{{ $inscription ? 'Ajouter des parcours' : 'Nouvelle inscription' }}" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-blue-300 hover:text-blue-600"><i data-lucide="route" class="h-4 w-4"></i></a>
                @if ($inscription)
                    <a href="{{ route('versement.index', $inscription) }}" title="Versements" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-emerald-300 hover:text-emerald-600"><i data-lucide="banknote" class="h-4 w-4"></i></a>
                @endif
                <a href="{{ route('apprenant.edit', $apprenant) }}" title="Modifier" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-blue-300 hover:text-blue-600"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                @if ($inscription)
                    <button type="button" title="Archiver l'inscription" class="open-archive-modal rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-rose-300 hover:text-rose-600"
                            data-archive-url="{{ route('apprenant.archived', $apprenant) }}" data-learner-name="{{ $apprenant->nom }} {{ $apprenant->prenoms }}"><i data-lucide="archive" class="h-4 w-4"></i></button>
                @endif
            </div></td>
        </tr>
    @empty
        <tr><td colspan="8" class="px-4 py-12 text-center"><p class="font-semibold text-slate-700">Aucun apprenant enregistré</p><a href="{{ route('apprenant.create') }}" class="mt-3 inline-block rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white">+ Nouvel apprenant</a></td></tr>
    @endforelse
    </tbody>
</table></div>
@if ($apprenants->hasPages())<div class="border-t border-slate-100 px-4 py-4 text-xs text-slate-500">{{ $apprenants->links() }}</div>@endif
</section>

{{-- Confirmation d'archivage --}}
<div id="archiveModal" class="hidden fixed inset-0 z-50 bg-slate-950/40 p-4" aria-hidden="true">
    <div class="flex min-h-full items-center justify-center">
        <section role="dialog" aria-modal="true" class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
            <div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-bold uppercase tracking-widest text-rose-600">Attention</p><h2 class="mt-1 font-serif text-2xl font-bold text-atelier-ink">Archiver l'inscription</h2></div>
            <form id="archiveForm" action="#" method="POST" class="p-6">
                @csrf @method('PUT')
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="font-semibold">Archiver l'inscription active de <span id="archiveApprenantName" class="font-bold"></span> ?</p>
                    <p class="mt-2 text-xs text-rose-700/80">Ses parcours non terminés seront archivés. L'apprenant pourra ensuite ouvrir une nouvelle inscription.</p>
                </div>
                <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                    <button type="button" data-close-modal class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</button>
                    <button type="submit" class="rounded-xl bg-rose-600 px-5 py-3 text-sm font-semibold text-white hover:bg-rose-700">Confirmer l’archivage</button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('archiveModal');
    const form = document.getElementById('archiveForm');
    const nom = document.getElementById('archiveApprenantName');
    document.querySelectorAll('.open-archive-modal').forEach(b => b.addEventListener('click', function () {
        form.setAttribute('action', this.dataset.archiveUrl);
        nom.textContent = this.dataset.learnerName;
        modal.classList.remove('hidden');
    }));
    document.querySelectorAll('[data-close-modal]').forEach(b => b.addEventListener('click', () => modal.classList.add('hidden')));
    modal.addEventListener('click', e => { if (e.target === modal || e.target.classList.contains('flex')) modal.classList.add('hidden'); });
});
</script>
@endpush
