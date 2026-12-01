{{-- Cases à cocher des parcours, regroupés par module. Variables : $modules, $selectedParcours (ids) --}}
<fieldset class="sm:col-span-2">
    <legend class="mb-3 text-sm font-semibold text-slate-700">Parcours choisis <span class="text-rose-500">*</span></legend>
    @forelse ($modules as $module)
        @if ($module->parcours->isNotEmpty())
            <p class="mb-2 mt-4 text-[11px] font-bold uppercase tracking-[.15em] text-atelier-blue first:mt-0">{{ $module->intitule }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($module->parcours as $parcours)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm hover:bg-slate-50">
                        <input type="checkbox" name="parcours[]" value="{{ $parcours->id_parcours }}" data-prix="{{ (int) $parcours->prix }}"
                               @checked(in_array((string) $parcours->id_parcours, $selectedParcours ?? [], true)) class="mt-1">
                        <span class="block font-semibold text-slate-700">{{ $parcours->intitule }}
                            <span class="block text-xs font-normal text-slate-500">{{ $parcours->duree_mois }} mois · {{ number_format((int) $parcours->prix, 0, ',', ' ') }} FCFA</span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif
    @empty
        <p class="text-sm text-amber-700">Aucun parcours disponible : crée d'abord un module et ses parcours.</p>
    @endforelse
    @error('parcours') <span class="mt-2 block text-xs text-rose-600">{{ $message }}</span> @enderror
    @error('parcours.*') <span class="mt-2 block text-xs text-rose-600">{{ $message }}</span> @enderror
</fieldset>
