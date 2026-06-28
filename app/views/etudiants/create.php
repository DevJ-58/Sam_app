<?php
/** @var array $filieres */
/** @var array $promotions */
require __DIR__ . '/../layout/header.php'; ?>
<div class="page-header">
    <h1>Inscription d'un étudiant</h1>
</div>
<div class="form-card">
    <form method="post" enctype="multipart/form-data">
        <div class="form-row">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" required>
        </div>
        <div class="form-row">
            <label for="prenom">Prénom</label>
            <input type="text" id="prenom" name="prenom" required>
        </div>
        <div class="form-row">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-row">
            <label for="telephone">Téléphone</label>
            <input type="text" id="telephone" name="telephone">
        </div>
        <div class="form-row">
            <label for="date_naissance">Date de naissance</label>
            <input type="date" id="date_naissance" name="date_naissance">
        </div>
        <div class="form-row">
            <label for="promotion_id">Niveau</label>
            <select id="promotion_id" name="promotion_id" required>
                <?php foreach ($promotions as $promotion): ?>
                    <option value="<?= $promotion['id'] ?>"><?= htmlspecialchars($promotion['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <label for="photo">Photo</label>
            <input type="file" id="photo" name="photo" accept="image/*">
        </div>
        <button type="submit" class="btn-primary">Enregistrer</button>
    </form>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>