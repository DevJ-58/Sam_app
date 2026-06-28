<?php
/** @var array $filieres */
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <h1>Gestion des filières</h1>
    <button class="btn btn-primary" type="button" onclick="resetFiliereForm()">Nouvelle filière</button>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Liste des filières</h2>
    </div>
    <?php if (empty($filieres)): ?>
        <div class="text-center mt-24">Aucune filière enregistrée pour le moment.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Libellé</th>
                        <th>Niveau</th>
                        <th>Durée</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($filieres as $filiere): ?>
                    <tr>
                        <td><?= htmlspecialchars($filiere['code']) ?></td>
                        <td><?= htmlspecialchars($filiere['libelle']) ?></td>
                        <td><?= htmlspecialchars($filiere['niveau']) ?></td>
                        <td><?= htmlspecialchars($filiere['duree_annees']) ?> ans</td>
                        <td>
                            <span class="badge <?= $filiere['actif'] ? 'badge-success' : 'badge-warning' ?>">
                                <?= $filiere['actif'] ? 'Active' : 'Désactivée' ?>
                            </span>
                        </td>
                        <td>
                            <button type="button"
                                    title="Modifier"
                                    onclick='openFiliereForm(<?= json_encode($filiere, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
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
                                <input type="hidden" name="entity" value="filieres">
                                <input type="hidden" name="id" value="<?= $filiere['id'] ?>">
                                <button type="submit"
                                        title="Désactiver"
                                        onclick="return confirm('Désactiver cette filière ?')"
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

<div class="modal" id="filiere-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h3 id="filiere-modal-title">Nouvelle filière</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('filiere-modal')">Fermer</button>
        </div>
        <form id="filiere-form" action="<?= BASE_URL ?>/admin/store" method="post">
            <input type="hidden" name="entity" value="filieres">
            <input type="hidden" name="id" id="filiere-id" value="">
            <div class="form-grid">
                <div class="form-group">
                    <label for="filiere-code">Code</label>
                    <input id="filiere-code" name="code" type="text" required placeholder="INFO-L">
                </div>
                <div class="form-group">
                    <label for="filiere-libelle">Libellé</label>
                    <input id="filiere-libelle" name="libelle" type="text" required placeholder="Info - Licence">
                </div>
                <div class="form-group">
                    <label for="filiere-niveau">Niveau</label>
                    <select id="filiere-niveau" name="niveau" required>
                        <option value="Licence">Licence</option>
                        <option value="Master">Master</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="filiere-duree">Durée (années)</label>
                    <input id="filiere-duree" name="duree_annees" type="number" min="1" max="10" required value="3">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>
                        <input id="filiere-actif" name="actif" type="checkbox" checked>
                        Activer la filière immédiatement
                    </label>
                </div>
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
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

function resetFiliereForm() {
    openModal('filiere-modal');
    document.getElementById('filiere-modal-title').textContent = 'Nouvelle filière';
    document.getElementById('filiere-form').action = '<?= BASE_URL ?>/admin/store';
    document.getElementById('filiere-id').value = '';
    document.getElementById('filiere-code').value = '';
    document.getElementById('filiere-libelle').value = '';
    document.getElementById('filiere-niveau').value = 'Licence';
    document.getElementById('filiere-duree').value = 3;
    document.getElementById('filiere-actif').checked = true;
}

function openFiliereForm(filiere) {
    openModal('filiere-modal');
    document.getElementById('filiere-modal-title').textContent = 'Modifier la filière';
    document.getElementById('filiere-form').action = '<?= BASE_URL ?>/admin/update';
    document.getElementById('filiere-id').value = filiere.id;
    document.getElementById('filiere-code').value = filiere.code;
    document.getElementById('filiere-libelle').value = filiere.libelle;
    document.getElementById('filiere-niveau').value = filiere.niveau;
    document.getElementById('filiere-duree').value = filiere.duree_annees;
    document.getElementById('filiere-actif').checked = filiere.actif == 1;
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
