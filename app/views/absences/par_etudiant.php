<?php
/** @var array $etudiant */
/** @var array $absences */
/** @var array $summary */
require __DIR__ . '/../layout/header.php';
?>
<div class="page-header">
    <h1>Absences de <?= htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) ?></h1>
    <a href="<?= BASE_URL ?>/absences" class="btn btn-secondary">Retour à la liste</a>
</div>

<div class="grid-2 stats-grid mb-24">
    <div class="card">
        <div class="card-header"><div class="card-title">Niveau</div></div>
        <div><?= htmlspecialchars($etudiant['promotion_libelle'] . ' / ' . $etudiant['filiere_libelle']) ?></div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">Total heures d'absence</div></div>
        <div style="font-size:32px; font-weight:700;"><?= htmlspecialchars(number_format($summary['total_heures'], 1)) ?> h</div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">Absences justifiées</div></div>
        <div><?= htmlspecialchars($summary['justifiees']) ?></div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">Absences non justifiées</div></div>
        <div><?= htmlspecialchars($summary['non_justifiees']) ?></div>
    </div>
</div>

<div class="card mb-24">
    <div class="card-header"><div class="card-title">Taux d'absentéisme</div></div>
    <div><?= htmlspecialchars($summary['absence_rate']) ?> %</div>
</div>

<div class="card mb-24">
    <div class="card-header"><div class="card-title">Résumé par module</div></div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Module</th>
                    <th>UE</th>
                    <th>Volume horaire</th>
                    <th>Heures manquées</th>
                    <th>Taux module</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($summary['ec'])): ?>
                    <tr>
                        <td colspan="5" class="text-center">Aucune absence enregistrée.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($summary['ec'] as $ec): ?>
                        <tr>
                            <td><?= htmlspecialchars($ec['code'] . ' - ' . $ec['libelle']) ?></td>
                            <td><?= htmlspecialchars($ec['ue_libelle']) ?></td>
                            <td><?= htmlspecialchars(number_format($ec['volume_horaire'], 1)) ?> h</td>
                            <td><?= htmlspecialchars(number_format($ec['total_heures'], 1)) ?> h</td>
                            <td><?= htmlspecialchars($ec['volume_horaire'] > 0 ? round($ec['total_heures'] / $ec['volume_horaire'] * 100, 1) : 0) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Détail des absences</div></div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Module</th>
                    <th>UE</th>
                    <th>Heures</th>
                    <th>Justifiée</th>
                    <th>Motif</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($absences)): ?>
                    <tr>
                        <td colspan="6" class="text-center">Aucune absence enregistrée.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($absences as $absence): ?>
                        <tr>
                            <td><?= htmlspecialchars($absence['date_absence']) ?></td>
                            <td><?= htmlspecialchars($absence['ec_code'] . ' - ' . $absence['ec_libelle']) ?></td>
                            <td><?= htmlspecialchars($absence['ue_libelle']) ?></td>
                            <td><?= htmlspecialchars($absence['nb_heures']) ?> h</td>
                            <td><span class="badge <?= $absence['justifiee'] ? 'badge-success' : 'badge-warning' ?>"><?= $absence['justifiee'] ? 'Oui' : 'Non' ?></span></td>
                            <td><?= htmlspecialchars($absence['motif'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>