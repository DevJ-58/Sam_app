<?php
/** @var array $promotions */
/** @var array $ecs */
/** @var array $annees */
/** @var array $allStudents */
/** @var array $promotionStudents */
/** @var string|null $error */
require __DIR__ . '/../layout/header.php';
?>
<div class="page-header">
    <h1>Déclaration d'absence</h1>
</div>

<div class="card">
    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="tabs">
        <button type="button" class="tab-button active" data-panel="panel-individuel">Individuelle</button>
        <button type="button" class="tab-button" data-panel="panel-groupe">Par cours</button>
    </div>

    <form method="post" action="<?= BASE_URL ?>/absences/store" id="absence-form">
        <input type="hidden" name="mode" id="mode-field" value="individuel">

        <div id="panel-individuel" class="tab-panel active">
            <div class="form-grid">
                <div class="form-group">
                    <label for="annee_academique_id">Année académique</label>
                    <select id="annee_academique_id" name="annee_academique_id" required>
                        <option value="">Sélectionner</option>
                        <?php foreach ($annees as $annee): ?>
                            <option value="<?= $annee['id'] ?>"><?= htmlspecialchars($annee['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="ec_id">Module</label>
                    <select id="ec_id" name="ec_id" required>
                        <option value="">Sélectionner</option>
                        <?php foreach ($ecs as $ec): ?>
                            <option value="<?= $ec['id'] ?>"><?= htmlspecialchars($ec['code'] . ' - ' . $ec['libelle'] . ' (' . $ec['ue_libelle'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="etudiant_id">Étudiant</label>
                    <select id="etudiant_id" name="etudiant_id" required>
                        <option value="">Sélectionner</option>
                        <?php foreach ($allStudents as $student): ?>
                            <option value="<?= $student['id'] ?>"><?= htmlspecialchars($student['nom'] . ' ' . $student['prenom'] . ' - ' . $student['matricule']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date_absence">Date d'absence</label>
                    <input type="date" id="date_absence" name="date_absence" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label for="nb_heures">Nombre d'heures</label>
                    <input type="number" step="0.5" min="0.5" id="nb_heures" name="nb_heures" value="1" required>
                </div>
                <div class="form-group">
                    <label for="motif">Motif</label>
                    <textarea id="motif" name="motif"></textarea>
                </div>
                <div class="form-group" style="align-self:flex-end;">
                    <label><input type="checkbox" id="justifiee" name="justifiee"> Justifiée</label>
                </div>
            </div>
        </div>

        <div id="panel-groupe" class="tab-panel">
            <div class="form-grid">
                <div class="form-group">
                    <label for="promotion_id">Niveau</label>
                    <select id="promotion_id" name="promotion_id">
                        <?php foreach ($promotions as $promotion): ?>
                            <option value="<?= $promotion['id'] ?>"><?= htmlspecialchars($promotion['libelle'] . ' - ' . $promotion['filiere_libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="group_ec_id">Module</label>
                    <select id="group_ec_id" name="ec_id">
                        <option value="">Sélectionner</option>
                        <?php foreach ($ecs as $ec): ?>
                            <option value="<?= $ec['id'] ?>"><?= htmlspecialchars($ec['code'] . ' - ' . $ec['libelle'] . ' (' . $ec['ue_libelle'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="group_date_absence">Date d'absence</label>
                    <input type="date" id="group_date_absence" name="date_absence" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label for="group_nb_heures">Nombre d'heures</label>
                    <input type="number" step="0.5" min="0.5" id="group_nb_heures" name="nb_heures" value="1">
                </div>
                <div class="form-group">
                    <label for="group_motif">Motif</label>
                    <textarea id="group_motif" name="motif"></textarea>
                </div>
                <div class="form-group" style="align-self:flex-end;">
                    <label><input type="checkbox" id="group_justifiee" name="justifiee"> Justifiée</label>
                </div>
            </div>

            <div class="card" style="margin-top:24px;">
                <div class="card-header">
                    <div class="card-title">Sélection des étudiants</div>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th></th>
                                <th>Nom</th>
                                <th>Matricule</th>
                                <th>Total absences module</th>
                            </tr>
                        </thead>
                        <tbody id="promotion-students-body">
                            <?php if (empty($promotionStudents)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">Sélectionnez un niveau pour charger les étudiants.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($promotionStudents as $student): ?>
                                    <tr>
                                        <td><input type="checkbox" name="etudiants[]" value="<?= $student['id'] ?>"></td>
                                        <td><?= htmlspecialchars($student['nom'] . ' ' . $student['prenom']) ?></td>
                                        <td><?= htmlspecialchars($student['matricule']) ?></td>
                                        <td><?= htmlspecialchars(number_format($student['total_heures'] ?? 0, 1)) ?> h</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-24">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="<?= BASE_URL ?>/absences" class="btn btn-secondary">Annuler</a>
        </div>
    </form>
</div>

<script>
    const tabs = document.querySelectorAll('.tab-button');
    const panels = document.querySelectorAll('.tab-panel');
    const modeField = document.getElementById('mode-field');
    const promotionSelect = document.getElementById('promotion_id');
    const groupEcSelect = document.getElementById('group_ec_id');
    const studentsBody = document.getElementById('promotion-students-body');

    tabs.forEach(button => {
        button.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(panel => panel.classList.remove('active'));
            button.classList.add('active');
            document.getElementById(button.dataset.panel).classList.add('active');
            modeField.value = button.dataset.panel === 'panel-groupe' ? 'cours' : 'individuel';
        });
    });

    async function loadPromotionStudents() {
        const promotionId = promotionSelect.value;
        const ecId = groupEcSelect.value;
        if (!promotionId) {
            studentsBody.innerHTML = '<tr><td colspan="4" class="text-center">Sélectionnez un niveau pour charger les étudiants.</td></tr>';
            return;
        }

        const params = new URLSearchParams({ promotion_id: promotionId });
        if (ecId) {
            params.set('ec_id', ecId);
        }

        const response = await fetch('<?= BASE_URL ?>/absences/getetudiantsbypromotion?' + params.toString());
        if (!response.ok) {
            studentsBody.innerHTML = '<tr><td colspan="4" class="text-center">Erreur lors du chargement des étudiants.</td></tr>';
            return;
        }

        const students = await response.json();
        if (!students.length) {
            studentsBody.innerHTML = '<tr><td colspan="4" class="text-center">Aucun étudiant trouvé pour ce niveau.</td></tr>';
            return;
        }

        studentsBody.innerHTML = '';
        students.forEach(student => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><input type="checkbox" name="etudiants[]" value="${student.id}"></td>
                <td>${student.nom} ${student.prenom}</td>
                <td>${student.matricule}</td>
                <td>${student.total_heures.toFixed(1)} h</td>
            `;
            studentsBody.appendChild(row);
        });
    }

    promotionSelect.addEventListener('change', loadPromotionStudents);
    groupEcSelect.addEventListener('change', loadPromotionStudents);
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>