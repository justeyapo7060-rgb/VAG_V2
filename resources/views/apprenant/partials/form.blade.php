{{-- Formulaire partagé par create.blade.php et edit.blade.php --}}
@csrf
@if (($formMode ?? 'create') === 'edit') @method('PUT') @endif
@php
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
    $fichiers = [
        'photo' => ['Photo', 'JPG ou PNG, 2 Mo max'],
        'extrait_naissance' => ['Extrait de naissance', 'JPG, PNG ou PDF, 5 Mo max'],
        'carte_identite' => ['Photo de la carte d’identité', 'JPG ou PNG, 5 Mo max'],
    ];
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium text-slate-700">Nom <span class="text-rose-500">*</span>
        <input type="text" name="nom" value="{{ old('nom', $apprenant->nom ?? '') }}" required maxlength="100" autocomplete="family-name" placeholder="Ex. KOUASSI" class="{{ $champ }}">
        @error('nom') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>

    <label class="block text-sm font-medium text-slate-700">Prénoms <span class="text-rose-500">*</span>
        <input type="text" name="prenoms" value="{{ old('prenoms', $apprenant->prenoms ?? '') }}" required maxlength="150" autocomplete="given-name" placeholder="Ex. Jean Marc" class="{{ $champ }}">
        @error('prenoms') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>

    <label class="block text-sm font-medium text-slate-700">Téléphone <span class="text-rose-500">*</span>
        <input type="tel" name="telephone" value="{{ old('telephone', $apprenant->telephone ?? '') }}" required maxlength="30" autocomplete="tel" placeholder="+225 0700000000" class="{{ $champ }}">
        @error('telephone') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>

    <label class="block text-sm font-medium text-slate-700">Adresse e-mail <span class="text-rose-500">*</span>
        <input type="email" name="email" value="{{ old('email', $apprenant->email ?? '') }}" required maxlength="255" autocomplete="email" placeholder="nom@exemple.com" class="{{ $champ }}">
        @error('email') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>

    {{-- Fichiers facultatifs (stockés sur un disque privé) --}}
    <fieldset class="sm:col-span-2 rounded-xl border border-slate-200 p-4">
        <legend class="px-2 text-sm font-semibold text-slate-700">Documents <span class="font-normal text-slate-400">(facultatifs, ajoutables plus tard)</span></legend>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($fichiers as $nom => [$libelle, $aide])
                <label class="block text-sm font-medium text-slate-700">{{ $libelle }}
                    <input type="file" name="{{ $nom }}" accept="{{ $nom === 'extrait_naissance' ? '.jpg,.jpeg,.png,.pdf' : '.jpg,.jpeg,.png' }}" class="mt-2 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700">
                    <span class="mt-1 block text-[11px] font-normal text-slate-400">{{ $aide }}</span>
                    @if (isset($apprenant) && ($lien = $apprenant->urlFichier($nom)))
                        @if ($nom === 'photo')
                            <img src="{{ $lien }}" alt="Photo actuelle" loading="lazy" class="mt-2 h-24 w-24 rounded-xl border border-slate-200 object-cover">
                        @endif
                        <span class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs font-semibold">
                            <a href="{{ $lien }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline">Voir</a>
                            <a href="{{ $apprenant->urlFichier($nom, 60, true) }}" download class="text-blue-600 hover:underline">Télécharger</a>
                        </span>
                    @endif
                    @error($nom) <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                </label>
            @endforeach
        </div>
    </fieldset>

    @if (($formMode ?? 'create') === 'create')
        {{-- Parcours choisis (regroupés par module) --}}
        @include('inscription.partials.choix-parcours', ['modules' => $modules, 'selectedParcours' => $selectedParcours ?? []])

        {{-- Acompte = versement n°1 --}}
        <fieldset class="sm:col-span-2 rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
            <legend class="px-2 text-sm font-semibold text-slate-700">Paiement à l’inscription (versement n°1 sur {{ \App\Service\VersementService::MAX_VERSEMENTS }})</legend>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700">Acompte (FCFA) <span class="text-rose-500">*</span>
                    <input type="number" name="acompte" id="acompte" min="1" step="1" value="{{ old('acompte') }}" required class="{{ $champ }}">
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
            <p class="mt-3 text-sm text-slate-600">Total des parcours : <strong id="parcours-total">0</strong> FCFA · Reste après acompte : <strong id="parcours-reste">0</strong> FCFA</p>
            <p class="mt-1 text-xs text-slate-500">Le reste se règle librement, en {{ \App\Service\VersementService::MAX_VERSEMENTS - 1 }} versements maximum ; le dernier solde le reste.</p>
        </fieldset>
        <script>
            (function () {
                const fmt = n => new Intl.NumberFormat('fr-FR').format(n);
                const boites = document.querySelectorAll('input[name="parcours[]"]');
                const acompte = document.getElementById('acompte');
                function maj() {
                    let total = 0;
                    boites.forEach(b => { if (b.checked) total += parseInt(b.dataset.prix || '0', 10); });
                    const x = parseInt(acompte.value || '0', 10);
                    document.getElementById('parcours-total').textContent = fmt(total);
                    document.getElementById('parcours-reste').textContent = fmt(Math.max(0, total - x));
                    acompte.max = total || '';
                }
                boites.forEach(b => b.addEventListener('change', maj));
                acompte.addEventListener('input', maj);
                maj();
            })();
        </script>
    @endif
</div>
