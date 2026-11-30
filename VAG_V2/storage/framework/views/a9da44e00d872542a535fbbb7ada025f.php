<?php $__env->startSection('title', 'Impayés'); ?>
<?php $__env->startSection('content'); ?>
<?php $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA'; ?>
<section class="mx-auto max-w-6xl space-y-6">
    <div>
        <p class="text-xs font-bold uppercase tracking-widest text-atelier-blue">Finances</p>
        <h1 class="mt-1 font-serif text-3xl font-bold text-atelier-ink">Suivi des impayés</h1>
        <p class="mt-1 text-sm text-slate-500">Inscriptions non soldées. Échéance : la date limite la plus proche parmi les parcours non terminés.</p>
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Inscriptions non soldées</p><p class="mt-2 text-xl font-semibold text-slate-800"><?php echo e($resume['nb_non_soldes']); ?></p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Reste à encaisser</p><p class="mt-2 text-xl font-semibold text-slate-800"><?php echo e($fmt($resume['reste_total'])); ?></p></article>
        <article class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-4 shadow-sm"><p class="text-xs text-rose-700">En retard</p><p class="mt-2 text-xl font-semibold text-rose-700"><?php echo e($resume['nb_en_retard']); ?></p></article>
        <article class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-4 shadow-sm"><p class="text-xs text-rose-700">Montant en retard</p><p class="mt-2 text-xl font-semibold text-rose-700"><?php echo e($fmt($resume['reste_en_retard'])); ?></p></article>
    </div>

    <form method="GET" action="<?php echo e(route('versement.impayes')); ?>" class="flex flex-wrap items-end gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <label class="block text-sm font-medium text-slate-700">Cohorte
            <select name="cohorte" class="mt-2 block min-w-56 rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                <option value="">Toutes les cohortes</option>
                <?php $__currentLoopData = $cohortes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id_cohorte); ?>" <?php if($cohorteId === $c->id_cohorte): echo 'selected'; endif; ?>><?php echo e($c->slug); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </label>
        <label class="flex items-center gap-2 pb-3 text-sm text-slate-700"><input type="checkbox" name="retard" value="1" <?php if($seulementRetard): echo 'checked'; endif; ?> class="h-4 w-4 rounded border-slate-300"> Retards seulement</label>
        <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Filtrer</button>
        <?php if($cohorteId || $seulementRetard): ?><a href="<?php echo e(route('versement.impayes')); ?>" class="pb-3 text-sm text-slate-500 hover:text-blue-600">Réinitialiser</a><?php endif; ?>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr>
                <th class="px-4 py-3">Apprenant</th><th class="px-4 py-3">Cohorte(s)</th><th class="px-4 py-3">Payé / Total</th><th class="px-4 py-3">Reste</th><th class="px-4 py-3">Versements</th><th class="px-4 py-3">Échéance</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php $__empty_1 = true; $__currentLoopData = $lignes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php $pct = $l->total > 0 ? min(100, (int) round($l->paye * 100 / $l->total)) : 0; ?>
                <tr class="<?php echo e($l->en_retard ? 'bg-rose-50/40' : ''); ?>">
                    <td class="px-4 py-3"><span class="block font-semibold text-slate-800"><?php echo e($l->apprenant->nom); ?> <?php echo e($l->apprenant->prenoms); ?></span><span class="text-xs text-slate-500"><?php echo e($l->apprenant->matricule); ?></span></td>
                    <td class="px-4 py-3 text-xs text-slate-600"><?php echo e($l->cohortes->isNotEmpty() ? $l->cohortes->implode(', ') : '—'); ?></td>
                    <td class="px-4 py-3"><span class="block text-xs text-slate-600"><?php echo e($fmt($l->paye)); ?> / <?php echo e($fmt($l->total)); ?></span><span class="mt-1 block h-1.5 w-32 overflow-hidden rounded-full bg-slate-200"><span class="block h-full bg-emerald-500" style="width: <?php echo e($pct); ?>%"></span></span></td>
                    <td class="px-4 py-3 font-semibold <?php echo e($l->en_retard ? 'text-rose-700' : 'text-slate-800'); ?>"><?php echo e($fmt($l->reste)); ?></td>
                    <td class="px-4 py-3"><?php echo e($l->nb_versements); ?> / <?php echo e(\App\Service\VersementService::MAX_VERSEMENTS); ?></td>
                    <td class="px-4 py-3">
                        <?php if(! $l->date_limite): ?>
                            <span class="text-xs text-slate-400">—</span>
                        <?php elseif($l->en_retard): ?>
                            <span class="rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-semibold text-rose-700">En retard · <?php echo e($l->date_limite->format('d/m/Y')); ?></span>
                        <?php else: ?>
                            <span class="block"><?php echo e($l->date_limite->format('d/m/Y')); ?></span>
                            <span class="text-xs <?php echo e($l->jours_restants <= 30 ? 'text-amber-600' : 'text-slate-500'); ?>">dans <?php echo e($l->jours_restants); ?> j</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right"><a href="<?php echo e(route('versement.index', $l->inscription)); ?>" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:border-blue-300 hover:text-blue-600">Encaisser</a></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">Aucun impayé pour ce filtre.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/versement/impayes.blade.php ENDPATH**/ ?>