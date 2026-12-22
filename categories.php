<?php
/**
 * Gestion des Catégories de Dépenses et Revenus
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$pageTitle = 'Gestion des Catégories';
$userId = $currentUser['id'];
$db = getPDO();

$error = '';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$categoryToEdit = null;

// Suppression d'une catégorie personnalisée
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    
    // On ne peut supprimer QUE ses propres catégories
    $stmt = $db->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
    $stmt->execute([$deleteId, $userId]);
    
    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Catégorie personnalisée supprimée avec succès.');
    } else {
        set_flash('danger', 'Impossible de supprimer cette catégorie (catégorie système ou introuvable).');
    }
    header('Location: categories.php');
    exit;
}

// Mode édition
if ($editId > 0) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ? AND user_id = ?");
    $stmt->execute([$editId, $userId]);
    $categoryToEdit = $stmt->fetch();
}

// Traitement POST (Création ou Mise à jour)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $icone = trim($_POST['icone'] ?? '🏷️');
    $couleur = trim($_POST['couleur'] ?? '#13664A');
    $type = in_array($_POST['type'] ?? '', ['depense', 'revenu']) ? $_POST['type'] : 'depense';
    $postEditId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if (empty($nom)) {
        $error = 'Veuillez saisir un nom pour la catégorie.';
    } else {
        if ($postEditId > 0) {
            $stmt = $db->prepare("
                UPDATE categories 
                SET nom = ?, icone = ?, couleur = ?, type = ? 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$nom, $icone, $couleur, $type, $postEditId, $userId]);
            set_flash('success', 'Catégorie mise à jour avec succès.');
        } else {
            $stmt = $db->prepare("
                INSERT INTO categories (user_id, nom, icone, couleur, type) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $nom, $icone, $couleur, $type]);
            set_flash('success', 'Nouvelle catégorie créée avec succès.');
        }
        header('Location: categories.php');
        exit;
    }
}

// Récupération de toutes les catégories (Système + Utilisateur)
$stmtAll = $db->prepare("
    SELECT * FROM categories 
    WHERE user_id IS NULL OR user_id = ? 
    ORDER BY type ASC, (user_id IS NOT NULL) DESC, nom ASC
");
$stmtAll->execute([$userId]);
$allCategories = $stmtAll->fetchAll();

$depenseCats = array_filter($allCategories, fn($c) => $c['type'] === 'depense');
$revenuCats = array_filter($allCategories, fn($c) => $c['type'] === 'revenu');

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Organiser</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-tags-fill text-primary me-2"></i>Gestion des Catégories</h3>
        <p class="text-muted mb-0">Personnalisez vos étiquettes pour classer facilement vos entrées et sorties d'argent</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Formulaire d'ajout / modification de catégorie -->
    <div class="col-lg-4">
        <div class="card shadow-sm sticky-top" style="top: 90px;">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0">
                    <i class="bi <?= $categoryToEdit ? 'bi-pencil-square text-warning' : 'bi-plus-circle-fill text-primary' ?> me-2"></i>
                    <?= $categoryToEdit ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?>
                </h6>
                <?php if ($categoryToEdit): ?>
                    <a href="categories.php" class="btn btn-sm btn-outline-secondary">Annuler</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-3">
                <form action="categories.php" method="POST">
                    <?php if ($categoryToEdit): ?>
                        <input type="hidden" name="id" value="<?= $categoryToEdit['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="type" class="form-label small fw-bold text-muted">TYPE DE FLUX *</label>
                        <select name="type" id="type" class="form-select" required>
                            <?php $currentType = $categoryToEdit['type'] ?? 'depense'; ?>
                            <option value="depense" <?= $currentType === 'depense' ? 'selected' : '' ?>>🔻 Dépense</option>
                            <option value="revenu" <?= $currentType === 'revenu' ? 'selected' : '' ?>>🔺 Revenu</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="nom" class="form-label small fw-bold text-muted">NOM DE LA CATÉGORIE *</label>
                        <input type="text" name="nom" id="nom" class="form-control" 
                               value="<?= htmlspecialchars($categoryToEdit['nom'] ?? '') ?>" 
                               placeholder="Ex: Restauration rapide, Netflix, Sport..." required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="icone" class="form-label small fw-bold text-muted">ÉMOJI / ICÔNE</label>
                            <input type="text" name="icone" id="icone" class="form-control fs-5 text-center" 
                                   value="<?= htmlspecialchars($categoryToEdit['icone'] ?? '🏷️') ?>" required>
                        </div>
                        <div class="col-6">
                            <label for="couleur" class="form-label small fw-bold text-muted">COULEUR</label>
                            <input type="color" name="couleur" id="couleur" class="form-control form-control-color w-100" 
                                   value="<?= htmlspecialchars($categoryToEdit['couleur'] ?? '#13664A') ?>" title="Choisir une couleur">
                        </div>
                    </div>

                    <!-- Suggestions d'émojis rapides -->
                    <div class="mb-4">
                        <label class="form-label small text-muted d-block mb-1">Suggestions rapides :</label>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach (['🍔', '☕', '🚕', '⛽', '🏠', '🛍️', '🎮', '🎬', '💊', '✈️', '🏋️', '📚', '💼', '🎁', '💰', '💻', '💡'] as $emoji): ?>
                                <button type="button" class="btn btn-sm btn-light p-1 border" onclick="document.getElementById('icone').value='<?= $emoji ?>'"><?= $emoji ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn <?= $categoryToEdit ? 'btn-warning' : 'btn-primary' ?> w-100 py-2 fw-bold shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i> <?= $categoryToEdit ? 'Mettre à jour' : 'Créer la catégorie' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Liste des catégories existantes -->
    <div class="col-lg-8">
        <!-- Catégories de Dépenses -->
        <div class="card shadow-sm mb-4">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0 text-danger"><i class="bi bi-arrow-down-circle me-2"></i>Catégories de Dépenses (<?= count($depenseCats) ?>)</h6>
            </div>
            <div class="card-body p-3">
                <div class="row g-2">
                    <?php foreach ($depenseCats as $cat): ?>
                        <div class="col-md-6">
                            <div class="p-2 border rounded-3 d-flex align-items-center justify-content-between bg-white shadow-xs">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fs-4"><?= htmlspecialchars($cat['icone']) ?></span>
                                    <div>
                                        <div class="fw-bold small text-dark"><?= htmlspecialchars($cat['nom']) ?></div>
                                        <small class="text-muted"><?= $cat['user_id'] ? 'Perso' : 'Par défaut' ?></small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="d-inline-block rounded-circle" style="width: 14px; height: 14px; background-color: <?= htmlspecialchars($cat['couleur']) ?>;"></span>
                                    <?php if ($cat['user_id'] == $userId): ?>
                                        <a href="categories.php?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-light text-primary p-1" title="Modifier"><i class="bi bi-pencil"></i></a>
                                        <a href="categories.php?action=delete&id=<?= $cat['id'] ?>" class="btn btn-sm btn-light text-danger p-1" title="Supprimer" onclick="return confirmDelete('Supprimer la catégorie <?= htmlspecialchars($cat['nom']) ?> ?');"><i class="bi bi-trash3"></i></a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Catégories de Revenus -->
        <div class="card shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0 text-success"><i class="bi bi-arrow-up-circle me-2"></i>Catégories de Revenus (<?= count($revenuCats) ?>)</h6>
            </div>
            <div class="card-body p-3">
                <div class="row g-2">
                    <?php foreach ($revenuCats as $cat): ?>
                        <div class="col-md-6">
                            <div class="p-2 border rounded-3 d-flex align-items-center justify-content-between bg-white shadow-xs">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fs-4"><?= htmlspecialchars($cat['icone']) ?></span>
                                    <div>
                                        <div class="fw-bold small text-dark"><?= htmlspecialchars($cat['nom']) ?></div>
                                        <small class="text-muted"><?= $cat['user_id'] ? 'Perso' : 'Par défaut' ?></small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="d-inline-block rounded-circle" style="width: 14px; height: 14px; background-color: <?= htmlspecialchars($cat['couleur']) ?>;"></span>
                                    <?php if ($cat['user_id'] == $userId): ?>
                                        <a href="categories.php?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-light text-primary p-1" title="Modifier"><i class="bi bi-pencil"></i></a>
                                        <a href="categories.php?action=delete&id=<?= $cat['id'] ?>" class="btn btn-sm btn-light text-danger p-1" title="Supprimer" onclick="return confirmDelete();"><i class="bi bi-trash3"></i></a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
