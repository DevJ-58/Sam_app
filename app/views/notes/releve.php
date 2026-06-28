<?php
$pageTitle = 'Relevé de notes';
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <div>
        <h1>Relevé de notes</h1>
        <p class="text-muted"><?= htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) ?> — <?= htmlspecialchars($etudiant['matricule'] ?? '') ?></p>
    </div>
    <a href="<?= BASE_URL ?>/notes/exportReleve/<?= htmlspecialchars($etudiant['id']) ?>" class="btn btn-primary">Télécharger PDF</a>
</div>

<div class="card mb-24">
    <div class="card-header">
        <div>
            <div class="card-title">Profil étudiant</div>
            <div class="text-muted">Filière <?= htmlspecialchars($etudiant['filiere_libelle']) ?> • Niveau <?= htmlspecialchars($etudiant['promotion_libelle']) ?></div>
        </div>
    </div>
    <div class="grid-2">
        <div>
            <p><strong>Matricule :</strong> <?= htmlspecialchars($etudiant['matricule'] ?? '-') ?></p>
            <p><strong>Nom :</strong> <?= htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) ?></p>
        </div>
        <div>
            <p><strong>Filière :</strong> <?= htmlspecialchars($etudiant['filiere_libelle'] ?? '-') ?></p>
            <p><strong>Niveau :</strong> <?= htmlspecialchars($etudiant['promotion_libelle'] ?? '-') ?></p>
        </div>
    </div>
</div>

<?php if (!empty($semesters)): ?>
    <?php foreach ($semesters as $semester): ?>
        <?php
            $status = $semester['statut'];
            $badgeClass = $status === 'validé' ? 'badge-success' : ($status === 'compensé' ? 'badge-warning' : ($status === 'ajourné' ? 'badge-danger' : 'badge-info'));
        ?>
        <div class="card mb-24">
            <div class="card-header" style="justify-content:space-between; gap:12px;">
                <div>
                    <div class="card-title">Semestre <?= htmlspecialchars($semester['semestre']) ?> — <?= htmlspecialchars($semester['annee_libelle']) ?></div>
                    <div class="text-muted">Moyenne : <?= number_format($semester['moyenne_semestre'], 2) ?>/20 • Crédits : <?= htmlspecialchars($semester['credits']) ?>/<?= CREDITS_PAR_SEMESTRE ?></div>
                </div>
                <span class="badge <?= $badgeClass ?>"><?= ucfirst(htmlspecialchars($status)) ?></span>
            </div>

            <?php foreach ($semester['ues'] as $ueId => $ue): ?>
                <?php
                    $ueStatus = $ue['moyenne'] >= $ue['ue_seuil'] ? 'validé' : ($ue['moyenne'] >= SEUIL_COMPENSATION ? 'compensé' : 'ajourné');
                    $ueBadge = $ueStatus === 'validé' ? 'badge-success' : ($ueStatus === 'compensé' ? 'badge-warning' : 'badge-danger');
                ?>
                <div class="card mb-16">
                    <div class="card-header" style="justify-content:space-between; cursor:pointer;" data-toggle="ue-<?= htmlspecialchars($ueId) ?>">
                        <div>
                            <div class="card-title"><?= htmlspecialchars($ue['ue_code'] . ' — ' . $ue['ue_libelle']) ?></div>
                            <div class="text-muted">Moy. UE : <?= number_format($ue['moyenne'], 2) ?> • Crédits : <?= htmlspecialchars($ue['ue_credits']) ?></div>
                        </div>
                        <span class="badge <?= $ueBadge ?>"><?= ucfirst($ueStatus) ?></span>
                    </div>
                    <div id="ue-<?= htmlspecialchars($ueId) ?>" class="ue-details" style="display:none;">
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Module</th>
                                        <th>Note</th>
                                        <th>Coef</th>
                                        <th>Session</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ue['ecs'] as $ec): ?>
                                        <?php foreach ($ec['notes'] as $note): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($note['ec_code'] . ' — ' . $note['ec_libelle']) ?></td>
                                                <td><?= number_format($note['valeur'], 2) ?></td>
                                                <td><?= number_format($note['ec_coefficient'], 2) ?></td>
                                                <td><?= htmlspecialchars($note['session']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card text-center">
        <div class="mt-24">Aucune donnée de relevé disponible pour cet étudiant.</div>
    </div>
<?php endif; ?>

<script>
    document.querySelectorAll('[data-toggle]').forEach(header => {
        header.addEventListener('click', () => {
            const target = document.getElementById(header.getAttribute('data-toggle'));
            if (!target) return;
            target.style.display = target.style.display === 'none' ? 'block' : 'none';
        });
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>