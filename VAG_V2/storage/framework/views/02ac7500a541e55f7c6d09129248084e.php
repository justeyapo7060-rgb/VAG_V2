<?php $__env->startSection('title', 'Ajouter des inscriptions'); ?>
<?php $__env->startSection('content'); ?>
<?php $max = \App\Service\CohorteService::TAILLE_COHORTE; $min = \App\Service\CohorteService::TAILLE_MIN_COHORTE; ?>
<section class="mx-auto max-w-4xl space-y-6">
    <a href="<?php echo e(route('cohorte.show', $cohorte)); ?>" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour à la cohorte</a>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[.15em] text-blue-600"><?php echo e($cohorte->parcours->intitule); ?> · <?php echo e($cohorte->date_debut->format('d/m/Y')); ?> → <?php echo e($cohorte->date_fin->format('d/m/Y')); ?></p>
                <h1 class="mt-2 text-2xl font-bold text-slate-800">Ajouter des inscriptions</h1>
                <p class="mt-1 text-sm text-slate-500">Inscriptions en attente du même parcours, <strong>des plus anciennes aux plus récentes</strong>.<?php if($cohorte->statut === \App\Enum\CohorteStatut::EN_ATTENTE): ?> La cohorte démarre à <?php echo e($min); ?> inscrits, à partir de sa date de début.<?php endif; ?></p>
            </div>
            <div class="rounded-xl bg-blue-50 px-5 py-3 text-center"><p class="text-xs text-blue-600">Places restantes</p><p class="text-2xl font-bold text-blue-700"><?php echo e($placesRestantes); ?></p></div>
        </div>

        <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="mt-6 grid grid-cols-3 gap-3">
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4"><p class="text-xs text-slate-500">Effectif actuel</p><p class="mt-1 text-xl font-bold text-slate-800"><?php echo e($nombreActuel); ?></p></div>
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4"><p class="text-xs text-slate-500">Capacité maximale</p><p class="mt-1 text-xl font-bold text-slate-800"><?php echo e($max); ?></p></div>
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4"><p class="text-xs text-slate-500">Disponibles</p><p class="mt-1 text-xl font-bold text-slate-800"><?php echo e($lignes->count()); ?></p></div>
        </div>

        <?php if($lignes->isNotEmpty()): ?>
            <form action="<?php echo e(route('cohorte.inscription.store', $cohorte)); ?>" method="POST" class="mt-6">
                <?php echo csrf_field(); ?>
                <div class="mb-4 flex items-center justify-between"><h2 class="font-semibold text-slate-800">Inscriptions disponibles</h2>
                    <span class="text-xs font-semibold text-blue-700">Sélectionnées : <span id="selectionCount">0</span>/<?php echo e($placesRestantes); ?></span></div>
                <div class="overflow-hidden rounded-xl border border-slate-200"><div class="divide-y divide-slate-100">
                    <?php $__currentLoopData = $lignes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ligne): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <label class="flex cursor-pointer items-center gap-4 px-4 py-4 transition hover:bg-slate-50">
                            <input type="checkbox" name="lignes[]" value="<?php echo e($ligne->id); ?>" class="ligne-checkbox h-4 w-4 rounded border-slate-300 text-blue-600" <?php if(in_array($ligne->id, old('lignes', []), true)): echo 'checked'; endif; ?>>
                            <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-800"><?php echo e($ligne->inscription->apprenant->nom); ?> <?php echo e($ligne->inscription->apprenant->prenoms); ?></p>
                                <p class="mt-1 text-xs text-slate-500">Matricule : <?php echo e($ligne->inscription->apprenant->matricule); ?> · inscrit le <?php echo e($ligne->created_at->format('d/m/Y')); ?></p></div>
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-semibold text-emerald-700">Disponible</span>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div></div>
                <div class="mt-6 flex flex-col-reverse justify-end gap-3 sm:flex-row">
                    <a href="<?php echo e(route('cohorte.show', $cohorte)); ?>" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a>
                    <button type="submit" id="submitButton" disabled class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="user-plus" class="h-4 w-4"></i> Ajouter</button>
                </div>
            </form>
        <?php else: ?>
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-center"><p class="font-semibold text-amber-800">Aucune inscription disponible</p><p class="mt-1 text-xs text-amber-700">Aucune inscription en attente ne concerne le parcours de cette cohorte.</p></div>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const boites = document.querySelectorAll('.ligne-checkbox');
    if (!boites.length) return;
    const compteur = document.getElementById('selectionCount');
    const bouton = document.getElementById('submitButton');
    const limite = <?php echo e($placesRestantes); ?>;
    function maj() {
        const n = document.querySelectorAll('.ligne-checkbox:checked').length;
        compteur.textContent = n;
        bouton.disabled = n === 0;
        boites.forEach(b => { b.disabled = !b.checked && n >= limite; });
    }
    boites.forEach(b => b.addEventListener('change', maj));
    maj();
});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/cohorte/ajouter-inscriptions.blade.php ENDPATH**/ ?>