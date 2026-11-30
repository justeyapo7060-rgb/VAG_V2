<?php echo csrf_field(); ?>
<?php if(($formMode ?? 'create') === 'edit'): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
<div class="grid grid-cols-1 gap-4">
    <label class="block text-sm font-medium text-slate-700">Intitulé <span class="text-rose-500">*</span>
        <input type="text" name="intitule" value="<?php echo e(old('intitule', $module->intitule ?? '')); ?>" required maxlength="255" placeholder="Ex. Cuisine professionnelle" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 font-normal outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
        <?php $__errorArgs = ['intitule'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>
    <label class="block text-sm font-medium text-slate-700">Description
        <textarea name="description" rows="4" placeholder="Décris le module..." class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 font-normal outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"><?php echo e(old('description', $module->description ?? '')); ?></textarea>
        <?php $__errorArgs = ['description'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>
</div>
<?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/module/partials/form.blade.php ENDPATH**/ ?>