<?php $__env->startSection('title', 'Cohortes'); ?>
<?php $__env->startSection('content'); ?>
<?php $max = \App\Service\CohorteService::TAILLE_COHORTE; $min = \App\Service\CohorteService::TAILLE_MIN_COHORTE; ?>
<section class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_auto] xl:items-end">
    <div>
        <p class="mb-3 text-[11px] font-bold uppercase tracking-[.2em] text-atelier-blue"><?php echo e(now()->translatedFormat('l d F Y')); ?></p>
        <h1 class="font-serif text-4xl font-bold tracking-tight text-atelier-ink sm:text-5xl">Cohortes</h1>
        <p class="mt-2 text-sm text-slate-500">Une cohorte est créée en attente avec son parcours et sa période. Elle passe en cours dès qu'elle compte <?php echo e($min); ?> inscrits et que sa date de début est arrivée (<?php echo e($max); ?> au maximum), et se termine avec le bouton « Terminer ».</p>
    </div>
    <a href="<?php echo e(route('cohorte.create')); ?>" class="inline-flex items-center gap-2 rounded-xl bg-atelier-blue px-5 py-3 text-sm font-semibold text-white shadow-soft transition hover:bg-blue-700"><i data-lucide="plus" class="h-4 w-4"></i> Nouvelle cohorte</a>
</section>

<?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<form method="GET" action="<?php echo e(route('cohorte.index')); ?>" class="mt-5 flex flex-wrap items-center gap-3">
    <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Rechercher une cohorte..." class="min-w-[240px] rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500">
    <select name="statut" onchange="this.form.submit()" aria-label="Filtrer par statut" class="min-w-[170px] rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-blue-500">
        <option value="">Tous les statuts</option>
        <?php $__currentLoopData = \App\Enum\CohorteStatut::cases(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cas): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($cas->value); ?>" <?php if(request('statut') === $cas->value): echo 'selected'; endif; ?>><?php echo e($cas->label()); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">Rechercher</button>
    <a href="<?php echo e(route('cohorte.index')); ?>" class="rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-600 hover:bg-slate-50">Réinitialiser</a>
    <span class="text-xs text-slate-400 lg:ml-auto"><?php echo e($cohortes->total()); ?> résultat(s)</span>
</form>

<section class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"><div class="overflow-x-auto">
<table class="w-full min-w-[1100px] border-collapse text-left text-sm">
    <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr>
        <th class="px-4 py-4">Cohorte</th><th class="px-4 py-4">Parcours</th><th class="px-4 py-4">Période</th><th class="px-4 py-4">Effectif</th><th class="px-4 py-4">Statut</th><th class="px-4 py-4 text-center">Actions</th>
    </tr></thead>
    <tbody class="divide-y divide-slate-100">
    <?php $__empty_1 = true; $__currentLoopData = $cohortes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cohorte): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php
            $effectif = $cohorte->lignes_count;
            $attente = $cohorte->statut === \App\Enum\CohorteStatut::EN_ATTENTE;
        ?>
        <tr class="transition hover:bg-slate-50">
            <td class="whitespace-nowrap px-4 py-4 text-xs font-semibold text-blue-700"><?php echo e($cohorte->slug); ?></td>
            <td class="whitespace-nowrap px-4 py-4 text-xs font-medium text-slate-700"><?php echo e($cohorte->parcours->intitule); ?><span class="block text-[10px] font-normal text-slate-400"><?php echo e($cohorte->parcours->module->intitule); ?></span></td>
            <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600"><?php echo e($cohorte->date_debut->format('d/m/Y')); ?> → <?php echo e($cohorte->date_fin->format('d/m/Y')); ?></td>
            <td class="px-4 py-4">
                <div class="flex items-center gap-2"><span class="text-sm font-bold text-slate-700"><?php echo e($effectif); ?>/<?php echo e($max); ?></span>
                    <div class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full <?php echo e($effectif >= $max ? 'bg-emerald-500' : 'bg-blue-500'); ?>" style="width: <?php echo e(min(100, ($effectif / $max) * 100)); ?>%"></div></div></div>
                <?php if($attente): ?><p class="mt-1 text-[10px] <?php echo e($effectif >= $min ? 'text-emerald-600' : 'text-slate-400'); ?>"><?php echo e($effectif >= $min ? 'Prête : démarre à la date de début' : 'Il manque '.($min - $effectif).' inscrit(s) pour démarrer'); ?></p><?php endif; ?>
            </td>
            <td class="px-4 py-4">
                <?php echo $__env->make('partials.badge', ['statut' => $cohorte->statut], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php if($cohorte->debut_depasse): ?><p class="mt-1 text-[10px] font-semibold text-rose-600">Date de début dépassée</p><?php endif; ?>
            </td>
            <td class="px-4 py-4"><div class="flex items-center justify-center gap-2">
                <a href="<?php echo e(route('cohorte.show', $cohorte)); ?>" title="Voir la cohorte" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-blue-300 hover:text-blue-600"><i data-lucide="eye" class="h-4 w-4"></i></a>
                <?php if($cohorte->est_modifiable): ?>
                    <a href="<?php echo e(route('cohorte.edit', $cohorte)); ?>" title="Modifier le parcours et la période" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-blue-300 hover:text-blue-600"><i data-lucide="pencil" class="h-4 w-4"></i> Modifier</a>
                <?php else: ?>
                    <span title="Seule une cohorte en attente peut être modifiée" class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg border border-slate-100 px-3 py-2 text-xs font-semibold text-slate-300"><i data-lucide="pencil" class="h-4 w-4"></i> Modifier</span>
                <?php endif; ?>
                <?php if($cohorte->est_ouverte && $effectif < $max): ?>
                    <a href="<?php echo e(route('cohorte.inscription.create', $cohorte)); ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100"><i data-lucide="user-plus" class="h-4 w-4"></i> Ajouter</a>
                <?php elseif($cohorte->est_ouverte): ?>
                    <span class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">Complète</span>
                <?php endif; ?>
                <?php if($effectif === 0): ?>
                    <form action="<?php echo e(route('cohorte.destroy', $cohorte)); ?>" method="POST" onsubmit="return confirm('Supprimer cette cohorte vide ?');">
                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                        <button type="submit" title="Supprimer (cohorte vide)" class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-rose-300 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                    </form>
                <?php endif; ?>
            </div></td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="6" class="px-4 py-12 text-center"><p class="font-semibold text-slate-700">Aucune cohorte</p><p class="mt-1 text-xs text-slate-400">Crée une cohorte en choisissant un parcours et sa période.</p><a href="<?php echo e(route('cohorte.create')); ?>" class="mt-3 inline-block rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white">+ Nouvelle cohorte</a></td></tr>
    <?php endif; ?>
    </tbody>
</table></div>
<?php if($cohortes->hasPages()): ?><div class="border-t border-slate-100 px-4 py-4 text-xs text-slate-500"><?php echo e($cohortes->links()); ?></div><?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/cohorte/index.blade.php ENDPATH**/ ?>