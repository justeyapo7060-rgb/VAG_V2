<?php $__env->startSection('title', 'Cohorte ' . $cohorte->slug); ?>
<?php $__env->startSection('content'); ?>
<?php
    $attente = $cohorte->statut === \App\Enum\CohorteStatut::EN_ATTENTE;
    $enCours = $cohorte->statut === \App\Enum\CohorteStatut::EN_COURS;
    $max = \App\Service\CohorteService::TAILLE_COHORTE;
?>
<section class="space-y-6">
    <a href="<?php echo e(route('cohorte.index')); ?>" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux cohortes</a>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[.2em] text-atelier-blue"><?php echo e($parcours->module->intitule); ?></p>
            <h1 class="mt-2 font-serif text-4xl font-bold tracking-tight text-atelier-ink"><?php echo e($parcours->intitule); ?></h1>
            <p class="mt-1 text-xs text-slate-400"><?php echo e($cohorte->slug); ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <?php echo $__env->make('partials.badge', ['statut' => $cohorte->statut], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php if($cohorte->est_ouverte && $placesRestantes > 0): ?>
                <a href="<?php echo e(route('cohorte.inscription.create', $cohorte)); ?>" class="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-100"><i data-lucide="user-plus" class="h-4 w-4"></i> Ajouter des inscriptions</a>
            <?php endif; ?>
            <?php if($enCours): ?>
                <form action="<?php echo e(route('cohorte.terminer', $cohorte)); ?>" method="POST" onsubmit="return confirm('Terminer cette cohorte ? Les parcours de ses inscriptions passeront à « Terminée ».');">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-rose-700"><i data-lucide="flag" class="h-4 w-4"></i> Terminer la cohorte</button>
                </form>
            <?php endif; ?>
            <?php if($lignes->isEmpty()): ?>
                <form action="<?php echo e(route('cohorte.destroy', $cohorte)); ?>" method="POST" onsubmit="return confirm('Supprimer cette cohorte vide ?');">
                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 hover:border-rose-300 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i> Supprimer</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <?php if($attente): ?>
        <?php if($enAttente >= $tailleMin && $cohorte->date_debut->gt(today())): ?>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Cohorte prête : <?php echo e($enAttente); ?> inscrits. Elle démarrera automatiquement le <?php echo e($cohorte->date_debut->format('d/m/Y')); ?>.</div>
        <?php elseif($cohorte->debut_depasse): ?>
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">Date de début dépassée : il manque <?php echo e($manque); ?> inscrit(s). Sans démarrage avant le <?php echo e($cohorte->date_fin->format('d/m/Y')); ?>, la cohorte passera en échec.</div>
        <?php else: ?>
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><?php echo e($enAttente); ?>/<?php echo e($tailleMin); ?> inscrits : il en manque <?php echo e($manque); ?> pour démarrer (à partir du <?php echo e($cohorte->date_debut->format('d/m/Y')); ?>).</div>
        <?php endif; ?>
    <?php elseif($cohorte->statut === \App\Enum\CohorteStatut::ECHEC): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">Cohorte en échec : sa date de fin est dépassée sans avoir démarré. Ses inscriptions ont été libérées et peuvent rejoindre une autre cohorte.</div>
    <?php endif; ?>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Parcours</p><p class="mt-2 text-sm font-semibold text-slate-800"><?php echo e($parcours->intitule); ?> · <?php echo e($parcours->duree_mois); ?> mois</p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Période prévue</p><p class="mt-2 text-sm font-semibold text-slate-800"><?php echo e($cohorte->date_debut->format('d/m/Y')); ?> → <?php echo e($cohorte->date_fin->format('d/m/Y')); ?></p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Démarrage / fin réels</p><p class="mt-2 text-sm font-semibold text-slate-800"><?php echo e($cohorte->lancee_le?->format('d/m/Y') ?? '—'); ?><?php if($cohorte->terminee_le): ?> <span class="text-slate-400">→ <?php echo e($cohorte->terminee_le->format('d/m/Y')); ?></span><?php endif; ?></p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Effectif</p><p class="mt-2 font-serif text-3xl font-bold text-atelier-ink"><?php echo e($effectif); ?> <span class="text-base font-normal text-slate-400">/ <?php echo e($max); ?></span></p></article>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"><div class="overflow-x-auto">
        <table class="w-full min-w-[800px] border-collapse text-left text-sm">
            <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr>
                <th class="px-4 py-4">Matricule</th><th class="px-4 py-4">Apprenant</th><th class="px-4 py-4">Contact</th><th class="px-4 py-4">Inscrit le</th><th class="px-4 py-4">Échéance de paiement</th><th class="px-4 py-4">Statut</th><?php if($attente): ?><th class="px-4 py-4 text-center">Action</th><?php endif; ?>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php $__empty_1 = true; $__currentLoopData = $lignes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ligne): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php $apprenant = $ligne->inscription->apprenant; ?>
                <tr class="transition hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-4 font-semibold text-blue-700"><?php echo e($apprenant->matricule); ?></td>
                    <td class="px-4 py-4 font-semibold text-slate-800"><?php echo e($apprenant->nom); ?> <?php echo e($apprenant->prenoms); ?></td>
                    <td class="px-4 py-4 text-xs text-slate-500"><?php echo e($apprenant->email); ?><br><?php echo e($apprenant->telephone); ?></td>
                    <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600"><?php echo e($ligne->created_at->format('d/m/Y')); ?></td>
                    <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600"><?php echo e($ligne->date_limite_paiement?->format('d/m/Y') ?? '—'); ?></td>
                    <td class="px-4 py-4"><?php echo $__env->make('partials.badge', ['statut' => $ligne->statut], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                    <?php if($attente): ?>
                        <td class="px-4 py-4 text-center">
                            <form action="<?php echo e(route('cohorte.inscription.destroy', [$cohorte, $ligne->id])); ?>" method="POST" onsubmit="return confirm('Retirer cette inscription de la cohorte ?');">
                                <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-rose-300 hover:text-rose-600">Retirer</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="<?php echo e($attente ? 7 : 6); ?>" class="px-4 py-12 text-center text-sm text-slate-500">Aucune inscription dans cette cohorte.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/cohorte/show.blade.php ENDPATH**/ ?>