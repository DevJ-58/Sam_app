<?php
/** @var array $ecs */
/** @var array $ues */
/** @var int $ueId */
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <h1>Gestion des modules</h1>
    <button class="btn btn-primary" type="button" onclick="resetECForm()">Nouveau module</button>
</div>

<div class="card mb-24">
    <form class="filter-row" action="<?= BASE_URL ?>/admin/ecs" method="get">
        <div class="form-group" style="flex:1; min-width:220px;">
            <label for="filter-ue">UE</label>
            <select id="filter-ue" name="ue_id">
                <option value="">Toutes les UE</option>
                <?php foreach ($ues as $ue): ?>
                    <option value="<?= $ue['id'] ?>" <?= $ueId === (int)$ue['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ue['code'] . ' - ' . $ue['libelle'] . ' (' . $ue['filiere_libelle'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="align-self:flex-end; margin-top:24px;">
            <button class="btn btn-secondary btn-sm" type="submit">Filtrer</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Modules</h2>
    </div>
    <?php if (empty($ecs)): ?>
        <div class="text-center mt-24">Aucun module trouvé.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Libellé</th>
                        <th>Type</th>
                        <th>UE</th>
                        <th>Volume</th>
                        <th>Coef.</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($ecs as $ec): ?>
                    <tr>
                        <td><?= htmlspecialchars($ec['code']) ?></td>
                        <td><?= htmlspecialchars($ec['libelle']) ?></td>
                        <td><?= htmlspecialchars($ec['type_cours']) ?></td>
                        <td><?= htmlspecialchars($ec['ue_code'] . ' - ' . $ec['ue_libelle']) ?></td>
                        <td><?= htmlspecialchars($ec['volume_horaire']) ?> h</td>
                        <td><?= htmlspecialchars($ec['coefficient']) ?></td>
                        <td>
                            <button type="button"
                                    title="Modifier"
                                    onclick='openECForm(<?= json_encode($ec, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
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
                                <input type="hidden" name="entity" value="ecs">
                                <input type="hidden" name="id" value="<?= $ec['id'] ?>">
                                <button type="submit"
                                        title="Supprimer"
                                        onclick="return confirm('Supprimer ce module ?')"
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

<div class="modal" id="ec-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h3 id="ec-modal-title">Nouveau module</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('ec-modal')">Fermer</button>
        </div>
        <form id="ec-form" action="<?= BASE_URL ?>/admin/store" method="post">
            <input type="hidden" name="entity" value="ecs">
            <input type="hidden" name="id" id="ec-id" value="">
            <div class="form-grid">
                <div class="form-group">
                    <label for="ec-code">Code</label>
                    <input id="ec-code" name="code" type="text" required placeholder="MOD-INFO-S1-01-CM">
                </div>
                <div class="form-group">
                    <label for="ec-libelle">Libellé</label>
                    <input id="ec-libelle" name="libelle" type="text" required placeholder="Cours magistral d'algorithmique">
                </div>
                <div class="form-group">
                    <label for="ec-type">Type</label>
                    <select id="ec-type" name="type_cours" required>
                        <option value="CM">CM</option>
                        <option value="TD">TD</option>
                        <option value="TP">TP</option>
                        <option value="Stage">Stage</option>
                        <option value="Projet">Projet</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="ec-ue">UE</label>
                    <select id="ec-ue" name="ue_id" required>
                        <option value="">Sélectionnez une UE</option>
                        <?php foreach ($ues as $ue): ?>
                            <option value="<?= $ue['id'] ?>"><?= htmlspecialchars($ue['code'] . ' - ' . $ue['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="ec-volume">Volume horaire</label>
                    <input id="ec-volume" name="volume_horaire" type="number" min="1" required value="15">
                </div>
                <div class="form-group">
                    <label for="ec-coefficient">Coefficient</label>
                    <input id="ec-coefficient" name="coefficient" type="number" step="0.1" min="0.1" required value="1.00">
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

function resetECForm() {
    openModal('ec-modal');
    document.getElementById('ec-modal-title').textContent = 'Nouveau module';
    document.getElementById('ec-form').action = '<?= BASE_URL ?>/admin/store';
    document.getElementById('ec-id').value = '';
    document.getElementById('ec-code').value = '';
    document.getElementById('ec-libelle').value = '';
    document.getElementById('ec-type').value = 'CM';
    document.getElementById('ec-ue').value = '';
    document.getElementById('ec-volume').value = 15;
    document.getElementById('ec-coefficient').value = 1.0;
}

function openECForm(ec) {
    openModal('ec-modal');
    document.getElementById('ec-modal-title').textContent = 'Modifier le module';
    document.getElementById('ec-form').action = '<?= BASE_URL ?>/admin/update';
    document.getElementById('ec-id').value = ec.id;
    document.getElementById('ec-code').value = ec.code;
    document.getElementById('ec-libelle').value = ec.libelle;
    document.getElementById('ec-type').value = ec.type_cours;
    document.getElementById('ec-ue').value = ec.ue_id;
    document.getElementById('ec-volume').value = ec.volume_horaire;
    document.getElementById('ec-coefficient').value = ec.coefficient;
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
