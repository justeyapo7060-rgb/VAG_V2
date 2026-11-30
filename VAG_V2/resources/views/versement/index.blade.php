@extends('base')
@section('title', 'Versements')
@section('content')
@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
    $apprenant = $inscription->apprenant;
    $limite = $inscription->date_limite;
    $enRetard = $inscription->est_en_retard;
    $max = \App\Service\VersementService::MAX_VERSEMENTS;
    $archivee = $inscription->statut === \App\Enum\InscriptionStatut::ARCHIVED;
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
@endphp
<section class="mx-auto max-w-5xl space-y-6">
    <a href="{{ route('apprenant.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux apprenants</a>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-atelier-blue">{{ $apprenant->matricule }}</p>
            <h1 class="mt-1 font-serif text-3xl font-bold text-atelier-ink">Versements — {{ $apprenant->nom }} {{ $apprenant->prenoms }}</h1>
            <p class="mt-1 text-xs text-slate-500">Inscription du {{ $inscription->date_inscription->format('d/m/Y') }}</p>
        </div>
        @include('partials.badge', ['statut' => $inscription->statut])
    </div>

    @include('partials.alerts')

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Total des parcours</p><p class="mt-2 font-semibold text-slate-800">{{ $fmt($inscription->montant_total) }}</p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Déjà payé</p><p class="mt-2 font-semibold text-emerald-700">{{ $fmt($inscription->total_paye) }}</p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Reste à payer</p><p class="mt-2 font-semibold {{ $inscription->reste_a_payer > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $fmt($inscription->reste_a_payer) }}</p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm">
            <p class="text-xs text-slate-500">Prochaine échéance</p>
            <p class="mt-2 font-semibold {{ $enRetard ? 'text-rose-700' : 'text-slate-800' }}">{{ $limite ? $limite->format('d/m/Y') : '—' }}</p>
            @if ($enRetard)<p class="mt-1 text-xs font-semibold text-rose-600">En retard</p>@endif
        </article>
    </div>

    {{-- Parcours de l'inscription : prix figé et échéance propres à chaque ligne --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-800">Parcours de l'inscription</div>
        <table class="w-full border-collapse text-left text-sm">
            <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr><th class="px-4 py-3">Parcours</th><th class="px-4 py-3">Prix</th><th class="px-4 py-3">Échéance</th><th class="px-4 py-3">Cohorte</th><th class="px-4 py-3">Statut</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($inscription->lignes as $ligne)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $ligne->parcours->intitule }}</td>
                        <td class="px-4 py-3">{{ $fmt($ligne->prix) }}</td>
                        <td class="px-4 py-3">{{ $ligne->date_limite_paiement?->format('d/m/Y') ?? 'Fixée à l’affectation en cohorte' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $ligne->cohorte?->slug ?? 'Non affectée' }}</td>
                        <td class="px-4 py-3">@include('partials.badge', ['statut' => $ligne->statut])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-800">Versements</div>
        <table class="w-full border-collapse text-left text-sm">
            <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr><th class="px-4 py-3">Cycle</th><th class="px-4 py-3">N°</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Montant</th><th class="px-4 py-3">Mode</th><th class="px-4 py-3">Référence</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3">Reçu</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($versements as $v)
                    <tr>
                        <td class="px-4 py-3">{{ $v->cycle }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $v->numero }}</td>
                        <td class="px-4 py-3">{{ $v->date_paiement->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $fmt($v->montant) }} @if ($v->solde)<span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">solde</span>@endif</td>
                        <td class="px-4 py-3">{{ $v->mode_paiement->label() }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $v->reference }}</td>
                        <td class="px-4 py-3">{{ $v->statut->label() }}</td>
                        <td class="px-4 py-3"><a href="{{ route('versement.recu', $v) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg bg-amber-100 px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-200"><i data-lucide="receipt-text" class="h-4 w-4"></i> Tirer le reçu</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-slate-400">Aucun versement enregistré.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($inscription->est_solde)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">Inscription entièrement soldée. Un nouveau parcours ajouté ouvrira un nouveau cycle de versements.</div>
    @elseif ($archivee)
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">Inscription archivée : plus de versement possible.</div>
    @elseif ($inscription->reste_a_payer > 0)
        @php $dernier = $numeroSuivant >= $max; @endphp
        <form method="POST" action="{{ route('versement.store', $inscription) }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="text-lg font-semibold text-slate-800">Versement n°{{ $numeroSuivant }} sur {{ $max }} <span class="text-sm font-normal text-slate-400">(cycle {{ $cycleSuivant }})</span></h2>
            @if ($dernier)
                <p class="mt-1 text-sm text-amber-700">Dernier versement du cycle : il doit solder le reste ({{ $fmt($inscription->reste_a_payer) }}).</p>
            @endif
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <label class="block text-sm font-medium text-slate-700">Montant (FCFA)
                    <input type="number" name="montant" min="1" max="{{ $inscription->reste_a_payer }}" step="1" required value="{{ old('montant', $dernier ? $inscription->reste_a_payer : '') }}" class="{{ $champ }}">
                    @error('montant') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm font-medium text-slate-700">Mode
                    <select name="mode_paiement" class="{{ $champ }}">
                        @foreach (\App\Enum\ModePaiement::cases() as $mode)
                            <option value="{{ $mode->value }}" @selected(old('mode_paiement', 'espece') === $mode->value)>{{ $mode->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-700">Réf. transaction (optionnel)
                    <input type="text" name="reference_transaction" maxlength="100" value="{{ old('reference_transaction') }}" class="{{ $champ }}">
                </label>
            </div>
            <div class="mt-5 flex justify-end"><button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Enregistrer le versement</button></div>
        </form>
    @endif
</section>
@endsection
