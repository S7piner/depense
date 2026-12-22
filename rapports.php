<?php
/**
 * Rapports statistiques et analyses avancées
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$pageTitle = 'Rapports & Statistiques';
$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();

// Sélection du mois et de l'année
$selectedMois = isset($_GET['mois']) ? (int)$_GET['mois'] : (int)date('n');
$selectedAnnee = isset($_GET['annee']) ? (int)$_GET['annee'] : (int)date('Y');

$firstDay = sprintf('%04d-%02d-01', $selectedAnnee, $selectedMois);
$lastDay = date('Y-m-t', strtotime($firstDay));
$daysInMonth = (int)date('t', strtotime($firstDay));

// 1. Total Dépenses du mois
$stmtDep = $db->prepare("
    SELECT COALESCE(SUM(montant), 0) as total, 
           COUNT(*) as nb_trans, 
           COALESCE(MAX(montant), 0) as max_depense 
    FROM depenses 
    WHERE user_id = ? AND date_depense BETWEEN ? AND ?
");
$stmtDep->execute([$userId, $firstDay, $lastDay]);
$depData = $stmtDep->fetch();
$totalDep = (float)$depData['total'];
$nbDep = (int)$depData['nb_trans'];
$maxDep = (float)$depData['max_depense'];
$moyenneJour = $daysInMonth > 0 ? ($totalDep / $daysInMonth) : 0;

// 2. Total Revenus du mois
$stmtRev = $db->prepare("
    SELECT COALESCE(SUM(montant), 0) as total, 
           COUNT(*) as nb_trans 
    FROM revenus 
    WHERE user_id = ? AND date_revenu BETWEEN ? AND ?
");
$stmtRev->execute([$userId, $firstDay, $lastDay]);
$revData = $stmtRev->fetch();
$totalRev = (float)$revData['total'];
$nbRev = (int)$revData['nb_trans'];

$soldeNet = $totalRev - $totalDep;
$tauxEpargne = $totalRev > 0 ? round(($soldeNet / $totalRev) * 100, 1) : 0;

// 3. Répartition par catégorie pour le mois sélectionné
$stmtCat = $db->prepare("
    SELECT COALESCE(c.nom, 'Autres') as nom, 
           COALESCE(c.icone, '🏷️') as icone, 
           COALESCE(c.couleur, '#6c757d') as couleur, 
           SUM(d.montant) as total, 
           COUNT(d.id) as nb_depenses 
    FROM depenses d 
    LEFT JOIN categories c ON d.categorie_id = c.id 
    WHERE d.user_id = ? AND d.date_depense BETWEEN ? AND ? 
    GROUP BY c.id, c.nom, c.icone, c.couleur 
    ORDER BY total DESC
");
$stmtCat->execute([$userId, $firstDay, $lastDay]);
$catStats = $stmtCat->fetchAll();

// Données pour le graphique Camembert des Catégories
$chartCatLabels = [];
$chartCatData = [];
$chartCatColors = [];

foreach ($catStats as $cs) {
    $chartCatLabels[] = $cs['icone'] . ' ' . $cs['nom'];
    $chartCatData[] = (float)$cs['total'];
    $chartCatColors[] = $cs['couleur'];
}

// 4. Évolution des dépenses jour par jour dans le mois
$dailySpending = array_fill(1, $daysInMonth, 0);
$stmtDaily = $db->prepare("
    SELECT DAY(date_depense) as jour, SUM(montant) as total 
    FROM depenses 
    WHERE user_id = ? AND date_depense BETWEEN ? AND ? 
    GROUP BY DAY(date_depense)
");
$stmtDaily->execute([$userId, $firstDay, $lastDay]);
$dailyResults = $stmtDaily->fetchAll();

foreach ($dailyResults as $dr) {
    $j = (int)$dr['jour'];
    if (isset($dailySpending[$j])) {
        $dailySpending[$j] = (float)$dr['total'];
    }
}

$chartDailyLabels = [];
foreach (array_keys($dailySpending) as $dayNum) {
    $chartDailyLabels[] = $dayNum . ' ' . substr(date('M', strtotime($firstDay)), 0, 3);
}
$chartDailyData = array_values($dailySpending);

$moisNoms = [
    1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
    5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
    9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Titre et Sélecteur -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Analyser</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-bar-chart-fill text-info me-2"></i>Rapports & Analyses Financières</h3>
        <p class="text-muted mb-0">Analyse détaillée de votre comportement financier pour <?= $moisNoms[$selectedMois] ?> <?= $selectedAnnee ?></p>
    </div>

    <!-- Sélecteur de Mois/Année -->
    <form action="rapports.php" method="GET" class="d-flex align-items-center gap-2">
        <select name="mois" class="form-select form-select-sm fw-bold">
            <?php foreach ($moisNoms as $num => $nom): ?>
                <option value="<?= $num ?>" <?= $selectedMois === $num ? 'selected' : '' ?>><?= $nom ?></option>
            <?php endforeach; ?>
        </select>
        <select name="annee" class="form-select form-select-sm fw-bold">
            <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                <option value="<?= $y ?>" <?= $selectedAnnee === $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm px-3">Analyser</button>
        <a href="rapport_pdf.php?mois=<?= $selectedMois ?>&annee=<?= $selectedAnnee ?>" class="btn btn-outline-dark btn-sm fw-bold" target="_blank" title="Imprimer ou enregistrer en PDF">
            <i class="bi bi-printer me-1"></i> Bilan PDF
        </a>
    </form>
</div>

<!-- Synthèse KPIs du Mois -->
<div class="row g-3 mb-4">
    <!-- Revenus -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-revenus shadow-sm">
            <i class="bi bi-arrow-up-circle stat-icon"></i>
            <div class="stat-label">Revenus du mois</div>
            <div class="stat-value"><?= format_money($totalRev, $devise) ?></div>
            <div class="stat-sub"><?= $nbRev ?> encaissement(s)</div>
        </div>
    </div>

    <!-- Dépenses -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-depenses shadow-sm">
            <i class="bi bi-arrow-down-circle stat-icon"></i>
            <div class="stat-label">Dépenses du mois</div>
            <div class="stat-value"><?= format_money($totalDep, $devise) ?></div>
            <div class="stat-sub"><?= $nbDep ?> dépense(s)</div>
        </div>
    </div>

    <!-- Solde Net / Épargne -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card <?= $soldeNet >= 0 ? 'bg-epargne' : 'bg-depenses' ?> shadow-sm">
            <i class="bi bi-piggy-bank stat-icon"></i>
            <div class="stat-label">Bilan Net du mois</div>
            <div class="stat-value"><?= ($soldeNet >= 0 ? '+' : '') . format_money($soldeNet, $devise) ?></div>
            <div class="stat-sub">
                <?php if ($totalRev > 0): ?>
                    Taux d'épargne : <?= $tauxEpargne ?>%
                <?php else: ?>
                    Solde mensuel net
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Moyenne par jour -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-solde shadow-sm">
            <i class="bi bi-speedometer2 stat-icon"></i>
            <div class="stat-label">Moyenne par jour</div>
            <div class="stat-value"><?= format_money($moyenneJour, $devise) ?></div>
            <div class="stat-sub">Sur <?= $daysInMonth ?> jours</div>
        </div>
    </div>
</div>

<!-- Graphiques Principaux -->
<div class="row g-4 mb-4">
    <!-- Évolution journalière (Line/Bar Chart) -->
    <div class="col-lg-8">
        <div class="card h-100 shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-graph-up-arrow text-primary me-2"></i>Dépenses journalières en <?= $moisNoms[$selectedMois] ?></h6>
            </div>
            <div class="card-body">
                <div style="height: 320px; position: relative;">
                    <canvas id="monthlyDailyChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Répartition par catégorie (Donut) -->
    <div class="col-lg-4">
        <div class="card h-100 shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart-fill text-warning me-2"></i>Répartition du budget</h6>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <?php if (!empty($chartCatData)): ?>
                    <div style="width: 100%; max-height: 280px; position: relative;">
                        <canvas id="reportCategoryChart"></canvas>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-pie-chart fs-1 opacity-25 d-block mb-2"></i>
                        <p class="mb-0">Aucune dépense pour ce mois.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Top Catégories et Tableau Détaillé -->
<div class="row g-4 mb-4">
    <!-- Podium / Top 3 -->
    <div class="col-lg-4">
        <div class="card h-100 shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Top Postes de Dépenses</h6>
            </div>
            <div class="card-body p-3">
                <?php if (!empty($catStats)): ?>
                    <?php 
                    $medals = ['🥇', '🥈', '🥉'];
                    foreach (array_slice($catStats, 0, 3) as $idx => $top): 
                        $pct = $totalDep > 0 ? round(($top['total'] / $totalDep) * 100, 1) : 0;
                    ?>
                        <div class="p-3 mb-3 border rounded-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fs-4"><?= $medals[$idx] ?? '🎖️' ?></span>
                                    <div>
                                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($top['icone'] . ' ' . $top['nom']) ?></h6>
                                        <small class="text-muted"><?= $top['nb_depenses'] ?> opération(s)</small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-danger"><?= format_money($top['total'], $devise) ?></div>
                                    <small class="badge bg-secondary"><?= $pct ?>% du total</small>
                                </div>
                            </div>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar" style="width: <?= $pct ?>%; background-color: <?= htmlspecialchars($top['couleur'] ?? '#13664A') ?>;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center py-4 mb-0">Aucune donnée disponible pour ce mois.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tableau détaillé des dépenses par catégorie -->
    <div class="col-lg-8">
        <div class="card h-100 shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-table text-secondary me-2"></i>Détail par catégorie</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Catégorie</th>
                                <th class="text-center">Nombre</th>
                                <th class="text-end">Montant Total</th>
                                <th class="text-end">Part dans le Budget</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($catStats)): ?>
                                <?php foreach ($catStats as $cs): 
                                    $pct = $totalDep > 0 ? round(($cs['total'] / $totalDep) * 100, 1) : 0;
                                ?>
                                    <tr>
                                        <td>
                                            <span class="category-badge" style="background-color: <?= htmlspecialchars($cs['couleur']) ?>22; color: <?= htmlspecialchars($cs['couleur']) ?>;">
                                                <?= htmlspecialchars($cs['icone']) ?> <?= htmlspecialchars($cs['nom']) ?>
                                            </span>
                                        </td>
                                        <td class="text-center text-muted fw-medium"><?= $cs['nb_depenses'] ?></td>
                                        <td class="text-end fw-bold text-danger"><?= format_money($cs['total'], $devise) ?></td>
                                        <td class="text-end">
                                            <div class="d-flex align-items-center justify-content-end gap-2">
                                                <span class="fw-medium small"><?= $pct ?>%</span>
                                                <div class="progress flex-grow-0" style="width: 60px; height: 6px;">
                                                    <div class="progress-bar" style="width: <?= $pct ?>%; background-color: <?= htmlspecialchars($cs['couleur']) ?>;"></div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Aucune dépense enregistrée ce mois-ci.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Graphique Donut Catégories
    const catCanvas = document.getElementById('reportCategoryChart');
    if (catCanvas) {
        new Chart(catCanvas, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($chartCatLabels) ?>,
                datasets: [{
                    data: <?= json_encode($chartCatData) ?>,
                    backgroundColor: <?= json_encode($chartCatColors) ?>,
                    borderWidth: 2,
                    borderColor: MB.color('--surface')
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, font: { size: 10 } }
                    }
                },
                cutout: '65%'
            }
        });
    }

    // 2. Graphique Dépenses par jour du mois (Line/Bar)
    const dailyCanvas = document.getElementById('monthlyDailyChart');
    const this_data = <?= json_encode($chartDailyData) ?>;
    if (dailyCanvas) {
        new Chart(dailyCanvas, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartDailyLabels) ?>,
                datasets: [{
                    label: 'Dépenses journalières (<?= $devise ?>)',
                    data: this_data,
                    backgroundColor: MB.color('--expense'),
                    borderColor: MB.color('--expense'),
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: Math.max(...this_data) > 0 ? undefined : 10000,
                        ticks: {
                            precision: 0,
                            maxTicksLimit: 6,
                            callback: function(val) { return MB.formatMoney(val); }
                        },
                        grid: { color: MB.color('--line') }
                    },
                    x: {
                        grid: { display: false }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
