<?php
/**
 * Panneau gauche des pages d'authentification
 * Variables : $asideTitle (HTML), $asideText
 */
?>
<aside class="auth-aside">
    <a href="index.php" class="sidebar-brand p-0">
        <span class="brand-mark"><i class="bi bi-wallet2"></i></span>
        <span class="brand-name">Mon<em>Budget</em></span>
    </a>

    <div class="my-5">
        <h2 class="mb-3"><?= $asideTitle ?></h2>
        <p class="mb-0"><?= htmlspecialchars($asideText) ?></p>
        <ul class="auth-points">
            <li><i class="bi bi-lightning-charge-fill"></i><span>Une dépense notée en 3 secondes, depuis n'importe quelle page.</span></li>
            <li><i class="bi bi-bullseye"></i><span>Des budgets par catégorie qui vous préviennent avant le dépassement.</span></li>
            <li><i class="bi bi-piggy-bank-fill"></i><span>Des objectifs d'épargne pour voir vos projets avancer.</span></li>
        </ul>
    </div>

    <div class="receipt" aria-hidden="true">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small text-uppercase" style="letter-spacing:.1em">Ma journée</strong>
            <small class="text-muted"><?= date('d/m') ?></small>
        </div>
        <div class="r-row"><span>🍛 Déjeuner</span><span>−2 000</span></div>
        <div class="r-row"><span>🚕 Taxi-moto</span><span>−500</span></div>
        <div class="r-row"><span>📱 Crédit Mobile Money</span><span>−1 000</span></div>
        <div class="d-flex justify-content-between align-items-end pt-2">
            <small class="text-muted">Reste disponible</small>
            <span class="r-total" style="color:#13664A">91 500 <small style="font-size:.6em">FCFA</small></span>
        </div>
    </div>
</aside>
