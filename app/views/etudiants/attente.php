<?php
/** @var array $inscriptions */
/** @var array $promotions */
/** @var array $filieres */
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <div>
        <h1>Inscriptions en attente</h1>
        <p class="text-muted">Ces demandes ont été soumises via le formulaire d'inscription en ligne.</p>
    </div>
    <a href="<?= BASE_URL ?>/etudiants" class="btn btn-secondary">Retour aux étudiants</a>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Demandes en attente</h2>
    </div>

    <?php if (empty($inscriptions)): ?>
        <div class="text-center mt-24">
            <div class="badge badge-success" style="display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; border-radius:50%; padding:0; margin:0 auto 16px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
            <p class="mt-16">Aucune inscription en attente de validation.</p>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date demande</th>
                        <th>Nom complet</th>
                        <th>Email</th>
                        <th>Filière souhaitée</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inscriptions as $inscription): ?>
                        <tr>
                            <td><?= htmlspecialchars($inscription['date_inscription'] ?? $inscription['created_at'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(trim(($inscription['nom'] ?? '') . ' ' . ($inscription['prenom'] ?? ''))) ?></td>
                            <td><?= htmlspecialchars($inscription['email'] ?? '') ?></td>
                            <td><?= htmlspecialchars($inscription['filiere_libelle'] ?? '-') ?></td>
                            <td style="white-space:nowrap;">
                                <div style="display:flex; gap:8px; align-items:center;">
                                    <button type="button"
                                            title="Valider l'inscription"
                                            onclick='openValidateModal(<?= json_encode($inscription, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                            style="display:inline-flex; align-items:center; justify-content:center;
                                                   gap:8px; padding:8px 12px; border-radius:10px;
                                                   background:rgba(22,163,74,0.08); color:#16A34A;
                                                   border:1px solid rgba(22,163,74,0.2);
                                                   cursor:pointer; transition:all 0.2s; border:none; text-decoration:none;">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                             stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"/>
                                            <polyline points="9 12 11 14 15 10"/>
                                        </svg>
                                        <span>Valider</span>
                                    </button>
                                    <form action="<?= BASE_URL ?>/etudiants/rejeterInscription" method="post" style="display:inline-flex; margin:0;">
                                        <input type="hidden" name="inscription_id" value="<?= $inscription['id'] ?>">
                                        <button type="submit"
                                                title="Rejeter l'inscription"
                                                onclick="return confirm('Rejeter cette inscription ?')"
                                                style="display:inline-flex; align-items:center; justify-content:center;
                                                       gap:8px; padding:8px 12px; border-radius:10px;
                                                       background:rgba(220,38,38,0.08); color:#DC2626;
                                                       border:1px solid rgba(220,38,38,0.2);
                                                       cursor:pointer; transition:all 0.2s; border:none; text-decoration:none;">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                 stroke="currentColor" stroke-width="2"
                                                 stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="10"/>
                                                <line x1="15" y1="9" x2="9" y2="15"/>
                                                <line x1="9" y1="9" x2="15" y2="15"/>
                                            </svg>
                                            <span>Rejeter</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="modal" id="validate-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h3>Valider l'inscription</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('validate-modal')">Fermer</button>
        </div>
        <form action="<?= BASE_URL ?>/etudiants/validerInscription" method="post">
            <input type="hidden" name="inscription_id" id="inscription-id" value="">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nom complet</label>
                    <p id="inscription-name" class="text-muted"></p>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <p id="inscription-email" class="text-muted"></p>
                </div>
                <div class="form-group">
                    <label>Filière actuelle</label>
                    <p id="inscription-filiere" class="text-muted"></p>
                </div>
                <div class="form-group">
                    <label for="promotion_id">Affecter au niveau</label>
                    <select id="promotion_id" name="promotion_id" required>
                        <option value="">Sélectionnez un niveau</option>
                        <?php foreach ($promotions as $promotion): ?>
                            <option value="<?= $promotion['id'] ?>">
                                <?= htmlspecialchars($promotion['filiere_libelle']
                                    . ' — ' . $promotion['libelle']
                                    . ' (' . $promotion['annee_libelle'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p style="font-size:12px;color:var(--color-text-secondary);margin-top:6px">
                        Le niveau actuel est pré-sélectionné.
                        Vous pouvez le modifier avant de confirmer.
                    </p>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label for="modal-notes">Informations</label>
                    <p class="text-muted">Choisissez le niveau de rattachement puis confirmez l'inscription.</p>
                </div>
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn btn-primary">Confirmer l'inscription</button>
            </div>
        </form>
    </div>
</div>

<script>
function openValidateModal(inscription) {
    // Remplir les infos du récap
    document.getElementById('inscription-id').value = inscription.id;
    document.getElementById('inscription-name').textContent =
        inscription.nom + ' ' + inscription.prenom;
    document.getElementById('inscription-email').textContent =
        inscription.email;
    document.getElementById('inscription-filiere').textContent =
        inscription.filiere_libelle || inscription.promotion_libelle || '-';

    // Pré-sélectionner la promotion déjà assignée à l'étudiant
    const select = document.getElementById('promotion_id');
    if (inscription.promotion_id) {
        select.value = inscription.promotion_id;
    } else {
        select.value = '';
    }

    // Ouvrir le modal
    document.getElementById('validate-modal').classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

// Fermeture en cliquant sur l'overlay
document.getElementById('validate-modal')
    .addEventListener('click', function(e) {
        if (e.target === this) closeModal('validate-modal');
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>