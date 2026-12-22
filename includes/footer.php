<?php
/**
 * Footer HTML commun
 */
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
?>
<?php if (is_logged_in()): ?>
        </main> <!-- Fin .page-content -->
    </div> <!-- Fin .app-main -->
</div> <!-- Fin .app-wrapper -->

<!-- Dock mobile -->
<nav class="mobile-dock" aria-label="Navigation mobile">
    <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"><i class="bi bi-grid-1x2"></i>Accueil</a>
    <a href="depenses.php" class="<?= in_array($currentPage, ['depenses.php', 'ajouter_depense.php']) ? 'active' : '' ?>"><i class="bi bi-arrow-down-left"></i>Dépenses</a>
    <button type="button" class="dock-quick" data-bs-toggle="modal" data-bs-target="#quickExpenseModal" aria-label="Dépense rapide"><i class="bi bi-lightning-charge-fill"></i></button>
    <a href="revenus.php" class="<?= in_array($currentPage, ['revenus.php', 'ajouter_revenu.php']) ? 'active' : '' ?>"><i class="bi bi-arrow-up-right"></i>Revenus</a>
    <button type="button" id="dockMenu" aria-controls="appSidebar"><i class="bi bi-three-dots"></i>Menu</button>
</nav>

<?php require_once __DIR__ . '/quick_modal.php'; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= $assetBase ?? '' ?>js/app.js?v=3"></script>
</body>
</html>
