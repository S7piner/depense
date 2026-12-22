<?php
/**
 * Bilan Financier Officiel & Export PDF / Impression
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();

$selectedMois = isset($_GET['mois']) ? (int)$_GET['mois'] : (int)date('n');
$selectedAnnee = isset($_GET['annee']) ? (int)$_GET['annee'] : (int)date('Y');

$firstDay = sprintf('%04d-%02d-01', $selectedAnnee, $selectedMois);
$lastDay = date('Y-m-t', strtotime($firstDay));

// 1. Total Dépenses du mois
$stmtDep = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total, COUNT(*) as nb FROM depenses WHERE user_id = ? AND date_depense BETWEEN ? AND ?");
$stmtDep->execute([$userId, $firstDay, $lastDay]);
$depData = $stmtDep->fetch();
$totalDep = (float)$depData['total'];
$nbDep = (int)$depData['nb'];

// 2. Total Revenus du mois
$stmtRev = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total, COUNT(*) as nb FROM revenus WHERE user_id = ? AND date_revenu BETWEEN ? AND ?");
$stmtRev->execute([$userId, $firstDay, $lastDay]);
$revData = $stmtRev->fetch();
$totalRev = (float)$revData['total'];
$nbRev = (int)$revData['nb'];

$soldeNet = $totalRev - $totalDep;
$tauxEpargne = $totalRev > 0 ? round(($soldeNet / $totalRev) * 100, 1) : 0;

// 3. Répartition par catégorie
$stmtCat = $db->prepare("
    SELECT COALESCE(c.nom, 'Autres') as nom, COALESCE(c.icone, '🏷️') as icone, SUM(d.montant) as total, COUNT(d.id) as nb 
    FROM depenses d 
    LEFT JOIN categories c ON d.categorie_id = c.id 
    WHERE d.user_id = ? AND d.date_depense BETWEEN ? AND ? 
    GROUP BY c.id, c.nom, c.icone 
    ORDER BY total DESC
");
$stmtCat->execute([$userId, $firstDay, $lastDay]);
$catStats = $stmtCat->fetchAll();

// 4. Liste détaillée des transactions du mois
$stmtTrans = $db->prepare("
    (SELECT 'depense' as type_item, d.id, d.montant, d.description, d.date_depense as date_trans, d.moyen_paiement, c.nom as cat_nom, c.icone as cat_icone
     FROM depenses d 
     LEFT JOIN categories c ON d.categorie_id = c.id 
     WHERE d.user_id = ? AND d.date_depense BETWEEN ? AND ?)
    UNION ALL
    (SELECT 'revenu' as type_item, r.id, r.montant, r.source as description, r.date_revenu as date_trans, 'Revenu' as moyen_paiement, c.nom as cat_nom, c.icone as cat_icone
     FROM revenus r 
     LEFT JOIN categories c ON r.categorie_id = c.id 
     WHERE r.user_id = ? AND r.date_revenu BETWEEN ? AND ?)
    ORDER BY date_trans ASC, id ASC
");
$stmtTrans->execute([$userId, $firstDay, $lastDay, $userId, $firstDay, $lastDay]);
$transactions = $stmtTrans->fetchAll();

$moisNoms = [
    1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
    5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
    9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bilan_Financier_<?= $moisNoms[$selectedMois] ?>_<?= $selectedAnnee ?>_<?= htmlspecialchars($currentUser['nom']) ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            padding: 2rem 0;
        }

        .report-paper {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            padding: 3rem;
            max-width: 900px;
            margin: 0 auto;
        }

        .report-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 1.5rem;
            margin-bottom: 2rem;
        }

        .kpi-box {
            border-radius: 12px;
            padding: 1.25rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .report-paper {
                box-shadow: none;
                border: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

<!-- Barre d'action fixe en haut (masquée à l'impression) -->
<div class="container mb-4 no-print" style="max-width: 900px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center bg-white p-3 rounded-4 shadow-sm border">
        <a href="rapports.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Retour aux rapports
        </a>
        <div class="d-flex align-items-center gap-2">
            <form action="rapport_pdf.php" method="GET" class="d-flex align-items-center gap-2">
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
                <button type="submit" class="btn btn-dark btn-sm">Afficher</button>
            </form>
            <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Imprimer / PDF
            </button>
        </div>
    </div>
</div>

<!-- Feuille de Bilan Financier -->
<div class="report-paper">
    <!-- En-tête -->
    <div class="report-header d-flex justify-content-between align-items-start">
        <div>
            <h2 class="fw-bold mb-1 text-dark">
                <i class="bi bi-wallet2 text-primary me-2"></i>Mon<span class="text-primary">Budget</span>
            </h2>
            <p class="text-muted mb-0 small">Bilan Financier Mensuel Officiel</p>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-dark mb-0"><?= $moisNoms[$selectedMois] ?> <?= $selectedAnnee ?></h4>
            <small class="text-muted">Généré le <?= date('d/m/Y à H:i') ?></small>
        </div>
    </div>

    <!-- Infos Utilisateur -->
    <div class="row g-3 mb-4 pb-3 border-bottom">
        <div class="col-6">
            <small class="text-muted text-uppercase fw-bold d-block">Titulaire du compte :</small>
            <strong class="fs-6"><?= htmlspecialchars(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? '')) ?></strong>
            <div class="small text-muted"><?= htmlspecialchars($currentUser['email']) ?></div>
        </div>
        <div class="col-6 text-end">
            <small class="text-muted text-uppercase fw-bold d-block">Devise de compte :</small>
            <strong class="fs-6"><?= htmlspecialchars($devise) ?></strong>
        </div>
    </div>

    <!-- Synthèse Chiffrée -->
    <h6 class="fw-bold text-uppercase text-muted small mb-3">1. Synthèse Financière du Mois</h6>
    <div class="row g-3 mb-4">
        <div class="col-3">
            <div class="kpi-box text-center">
                <small class="text-muted d-block">Total Revenus</small>
                <strong class="fs-5 text-success">+<?= format_money($totalRev, $devise) ?></strong>
                <div class="small text-muted"><?= $nbRev ?> rentrée(s)</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-box text-center">
                <small class="text-muted d-block">Total Dépenses</small>
                <strong class="fs-5 text-danger">-<?= format_money($totalDep, $devise) ?></strong>
                <div class="small text-muted"><?= $nbDep ?> sortie(s)</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-box text-center">
                <small class="text-muted d-block">Bilan Net</small>
                <strong class="fs-5 <?= $soldeNet >= 0 ? 'text-primary' : 'text-danger' ?>">
                    <?= ($soldeNet >= 0 ? '+' : '') . format_money($soldeNet, $devise) ?>
                </strong>
                <div class="small text-muted">Épargne générée</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-box text-center">
                <small class="text-muted d-block">Taux d'Épargne</small>
                <strong class="fs-5 text-dark"><?= $tauxEpargne ?>%</strong>
                <div class="small text-muted">du revenu conservé</div>
            </div>
        </div>
    </div>

    <!-- Répartition par Catégorie -->
    <h6 class="fw-bold text-uppercase text-muted small mb-3">2. Répartition des Dépenses par Catégorie</h6>
    <div class="table-responsive mb-4">
        <table class="table table-bordered table-sm mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Catégorie</th>
                    <th class="text-center">Nombre d'achats</th>
                    <th class="text-end">Montant</th>
                    <th class="text-end">% du Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($catStats)): ?>
                    <?php foreach ($catStats as $cs): 
                        $pct = $totalDep > 0 ? round(($cs['total'] / $totalDep) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($cs['icone'] . ' ' . $cs['nom']) ?></td>
                            <td class="text-center"><?= $cs['nb'] ?></td>
                            <td class="text-end fw-bold text-danger"><?= format_money($cs['total'], $devise) ?></td>
                            <td class="text-end"><?= $pct ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center py-2 text-muted">Aucune dépense enregistrée pour ce mois.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Registre détaillé des transactions -->
    <h6 class="fw-bold text-uppercase text-muted small mb-3">3. Journal Chronologique des Transactions</h6>
    <div class="table-responsive mb-4">
        <table class="table table-striped table-sm mb-0 small">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Catégorie</th>
                    <th>Description</th>
                    <th>Paiement</th>
                    <th class="text-end">Montant</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($transactions)): ?>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($t['date_trans'])) ?></td>
                            <td><?= $t['type_item'] === 'depense' ? 'Dépense' : 'Revenu' ?></td>
                            <td><?= htmlspecialchars(($t['cat_icone'] ?? '🏷️') . ' ' . ($t['cat_nom'] ?? 'Autre')) ?></td>
                            <td><?= htmlspecialchars($t['description']) ?></td>
                            <td><?= htmlspecialchars($t['moyen_paiement']) ?></td>
                            <td class="text-end fw-bold <?= $t['type_item'] === 'depense' ? 'text-danger' : 'text-success' ?>">
                                <?= $t['type_item'] === 'depense' ? '-' : '+' ?><?= format_money($t['montant'], $devise) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-2 text-muted">Aucun mouvement financier enregistré pour ce mois.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Footer Rapport -->
    <div class="pt-4 border-top text-center text-muted small">
        <p class="mb-0">Document généré automatiquement par l'application <strong>MonBudget</strong>. Conservez ce bilan pour votre comptabilité personnelle.</p>
    </div>
</div>

</body>
</html>
