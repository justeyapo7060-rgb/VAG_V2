@csrf
@if (($formMode ?? 'create') === 'edit') @method('PUT') @endif
<div class="grid grid-cols-1 gap-4">
    <label class="block text-sm font-medium text-slate-700">Intitulé <span class="text-rose-500">*</span>
        <input type="text" name="intitule" value="{{ old('intitule', $module->intitule ?? '') }}" required maxlength="255" placeholder="Ex. Cuisine professionnelle" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 font-normal outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
        @error('intitule') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>
    <label class="block text-sm font-medium text-slate-700">Description
        <textarea name="description" rows="4" placeholder="Décris le module..." class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 font-normal outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">{{ old('description', $module->description ?? '') }}</textarea>
        @error('description') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
    </label>
</div>
