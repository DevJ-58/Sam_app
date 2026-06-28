<?php
$pageTitle = 'Bulletin de notes';
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <div>
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
        <p class="text-muted">Bulletin imprimable pour le semestre sélectionné.</p>
    </div>
    <button class="btn btn-primary" onclick="window.print()">Imprimer</button>
</div>

<style>
    @media print {
        .sidebar, .topbar, .btn, button { display: none !important; }
        body { background: #FFFFFF; }
        .page-content { padding: 0; }
        .card { box-shadow: none !important; border-color: #E2E8F0 !important; }
    }
    .bulletin-header { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 24px; }
    .bulletin-info { background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; padding: 20px; width: 100%; }
    .bulletin-table th, .bulletin-table td { padding: 12px; border-bottom: 1px solid #E2E8F0; }
    .bulletin-table th { background: #F8FAFC; }
    .bulletin-brand { display: flex; align-items: center; gap: 16px; margin-bottom: 24px; }
    .bulletin-brand .brand-block { background: #F1F5F9; border-radius: 14px; padding: 16px; }
</style>

<?php
// Sécurité: certaines routes peuvent envoyer des variables incomplètes
if (!isset($etudiant) || !is_array($etudiant)) {
    $etudiant = [];
}
if (!isset($activeSemester) || !is_array($activeSemester)) {
    $activeSemester = [];
}
?>


<div class="card mb-24">
    <div class="bulletin-brand">

        <div class="brand-block">
            <div class="card-title">BULLETIN DE NOTES</div>
            <div class="text-muted">Université • Académie</div>
        </div>
        <div class="brand-block">
            <div><strong>Étudiant :</strong> <?= htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) ?></div>
            <div><strong>Matricule :</strong> <?= htmlspecialchars($etudiant['matricule'] ?? '-') ?></div>
            <div><strong>Filière :</strong> <?= htmlspecialchars($etudiant['filiere_libelle'] ?? '-') ?></div>
        </div>
    </div>

    <div class="bulletin-info">
        <div class="grid-2">
            <div>
                <strong>Niveau :</strong> <?= htmlspecialchars($etudiant['promotion_libelle'] ?? '-') ?><br>
                <strong>Année académique :</strong> <?= htmlspecialchars($activeSemester['annee_libelle'] ?? '-') ?><br>
                <strong>Semestre :</strong> <?= htmlspecialchars($activeSemester['semestre'] ?? '-') ?>
            </div>
            <div>
                <strong>Moyenne semestre :</strong> <?= number_format($activeSemester['moyenne_semestre'] ?? 0, 2) ?>/20<br>
                <strong>Crédits :</strong> <?= htmlspecialchars($activeSemester['credits'] ?? 0) ?>/<?= CREDITS_PAR_SEMESTRE ?><br>
                <strong>Statut :</strong> <?= ucfirst(htmlspecialchars($activeSemester['statut'] ?? 'en_cours')) ?>
            </div>
        </div>
    </div>
</div>

<?php if (!is_array($activeSemester) || empty($activeSemester)): ?>
    <div class="card text-center" style="margin-top:24px;">
        <div class="mt-24">Aucune donnée de bulletin disponible pour ce semestre.</div>
    </div>
<?php elseif (!empty($activeSemester['ues'])): ?>
    <?php foreach ($activeSemester['ues'] as $ue): ?>
        <div class="card mb-24">
            <div class="card-header">
                <div>
                    <div class="card-title"><?= htmlspecialchars($ue['ue_code'] . ' — ' . $ue['ue_libelle']) ?></div>
                    <div class="text-muted">Moyenne UE : <?= number_format($ue['moyenne'], 2) ?> • Crédits : <?= htmlspecialchars($ue['ue_credits']) ?></div>
                </div>
            </div>
            <div class="table-container">
                <table class="bulletin-table">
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
    <?php endforeach; ?>
<?php else: ?>
    <div class="card text-center">
        <div class="mt-24">Aucune note disponible pour ce semestre.</div>
    </div>
<?php endif; ?>

<div class="card" style="margin-top:24px;">
    <?php $statut = $activeSemester['statut'] ?? 'en_cours'; ?>
    <p><strong>Mention :</strong> <?= $statut === 'validé' ? 'Admis' : ($statut === 'compensé' ? 'Compensé' : 'Ajourné') ?></p>
    <p>Date : <?= date('d/m/Y') ?></p>
    <p style="margin-top:32px;">Signature administrateur : ____________________________</p>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>