
<?php echo csrf_field(); ?>
<?php if(($formMode ?? 'create') === 'edit'): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
<?php
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
    $moduleChoisi = (string) old('id_module', $parcours->id_module ?? ($moduleId ?? ''));
?>
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium text-slate-700 sm:col-span-2">Module lié <span class="text-rose-500">*</span>
        <select name="id_module" required class="<?php echo e($champ); ?>">
            <option value="">-- Choisir le module --</option>
            <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($module->id_module); ?>" <?php if($moduleChoisi === (string) $module->id_module): echo 'selected'; endif; ?>><?php echo e($module->intitule); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php $__errorArgs = ['id_module'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>
    <label class="block text-sm font-medium text-slate-700 sm:col-span-2">Intitulé <span class="text-rose-500">*</span>
        <input type="text" name="intitule" value="<?php echo e(old('intitule', $parcours->intitule ?? '')); ?>" required maxlength="255" placeholder="Ex. Cuisine N1" class="<?php echo e($champ); ?>">
        <?php $__errorArgs = ['intitule'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>
    <label class="block text-sm font-medium text-slate-700">Prix total (FCFA) <span class="text-rose-500">*</span>
        <input type="number" name="prix" value="<?php echo e(old('prix', $parcours->prix ?? '')); ?>" required min="1" step="1" placeholder="Ex. 255000" class="<?php echo e($champ); ?>">
        <?php $__errorArgs = ['prix'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>
    <label class="block text-sm font-medium text-slate-700">Durée (en mois) <span class="text-rose-500">*</span>
        <input type="number" name="duree_mois" value="<?php echo e(old('duree_mois', $parcours->duree_mois ?? '')); ?>" required min="1" max="120" step="1" placeholder="Ex. 3" class="<?php echo e($champ); ?>">
        <?php $__errorArgs = ['duree_mois'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>
</div>
<?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/parcours/partials/form.blade.php ENDPATH**/ ?>