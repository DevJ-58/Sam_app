<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/admin">Administration</a>
    <span class="breadcrumb-sep">›</span>
    <span>Années académiques</span>
</div>

<!-- Formulaire de création -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-header">
        <h2 class="card-title">Nouvelle année académique</h2>
    </div>
    <form method="POST" action="<?= BASE_URL ?>/admin/storeAnnee">
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr auto; gap:16px; align-items:end;">
            <div class="form-group" style="margin:0">
                <label>Libellé <span style="color:red">*</span></label>
                <input type="text" name="libelle" placeholder="ex: 2025-2026" required>
            </div>
            <div class="form-group" style="margin:0">
                <label>Date de début <span style="color:red">*</span></label>
                <input type="date" name="date_debut" required>
            </div>
            <div class="form-group" style="margin:0">
                <label>Date de fin <span style="color:red">*</span></label>
                <input type="date" name="date_fin" required>
            </div>
            <div class="form-group" style="margin:0">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" name="active" value="1"
                           style="width:auto;">
                    Activer immédiatement
                </label>
                <button type="submit" class="btn btn-primary" style="width:100%; margin-top:8px;">
                    Créer
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Liste des années -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Années académiques</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Libellé</th>
                    <th>Date début</th>
                    <th>Date fin</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($annees)): ?>
                <tr>
                    <td colspan="5" style="text-align:center; color:var(--color-text-secondary);">
                        Aucune année académique créée.
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($annees as $annee): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($annee['libelle']) ?></strong></td>
                    <td><?= htmlspecialchars($annee['date_debut']) ?></td>
                    <td><?= htmlspecialchars($annee['date_fin']) ?></td>
                    <td>
                        <?php if ($annee['active']): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap; display:flex; gap:8px;">
                        <?php if (!$annee['active']): ?>
                        <form method="POST"
                              action="<?= BASE_URL ?>/admin/activerAnnee"
                              style="display:inline">
                            <input type="hidden" name="id"
                                   value="<?= $annee['id'] ?>">
                            <button class="btn btn-primary btn-sm">
                                Activer
                            </button>
                        </form>
                        <form method="POST"
                              action="<?= BASE_URL ?>/admin/deleteAnnee"
                              style="display:inline"
                              onsubmit="return confirm('Supprimer cette année ?')">
                            <input type="hidden" name="id"
                                   value="<?= $annee['id'] ?>">
                            <button class="btn btn-danger btn-sm">
                                Supprimer
                            </button>
                        </form>
                        <?php else: ?>
                            <span style="font-size:12px; color:var(--color-text-secondary);">
                                Année en cours
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
