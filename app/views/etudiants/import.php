<?php
/** @var array $promotions */
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
    <h1>Importer des étudiants</h1>
    <div style="display:flex; gap:8px;">
        <a href="<?= BASE_URL ?>/etudiants" class="btn btn-secondary">Retour</a>
        <a href="<?= BASE_URL ?>/etudiants?telechargerModele=1" class="btn btn-secondary">Télécharger modèle</a>
    </div>
</div>

<div class="card">
    <form action="<?= BASE_URL ?>/etudiants/importStore" method="post" enctype="multipart/form-data">
        <div class="form-grid">
            <div class="form-group">
                <label for="promotion_id">Niveau</label>
                <select id="promotion_id" name="promotion_id" required>
                    <option value="">Sélectionnez un niveau</option>
                    <?php foreach ($promotions as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['libelle'] . ' — ' . $p['filiere_libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="file">Fichier (CSV, XLS, XLSX)</label>
                <input id="file" name="file" type="file" accept=".csv,.xls,.xlsx" required>
            </div>
        </div>

        <div style="margin-top:16px;">
            <button class="btn btn-primary" type="submit">Importer</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
