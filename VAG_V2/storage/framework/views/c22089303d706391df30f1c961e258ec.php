
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reçu <?php echo e($versement->reference); ?> - Votre Atelier Gastronomique</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f3f5; color: #252525; font-family: Arial, Helvetica, sans-serif; }
        .actions { max-width: 900px; margin: 22px auto 12px; display: flex; justify-content: flex-end; gap: 10px; }
        .actions a, .actions button { border: 0; border-radius: 8px; padding: 11px 16px; font-size: 14px; text-decoration: none; cursor: pointer; }
        .back { background: #e2e8f0; color: #26364b; }
        .print { background: #d6ad42; color: #202020; font-weight: 700; }
        .sheet { max-width: 900px; margin: 0 auto 30px; background: white; box-shadow: 0 15px 45px #0002; }
        .hero { background: #242326; color: white; padding: 28px 42px 26px; border-bottom: 7px solid #d6ad42; }
        .brand { display: flex; align-items: center; gap: 20px; }
        .brand img { width: 116px; height: 116px; object-fit: contain; background: #fff; border-radius: 50%; }
        .brand-name { font-size: 25px; font-weight: 800; letter-spacing: 2px; line-height: 1.2; }
        .brand-sub { color: #d6ad42; font-size: 13px; font-weight: bold; letter-spacing: 3px; text-transform: uppercase; margin-top: 5px; }
        .brand-slogan { color: #ddd; font-size: 10px; letter-spacing: 2px; margin-top: 10px; }
        .receipt-tag { margin-top: 23px; display: inline-block; border: 1px solid #d6ad42; color: #d6ad42; padding: 8px 12px; letter-spacing: 2px; font-size: 12px; }
        .content { padding: 34px 42px 40px; }
        .topline { display: flex; justify-content: space-between; gap: 20px; align-items: flex-start; }
        h1 { margin: 0 0 6px; font-size: 28px; font-weight: 500; letter-spacing: 2px; }
        .muted { color: #727272; font-size: 12px; }
        .label { color: #777; font-size: 10px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
        .value { font-size: 14px; font-weight: 700; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 28px; }
        .details, .history { margin-top: 30px; width: 100%; border-collapse: collapse; }
        .details th, .history th { text-align: left; background: #29272b; color: #fff; padding: 12px; font-size: 11px; text-transform: uppercase; }
        .details td, .history td { padding: 12px; border-bottom: 1px solid #e7e7e7; font-size: 12px; }
        .history tbody tr:nth-child(even) { background: #f6f6f6; }
        .history .current { background: #fff4d3 !important; }
        .amount { text-align: right; white-space: nowrap; font-weight: 700; }
        .current-badge { display: inline-block; margin-left: 5px; padding: 3px 6px; border-radius: 4px; background: #f1d17b; color: #554111; font-size: 9px; font-weight: 700; }
        .section-title { margin: 30px 0 0; font-size: 14px; font-weight: 700; letter-spacing: .5px; }
        .totals { margin: 20px 0 0 auto; width: min(100%, 400px); border: 1px solid #e5e5e5; }
        .total-row { display: flex; justify-content: space-between; gap: 14px; padding: 11px 13px; font-size: 12px; border-bottom: 1px solid #eee; }
        .total-row.current { background: #fff7dc; }
        .total-row.balance { background: #29272b; color: white; font-weight: 800; font-size: 15px; }
        .total-row:last-child { border-bottom: 0; }
        .note { margin-top: 30px; padding: 15px; border-left: 4px solid #d6ad42; background: #f7f7f7; font-size: 12px; line-height: 1.6; }
        .footer { margin-top: 38px; display: flex; justify-content: space-between; align-items: end; gap: 20px; }
        .thanks { font-weight: 700; font-size: 16px; }
        .signature { text-align: right; min-width: 190px; }
        .signature-line { border-top: 1px solid #555; margin-top: 42px; padding-top: 8px; font-size: 11px; color: #666; }
        @media print {
            body { background: #fff; }
            .actions { display: none !important; }
            .sheet { max-width: none; width: 100%; margin: 0; box-shadow: none; }
            .history thead { display: table-header-group; }
            tr { break-inside: avoid; }
            @page { size: A4; margin: 12mm; }
        }
        @media (max-width: 650px) {
            .hero, .content { padding: 22px; }
            .brand img { width: 86px; height: 86px; }
            .brand-name { font-size: 18px; }
            .topline, .footer { flex-direction: column; }
            .grid { grid-template-columns: 1fr; gap: 18px; }
            .signature { text-align: left; }
            .history { display: block; overflow-x: auto; white-space: nowrap; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a class="back" href="<?php echo e(route('versement.index', $inscription)); ?>">Retour aux versements</a>
        <button class="print" type="button" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
    </div>
    <main class="sheet">
        <header class="hero">
            <div class="brand">
                <img src="<?php echo e(asset('assets/VAG_Logo.png')); ?>" alt="Logo Votre Atelier Gastronomique, CCAD et SAN-WIN">
                <div>
                    <div class="brand-name">VOTRE ATELIER<br>GASTRONOMIQUE</div>
                    <div class="brand-sub">Former · Produire · Innover</div>
                    <div class="brand-slogan">LA FORMATION, NOTRE PASSION !</div>
                </div>
            </div>
            <div class="receipt-tag">REÇU DE VERSEMENT</div>
        </header>
        <section class="content">
            <div class="topline">
                <div><h1>REÇU</h1><p class="muted">Confirmation d'encaissement et situation des paiements</p></div>
                <div style="text-align:right">
                    <div class="label">Référence du reçu</div><div class="value"><?php echo e($versement->reference); ?></div>
                    <div class="muted" style="margin-top:7px"><?php echo e($versement->date_paiement->format('d/m/Y à H:i')); ?></div>
                </div>
            </div>
            <div class="grid">
                <div>
                    <div class="label">Apprenant</div><div class="value"><?php echo e($apprenant->nom); ?> <?php echo e($apprenant->prenoms); ?></div>
                    <div class="muted">Matricule : <?php echo e($apprenant->matricule); ?></div>
                    <?php if($apprenant->telephone): ?><div class="muted">Téléphone : <?php echo e($apprenant->telephone); ?></div><?php endif; ?>
                </div>
                <div>
                    <div class="label">Versement encaissé</div><div class="value">Cycle <?php echo e($versement->cycle); ?> · Versement n°<?php echo e($versement->numero); ?></div>
                    <div class="muted">Mode : <?php echo e($versement->mode_paiement->label()); ?></div>
                    <?php if($versement->reference_transaction): ?><div class="muted">Réf. transaction : <?php echo e($versement->reference_transaction); ?></div><?php endif; ?>
                </div>
            </div>


            <h2 class="section-title">Historique de tous les versements validés</h2>
            <table class="history">
                <thead><tr><th>Date</th><th>Référence</th><th>Cycle / N°</th><th>Mode</th><th class="amount">Montant</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $versementsValides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $historique): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="<?php echo e($historique->id_versement === $versement->id_versement ? 'current' : ''); ?>">
                            <td><?php echo e($historique->date_paiement?->format('d/m/Y H:i') ?? '—'); ?></td>
                            <td><?php echo e($historique->reference); ?> <?php if($historique->id_versement === $versement->id_versement): ?><span class="current-badge">VERSEMENT ACTUEL</span><?php endif; ?></td>
                            <td><?php echo e($historique->cycle); ?> / <?php echo e($historique->numero); ?></td>
                            <td><?php echo e($historique->mode_paiement->label()); ?></td>
                            <td class="amount"><?php echo e(number_format((int)$historique->montant, 0, ',', ' ')); ?> FCFA</td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5">Aucun versement validé.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="totals">
                <div class="total-row"><span>Montant total de l'inscription</span><strong><?php echo e(number_format($totalInscription, 0, ',', ' ')); ?> FCFA</strong></div>
                <div class="total-row current"><span>Montant payé à l'instant</span><strong><?php echo e(number_format($montantVersementActuel, 0, ',', ' ')); ?> FCFA</strong></div>
                <div class="total-row"><span>Total payé (tous versements validés)</span><strong><?php echo e(number_format($totalPaye, 0, ',', ' ')); ?> FCFA</strong></div>
                <div class="total-row balance"><span>RESTE À PAYER</span><strong><?php echo e(number_format($reste, 0, ',', ' ')); ?> FCFA</strong></div>
            </div>
            <div class="note"><strong>Confirmation :</strong> Votre Atelier Gastronomique confirme avoir reçu le montant du versement actuel indiqué sur ce reçu. L'historique et les totaux ci-dessus concernent les versements validés pour cette inscription, incluant le versement actuel.</div>
            <div class="footer">
                <div><div class="thanks">Merci pour votre confiance !</div><p class="muted">Conservez ce reçu comme preuve de paiement.</p></div>
                <div class="signature"><div class="signature-line">Administration / Comptabilité</div></div>
            </div>
        </section>
    </main>
</body>
</html>
<?php /**PATH C:\Users\JUSTE SOMBO\Downloads\VAG_V2_recu_historique (3)\VAG\VAG_V2\resources\views/versement/recu.blade.php ENDPATH**/ ?>