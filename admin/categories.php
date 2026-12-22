<?php
/**
 * Gestion des Catégories Globales du Système - Panneau Administrateur
 */
require_once __DIR__ . '/includes/header.php';

$db = getPDO();
$error = '';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$catToEdit = null;

// Suppression
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    $stmtDel = $db->prepare("DELETE FROM categories WHERE id = ? AND user_id IS NULL");
    $stmtDel->execute([$deleteId]);
    set_flash('success', 'Catégorie globale supprimée avec succès.');
    header('Location: categories.php');
    exit;
}

// Mode Édition
if ($editId > 0) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ? AND user_id IS NULL");
    $stmt->execute([$editId]);
    $catToEdit = $stmt->fetch();
}

// POST : Création / Mise à jour
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $icone = trim($_POST['icone'] ?? '🏷️');
    $couleur = trim($_POST['couleur'] ?? '#6c757d');
    $type = in_array($_POST['type'] ?? '', ['depense', 'revenu']) ? $_POST['type'] : 'depense';
    $formId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if (empty($nom)) {
        $error = 'Veuillez saisir un nom de catégorie.';
    } else {
        if ($formId > 0) {
            $stmt = $db->prepare("UPDATE categories SET nom = ?, icone = ?, couleur = ?, type = ? WHERE id = ? AND user_id IS NULL");
            $stmt->execute([$nom, $icone, $couleur, $type, $formId]);
            set_flash('success', 'Catégorie globale mise à jour.');
        } else {
            $stmt = $db->prepare("INSERT INTO categories (user_id, nom, icone, couleur, type) VALUES (NULL, ?, ?, ?, ?)");
            $stmt->execute([$nom, $icone, $couleur, $type]);
            set_flash('success', 'Nouvelle catégorie globale créée pour tous les utilisateurs.');
        }
        header('Location: categories.php');
        exit;
    }
}

// Récupération des catégories globales
$stmtAll = $db->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM depenses WHERE categorie_id = c.id) as nb_depenses,
           (SELECT COUNT(*) FROM revenus WHERE categorie_id = c.id) as nb_revenus
    FROM categories c 
    WHERE c.user_id IS NULL 
    ORDER BY c.type ASC, c.nom ASC
");
$globalCats = $stmtAll->fetchAll();

$pageTitle = 'Catégories Globales Système';
?>

<!-- Titre -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Administration</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-tags-fill text-danger me-2"></i>Catégories Globales du Système</h3>
        <p class="text-muted mb-0">Ces catégories sont accessibles par défaut à tous les utilisateurs de la plateforme</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Formulaire d'ajout / modification -->
    <div class="col-lg-4">
        <div class="card shadow-sm sticky-top" style="top: 90px;">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0">
                    <i class="bi <?= $catToEdit ? 'bi-pencil-square text-warning' : 'bi-plus-circle-fill text-danger' ?> me-2"></i>
                    <?= $catToEdit ? 'Modifier la Catégorie' : 'Nouvelle Catégorie Globale' ?>
                </h6>
                <?php if ($catToEdit): ?>
                    <a href="categories.php" class="btn btn-sm btn-outline-secondary">Annuler</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-3">
                <form action="categories.php" method="POST">
                    <?php if ($catToEdit): ?>
                        <input type="hidden" name="id" value="<?= $catToEdit['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="type" class="form-label small fw-bold text-muted">TYPE DE FLUX *</label>
                        <?php $currType = $catToEdit['type'] ?? 'depense'; ?>
                        <select name="type" id="type" class="form-select" required>
                            <option value="depense" <?= $currType === 'depense' ? 'selected' : '' ?>>🔻 Dépense</option>
                            <option value="revenu" <?= $currType === 'revenu' ? 'selected' : '' ?>>🔺 Revenu</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="nom" class="form-label small fw-bold text-muted">NOM DE LA CATÉGORIE *</label>
                        <input type="text" name="nom" id="nom" class="form-control" 
                               value="<?= htmlspecialchars($catToEdit['nom'] ?? '') ?>" 
                               placeholder="Ex: Factures Énergie, Abonnements..." required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="icone" class="form-label small fw-bold text-muted">ÉMOJI / SYMBOLE</label>
                            <input type="text" name="icone" id="icone" class="form-control fs-4 text-center" 
                                   value="<?= htmlspecialchars($catToEdit['icone'] ?? '🏷️') ?>" required>
                        </div>
                        <div class="col-6">
                            <label for="couleur" class="form-label small fw-bold text-muted">COULEUR</label>
                            <input type="color" name="couleur" id="couleur" class="form-control form-control-color w-100" 
                                   value="<?= htmlspecialchars($catToEdit['couleur'] ?? '#2563eb') ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small text-muted d-block mb-1">Idées d'émojis :</label>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach (['🍔', '🚕', '📱', '🛍️', '🏠', '🎮', '💊', '🎓', '💡', '💰', '💼', '💻', '🎁', '⚡', '✈️'] as $em): ?>
                                <button type="button" class="btn btn-sm btn-light p-1 border" onclick="document.getElementById('icone').value='<?= $em ?>'"><?= $em ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn <?= $catToEdit ? 'btn-warning' : 'btn-danger' ?> w-100 py-2 fw-bold shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i> <?= $catToEdit ? 'Mettre à jour' : 'Créer la catégorie système' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Liste des catégories globales -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-list-stars text-danger me-2"></i>Catégories Actives (<?= count($globalCats) ?>)</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Émoji</th>
                                <th>Nom de la catégorie</th>
                                <th>Type</th>
                                <th>Couleur</th>
                                <th class="text-center">Utilisations</th>
                                <th class="text-center" style="width: 100px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($globalCats as $cat): ?>
                                <tr>
                                    <td class="fs-4"><?= htmlspecialchars($cat['icone']) ?></td>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($cat['nom']) ?></td>
                                    <td>
                                        <span class="badge <?= $cat['type'] === 'depense' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                                            <?= $cat['type'] === 'depense' ? 'Dépense' : 'Revenu' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="d-inline-block rounded-circle me-1 border" style="width: 16px; height: 16px; background-color: <?= htmlspecialchars($cat['couleur']) ?>; vertical-align: middle;"></span>
                                        <small class="text-muted"><?= htmlspecialchars($cat['couleur']) ?></small>
                                    </td>
                                    <td class="text-center small">
                                        <span class="badge bg-light text-dark border"><?= $cat['type'] === 'depense' ? $cat['nb_depenses'] . ' dép.' : $cat['nb_revenus'] . ' rev.' ?></span>
                                    </td>
                                    <td class="text-center">
                                        <a href="categories.php?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-light text-primary p-1" title="Modifier"><i class="bi bi-pencil"></i></a>
                                        <a href="categories.php?action=delete&id=<?= $cat['id'] ?>" class="btn btn-sm btn-light text-danger p-1" title="Supprimer" onclick="return confirmDelete('Supprimer la catégorie système <?= htmlspecialchars($cat['nom']) ?> ?');"><i class="bi bi-trash3"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
