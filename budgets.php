<?php
/**
 * Gestion des Budgets et Alertes par catégorie
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$pageTitle = 'Budgets & Alertes';
$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();

// Mois et Année sélectionnés (défaut : mois/année en cours)
$selectedMois = isset($_GET['mois']) ? (int)$_GET['mois'] : (int)date('n');
$selectedAnnee = isset($_GET['annee']) ? (int)$_GET['annee'] : (int)date('Y');

// Suppression d'un budget
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    $stmt = $db->prepare("DELETE FROM budgets WHERE id = ? AND user_id = ?");
    $stmt->execute([$deleteId, $userId]);
    
    set_flash('success', 'Budget supprimé avec succès.');
    header("Location: budgets.php?mois={$selectedMois}&annee={$selectedAnnee}");
    exit;
}

// Ajout ou mise à jour d'un budget (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $categorieId = (int)($_POST['categorie_id'] ?? 0);
    $montant = str_replace([' ', ','], ['', '.'], $_POST['montant'] ?? '0');
    $montant = is_numeric($montant) ? (float)$montant : 0.0;
    $postMois = (int)($_POST['mois'] ?? $selectedMois);
    $postAnnee = (int)($_POST['annee'] ?? $selectedAnnee);

    if ($categorieId <= 0 || $montant <= 0) {
        set_flash('danger', 'Veuillez sélectionner une catégorie valide et un montant supérieur à 0.');
    } else {
        // Insertion ou mise à jour si déjà existant
        $stmt = $db->prepare("
            INSERT INTO budgets (user_id, categorie_id, montant, mois, annee) 
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE montant = VALUES(montant)
        ");
        $stmt->execute([$userId, $categorieId, $montant, $postMois, $postAnnee]);
        
        set_flash('success', 'Budget enregistré avec succès pour cette catégorie.');
        header("Location: budgets.php?mois={$postMois}&annee={$postAnnee}");
        exit;
    }
}

// Récupération des catégories de dépense
$expenseCategories = get_categories($userId, 'depense');

// Début et fin du mois sélectionné
$firstDaySelected = sprintf('%04d-%02d-01', $selectedAnnee, $selectedMois);
$lastDaySelected = date('Y-m-t', strtotime($firstDaySelected));

// Récupération de tous les budgets avec les dépenses réelles associées
$stmtBudgets = $db->prepare("
    SELECT b.id as budget_id, b.montant as budget_montant, b.mois, b.annee,
           c.id as categorie_id, c.nom as categorie_nom, c.icone as categorie_icone, c.couleur as categorie_couleur,
           COALESCE((
               SELECT SUM(d.montant) 
               FROM depenses d 
               WHERE d.user_id = b.user_id 
                 AND d.categorie_id = b.categorie_id 
                 AND d.date_depense BETWEEN ? AND ?
           ), 0) as total_depense
    FROM budgets b
    JOIN categories c ON b.categorie_id = c.id
    WHERE b.user_id = ? AND b.mois = ? AND b.annee = ?
    ORDER BY b.montant DESC
");
$stmtBudgets->execute([$firstDaySelected, $lastDaySelected, $userId, $selectedMois, $selectedAnnee]);
$budgets = $stmtBudgets->fetchAll();

// Totaux globaux des budgets du mois
$totalBudgetPrev = 0;
$totalDepenseBudgets = 0;
$nbDepassements = 0;
$nbAlertes = 0;

foreach ($budgets as $b) {
    $totalBudgetPrev += (float)$b['budget_montant'];
    $totalDepenseBudgets += (float)$b['total_depense'];
    if ($b['total_depense'] > $b['budget_montant']) {
        $nbDepassements++;
    } elseif ($b['budget_montant'] > 0 && ($b['total_depense'] / $b['budget_montant']) >= 0.85) {
        $nbAlertes++;
    }
}

$moisNoms = [
    1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
    5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
    9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Titre & Sélecteur de Période -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Planifier</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-bullseye text-warning me-2"></i>Gestion des Budgets & Alertes</h3>
        <p class="text-muted mb-0">Fixez des limites par catégorie et évitez les mauvaises surprises en fin de mois</p>
    </div>

    <!-- Sélecteur de Mois/Année -->
    <form action="budgets.php" method="GET" class="d-flex align-items-center gap-2">
        <select name="mois" class="form-select form-select-sm fw-bold">
            <?php foreach ($moisNoms as $num => $nom): ?>
                <option value="<?= $num ?>" <?= $selectedMois === $num ? 'selected' : '' ?>><?= $nom ?></option>
            <?php endforeach; ?>
        </select>
        <select name="annee" class="form-select form-select-sm fw-bold">
            <?php for ($y = date('Y') - 1; $y <= date('Y') + 2; $y++): ?>
                <option value="<?= $y ?>" <?= $selectedAnnee === $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm px-3">Afficher</button>
    </form>
</div>

<!-- Synthèse des Budgets du Mois -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 bg-primary text-white shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase opacity-75 fw-bold">Budget Total Prévu</div>
                <div class="fs-4 fw-bold"><?= format_money($totalBudgetPrev, $devise) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 bg-light shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase text-muted fw-bold">Total Dépensé (Catégories budgétées)</div>
                <div class="fs-4 fw-bold text-dark"><?= format_money($totalDepenseBudgets, $devise) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 <?= ($totalBudgetPrev - $totalDepenseBudgets) >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase fw-bold">Marge Restante Globale</div>
                <div class="fs-4 fw-bold"><?= format_money($totalBudgetPrev - $totalDepenseBudgets, $devise) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 bg-light shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase text-muted fw-bold">Statut Alertes</div>
                <div class="fs-6 fw-bold mt-1">
                    <?php if ($nbDepassements > 0): ?>
                        <span class="badge bg-danger"><i class="bi bi-x-octagon me-1"></i><?= $nbDepassements ?> Dépassé(s)</span>
                    <?php endif; ?>
                    <?php if ($nbAlertes > 0): ?>
                        <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i><?= $nbAlertes ?> Limite (>85%)</span>
                    <?php endif; ?>
                    <?php if ($nbDepassements === 0 && $nbAlertes === 0): ?>
                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Tous les budgets respectés</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Formulaire d'ajout / modification de budget -->
    <div class="col-lg-4">
        <div class="card shadow-sm sticky-top" style="top: 90px;">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>Définir un Budget</h6>
            </div>
            <div class="card-body p-3">
                <form action="budgets.php" method="POST">
                    <input type="hidden" name="mois" value="<?= $selectedMois ?>">
                    <input type="hidden" name="annee" value="<?= $selectedAnnee ?>">

                    <div class="mb-3">
                        <label for="budget_mois_info" class="form-label small fw-bold text-muted">PÉRIODE</label>
                        <input type="text" class="form-control bg-light" id="budget_mois_info" value="<?= $moisNoms[$selectedMois] ?> <?= $selectedAnnee ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="categorie_id" class="form-label small fw-bold text-muted">CATÉGORIE *</label>
                        <select name="categorie_id" id="categorie_id" class="form-select" required>
                            <option value="">-- Choisir une catégorie --</option>
                            <?php foreach ($expenseCategories as $cat): ?>
                                <option value="<?= $cat['id'] ?>">
                                    <?= htmlspecialchars($cat['icone'] . ' ' . $cat['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="montant" class="form-label small fw-bold text-muted">BUDGET PLAFOND (<?= htmlspecialchars($devise) ?>) *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-primary"><i class="bi bi-cash-stack"></i></span>
                            <input type="number" step="any" min="1" name="montant" id="montant" class="form-control fw-bold text-primary" placeholder="Ex: 40000" required>
                        </div>
                        <div class="form-text">Montant maximum prévu pour le mois.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i> Enregistrer le Budget
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Liste des Budgets Définis et Barres de Progression -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-list-check text-warning me-2"></i>Suivi des Budgets pour <?= $moisNoms[$selectedMois] ?> <?= $selectedAnnee ?>
                </h6>
                <span class="badge bg-light text-dark"><?= count($budgets) ?> catégorie(s) configurée(s)</span>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($budgets)): ?>
                    <div class="d-flex flex-column gap-4">
                        <?php foreach ($budgets as $b): 
                            $budgetMontant = (float)$b['budget_montant'];
                            $depenseMontant = (float)$b['total_depense'];
                            $pourcent = $budgetMontant > 0 ? round(($depenseMontant / $budgetMontant) * 100) : 0;
                            $barPourcent = min($pourcent, 100);
                            $reste = $budgetMontant - $depenseMontant;

                            // Couleur de la barre et badge
                            $barClass = 'bg-success';
                            $badgeClass = 'bg-success';
                            $statusText = 'Dans le budget';

                            if ($depenseMontant > $budgetMontant) {
                                $barClass = 'bg-danger';
                                $badgeClass = 'bg-danger';
                                $statusText = '🚨 Budget Dépassé';
                            } elseif ($pourcent >= 85) {
                                $barClass = 'bg-warning';
                                $badgeClass = 'bg-warning text-dark';
                                $statusText = '⚠️ Attention (>85%)';
                            }
                        ?>
                            <div class="p-3 border rounded-3 bg-light bg-opacity-50">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fs-4"><?= htmlspecialchars($b['categorie_icone']) ?></span>
                                        <div>
                                            <h6 class="fw-bold mb-0"><?= htmlspecialchars($b['categorie_nom']) ?></h6>
                                            <small class="text-muted">Budget : <?= format_money($budgetMontant, $devise) ?></small>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge <?= $badgeClass ?> px-2 py-1"><?= $statusText ?></span>
                                        <a href="budgets.php?action=delete&id=<?= $b['budget_id'] ?>&mois=<?= $selectedMois ?>&annee=<?= $selectedAnnee ?>" 
                                           class="btn btn-sm btn-light text-danger" 
                                           title="Supprimer ce budget" 
                                           onclick="return confirmDelete('Supprimer le budget pour <?= htmlspecialchars($b['categorie_nom']) ?> ?');">
                                            <i class="bi bi-trash3"></i>
                                        </a>
                                    </div>
                                </div>

                                <!-- Barre de progression -->
                                <div class="progress progress-budget my-2" style="height: 12px;">
                                    <div class="progress-bar <?= $barClass ?>" role="progressbar" style="width: <?= $barPourcent ?>%;" aria-valuenow="<?= $pourcent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center small mt-1">
                                    <span class="text-muted">
                                        Dépensé : <strong class="<?= $depenseMontant > $budgetMontant ? 'text-danger' : 'text-dark' ?>"><?= format_money($depenseMontant, $devise) ?></strong> (<?= $pourcent ?>%)
                                    </span>
                                    <span>
                                        <?php if ($reste >= 0): ?>
                                            Reste disponible : <strong class="text-success"><?= format_money($reste, $devise) ?></strong>
                                        <?php else: ?>
                                            Dépassement : <strong class="text-danger">+<?= format_money(abs($reste), $devise) ?></strong>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bullseye fs-1 d-block mb-2 opacity-50"></i>
                        <p class="mb-2">Aucun budget défini pour <?= $moisNoms[$selectedMois] ?> <?= $selectedAnnee ?>.</p>
                        <p class="small text-muted mb-0">Utilisez le formulaire à gauche pour définir un plafond par catégorie (Alimentation, Transport...).</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
