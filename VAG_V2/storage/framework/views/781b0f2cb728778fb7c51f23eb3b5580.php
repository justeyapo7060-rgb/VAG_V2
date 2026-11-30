<?php $__env->startSection('title', 'Versements'); ?>
<?php $__env->startSection('content'); ?>
<?php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
    $apprenant = $inscription->apprenant;
    $limite = $inscription->date_limite;
    $enRetard = $inscription->est_en_retard;
    $max = \App\Service\VersementService::MAX_VERSEMENTS;
    $archivee = $inscription->statut === \App\Enum\InscriptionStatut::ARCHIVED;
    $champ = 'mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 font-normal outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
?>
<section class="mx-auto max-w-5xl space-y-6">
    <a href="<?php echo e(route('apprenant.index')); ?>" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600"><i data-lucide="arrow-left" class="h-4 w-4"></i> Retour aux apprenants</a>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-atelier-blue"><?php echo e($apprenant->matricule); ?></p>
            <h1 class="mt-1 font-serif text-3xl font-bold text-atelier-ink">Versements — <?php echo e($apprenant->nom); ?> <?php echo e($apprenant->prenoms); ?></h1>
            <p class="mt-1 text-xs text-slate-500">Inscription du <?php echo e($inscription->date_inscription->format('d/m/Y')); ?></p>
        </div>
        <?php echo $__env->make('partials.badge', ['statut' => $inscription->statut], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Total des parcours</p><p class="mt-2 font-semibold text-slate-800"><?php echo e($fmt($inscription->montant_total)); ?></p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Déjà payé</p><p class="mt-2 font-semibold text-emerald-700"><?php echo e($fmt($inscription->total_paye)); ?></p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm"><p class="text-xs text-slate-500">Reste à payer</p><p class="mt-2 font-semibold <?php echo e($inscription->reste_a_payer > 0 ? 'text-rose-700' : 'text-emerald-700'); ?>"><?php echo e($fmt($inscription->reste_a_payer)); ?></p></article>
        <article class="rounded-xl border border-slate-200 bg-white px-4 py-4 shadow-sm">
            <p class="text-xs text-slate-500">Prochaine échéance</p>
            <p class="mt-2 font-semibold <?php echo e($enRetard ? 'text-rose-700' : 'text-slate-800'); ?>"><?php echo e($limite ? $limite->format('d/m/Y') : '—'); ?></p>
            <?php if($enRetard): ?><p class="mt-1 text-xs font-semibold text-rose-600">En retard</p><?php endif; ?>
        </article>
    </div>

    
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-800">Parcours de l'inscription</div>
        <table class="w-full border-collapse text-left text-sm">
            <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr><th class="px-4 py-3">Parcours</th><th class="px-4 py-3">Prix</th><th class="px-4 py-3">Échéance</th><th class="px-4 py-3">Cohorte</th><th class="px-4 py-3">Statut</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                <?php $__currentLoopData = $inscription->lignes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ligne): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-800"><?php echo e($ligne->parcours->intitule); ?></td>
                        <td class="px-4 py-3"><?php echo e($fmt($ligne->prix)); ?></td>
                        <td class="px-4 py-3"><?php echo e($ligne->date_limite_paiement?->format('d/m/Y') ?? 'Fixée à l’affectation en cohorte'); ?></td>
                        <td class="px-4 py-3 text-xs text-slate-500"><?php echo e($ligne->cohorte?->slug ?? 'Non affectée'); ?></td>
                        <td class="px-4 py-3"><?php echo $__env->make('partials.badge', ['statut' => $ligne->statut], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-800">Versements</div>
        <table class="w-full border-collapse text-left text-sm">
            <thead class="bg-slate-50 text-[10px] uppercase tracking-[.13em] text-slate-500"><tr><th class="px-4 py-3">Cycle</th><th class="px-4 py-3">N°</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Montant</th><th class="px-4 py-3">Mode</th><th class="px-4 py-3">Référence</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3">Reçu</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                <?php $__empty_1 = true; $__currentLoopData = $versements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($v->cycle); ?></td>
                        <td class="px-4 py-3 font-semibold"><?php echo e($v->numero); ?></td>
                        <td class="px-4 py-3"><?php echo e($v->date_paiement->format('d/m/Y H:i')); ?></td>
                        <td class="px-4 py-3 font-semibold"><?php echo e($fmt($v->montant)); ?> <?php if($v->solde): ?><span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">solde</span><?php endif; ?></td>
                        <td class="px-4 py-3"><?php echo e($v->mode_paiement->label()); ?></td>
                        <td class="px-4 py-3 text-xs text-slate-500"><?php echo e($v->reference); ?></td>
                        <td class="px-4 py-3"><?php echo e($v->statut->label()); ?></td>
                        <td class="px-4 py-3"><a href="<?php echo e(route('versement.recu', $v)); ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg bg-amber-100 px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-200"><i data-lucide="receipt-text" class="h-4 w-4"></i> Tirer le reçu</a></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="8" class="px-4 py-6 text-center text-slate-400">Aucun versement enregistré.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if($inscription->est_solde): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">Inscription entièrement soldée. Un nouveau parcours ajouté ouvrira un nouveau cycle de versements.</div>
    <?php elseif($archivee): ?>
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">Inscription archivée : plus de versement possible.</div>
    <?php elseif($inscription->reste_a_payer > 0): ?>
        <?php $dernier = $numeroSuivant >= $max; ?>
        <form method="POST" action="<?php echo e(route('versement.store', $inscription)); ?>" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <?php echo csrf_field(); ?>
            <h2 class="text-lg font-semibold text-slate-800">Versement n°<?php echo e($numeroSuivant); ?> sur <?php echo e($max); ?> <span class="text-sm font-normal text-slate-400">(cycle <?php echo e($cycleSuivant); ?>)</span></h2>
            <?php if($dernier): ?>
                <p class="mt-1 text-sm text-amber-700">Dernier versement du cycle : il doit solder le reste (<?php echo e($fmt($inscription->reste_a_payer)); ?>).</p>
            <?php endif; ?>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <label class="block text-sm font-medium text-slate-700">Montant (FCFA)
                    <input type="number" name="montant" min="1" max="<?php echo e($inscription->reste_a_payer); ?>" step="1" required value="<?php echo e(old('montant', $dernier ? $inscription->reste_a_payer : '')); ?>" class="<?php echo e($champ); ?>">
                    <?php $__errorArgs = ['montant'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="mt-1 block text-xs text-rose-600"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </label>
                <label class="block text-sm font-medium text-slate-700">Mode
                    <select name="mode_paiement" class="<?php echo e($champ); ?>">
                        <?php $__currentLoopData = \App\Enum\ModePaiement::cases(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mode): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($mode->value); ?>" <?php if(old('mode_paiement', 'espece') === $mode->value): echo 'selected'; endif; ?>><?php echo e($mode->label()); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-700">Réf. transaction (optionnel)
                    <input type="text" name="reference_transaction" maxlength="100" value="<?php echo e(old('reference_transaction')); ?>" class="<?php echo e($champ); ?>">
                </label>
            </div>
            <div class="mt-5 flex justify-end"><button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Enregistrer le versement</button></div>
        </form>
    <?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/versement/index.blade.php ENDPATH**/ ?>