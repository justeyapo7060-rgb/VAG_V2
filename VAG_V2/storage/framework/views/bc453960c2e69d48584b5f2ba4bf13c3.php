<?php
    $valeur = $statut instanceof \BackedEnum ? $statut->value : (string) ($statut ?? '');
    [$libelle, $classes] = match ($valeur) {
        'pending'    => ['En attente', 'bg-amber-50 text-amber-700 border border-amber-200'],
        'en_attente' => ['En attente', 'bg-amber-50 text-amber-700 border border-amber-200'],
        'echec'      => ['Échec', 'bg-rose-50 text-rose-700 border border-rose-200'],
        'processing', 'en_cours' => ['En cours', 'bg-emerald-50 text-emerald-700 border border-emerald-200'],
        'completed', 'terminee'  => ['Terminée', 'bg-sky-50 text-sky-700 border border-sky-200'],
        'archived'   => ['Archivée', 'bg-rose-50 text-rose-700 border border-rose-200'],
        default      => [$vide ?? 'Aucune', 'bg-slate-50 text-slate-500 border border-slate-200'],
    };
?>
<span class="inline-flex items-center gap-2 whitespace-nowrap rounded-full px-3 py-1 text-[11px] font-semibold <?php echo e($classes); ?>">
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span><?php echo e($libelle); ?>

</span>
<?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/partials/badge.blade.php ENDPATH**/ ?>