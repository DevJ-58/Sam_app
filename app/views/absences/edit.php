<?php
/** @var array $absence */
require __DIR__ . '/../layout/header.php';
?>
<div class="page-header">
    <h1>Modifier une absence</h1>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Informations de l'absence</div>
    </div>
    <div class="form-grid mb-24">
        <div class="form-group">
            <label>Étudiant</label>
            <input type="text" value="<?= htmlspecialchars($absence['matricule'] . ' - ' . $absence['etudiant_nom'] . ' ' . $absence['etudiant_prenom']) ?>" disabled>
        </div>
        <div class="form-group">
            <label>Niveau</label>
            <input type="text" value="<?= htmlspecialchars($absence['promotion_libelle']) ?>" disabled>
        </div>
        <div class="form-group">
            <label>Module / UE</label>
            <input type="text" value="<?= htmlspecialchars($absence['ec_code'] . ' - ' . $absence['ec_libelle'] . ' (' . $absence['ue_libelle'] . ')') ?>" disabled>
        </div>
        <div class="form-group">
            <label>Date d'absence</label>
            <input type="text" value="<?= htmlspecialchars($absence['date_absence']) ?>" disabled>
        </div>
    </div>

    <form method="post" action="<?= BASE_URL ?>/absences/update">
        <input type="hidden" name="id" value="<?= $absence['id'] ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="nb_heures">Nombre d'heures</label>
                <input type="number" step="0.5" min="0.5" id="nb_heures" name="nb_heures" value="<?= htmlspecialchars($absence['nb_heures']) ?>" required>
            </div>
            <div class="form-group">
                <label for="motif">Motif</label>
                <textarea id="motif" name="motif"><?= htmlspecialchars($absence['motif']) ?></textarea>
            </div>
            <div class="form-group" style="align-self:flex-end;">
                <label><input type="checkbox" name="justifiee" <?= $absence['justifiee'] ? 'checked' : '' ?>> Justifiée</label>
            </div>
        </div>
        <div class="mt-24" style="display:flex;gap:12px;flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary">Mettre à jour</button>
            <a href="<?= BASE_URL ?>/absences" class="btn btn-secondary">Retour</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>