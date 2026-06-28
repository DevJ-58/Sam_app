<?php
$pageTitle = 'Saisie des notes';
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <div>
        <h1>Saisie des notes</h1>
        <p class="text-muted">Niveau <?= htmlspecialchars($promotion['libelle'] . ' / ' . $promotion['filiere_libelle']) ?> - Semestre <?= htmlspecialchars($semestre) ?> - <?= ucfirst(htmlspecialchars($session)) ?> - Année <?= htmlspecialchars($anneeId) ?></p>
    </div>
</div>

<div class="card mb-24">
    <div class="card-header">
        <div>
            <div class="card-title"><?= htmlspecialchars($ec['code'] . ' — ' . $ec['libelle']) ?></div>
            <div class="text-muted">UE <?= htmlspecialchars($ec['ue_code'] . ' — ' . $ec['ue_libelle']) ?> | Coeff <?= htmlspecialchars($ec['coefficient']) ?> | Crédits <?= htmlspecialchars($ec['credits_ects']) ?> | Type <?= htmlspecialchars($ec['type_cours']) ?></div>
        </div>
    </div>
    <form id="notesForm" method="post" action="<?= BASE_URL ?>/notes/store">
        <input type="hidden" name="promotion_id" value="<?= htmlspecialchars($promotionId) ?>">
        <input type="hidden" name="semestre" value="<?= htmlspecialchars($semestre) ?>">
        <input type="hidden" name="ec_id" value="<?= htmlspecialchars($ecId) ?>">
        <input type="hidden" name="annee_academique_id" value="<?= htmlspecialchars($anneeId) ?>">
        <input type="hidden" name="session" value="<?= htmlspecialchars($session) ?>">

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Matricule</th>
                        <th>Nom complet</th>
                        <th>Note /20</th>
                        <th>Observation</th>
                        <?php if ($session === 'rattrapage'): ?>
                            <th>Ancienne note</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><span class="badge badge-primary"><?= htmlspecialchars($row['etudiant']['matricule']) ?></span></td>
                            <td><?= htmlspecialchars($row['etudiant']['nom'] . ' ' . $row['etudiant']['prenom']) ?></td>
                            <td>
                                <input type="number" min="0" max="20" step="0.25" name="notes[<?= htmlspecialchars($row['etudiant']['id']) ?>]" value="<?= htmlspecialchars($row['note']) ?>" class="note-input" placeholder="0.00">
                            </td>
                            <td>
                                <input type="text" name="observations[<?= htmlspecialchars($row['etudiant']['id']) ?>]" value="<?= htmlspecialchars($row['observation']) ?>" placeholder="RAS">
                            </td>
                            <?php if ($session === 'rattrapage'): ?>
                                <td><span class="text-muted"><?= $row['old_note'] !== null ? htmlspecialchars(number_format((float)$row['old_note'], 2)) : '—' ?></span></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card mb-24" style="position:sticky;bottom:0;left:0;right:0;z-index:10;background:#FFFFFF;border-top:1px solid #E2E8F0;padding:16px;display:flex;justify-content:space-between;align-items:center;gap:16px;">
            <div>
                <div class="text-muted">Moyenne live</div>
                <div id="liveAverage" style="font-size:20px;font-weight:700;">0.00</div>
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <button type="button" id="resetNotes" class="btn btn-secondary">Tout mettre à 0</button>
                <button type="submit" class="btn btn-primary">Enregistrer les notes</button>
            </div>
        </div>
    </form>
</div>

<script>
    const noteInputs = Array.from(document.querySelectorAll('.note-input'));
    const averageEl = document.getElementById('liveAverage');
    const form = document.getElementById('notesForm');
    const resetButton = document.getElementById('resetNotes');

    const updateAverage = () => {
        let total = 0;
        let count = 0;
        noteInputs.forEach(input => {
            const value = parseFloat(input.value.replace(',', '.'));
            if (!Number.isNaN(value)) {
                total += value;
                count += 1;
                input.style.background = value >= 10 ? 'rgba(220, 240, 245, 0.8)' : 'rgba(254, 226, 226, 0.9)';
            } else {
                input.style.background = '#FFFFFF';
            }
        });
        averageEl.textContent = count > 0 ? total / count >= 0 ? (total / count).toFixed(2) : '0.00' : '0.00';
    };

    noteInputs.forEach(input => {
        input.addEventListener('input', updateAverage);
    });
    updateAverage();

    resetButton.addEventListener('click', () => {
        noteInputs.forEach(input => {
            input.value = '';
            input.style.background = '#FFFFFF';
        });
        updateAverage();
    });

    form.addEventListener('submit', event => {
        const emptyCount = noteInputs.filter(i => i.value.trim() === '').length;
        if (emptyCount > 0 && !confirm('Certaines notes sont vides. Continuer l’enregistrement ?')) {
            event.preventDefault();
        }
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>