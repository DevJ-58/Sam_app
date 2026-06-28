<?php
/** @var array $promotions */
/** @var array $filieres */
/** @var array $anneesAcademiques */
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <h1>Gestion des niveaux</h1>
    <button class="btn btn-primary" onclick="resetPromotionForm()">Nouveau niveau</button>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Niveaux</h2>
            <p class="text-muted">Organisez les cohortes par filière, année académique et niveau.</p>
        </div>
    </div>
    <?php if (empty($promotions)): ?>
        <div class="text-center mt-24">Aucun niveau défini pour le moment.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Libellé</th>
                        <th>Filière</th>
                        <th>Année académique</th>
                        <th>Année d'étude</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($promotions as $promotion): ?>
                    <tr>
                        <td><?= htmlspecialchars($promotion['libelle']) ?></td>
                        <td><?= htmlspecialchars($promotion['filiere_libelle']) ?></td>
                        <td><?= htmlspecialchars($promotion['annee_libelle']) ?></td>
                        <td><?= htmlspecialchars($promotion['annee_etude']) ?></td>
                        <td>
                            <button type="button"
                                    title="Modifier"
                                    onclick='openPromotionForm(<?= json_encode($promotion) ?>)'
                                    style="display:inline-flex; align-items:center; justify-content:center;
                                           width:32px; height:32px; border-radius:8px;
                                           background:rgba(26,111,191,0.08); color:#1A6FBF;
                                           border:1px solid rgba(26,111,191,0.2);
                                           cursor:pointer; transition:all 0.2s; border:none;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="2"
                                     stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </button>
                            <form action="<?= BASE_URL ?>/admin/delete" method="post" style="display:inline-flex; margin-left:8px;">
                                <input type="hidden" name="entity" value="promotions">
                                <input type="hidden" name="id" value="<?= $promotion['id'] ?>">
                                <button type="submit"
                                        title="Supprimer"
                                        onclick="return confirm('Supprimer ce niveau ?')"
                                        style="display:inline-flex; align-items:center; justify-content:center;
                                               width:32px; height:32px; border-radius:8px;
                                               background:rgba(220,38,38,0.08); color:#DC2626;
                                               border:1px solid rgba(220,38,38,0.2);
                                               cursor:pointer; transition:all 0.2s; border:none;">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor" stroke-width="2"
                                         stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                        <path d="M10 11v6"/>
                                        <path d="M14 11v6"/>
                                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                    </svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="modal" id="promotion-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h3 id="promotion-modal-title">Nouveau niveau</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('promotion-modal')">Fermer</button>
        </div>
        <form id="promotion-form" action="<?= BASE_URL ?>/admin/store" method="post">
            <input type="hidden" name="entity" value="promotions">
            <input type="hidden" name="id" id="promotion-id" value="">
            <input type="hidden" name="annee_etude" id="annee_etude_hidden" value="1">
            <input type="hidden" name="semestre_courant" value="1">
            <div class="form-grid">
                <div class="form-group">
                    <label>Niveau <span style="color:red">*</span></label>
                    <select id="promotion-libelle" name="libelle" required>
                        <option value="">-- Choisir --</option>
                        <option value="L1">L1 — Licence 1</option>
                        <option value="L2">L2 — Licence 2</option>
                        <option value="L3">L3 — Licence 3</option>
                        <option value="M1">M1 — Master 1</option>
                        <option value="M2">M2 — Master 2</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="promotion-filiere">Filière <span style="color:red">*</span></label>
                    <select id="promotion-filiere" name="filiere_id" required>
                        <option value="">Sélectionnez une filière</option>
                        <?php foreach ($filieres as $filiere): ?>
                            <option value="<?= $filiere['id'] ?>"><?= htmlspecialchars($filiere['code'] . ' - ' . $filiere['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="promotion-annee">Année académique <span style="color:red">*</span></label>
                    <select id="promotion-annee" name="annee_academique_id" required>
                        <option value="">Sélectionnez une année</option>
                        <?php foreach ($anneesAcademiques as $annee): ?>
                            <option value="<?= $annee['id'] ?>"><?= htmlspecialchars($annee['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn btn-primary">Enregistrer le niveau</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    document.getElementById(id).classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

function resetPromotionForm() {
    openModal('promotion-modal');
    document.getElementById('promotion-modal-title').textContent = 'Nouveau niveau';
    document.getElementById('promotion-form').action = '<?= BASE_URL ?>/admin/store';
    document.getElementById('promotion-id').value = '';
    document.getElementById('promotion-libelle').value = '';
    document.getElementById('promotion-filiere').value = '';
    document.getElementById('promotion-annee').value = '';
    document.getElementById('annee_etude_hidden').value = 1;
}

function openPromotionForm(promotion) {
    openModal('promotion-modal');
    document.getElementById('promotion-modal-title').textContent = 'Modifier le niveau';
    document.getElementById('promotion-form').action = '<?= BASE_URL ?>/admin/update';
    document.getElementById('promotion-id').value = promotion.id;
    document.getElementById('promotion-libelle').value = promotion.libelle;
    document.getElementById('promotion-filiere').value = promotion.filiere_id;
    document.getElementById('promotion-annee').value = promotion.annee_academique_id;
    document.getElementById('annee_etude_hidden').value = promotion.annee_etude;
}

document.querySelector('#promotion-modal form').addEventListener('submit', function () {
    if (!document.getElementById('promotion-id').value) {
        this.action = '<?= BASE_URL ?>/admin/store';
    }
});

(function () {
    const libelleSelect = document.getElementById('promotion-libelle');
    const anneeEtudeHidden = document.getElementById('annee_etude_hidden');
    const map = {L1: 1, L2: 2, L3: 3, M1: 1, M2: 2};

    if (libelleSelect && anneeEtudeHidden) {
        libelleSelect.addEventListener('change', function () {
            anneeEtudeHidden.value = map[this.value] || 1;
        });
    }
})();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
