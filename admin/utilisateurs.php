<?php
/**
 * Gestion des Utilisateurs - Panneau Administrateur
 */
require_once __DIR__ . '/includes/header.php';

$db = getPDO();
$adminId = $currentUser['id'];

// 1. Action : Activer / Bloquer un compte
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $targetId = (int)$_GET['id'];
    if ($targetId === $adminId) {
        set_flash('danger', 'Vous ne pouvez pas bloquer votre propre compte administrateur.');
    } else {
        $stmtToggle = $db->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ?");
        $stmtToggle->execute([$targetId]);
        set_flash('success', 'Statut du compte utilisateur modifié.');
    }
    header('Location: utilisateurs.php');
    exit;
}

// 2. Action : Basculer Rôle (Admin <-> User)
if (isset($_GET['action']) && $_GET['action'] === 'toggle_role' && isset($_GET['id'])) {
    $targetId = (int)$_GET['id'];
    if ($targetId === $adminId) {
        set_flash('danger', 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
    } else {
        $stmtUser = $db->prepare("SELECT role FROM users WHERE id = ?");
        $stmtUser->execute([$targetId]);
        $uRole = $stmtUser->fetch()['role'] ?? 'user';
        $newRole = $uRole === 'admin' ? 'user' : 'admin';

        $stmtUp = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmtUp->execute([$newRole, $targetId]);
        set_flash('success', 'Rôle de l\'utilisateur mis à jour en : ' . ucfirst($newRole));
    }
    header('Location: utilisateurs.php');
    exit;
}

// 3. Action : Réinitialisation de mot de passe (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_pass') {
    $targetId = (int)($_POST['target_id'] ?? 0);
    $newPass = $_POST['new_pass'] ?? '';

    if ($targetId > 0 && strlen($newPass) >= 6) {
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $stmtPass = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmtPass->execute([$hash, $targetId]);
        set_flash('success', 'Mot de passe réinitialisé avec succès pour cet utilisateur.');
    } else {
        set_flash('danger', 'Le mot de passe doit comporter au moins 6 caractères.');
    }
    header('Location: utilisateurs.php');
    exit;
}

// 4. Action : Suppression d'un utilisateur
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $targetId = (int)$_GET['id'];
    if ($targetId === $adminId) {
        set_flash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
    } else {
        $stmtDel = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmtDel->execute([$targetId]);
        set_flash('success', 'Compte utilisateur et toutes ses données supprimés avec succès.');
    }
    header('Location: utilisateurs.php');
    exit;
}

// Filtres et Recherche
$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';

$query = "
    SELECT u.*, 
           (SELECT COUNT(*) FROM depenses WHERE user_id = u.id) as nb_depenses,
           (SELECT COUNT(*) FROM revenus WHERE user_id = u.id) as nb_revenus,
           (SELECT COALESCE(SUM(montant), 0) FROM depenses WHERE user_id = u.id) as total_depenses
    FROM users u 
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $query .= " AND (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($roleFilter === 'admin' || $roleFilter === 'user') {
    $query .= " AND u.role = ?";
    $params[] = $roleFilter;
}

if ($statusFilter === 'active') {
    $query .= " AND u.is_active = 1";
} elseif ($statusFilter === 'blocked') {
    $query .= " AND u.is_active = 0";
}

$query .= " ORDER BY u.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$usersList = $stmt->fetchAll();

$pageTitle = 'Gestion des Utilisateurs';
?>

<!-- Titre -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Administration</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-people-fill text-danger me-2"></i>Gestion des Utilisateurs</h3>
        <p class="text-muted mb-0">Consultez, administrez et sécurisez l'ensemble des comptes de la plateforme</p>
    </div>
    <span class="badge bg-dark fs-6 px-3 py-2 rounded-pill"><?= count($usersList) ?> utilisateur(s) trouvé(s)</span>
</div>

<!-- Filtres de recherche -->
<div class="card shadow-sm mb-4">
    <div class="card-body p-3">
        <form action="utilisateurs.php" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="search" class="form-label small fw-bold text-muted mb-1">Recherche (Nom, Prénom, Email)</label>
                <input type="text" name="search" id="search" class="form-control form-control-sm" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <label for="role" class="form-label small fw-bold text-muted mb-1">Rôle</label>
                <select name="role" id="role" class="form-select form-select-sm">
                    <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>Tous les rôles</option>
                    <option value="user" <?= $roleFilter === 'user' ? 'selected' : '' ?>>Utilisateurs standards</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrateurs</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label small fw-bold text-muted mb-1">Statut</label>
                <select name="status" id="status" class="form-select form-select-sm">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tous les statuts</option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Actifs uniquement</option>
                    <option value="blocked" <?= $statusFilter === 'blocked' ? 'selected' : '' ?>>Bloqués uniquement</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-filter me-1"></i>Filtrer</button>
                <a href="utilisateurs.php" class="btn btn-outline-secondary btn-sm" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Tableau des Utilisateurs -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Nom & Prénom</th>
                        <th>Email</th>
                        <th>Devise</th>
                        <th class="text-center">Activité</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Inscription</th>
                        <th class="text-center" style="width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($usersList)): ?>
                        <?php foreach ($usersList as $u): ?>
                            <tr class="<?= (int)$u['is_active'] === 0 ? 'table-danger' : '' ?>">
                                <td class="text-muted fw-bold small">#<?= $u['id'] ?></td>
                                <td class="fw-bold text-dark">
                                    <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>
                                    <?php if ($u['id'] === $adminId): ?>
                                        <span class="badge bg-secondary ms-1 small">Vous</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars($u['email']) ?></td>
                                <td class="fw-medium small"><?= htmlspecialchars($u['devise']) ?></td>
                                <td class="text-center small">
                                    <span class="badge bg-light text-dark border"><?= $u['nb_depenses'] ?> dép.</span>
                                    <span class="badge bg-light text-dark border"><?= $u['nb_revenus'] ?> rev.</span>
                                </td>
                                <td>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-danger">Administrateur</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary">Utilisateur</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((int)$u['is_active'] === 1): ?>
                                        <span class="badge bg-success">Actif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Bloqué</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                                <td class="text-center">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light p-1 rounded-circle" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <!-- Changer statut -->
                                            <?php if ($u['id'] !== $adminId): ?>
                                                <li>
                                                    <a class="dropdown-item" href="utilisateurs.php?action=toggle_status&id=<?= $u['id'] ?>">
                                                        <i class="bi <?= (int)$u['is_active'] === 1 ? 'bi-slash-circle text-warning' : 'bi-check-circle text-success' ?> me-2"></i>
                                                        <?= (int)$u['is_active'] === 1 ? 'Bloquer l\'accès' : 'Débloquer le compte' ?>
                                                    </a>
                                                </li>
                                                <!-- Changer rôle -->
                                                <li>
                                                    <a class="dropdown-item" href="utilisateurs.php?action=toggle_role&id=<?= $u['id'] ?>">
                                                        <i class="bi bi-shield-check text-primary me-2"></i>
                                                        <?= $u['role'] === 'admin' ? 'Rétrograder en Utilisateur' : 'Promouvoir en Administrateur' ?>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            <!-- Réinitialiser mot de passe -->
                                            <li>
                                                <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#resetPassModal" 
                                                        onclick="openResetModal(<?= $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['prenom'] . ' ' . $u['nom'])) ?>')">
                                                    <i class="bi bi-key-fill text-info me-2"></i>Changer mot de passe
                                                </button>
                                            </li>
                                            <!-- Supprimer -->
                                            <?php if ($u['id'] !== $adminId): ?>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="utilisateurs.php?action=delete&id=<?= $u['id'] ?>" onclick="return confirmDelete('Supprimer définitivement l\'utilisateur <?= htmlspecialchars(addslashes($u['prenom'])) ?> et toutes ses données financières ?');">
                                                        <i class="bi bi-trash3 me-2"></i>Supprimer le compte
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-1 d-block mb-2 opacity-50"></i>
                                Aucun utilisateur trouvé.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Réinitialisation de Mot de Passe -->
<div class="modal fade" id="resetPassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-key-fill text-warning me-2"></i>Nouveau mot de passe</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="utilisateurs.php" method="POST">
                <input type="hidden" name="action" value="reset_pass">
                <input type="hidden" name="target_id" id="resetTargetId" value="">
                <div class="modal-body">
                    <p class="text-muted small mb-2" id="resetUserName"></p>
                    <label class="form-label small fw-bold text-muted">NOUVEAU MOT DE PASSE *</label>
                    <input type="password" name="new_pass" class="form-control" placeholder="Min. 6 caractères" required autofocus>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="submit" class="btn btn-warning fw-bold w-100">Enregistrer le mot de passe</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openResetModal(userId, userName) {
    document.getElementById('resetTargetId').value = userId;
    document.getElementById('resetUserName').innerText = 'Utilisateur : ' + userName;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
