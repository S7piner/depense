<?php
/**
 * Tableau de bord principal (Dashboard)
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$pageTitle = 'Tableau de bord';
$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();

// 1. Récupération du résumé financier et conseils intelligents
$stats = get_user_financial_summary($userId);
$insights = get_smart_insights($userId);

// 2. Alertes de budget pour le mois en cours
$budgetAlerts = get_user_budget_alerts($userId);
$activeAlerts = array_filter($budgetAlerts, fn($b) => $b['status'] === 'danger' || $b['status'] === 'warning');

// 3. Dépenses d'aujourd'hui
$stmtToday = $db->prepare("
    SELECT d.*, c.nom as cat_nom, c.icone as cat_icone, c.couleur as cat_couleur 
    FROM depenses d 
    LEFT JOIN categories c ON d.categorie_id = c.id 
    WHERE d.user_id = ? AND d.date_depense = CURDATE() 
    ORDER BY d.id DESC
");
$stmtToday->execute([$userId]);
$todayExpenses = $stmtToday->fetchAll();

// 4. Répartition des dépenses par catégorie pour le mois en cours (Donut Chart)
$firstDayMonth = date('Y-m-01');
$lastDayMonth = date('Y-m-t');

$stmtCat = $db->prepare("
    SELECT COALESCE(c.nom, 'Non classé') as nom, 
           COALESCE(c.icone, '🏷️') as icone, 
           COALESCE(c.couleur, '#6c757d') as couleur, 
           SUM(d.montant) as total 
    FROM depenses d 
    LEFT JOIN categories c ON d.categorie_id = c.id 
    WHERE d.user_id = ? AND d.date_depense BETWEEN ? AND ? 
    GROUP BY c.id, c.nom, c.icone, c.couleur 
    ORDER BY total DESC
");
$stmtCat->execute([$userId, $firstDayMonth, $lastDayMonth]);
$catStats = $stmtCat->fetchAll();

$chartCatLabels = [];
$chartCatData = [];
$chartCatColors = [];

foreach ($catStats as $cs) {
    $chartCatLabels[] = $cs['icone'] . ' ' . $cs['nom'];
    $chartCatData[] = (float)$cs['total'];
    $chartCatColors[] = $cs['couleur'];
}

// 5. Évolution des dépenses sur les 7 derniers jours (Bar Chart)
$last7Days = [];
$chart7DaysLabels = [];
$chart7DaysData = [];

for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $last7Days[$d] = 0;
    $chart7DaysLabels[] = format_date_fr($d);
}

$stmt7Days = $db->prepare("
    SELECT date_depense, SUM(montant) as total 
    FROM depenses 
    WHERE user_id = ? AND date_depense >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) 
    GROUP BY date_depense
");
$stmt7Days->execute([$userId]);
$results7Days = $stmt7Days->fetchAll();

foreach ($results7Days as $r) {
    if (isset($last7Days[$r['date_depense']])) {
        $last7Days[$r['date_depense']] = (float)$r['total'];
    }
}
$chart7DaysData = array_values($last7Days);

// 6. Dernières transactions récentes (Dépenses & Revenus combinés)
$stmtRecent = $db->prepare("
    (SELECT 'depense' as type_item, d.id, d.montant, d.description, d.date_depense as date_trans, d.moyen_paiement, 
            c.nom as cat_nom, c.icone as cat_icone, c.couleur as cat_couleur, d.created_at
     FROM depenses d 
     LEFT JOIN categories c ON d.categorie_id = c.id 
     WHERE d.user_id = ?)
    UNION ALL
    (SELECT 'revenu' as type_item, r.id, r.montant, r.source as description, r.date_revenu as date_trans, 'Revenu' as moyen_paiement, 
            c.nom as cat_nom, c.icone as cat_icone, c.couleur as cat_couleur, r.created_at
     FROM revenus r 
     LEFT JOIN categories c ON r.categorie_id = c.id 
     WHERE r.user_id = ?)
    ORDER BY date_trans DESC, created_at DESC
    LIMIT 6
");
$stmtRecent->execute([$userId, $userId]);
$recentTransactions = $stmtRecent->fetchAll();

require_once __DIR__ . '/includes/header.php';

$moisLong = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$moisCourant = $moisLong[(int)date('n')] . ' ' . date('Y');
$ratioDepense = $stats['revenus_month'] > 0 ? round($stats['depenses_month'] / $stats['revenus_month'] * 100) : ($stats['depenses_month'] > 0 ? 100 : 0);
$soldeNegatif = $stats['solde_disponible'] < 0;
$soldeChiffre = number_format((float)$stats['solde_disponible'], 0, ',', ' ');
?>

<!-- En-tête -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Mois de <?= $moisCourant ?></div>
        <h3>Tableau de bord</h3>
        <p class="mb-0">Votre situation financière, en temps réel.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="ajouter_depense.php" class="btn btn-outline-danger"><i class="bi bi-dash-lg me-1"></i>Dépense</a>
        <a href="ajouter_revenu.php" class="btn btn-outline-success"><i class="bi bi-plus-lg me-1"></i>Revenu</a>
        <a href="rapport_pdf.php" class="btn btn-outline-secondary" title="Imprimer ou télécharger le bilan du mois"><i class="bi bi-printer me-1"></i>Bilan PDF</a>
    </div>
</div>

<!-- Alertes budgets -->
<?php if (!empty($activeAlerts)): ?>
    <div class="mb-4">
        <?php foreach ($activeAlerts as $alert): $isDanger = $alert['status'] === 'danger'; ?>
            <div class="budget-alert <?= $isDanger ? 'is-danger' : 'is-warning' ?>">
                <span class="ico"><i class="bi <?= $isDanger ? 'bi-exclamation-octagon-fill' : 'bi-exclamation-triangle-fill' ?>"></i></span>
                <div class="body">
                    <strong><?= $isDanger ? 'Budget dépassé' : 'Budget presque atteint' ?> · <?= htmlspecialchars($alert['categorie_icone'] . ' ' . $alert['categorie_nom']) ?></strong>
                    <?= format_money($alert['depense'], $devise) ?> dépensés sur <?= format_money($alert['budget'], $devise) ?> (<?= $alert['pourcentage'] ?> %).
                    <?= $isDanger ? 'Dépassement de ' . format_money(abs($alert['reste']), $devise) . '.' : 'Il reste ' . format_money($alert['reste'], $devise) . '.' ?>
                    <div class="mini-track"><span style="width: <?= min(100, (float)$alert['pourcentage']) ?>%"></span></div>
                </div>
                <a href="budgets.php" class="btn btn-sm btn-light flex-shrink-0">Voir</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Portefeuille + aujourd'hui -->
<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <section class="wallet-card" aria-label="Solde disponible">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                <div class="label">Solde disponible</div>
                <span class="chip">
                    <i class="bi bi-wallet2"></i>
                    <?= $stats['argent_depart'] > 0 ? 'Départ : ' . format_money($stats['argent_depart'], $devise) : 'Revenus nets cumulés' ?>
                </span>
            </div>
            <div class="balance <?= $soldeNegatif ? 'is-negative' : '' ?>"><?= $soldeChiffre ?><span class="cur"><?= htmlspecialchars($devise) ?></span></div>
            <div class="sub">
                <?php if ($stats['solde_month'] >= 0): ?>
                    Vous avez mis de côté <strong class="text-white"><?= format_money($stats['solde_month'], $devise) ?></strong> ce mois-ci.
                <?php else: ?>
                    Ce mois-ci, vos dépenses dépassent vos revenus de <strong class="text-white"><?= format_money(abs($stats['solde_month']), $devise) ?></strong>.
                <?php endif; ?>
            </div>

            <div class="wallet-flows">
                <div class="wallet-flow">
                    <div class="k"><i class="bi bi-arrow-up-right"></i>Revenus du mois</div>
                    <div class="v in"><?= $stats['revenus_month'] > 0 ? '+' : '' ?><?= format_money($stats['revenus_month'], $devise) ?></div>
                </div>
                <div class="wallet-flow">
                    <div class="k"><i class="bi bi-arrow-down-left"></i>Dépenses du mois</div>
                    <div class="v out"><?= $stats['depenses_month'] > 0 ? '−' : '' ?><?= format_money($stats['depenses_month'], $devise) ?></div>
                </div>
                <div class="wallet-flow">
                    <div class="k"><i class="bi bi-piggy-bank"></i>Épargne du mois</div>
                    <div class="v"><?= format_money($stats['solde_month'], $devise) ?></div>
                </div>
            </div>

            <div class="wallet-meter">
                <div class="track"><div class="fill <?= $ratioDepense > 100 ? 'over' : '' ?>" style="width: <?= min(100, $ratioDepense) ?>%"></div></div>
                <div class="legend">
                    <span><?= $ratioDepense ?> % des revenus du mois dépensés</span>
                    <span><?= $stats['nb_depenses_month'] ?> opération(s)</span>
                </div>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <div class="card h-100 period-card">
            <div class="card-header-clean">
                <h6><i class="bi bi-sun me-2"></i>Aujourd'hui</h6>
                <span class="pill"><?= $stats['nb_depenses_today'] ?> dépense(s)</span>
            </div>
            <div class="card-body pt-3">
                <div class="amount text-danger mb-2"><?= format_money($stats['depenses_today'], $devise) ?></div>
                <?php if (!empty($todayExpenses)): ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach (array_slice($todayExpenses, 0, 4) as $td): ?>
                            <li class="d-flex justify-content-between align-items-center py-2 border-top gap-2">
                                <span class="text-truncate small fw-semibold"><?= $td['cat_icone'] ?? '🏷️' ?> <?= htmlspecialchars($td['description']) ?></span>
                                <span class="amount-expense small">−<?= format_money($td['montant'], $devise) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (count($todayExpenses) > 4): ?>
                        <a href="depenses.php?periode=today" class="small fw-bold text-decoration-none d-inline-block mt-2">Voir les <?= count($todayExpenses) ?> dépenses →</a>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted small mb-3">Aucune dépense aujourd'hui. Une sortie d'argent ? Notez-la tout de suite.</p>
                    <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#quickExpenseModal">
                        <i class="bi bi-lightning-charge-fill me-1"></i>Dépense rapide
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tuiles -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="depenses.php?periode=week" class="stat-tile tone-out">
            <span class="ico"><i class="bi bi-calendar-week"></i></span>
            <div class="k">Cette semaine</div>
            <div class="v"><?= format_money($stats['depenses_week'], $devise) ?></div>
            <div class="s"><?= $stats['nb_depenses_week'] ?> dépense(s) depuis lundi</div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="rapports.php" class="stat-tile tone-gold">
            <span class="ico"><i class="bi bi-calendar3"></i></span>
            <div class="k">Ce mois-ci</div>
            <div class="v"><?= format_money($stats['depenses_month'], $devise) ?></div>
            <div class="s">Rapport complet →</div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="revenus.php" class="stat-tile tone-in">
            <span class="ico"><i class="bi bi-arrow-up-right"></i></span>
            <div class="k">Revenus cumulés</div>
            <div class="v"><?= format_money($stats['total_revenus'], $devise) ?></div>
            <div class="s">Depuis l'ouverture du compte</div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="historique.php" class="stat-tile tone-save">
            <span class="ico"><i class="bi bi-arrow-down-left"></i></span>
            <div class="k">Dépenses cumulées</div>
            <div class="v"><?= format_money($stats['total_depenses'], $devise) ?></div>
            <div class="s">Depuis l'ouverture du compte</div>
        </a>
    </div>
</div>

<!-- Conseils -->
<?php if (!empty($insights)): ?>
<div class="card mb-4">
    <div class="card-header-clean">
        <h6><i class="bi bi-lightbulb me-2"></i>Ce que disent vos chiffres</h6>
    </div>
    <div class="card-body">
        <div class="row g-2">
            <?php foreach ($insights as $ins): ?>
                <div class="col-md-6">
                    <div class="insight">
                        <span class="ico"><i class="bi <?= $ins['icone'] ?> text-<?= $ins['type'] ?>"></i></span>
                        <div>
                            <strong><?= htmlspecialchars($ins['titre']) ?></strong>
                            <span><?= htmlspecialchars($ins['texte']) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Graphiques -->
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header-clean">
                <h6><i class="bi bi-pie-chart me-2"></i>Où part l'argent ce mois-ci</h6>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <?php if (!empty($chartCatData)): ?>
                    <div style="width: 100%; height: 290px; position: relative;">
                        <canvas id="categoryChart" aria-label="Dépenses par catégorie"></canvas>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="ico"><i class="bi bi-pie-chart"></i></span>
                        <p class="mb-0 small">Aucune dépense ce mois-ci.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header-clean">
                <h6><i class="bi bi-bar-chart me-2"></i>Les 7 derniers jours</h6>
                <span class="small text-muted">Total : <strong class="text-body"><?= format_money(array_sum($chart7DaysData), $devise) ?></strong></span>
            </div>
            <div class="card-body">
                <div style="width: 100%; height: 290px; position: relative;">
                    <canvas id="sevenDaysChart" aria-label="Dépenses des 7 derniers jours"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Transactions récentes -->
<div class="card mb-4">
    <div class="card-header-clean">
        <h6><i class="bi bi-journal-text me-2"></i>Derniers mouvements</h6>
        <a href="historique.php" class="btn btn-sm btn-light">Tout l'historique <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <?php if (!empty($recentTransactions)): ?>
        <ul class="ledger">
            <?php foreach ($recentTransactions as $t): $isExp = $t['type_item'] === 'depense'; ?>
                <li class="ledger-row">
                    <span class="ledger-ico" style="background: <?= htmlspecialchars($t['cat_couleur'] ?? '#6E756C') ?>1f">
                        <?= htmlspecialchars($t['cat_icone'] ?? ($isExp ? '🏷️' : '💰')) ?>
                        <span class="dir <?= $isExp ? 'out' : 'in' ?>"><i class="bi <?= $isExp ? 'bi-arrow-down' : 'bi-arrow-up' ?>"></i></span>
                    </span>
                    <div class="ledger-main">
                        <div class="t"><?= htmlspecialchars($t['description']) ?></div>
                        <div class="m">
                            <span><?= htmlspecialchars($t['cat_nom'] ?? ($isExp ? 'Autre' : 'Revenu')) ?></span>
                            <span><?= format_date_fr($t['date_trans']) ?></span>
                            <?php if ($isExp): ?><span><?= htmlspecialchars($t['moyen_paiement']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="ledger-amt">
                        <span class="a <?= $isExp ? 'out' : 'in' ?>"><?= $isExp ? '−' : '+' ?><?= format_money($t['montant'], $devise) ?></span>
                        <a href="<?= $isExp ? 'ajouter_depense.php' : 'ajouter_revenu.php' ?>?id=<?= $t['id'] ?>" class="ledger-edit" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil"></i></a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="empty-state">
            <span class="ico"><i class="bi bi-journal-plus"></i></span>
            <p class="mb-3">Aucun mouvement pour l'instant.</p>
            <div class="d-flex justify-content-center gap-2">
                <a href="ajouter_revenu.php" class="btn btn-success btn-sm">Ajouter un revenu</a>
                <a href="ajouter_depense.php" class="btn btn-danger btn-sm">Ajouter une dépense</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const devise = <?= json_encode($devise) ?>;

    const catCanvas = document.getElementById('categoryChart');
    if (catCanvas) {
        new Chart(catCanvas, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($chartCatLabels) ?>,
                datasets: [{
                    data: <?= json_encode($chartCatData) ?>,
                    backgroundColor: <?= json_encode($chartCatColors) ?>,
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: c => ' ' + MB.formatMoney(c.parsed, devise) } }
                }
            }
        });
    }

    const sevenCanvas = document.getElementById('sevenDaysChart');
    if (sevenCanvas) {
        const data = <?= json_encode($chart7DaysData) ?>;
        const expense = MB.color('--expense');
        const soft = MB.color('--line-strong');
        new Chart(sevenCanvas, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chart7DaysLabels) ?>,
                datasets: [{
                    label: 'Dépenses',
                    data: data,
                    backgroundColor: data.map((v, i) => i === data.length - 1 ? MB.color('--gold') : (v > 0 ? expense : soft)),
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: Math.max(...data) > 0 ? undefined : 10000,
                        ticks: { precision: 0, maxTicksLimit: 6, callback: v => MB.formatMoney(v) }
                    },
                    x: { grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: c => ' ' + MB.formatMoney(c.parsed.y, devise) } }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
