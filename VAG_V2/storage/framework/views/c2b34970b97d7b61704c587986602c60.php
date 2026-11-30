<?php $__env->startSection('title', 'Créer une cohorte'); ?>
<?php $__env->startSection('content'); ?>
<?php
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
    $min = \App\Service\CohorteService::TAILLE_MIN_COHORTE;
?>
<section class="mx-auto max-w-3xl space-y-6">
    <a href="<?php echo e(route('cohorte.index')); ?>" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux cohortes</a>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-3xl font-bold text-slate-800">Créer une cohorte</h1>
        <p class="mt-2 text-sm text-slate-500">Choisis le parcours et la période. La cohorte est créée <strong>en attente</strong>, sans minimum d'inscrits : elle passera en cours dès qu'elle comptera <?php echo e($min); ?> inscrits et que sa date de début sera arrivée. Sans démarrage avant sa date de fin, elle passera en échec.</p>
        <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <form action="<?php echo e(route('cohorte.store')); ?>" method="POST" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <?php echo csrf_field(); ?>
            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">Parcours <span class="text-rose-500">*</span>
                <select name="id_parcours" required class="<?php echo e($champ); ?>">
                    <option value="">Choisir un parcours</option>
                    <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <optgroup label="<?php echo e($module->intitule); ?>">
                            <?php $__currentLoopData = $module->parcours; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($p->id_parcours); ?>" <?php if(old('id_parcours') === $p->id_parcours): echo 'selected'; endif; ?>><?php echo e($p->intitule); ?> — <?php echo e($p->duree_mois); ?> mois</option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </optgroup>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php $__errorArgs = ['id_parcours'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </label>

            <label class="block text-sm font-medium text-slate-700">Date de début <span class="text-rose-500">*</span>
                <input type="date" name="date_debut" value="<?php echo e(old('date_debut')); ?>" min="<?php echo e(today()->toDateString()); ?>" required class="<?php echo e($champ); ?>">
                <?php $__errorArgs = ['date_debut'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </label>

            <label class="block text-sm font-medium text-slate-700">Date de fin <span class="text-rose-500">*</span>
                <input type="date" name="date_fin" value="<?php echo e(old('date_fin')); ?>" min="<?php echo e(today()->toDateString()); ?>" required class="<?php echo e($champ); ?>">
                <?php $__errorArgs = ['date_fin'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </label>

            <p class="text-xs text-slate-400 sm:col-span-2">L'échéance de paiement de chaque inscrit sera : date de début de la cohorte + durée du parcours (en mois) × 30 jours.</p>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5 sm:col-span-2">
                <a href="<?php echo e(route('cohorte.index')); ?>" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Créer la cohorte</button>
            </div>
        </form>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/cohorte/create.blade.php ENDPATH**/ ?>