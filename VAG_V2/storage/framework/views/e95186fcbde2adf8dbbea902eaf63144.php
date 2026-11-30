
<?php echo csrf_field(); ?>
<?php if(($formMode ?? 'create') === 'edit'): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
<?php
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
    $fichiers = [
        'photo' => ['Photo', 'JPG ou PNG, 2 Mo max'],
        'extrait_naissance' => ['Extrait de naissance', 'JPG, PNG ou PDF, 5 Mo max'],
        'carte_identite' => ['Photo de la carte d’identité', 'JPG ou PNG, 5 Mo max'],
    ];
?>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium text-slate-700">Nom <span class="text-rose-500">*</span>
        <input type="text" name="nom" value="<?php echo e(old('nom', $apprenant->nom ?? '')); ?>" required maxlength="100" autocomplete="family-name" placeholder="Ex. KOUASSI" class="<?php echo e($champ); ?>">
        <?php $__errorArgs = ['nom'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>

    <label class="block text-sm font-medium text-slate-700">Prénoms <span class="text-rose-500">*</span>
        <input type="text" name="prenoms" value="<?php echo e(old('prenoms', $apprenant->prenoms ?? '')); ?>" required maxlength="150" autocomplete="given-name" placeholder="Ex. Jean Marc" class="<?php echo e($champ); ?>">
        <?php $__errorArgs = ['prenoms'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>

    <label class="block text-sm font-medium text-slate-700">Téléphone <span class="text-rose-500">*</span>
        <input type="tel" name="telephone" value="<?php echo e(old('telephone', $apprenant->telephone ?? '')); ?>" required maxlength="30" autocomplete="tel" placeholder="+225 0700000000" class="<?php echo e($champ); ?>">
        <?php $__errorArgs = ['telephone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>

    <label class="block text-sm font-medium text-slate-700">Adresse e-mail <span class="text-rose-500">*</span>
        <input type="email" name="email" value="<?php echo e(old('email', $apprenant->email ?? '')); ?>" required maxlength="255" autocomplete="email" placeholder="nom@exemple.com" class="<?php echo e($champ); ?>">
        <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>

    
    <fieldset class="sm:col-span-2 rounded-xl border border-slate-200 p-4">
        <legend class="px-2 text-sm font-semibold text-slate-700">Documents <span class="font-normal text-slate-400">(facultatifs, ajoutables plus tard)</span></legend>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <?php $__currentLoopData = $fichiers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $nom => [$libelle, $aide]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <label class="block text-sm font-medium text-slate-700"><?php echo e($libelle); ?>

                    <input type="file" name="<?php echo e($nom); ?>" accept="<?php echo e($nom === 'extrait_naissance' ? '.jpg,.jpeg,.png,.pdf' : '.jpg,.jpeg,.png'); ?>" class="mt-2 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700">
                    <span class="mt-1 block text-[11px] font-normal text-slate-400"><?php echo e($aide); ?></span>
                    <?php if(isset($apprenant) && ($lien = $apprenant->urlFichier($nom))): ?>
                        <?php if($nom === 'photo'): ?>
                            <img src="<?php echo e($lien); ?>" alt="Photo actuelle" loading="lazy" class="mt-2 h-24 w-24 rounded-xl border border-slate-200 object-cover">
                        <?php endif; ?>
                        <span class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs font-semibold">
                            <a href="<?php echo e($lien); ?>" target="_blank" rel="noopener" class="text-blue-600 hover:underline">Voir</a>
                            <a href="<?php echo e($apprenant->urlFichier($nom, 60, true)); ?>" download class="text-blue-600 hover:underline">Télécharger</a>
                        </span>
                    <?php endif; ?>
                    <?php $__errorArgs = [$nom];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </label>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </fieldset>

    <?php if(($formMode ?? 'create') === 'create'): ?>
        
        <?php echo $__env->make('inscription.partials.choix-parcours', ['modules' => $modules, 'selectedParcours' => $selectedParcours ?? []], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        
        <fieldset class="sm:col-span-2 rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
            <legend class="px-2 text-sm font-semibold text-slate-700">Paiement à l’inscription (versement n°1 sur <?php echo e(\App\Service\VersementService::MAX_VERSEMENTS); ?>)</legend>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700">Acompte (FCFA) <span class="text-rose-500">*</span>
                    <input type="number" name="acompte" id="acompte" min="1" step="1" value="<?php echo e(old('acompte')); ?>" required class="<?php echo e($champ); ?>">
                    <?php $__errorArgs = ['acompte'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </label>
                <label class="block text-sm font-medium text-slate-700">Mode de paiement
                    <select name="mode_paiement" class="<?php echo e($champ); ?>">
                        <?php $__currentLoopData = \App\Enum\ModePaiement::cases(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mode): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($mode->value); ?>" <?php if(old('mode_paiement', 'espece') === $mode->value): echo 'selected'; endif; ?>><?php echo e($mode->label()); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </label>
            </div>
            <p class="mt-3 text-sm text-slate-600">Total des parcours : <strong id="parcours-total">0</strong> FCFA · Reste après acompte : <strong id="parcours-reste">0</strong> FCFA</p>
            <p class="mt-1 text-xs text-slate-500">Le reste se règle librement, en <?php echo e(\App\Service\VersementService::MAX_VERSEMENTS - 1); ?> versements maximum ; le dernier solde le reste.</p>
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
    <?php endif; ?>
</div>
<?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/apprenant/partials/form.blade.php ENDPATH**/ ?>