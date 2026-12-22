<?php
/**
 * Ajout ou modification d'une dépense
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();
$categories = get_categories($userId, 'depense');

$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$expense = null;
$error = '';

// Si mode édition, charger la dépense existante
if ($editId > 0) {
    $stmt = $db->prepare("SELECT * FROM depenses WHERE id = ? AND user_id = ?");
    $stmt->execute([$editId, $userId]);
    $expense = $stmt->fetch();
    if (!$expense) {
        set_flash('danger', 'Dépense introuvable ou vous n\'avez pas la permission de la modifier.');
        header('Location: depenses.php');
        exit;
    }
}

// Traitement POST (Ajout ou Mise à jour)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? 'save';
    $redirectUrl = $_POST['redirect'] ?? 'depenses.php';
    
    $montant = str_replace([' ', ','], ['', '.'], $_POST['montant'] ?? '0');
    $montant = is_numeric($montant) ? (float)$montant : 0.0;
    $categorieId = !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null;
    $description = trim($_POST['description'] ?? '');
    $dateDepense = trim($_POST['date_depense'] ?? date('Y-m-d'));
    $moyenPaiement = trim($_POST['moyen_paiement'] ?? 'Espèces');
    $formEditId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($montant <= 0) {
        $error = 'Le montant de la dépense doit être supérieur à zéro.';
    } elseif (empty($description)) {
        $error = 'Veuillez saisir une description pour la dépense.';
    } elseif (empty($dateDepense)) {
        $error = 'Veuillez indiquer une date valide.';
    } else {
        if ($formEditId > 0) {
            // Mise à jour
            $stmt = $db->prepare("
                UPDATE depenses 
                SET montant = ?, categorie_id = ?, description = ?, date_depense = ?, moyen_paiement = ? 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$montant, $categorieId, $description, $dateDepense, $moyenPaiement, $formEditId, $userId]);
            set_flash('success', 'Dépense modifiée avec succès.');
            header('Location: depenses.php');
            exit;
        } else {
            // Insertion nouvelle dépense
            $stmt = $db->prepare("
                INSERT INTO depenses (user_id, categorie_id, montant, description, date_depense, moyen_paiement) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $categorieId, $montant, $description, $dateDepense, $moyenPaiement]);
            
            // Vérification immédiate du budget de cette catégorie pour ce mois
            $catMonth = (int)date('n', strtotime($dateDepense));
            $catYear = (int)date('Y', strtotime($dateDepense));
            
            $stmtBudget = $db->prepare("
                SELECT b.montant as budget_max, 
                       (SELECT SUM(d.montant) FROM depenses d WHERE d.user_id = ? AND d.categorie_id = ? AND MONTH(d.date_depense) = ? AND YEAR(d.date_depense) = ?) as total_spent
                FROM budgets b 
                WHERE b.user_id = ? AND b.categorie_id = ? AND b.mois = ? AND b.annee = ?
            ");
            $stmtBudget->execute([$userId, $categorieId, $catMonth, $catYear, $userId, $categorieId, $catMonth, $catYear]);
            $budgetInfo = $stmtBudget->fetch();

            if ($budgetInfo && $budgetInfo['budget_max'] > 0) {
                $bMax = (float)$budgetInfo['budget_max'];
                $bSpent = (float)$budgetInfo['total_spent'];
                if ($bSpent > $bMax) {
                    set_flash('warning', "Dépense enregistrée. 🚨 Attention : vous venez de dépasser votre budget mensuel de " . format_money($bSpent - $bMax, $devise) . " pour cette catégorie !");
                } elseif ($bSpent >= ($bMax * 0.85)) {
                    set_flash('info', "Dépense enregistrée. ⚠️ Attention : vous avez consommé " . round(($bSpent / $bMax) * 100) . "% de votre budget pour cette catégorie.");
                } else {
                    set_flash('success', 'Dépense de ' . format_money($montant, $devise) . ' enregistrée avec succès.');
                }
            } else {
                set_flash('success', 'Dépense de ' . format_money($montant, $devise) . ' enregistrée avec succès.');
            }

            // Redirection intelligente
            if ($action === 'quick_add' && !empty($redirectUrl)) {
                header('Location: ' . $redirectUrl);
            } else {
                header('Location: depenses.php');
            }
            exit;
        }
    }
}

$pageTitle = $editId > 0 ? 'Modifier une dépense' : 'Ajouter une dépense';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="page-head d-flex align-items-end justify-content-between gap-3">
            <div>
                <div class="eyebrow">Mouvements · Dépense</div>
                <h3 class="mb-0"><?= $pageTitle ?></h3>
            </div>
            <a href="depenses.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Retour à la liste
            </a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form action="ajouter_depense.php<?= $editId > 0 ? '?id=' . $editId : '' ?>" method="POST">
                    <?php if ($expense): ?>
                        <input type="hidden" name="id" value="<?= $expense['id'] ?>">
                    <?php endif; ?>

                    <!-- Montant -->
                    <div class="mb-4">
                        <label for="montant" class="form-label fw-bold text-muted small">MONTANT (<?= htmlspecialchars($devise) ?>) *</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-light text-danger fw-bold"><i class="bi bi-cash-stack"></i></span>
                            <input type="number" step="any" min="1" class="form-control fw-bold fs-3 text-danger" id="montant" name="montant" 
                                   value="<?= htmlspecialchars($expense['montant'] ?? ($_POST['montant'] ?? '')) ?>" 
                                   placeholder="Ex: 2000" required autofocus>
                        </div>
                    </div>

                    <!-- Catégorie -->
                    <div class="mb-3">
                        <label for="categorie_id" class="form-label fw-bold text-muted small">CATÉGORIE *</label>
                        <select class="form-select form-select-lg" id="categorie_id" name="categorie_id" required>
                            <option value="">-- Sélectionner une catégorie --</option>
                            <?php 
                            $selectedCat = $expense['categorie_id'] ?? ($_POST['categorie_id'] ?? '');
                            foreach ($categories as $cat): 
                            ?>
                                <option value="<?= $cat['id'] ?>" <?= (string)$cat['id'] === (string)$selectedCat ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['icone'] . ' ' . $cat['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label fw-bold text-muted small">DESCRIPTION *</label>
                        <input type="text" class="form-control form-control-lg" id="description" name="description" 
                               value="<?= htmlspecialchars($expense['description'] ?? ($_POST['description'] ?? '')) ?>" 
                               placeholder="Ex: Déjeuner restaurant, Taxi vers le travail, Facture internet..." required>
                    </div>

                    <!-- Date & Moyen de paiement -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="date_depense" class="form-label fw-bold text-muted small">DATE *</label>
                            <input type="date" class="form-control form-control-lg" id="date_depense" name="date_depense" 
                                   value="<?= htmlspecialchars($expense['date_depense'] ?? ($_POST['date_depense'] ?? date('Y-m-d'))) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="moyen_paiement" class="form-label fw-bold text-muted small">MOYEN DE PAIEMENT</label>
                            <?php $currentMoyen = $expense['moyen_paiement'] ?? ($_POST['moyen_paiement'] ?? 'Espèces'); ?>
                            <select class="form-select form-select-lg" id="moyen_paiement" name="moyen_paiement">
                                <option value="Espèces" <?= $currentMoyen === 'Espèces' ? 'selected' : '' ?>>💵 Espèces</option>
                                <option value="Mobile Money" <?= $currentMoyen === 'Mobile Money' ? 'selected' : '' ?>>📱 Mobile Money (Orange, Wave, MTN...)</option>
                                <option value="Carte Bancaire" <?= $currentMoyen === 'Carte Bancaire' ? 'selected' : '' ?>>💳 Carte Bancaire</option>
                                <option value="Virement" <?= $currentMoyen === 'Virement' ? 'selected' : '' ?>>🏦 Virement Bancaire</option>
                                <option value="Chèque" <?= $currentMoyen === 'Chèque' ? 'selected' : '' ?>>📄 Chèque</option>
                                <option value="Autre" <?= $currentMoyen === 'Autre' ? 'selected' : '' ?>>📦 Autre</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger btn-lg fw-bold flex-grow-1 py-3 shadow-sm">
                            <i class="bi bi-check2-circle me-1"></i> <?= $editId > 0 ? 'Enregistrer les modifications' : 'Enregistrer la dépense' ?>
                        </button>
                        <a href="depenses.php" class="btn btn-outline-secondary btn-lg px-4">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
