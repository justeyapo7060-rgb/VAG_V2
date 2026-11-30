{{-- Formulaire partagé : select du module lié + intitulé, prix, durée en mois --}}
@csrf
@if (($formMode ?? 'create') === 'edit') @method('PUT') @endif
@php
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
    $moduleChoisi = (string) old('id_module', $parcours->id_module ?? ($moduleId ?? ''));
@endphp
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium text-slate-700 sm:col-span-2">Module lié <span class="text-rose-500">*</span>
        <select name="id_module" required class="{{ $champ }}">
            <option value="">-- Choisir le module --</option>
            @foreach ($modules as $module)
                <option value="{{ $module->id_module }}" @selected($moduleChoisi === (string) $module->id_module)>{{ $module->intitule }}</option>
            @endforeach
        </select>
        @error('id_module') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>
    <label class="block text-sm font-medium text-slate-700 sm:col-span-2">Intitulé <span class="text-rose-500">*</span>
        <input type="text" name="intitule" value="{{ old('intitule', $parcours->intitule ?? '') }}" required maxlength="255" placeholder="Ex. Cuisine N1" class="{{ $champ }}">
        @error('intitule') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>
    <label class="block text-sm font-medium text-slate-700">Prix total (FCFA) <span class="text-rose-500">*</span>
        <input type="number" name="prix" value="{{ old('prix', $parcours->prix ?? '') }}" required min="1" step="1" placeholder="Ex. 255000" class="{{ $champ }}">
        @error('prix') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>
    <label class="block text-sm font-medium text-slate-700">Durée (en mois) <span class="text-rose-500">*</span>
        <input type="number" name="duree_mois" value="{{ old('duree_mois', $parcours->duree_mois ?? '') }}" required min="1" max="120" step="1" placeholder="Ex. 3" class="{{ $champ }}">
        @error('duree_mois') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>
</div>
