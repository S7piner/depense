<?php
/**
 * Modale « Dépense rapide » (accessible partout)
 */
if ($currentUser):
    $modalCategories = get_categories($currentUser['id'], 'depense');
    $modalDevise = $currentUser['devise'] ?? 'FCFA';
?>
<div class="modal fade" id="quickExpenseModal" tabindex="-1" aria-labelledby="quickExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div>
                    <div class="eyebrow mb-1" style="color: var(--warn)">En 3 secondes</div>
                    <h5 class="modal-title font-display fs-3" id="quickExpenseModalLabel">Dépense rapide</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form action="ajouter_depense.php" method="POST">
                <input type="hidden" name="action" value="quick_add">
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'dashboard.php') ?>">
                <div class="modal-body px-4 pt-3">
                    <label for="quick_montant" class="form-label">Montant</label>
                    <div class="input-group input-group-lg mb-3">
                        <input type="number" step="any" min="1" inputmode="decimal" class="form-control amount-input fs-2 text-danger border-end-0" id="quick_montant" name="montant" placeholder="0" required>
                        <span class="input-group-text fw-bold"><?= htmlspecialchars($modalDevise) ?></span>
                    </div>

                    <div class="mb-3">
                        <label for="quick_categorie_id" class="form-label">Catégorie</label>
                        <select class="form-select" id="quick_categorie_id" name="categorie_id" required>
                            <option value="">Choisir une catégorie…</option>
                            <?php foreach ($modalCategories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['icone'] . ' ' . $cat['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="quick_description" class="form-label">Description</label>
                        <input type="text" class="form-control" id="quick_description" name="description" placeholder="Déjeuner, taxi, pain…" required>
                    </div>

                    <div class="row g-2">
                        <div class="col-6">
                            <label for="quick_date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="quick_date" name="date_depense" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label for="quick_moyen" class="form-label">Paiement</label>
                            <select class="form-select" id="quick_moyen" name="moyen_paiement">
                                <option value="Espèces" selected>💵 Espèces</option>
                                <option value="Mobile Money">📱 Mobile Money</option>
                                <option value="Carte Bancaire">💳 Carte bancaire</option>
                                <option value="Virement">🏦 Virement</option>
                                <option value="Autre">📦 Autre</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer px-4">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning px-4">
                        <i class="bi bi-check2 me-1"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
