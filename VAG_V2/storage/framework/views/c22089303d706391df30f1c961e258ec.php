
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reçu <?php echo e($versement->reference); ?> - Votre Atelier Gastronomique</title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { margin: 0; font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 12px; color: #222; background: #f1f3f5; }
        .actions { width: 700px; max-width: 100%; margin: 15px auto; text-align: right; }
        .actions a, .actions button { display: inline-block; border: 0; padding: 9px 14px; font-size: 13px; text-decoration: none; cursor: pointer; background: #e2e8f0; color: #222; }
        .actions .primary { background: #d6ad42; font-weight: bold; }
        .sheet { width: 700px; max-width: 100%; margin: 0 auto 30px; padding: 30px; background: #fff; }
        table { width: 100%; border-collapse: collapse; }
        .header td { vertical-align: middle; padding-bottom: 12px; border-bottom: 2px solid #d6ad42; }
        .logo { width: 70px; height: 70px; }
        .org { font-size: 15px; font-weight: bold; }
        .slogan { font-size: 10px; color: #777; }
        .title { font-size: 20px; font-weight: bold; text-align: right; }
        .muted { color: #777; font-size: 11px; }
        .info { margin-top: 18px; }
        .info td { vertical-align: top; padding: 4px 0; width: 50%; }
        .label { font-size: 10px; color: #777; text-transform: uppercase; }
        .value { font-size: 13px; font-weight: bold; }
        .section { margin: 22px 0 6px; font-size: 13px; font-weight: bold; }
        .history th { text-align: left; background: #eee; padding: 7px; font-size: 11px; border-bottom: 1px solid #999; }
        .history td { padding: 7px; border-bottom: 1px solid #ddd; }
        .history .current td { background: #fff4d3; font-weight: bold; }
        .right { text-align: right; white-space: nowrap; }
        .totals { width: 320px; margin: 16px 0 0 auto; }
        .totals td { padding: 6px 7px; border-bottom: 1px solid #eee; }
        .totals .balance td { background: #222; color: #fff; font-weight: bold; font-size: 13px; }
        .footer { margin-top: 30px; }
        .footer td { vertical-align: bottom; }
        .sign { text-align: right; width: 200px; }
        .sign div { border-top: 1px solid #555; padding-top: 5px; margin-top: 40px; font-size: 11px; color: #666; }
        @media print {
            body { background: #fff; }
            .actions { display: none; }
            .sheet { width: 100%; margin: 0; padding: 0; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <?php if (! ($pourPdf ?? false)): ?>
        <div class="actions">
            <a href="<?php echo e(route('versement.index', $inscription)); ?>">Retour</a>
            <a class="primary" href="<?php echo e(route('versement.recu.pdf', $versement)); ?>">Télécharger le PDF</a>
            <button type="button" onclick="window.print()">Imprimer</button>
        </div>
    <?php endif; ?>

    <div class="sheet">
        <table class="header">
            <tr>
                <?php if(file_exists(public_path('assets/VAG_Logo.png'))): ?>
                    <td style="width:80px">
                        <img class="logo" src="data:image/png;base64,<?php echo e(base64_encode(file_get_contents(public_path('assets/VAG_Logo.png')))); ?>" alt="Logo">
                    </td>
                <?php endif; ?>
                <td>
                    <div class="org">Votre Atelier Gastronomique</div>
                    <div class="slogan">La formation, notre passion !</div>
                </td>
                <td class="title">REÇU DE VERSEMENT</td>
            </tr>
        </table>

        <table class="info">
            <tr>
                <td>
                    <div class="label">Apprenant</div>
                    <div class="value"><?php echo e($apprenant->nom); ?> <?php echo e($apprenant->prenoms); ?></div>
                    <div class="muted">Matricule : <?php echo e($apprenant->matricule); ?></div>
                    <?php if($apprenant->telephone): ?><div class="muted">Téléphone : <?php echo e($apprenant->telephone); ?></div><?php endif; ?>
                </td>
                <td style="text-align:right">
                    <div class="label">Reçu n°</div>
                    <div class="value"><?php echo e($versement->reference); ?></div>
                    <div class="muted"><?php echo e($versement->date_paiement->format('d/m/Y à H:i')); ?></div>
                    <div class="muted">Cycle <?php echo e($versement->cycle); ?> · Versement n°<?php echo e($versement->numero); ?></div>
                    <div class="muted">Mode : <?php echo e($versement->mode_paiement->label()); ?></div>
                    <?php if($versement->reference_transaction): ?><div class="muted">Réf. transaction : <?php echo e($versement->reference_transaction); ?></div><?php endif; ?>
                </td>
            </tr>
        </table>

        <div class="section">Historique des versements validés</div>
        <table class="history">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Référence</th>
                    <th>Cycle / N°</th>
                    <th>Mode</th>
                    <th class="right">Montant</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $versementsValides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $historique): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="<?php echo e($historique->id_versement === $versement->id_versement ? 'current' : ''); ?>">
                        <td><?php echo e($historique->date_paiement?->format('d/m/Y H:i') ?? '—'); ?></td>
                        <td><?php echo e($historique->reference); ?><?php if($historique->id_versement === $versement->id_versement): ?> (actuel)<?php endif; ?></td>
                        <td><?php echo e($historique->cycle); ?> / <?php echo e($historique->numero); ?></td>
                        <td><?php echo e($historique->mode_paiement->label()); ?></td>
                        <td class="right"><?php echo e(number_format((int) $historique->montant, 0, ',', ' ')); ?> FCFA</td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="5">Aucun versement validé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <table class="totals">
            <tr><td>Montant total de l'inscription</td><td class="right"><?php echo e(number_format($totalInscription, 0, ',', ' ')); ?> FCFA</td></tr>
            <tr><td>Montant payé à l'instant</td><td class="right"><?php echo e(number_format($montantVersementActuel, 0, ',', ' ')); ?> FCFA</td></tr>
            <tr><td>Total payé</td><td class="right"><?php echo e(number_format($totalPaye, 0, ',', ' ')); ?> FCFA</td></tr>
            <tr class="balance"><td>RESTE À PAYER</td><td class="right"><?php echo e(number_format($reste, 0, ',', ' ')); ?> FCFA</td></tr>
        </table>

        <table class="footer">
            <tr>
                <td>
                    <strong>Merci pour votre confiance !</strong>
                    <div class="muted">Conservez ce reçu comme preuve de paiement.</div>
                </td>
                <td class="sign"><div>Administration / Comptabilité</div></td>
            </tr>
        </table>
    </div>
</body>
</html><?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/versement/recu.blade.php ENDPATH**/ ?>