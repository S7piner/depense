<?php
/**
 * Ajout ou modification d'un revenu
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();
$categories = get_categories($userId, 'revenu');

$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$income = null;
$error = '';

if ($editId > 0) {
    $stmt = $db->prepare("SELECT * FROM revenus WHERE id = ? AND user_id = ?");
    $stmt->execute([$editId, $userId]);
    $income = $stmt->fetch();
    if (!$income) {
        set_flash('danger', 'Revenu introuvable ou vous n\'avez pas la permission de le modifier.');
        header('Location: revenus.php');
        exit;
    }
}

// Traitement POST
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $montant = str_replace([' ', ','], ['', '.'], $_POST['montant'] ?? '0');
    $montant = is_numeric($montant) ? (float)$montant : 0.0;
    $source = trim($_POST['source'] ?? '');
    $categorieId = !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null;
    $description = trim($_POST['description'] ?? '');
    $dateRevenu = trim($_POST['date_revenu'] ?? date('Y-m-d'));
    $formEditId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($montant <= 0) {
        $error = 'Le montant du revenu doit être supérieur à zéro.';
    } elseif (empty($source)) {
        $error = 'Veuillez renseigner la source ou le libellé du revenu (ex: Salaire, Freelance...).';
    } elseif (empty($dateRevenu)) {
        $error = 'Veuillez indiquer une date valide.';
    } else {
        if ($formEditId > 0) {
            $stmt = $db->prepare("
                UPDATE revenus 
                SET montant = ?, source = ?, categorie_id = ?, description = ?, date_revenu = ? 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$montant, $source, $categorieId, $description, $dateRevenu, $formEditId, $userId]);
            set_flash('success', 'Revenu modifié avec succès.');
        } else {
            $stmt = $db->prepare("
                INSERT INTO revenus (user_id, categorie_id, source, montant, description, date_revenu) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $categorieId, $source, $montant, $description, $dateRevenu]);
            set_flash('success', 'Revenu de ' . format_money($montant, $devise) . ' ajouté avec succès.');
        }

        header('Location: revenus.php');
        exit;
    }
}

$pageTitle = $editId > 0 ? 'Modifier un revenu' : 'Ajouter un revenu';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="page-head d-flex align-items-end justify-content-between gap-3">
            <div>
                <div class="eyebrow">Mouvements · Revenu</div>
                <h3 class="mb-0"><?= $pageTitle ?></h3>
            </div>
            <a href="revenus.php" class="btn btn-outline-secondary btn-sm">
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
                <form action="ajouter_revenu.php<?= $editId > 0 ? '?id=' . $editId : '' ?>" method="POST">
                    <?php if ($income): ?>
                        <input type="hidden" name="id" value="<?= $income['id'] ?>">
                    <?php endif; ?>

                    <!-- Montant -->
                    <div class="mb-4">
                        <label for="montant" class="form-label fw-bold text-muted small">MONTANT DU REVENU (<?= htmlspecialchars($devise) ?>) *</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-light text-success fw-bold"><i class="bi bi-cash-stack"></i></span>
                            <input type="number" step="any" min="1" class="form-control fw-bold fs-3 text-success" id="montant" name="montant" 
                                   value="<?= htmlspecialchars($income['montant'] ?? ($_POST['montant'] ?? '')) ?>" 
                                   placeholder="Ex: 150000" required autofocus>
                        </div>
                    </div>

                    <!-- Source du revenu -->
                    <div class="mb-3">
                        <label for="source" class="form-label fw-bold text-muted small">SOURCE / INTITULÉ DU REVENU *</label>
                        <input type="text" class="form-control form-control-lg" id="source" name="source" 
                               value="<?= htmlspecialchars($income['source'] ?? ($_POST['source'] ?? '')) ?>" 
                               placeholder="Ex: Salaire du mois, Projet Freelance, Dividendes, Prime..." required>
                    </div>

                    <!-- Catégorie de revenu -->
                    <div class="mb-3">
                        <label for="categorie_id" class="form-label fw-bold text-muted small">CATÉGORIE (OPTIONNEL)</label>
                        <select class="form-select form-select-lg" id="categorie_id" name="categorie_id">
                            <option value="">-- Sans catégorie particulière --</option>
                            <?php 
                            $selectedCat = $income['categorie_id'] ?? ($_POST['categorie_id'] ?? '');
                            foreach ($categories as $cat): 
                            ?>
                                <option value="<?= $cat['id'] ?>" <?= (string)$cat['id'] === (string)$selectedCat ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['icone'] . ' ' . $cat['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Date & Description -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="date_revenu" class="form-label fw-bold text-muted small">DATE D'ENCAISSEMENT *</label>
                            <input type="date" class="form-control form-control-lg" id="date_revenu" name="date_revenu" 
                                   value="<?= htmlspecialchars($income['date_revenu'] ?? ($_POST['date_revenu'] ?? date('Y-m-d'))) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="description" class="form-label fw-bold text-muted small">NOTES SUPPLÉMENTAIRES</label>
                            <input type="text" class="form-control form-control-lg" id="description" name="description" 
                                   value="<?= htmlspecialchars($income['description'] ?? ($_POST['description'] ?? '')) ?>" 
                                   placeholder="Détails facultatifs...">
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-lg fw-bold flex-grow-1 py-3 shadow-sm">
                            <i class="bi bi-check2-circle me-1"></i> <?= $editId > 0 ? 'Enregistrer les modifications' : 'Enregistrer le revenu' ?>
                        </button>
                        <a href="revenus.php" class="btn btn-outline-secondary btn-lg px-4">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
