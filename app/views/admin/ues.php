<?php
/** @var array $ues */
/** @var array $filieres */
/** @var int $filiereId */
/** @var int $semestre */
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <h1>Gestion des UE</h1>
    <button class="btn btn-primary" type="button" onclick="resetUEForm()">Nouvelle UE</button>
</div>

<div class="card mb-24">
    <form class="filter-row" action="<?= BASE_URL ?>/admin/ues" method="get">
        <div class="form-group" style="flex:1; min-width:180px;">
            <label for="filter-filiere">Filière</label>
            <select id="filter-filiere" name="filiere_id">
                <option value="">Toutes les filières</option>
                <?php foreach ($filieres as $filiere): ?>
                    <option value="<?= $filiere['id'] ?>" <?= $filiereId === (int)$filiere['id'] ? 'selected' : '' ?>><?= htmlspecialchars($filiere['code'] . ' - ' . $filiere['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1; min-width:140px;">
            <label for="filter-semestre">Semestre</label>
            <select id="filter-semestre" name="semestre">
                <option value="">Tous</option>
                <?php for ($i = 1; $i <= 10; $i++): ?>
                    <option value="<?= $i ?>" <?= $semestre === $i ? 'selected' : '' ?>><?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group" style="align-self:flex-end; margin-top:24px;">
            <button class="btn btn-secondary btn-sm" type="submit">Filtrer</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Unités d'enseignement</h2>
    </div>
    <?php if (empty($ues)): ?>
        <div class="text-center mt-24">Aucune UE disponible.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Libellé</th>
                        <th>Filière</th>
                        <th>Semestre</th>
                        <th>Crédits</th>
                        <th>Coef.</th>
                        <th>Seuil</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($ues as $ue): ?>
                    <tr>
                        <td><?= htmlspecialchars($ue['code']) ?></td>
                        <td><?= htmlspecialchars($ue['libelle']) ?></td>
                        <td><?= htmlspecialchars($ue['filiere_libelle']) ?></td>
                        <td><?= htmlspecialchars($ue['semestre']) ?></td>
                        <td><?= htmlspecialchars($ue['credits_ects']) ?></td>
                        <td><?= htmlspecialchars($ue['coefficient']) ?></td>
                        <td><?= htmlspecialchars($ue['seuil_validation']) ?></td>
                        <td>
                            <button type="button"
                                    title="Modifier"
                                    onclick='openUEForm(<?= json_encode($ue, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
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
                                <input type="hidden" name="entity" value="ues">
                                <input type="hidden" name="id" value="<?= $ue['id'] ?>">
                                <button type="submit"
                                        title="Supprimer"
                                        onclick="return confirm('Supprimer cette UE ?')"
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

<div class="modal" id="ue-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h3 id="ue-modal-title">Nouvelle UE</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('ue-modal')">Fermer</button>
        </div>
        <form id="ue-form" action="<?= BASE_URL ?>/admin/store" method="post">
            <input type="hidden" name="entity" value="ues">
            <input type="hidden" name="id" id="ue-id" value="">
            <div class="form-grid">
                <div class="form-group">
                    <label for="ue-code">Code</label>
                    <input id="ue-code" name="code" type="text" required placeholder="UE-INFO-S1-01">
                </div>
                <div class="form-group">
                    <label for="ue-libelle">Libellé</label>
                    <input id="ue-libelle" name="libelle" type="text" required placeholder="Introduction à la programmation">
                </div>
                <div class="form-group">
                    <label for="ue-filiere">Filière</label>
                    <select id="ue-filiere" name="filiere_id" required>
                        <option value="">Sélectionnez une filière</option>
                        <?php foreach ($filieres as $filiere): ?>
                            <option value="<?= $filiere['id'] ?>"><?= htmlspecialchars($filiere['code'] . ' - ' . $filiere['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="ue-semestre">Semestre</label>
                    <select id="ue-semestre" name="semestre" required>
                        <?php for ($i = 1; $i <= 10; $i++): ?>
                            <option value="<?= $i ?>"><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="ue-credits">Crédits</label>
                    <input id="ue-credits" name="credits_ects" type="number" min="0" required value="6">
                </div>
                <div class="form-group">
                    <label for="ue-coefficient">Coefficient</label>
                    <input id="ue-coefficient" name="coefficient" type="number" step="0.1" min="0.1" required value="1.00">
                </div>
                <div class="form-group">
                    <label for="ue-seuil">Seuil validation</label>
                    <input id="ue-seuil" name="seuil_validation" type="number" step="0.1" min="0" required value="10.00">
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

function resetUEForm() {
    openModal('ue-modal');
    document.getElementById('ue-modal-title').textContent = 'Nouvelle UE';
    document.getElementById('ue-form').action = '<?= BASE_URL ?>/admin/store';
    document.getElementById('ue-id').value = '';
    document.getElementById('ue-code').value = '';
    document.getElementById('ue-libelle').value = '';
    document.getElementById('ue-filiere').value = '';
    document.getElementById('ue-semestre').value = 1;
    document.getElementById('ue-credits').value = 6;
    document.getElementById('ue-coefficient').value = 1.0;
    document.getElementById('ue-seuil').value = 10.0;
}

function openUEForm(ue) {
    openModal('ue-modal');
    document.getElementById('ue-modal-title').textContent = 'Modifier l UE';
    document.getElementById('ue-form').action = '<?= BASE_URL ?>/admin/update';
    document.getElementById('ue-id').value = ue.id;
    document.getElementById('ue-code').value = ue.code;
    document.getElementById('ue-libelle').value = ue.libelle;
    document.getElementById('ue-filiere').value = ue.filiere_id;
    document.getElementById('ue-semestre').value = ue.semestre;
    document.getElementById('ue-credits').value = ue.credits_ects;
    document.getElementById('ue-coefficient').value = ue.coefficient;
    document.getElementById('ue-seuil').value = ue.seuil_validation;
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
