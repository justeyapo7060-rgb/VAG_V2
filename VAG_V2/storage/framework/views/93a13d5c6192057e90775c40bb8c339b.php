<?php $__env->startSection('title', 'Nouveau parcours'); ?>
<?php $__env->startSection('content'); ?>
<section class="mx-auto max-w-3xl">
    <a href="<?php echo e($moduleId ? route('module.show', $moduleId) : route('module.index')); ?>" class="mb-5 inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour</a>
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-bold uppercase tracking-widest text-atelier-blue">Catalogue</p><h1 class="mt-1 font-serif text-3xl font-bold text-atelier-ink">Nouveau parcours</h1><p class="mt-2 text-sm text-slate-500">Choisis le module, puis renseigne l'intitulé, le prix total et la durée en mois.</p></div>
        <div class="px-6"><?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
        <?php if($modules->isEmpty()): ?>
            <p class="p-6 text-sm text-amber-700">Aucun module n'existe encore. <a href="<?php echo e(route('module.create')); ?>" class="font-semibold underline">Crée d'abord un module.</a></p>
        <?php else: ?>
        <form action="<?php echo e(route('parcours.store')); ?>" method="POST" class="p-6">
            <?php echo $__env->make('parcours.partials.form', ['formMode' => 'create'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><a href="<?php echo e(route('module.index')); ?>" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a><button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Enregistrer le parcours</button></div>
        </form>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/parcours/create.blade.php ENDPATH**/ ?>