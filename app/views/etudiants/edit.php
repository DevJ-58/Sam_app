<?php
/** @var array $etudiant */
/** @var array $promotions */
require __DIR__ . '/../layout/header.php'; ?>
<div class="page-header">
    <div>
        <h1>Modifier le dossier</h1>
        <p class="text-muted">Mettez à jour les informations personnelles et académiques.</p>
    </div>
    <a href="<?= BASE_URL ?>/etudiants/show/<?= $etudiant['id'] ?>" class="btn btn-secondary">Annuler</a>
</div>

<div class="card">
    <form action="<?= BASE_URL ?>/etudiants/update" method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $etudiant['id'] ?>">
        <div class="grid-2">
            <div>
                <div class="card-header">
                    <h2 class="card-title">Informations personnelles</h2>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom">Nom *</label>
                        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($etudiant['nom'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="prenom">Prénom *</label>
                        <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($etudiant['prenom'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="date_naissance">Date de naissance *</label>
                        <input type="date" id="date_naissance" name="date_naissance" value="<?= htmlspecialchars($etudiant['date_naissance'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="lieu_naissance">Lieu de naissance</label>
                        <input type="text" id="lieu_naissance" name="lieu_naissance" value="<?= htmlspecialchars($etudiant['lieu_naissance'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="sexe">Sexe *</label>
                        <select id="sexe" name="sexe" required>
                            <option value="M" <?= ($etudiant['sexe'] ?? '') === 'M' ? 'selected' : '' ?>>Masculin</option>
                            <option value="F" <?= ($etudiant['sexe'] ?? '') === 'F' ? 'selected' : '' ?>>Féminin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="nationalite">Nationalité</label>
                        <input type="text" id="nationalite" name="nationalite" value="<?= htmlspecialchars($etudiant['nationalite'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($etudiant['email'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="telephone">Téléphone</label>
                        <input type="text" id="telephone" name="telephone" value="<?= htmlspecialchars($etudiant['telephone'] ?? '') ?>">
                    </div>
                </div>
            </div>
            <div>
                <div class="card-header">
                    <h2 class="card-title">Scolarité</h2>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="promotion_id">Niveau *</label>
                        <select id="promotion_id" name="promotion_id" required>
                            <?php foreach ($promotions as $promotion): ?>
                                <option value="<?= $promotion['id'] ?>" <?= (int)$promotion['id'] === (int)$etudiant['promotion_id'] ? 'selected' : '' ?>><?= htmlspecialchars($promotion['libelle']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="statut">Statut *</label>
                        <select id="statut" name="statut" required>
                            <option value="en_attente" <?= ($etudiant['statut'] ?? '') === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                            <option value="actif" <?= ($etudiant['statut'] ?? '') === 'actif' ? 'selected' : '' ?>>Actif</option>
                            <option value="suspendu" <?= ($etudiant['statut'] ?? '') === 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
                            <option value="diplome" <?= ($etudiant['statut'] ?? '') === 'diplome' ? 'selected' : '' ?>>Diplômé</option>
                            <option value="abandon" <?= ($etudiant['statut'] ?? '') === 'abandon' ? 'selected' : '' ?>>Abandon</option>
                        </select>
                    </div>
                </div>

                <div class="card-header" style="margin-top:24px;">
                    <h2 class="card-title">Photo</h2>
                </div>
                <div class="form-group">
                    <?php if (!empty($etudiant['photo'])): ?>
                        <img id="photo-preview" src="<?= BASE_URL ?>/uploads/photos/<?= htmlspecialchars($etudiant['photo']) ?>" alt="Photo actuelle" class="avatar avatar-large" />
                    <?php else: ?>
                        <span id="photo-preview" class="avatar avatar-large avatar-initials"><?= strtoupper(substr($etudiant['nom'] ?? 'A', 0, 1)) ?></span>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="photo">Télécharger une nouvelle photo</label>
                    <input type="file" id="photo" name="photo" accept="image/*">
                </div>
            </div>
        </div>
        <div style="display:flex; gap:12px; margin-top:24px; justify-content:flex-end;">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="<?= BASE_URL ?>/etudiants/show/<?= $etudiant['id'] ?>" class="btn btn-secondary">Annuler</a>
        </div>
    </form>
</div>

<script>
    const photoInput = document.getElementById('photo');
    const photoPreview = document.getElementById('photo-preview');

    photoInput?.addEventListener('change', event => {
        const file = event.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = e => {
            if (photoPreview.tagName.toLowerCase() === 'img') {
                photoPreview.src = e.target.result;
            } else {
                const img = document.createElement('img');
                img.className = 'avatar avatar-large';
                img.src = e.target.result;
                photoPreview.replaceWith(img);
            }
        };
        reader.readAsDataURL(file);
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>