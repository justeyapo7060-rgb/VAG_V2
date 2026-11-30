<?php $__env->startSection('title', 'Nouvel apprenant'); ?>
<?php $__env->startSection('content'); ?>
<section class="mx-auto max-w-3xl">
    <a href="<?php echo e(route('apprenant.index')); ?>" class="mb-5 inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux apprenants</a>
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-bold uppercase tracking-widest text-atelier-blue">Dossier apprenant</p><h1 class="mt-1 font-serif text-3xl font-bold text-atelier-ink">Nouvel apprenant</h1><p class="mt-2 text-sm text-slate-500">Identité, parcours choisis et acompte : l'inscription est créée avec l'apprenant.</p></div>
        <div class="px-6"><?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
        <form action="<?php echo e(route('apprenant.store')); ?>" method="POST" enctype="multipart/form-data" class="p-6">
            <?php echo $__env->make('apprenant.partials.form', ['formMode' => 'create'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><a href="<?php echo e(route('apprenant.index')); ?>" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a><button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Créer l’apprenant</button></div>
        </form>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/apprenant/create.blade.php ENDPATH**/ ?>