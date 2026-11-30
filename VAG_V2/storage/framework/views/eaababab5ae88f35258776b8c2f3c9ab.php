
<fieldset class="sm:col-span-2">
    <legend class="mb-3 text-sm font-semibold text-slate-700">Parcours choisis <span class="text-rose-500">*</span></legend>
    <?php $__empty_1 = true; $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php if($module->parcours->isNotEmpty()): ?>
            <p class="mb-2 mt-4 text-[11px] font-bold uppercase tracking-[.15em] text-atelier-blue first:mt-0"><?php echo e($module->intitule); ?></p>
            <div class="grid gap-3 sm:grid-cols-2">
                <?php $__currentLoopData = $module->parcours; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $parcours): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm hover:bg-slate-50">
                        <input type="checkbox" name="parcours[]" value="<?php echo e($parcours->id_parcours); ?>" data-prix="<?php echo e((int) $parcours->prix); ?>"
                               <?php if(in_array((string) $parcours->id_parcours, $selectedParcours ?? [], true)): echo 'checked'; endif; ?> class="mt-1">
                        <span class="block font-semibold text-slate-700"><?php echo e($parcours->intitule); ?>

                            <span class="block text-xs font-normal text-slate-500"><?php echo e($parcours->duree_mois); ?> mois · <?php echo e(number_format((int) $parcours->prix, 0, ',', ' ')); ?> FCFA</span>
                        </span>
                    </label>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <p class="text-sm text-amber-700">Aucun parcours disponible : crée d'abord un module et ses parcours.</p>
    <?php endif; ?>
    <?php $__errorArgs = ['parcours'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-2 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    <?php $__errorArgs = ['parcours.*'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-2 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</fieldset>
<?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/inscription/partials/choix-parcours.blade.php ENDPATH**/ ?>