<?php
/** @var array $etudiant */
/** @var array $ueStats */
/** @var array $absences */
/** @var float $overallAverage */
/** @var int $totalCredits */
/** @var int $creditsValidés */
/** @var float $absenceRate */
require __DIR__ . '/../layout/header.php';

function statusBadge(string $status): string {
    return match ($status) {
        'actif' => 'badge-success',
        'suspendu' => 'badge-warning',
        'diplome' => 'badge-primary',
        'abandon' => 'badge-danger',
        'en_attente' => 'badge-warning',
        default => 'badge-info',
    };
}

function initials(array $student): string {
    $label = trim(($student['nom'] ?? '') . ' ' . ($student['prenom'] ?? ''));
    $parts = preg_split('/\s+/', $label);
    if (count($parts) >= 2) {
        return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }
    return strtoupper(substr($label, 0, 2));
}
?>

<div class="page-header">
    <div>
        <h1>Fiche étudiant</h1>
        <p class="text-muted">Dossier complet et suivi académique</p>
    </div>
    <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
        <a href="<?= BASE_URL ?>/etudiants/edit/<?= $etudiant['id'] ?>" class="btn btn-primary">Modifier le dossier</a>
        <a href="<?= BASE_URL ?>/etudiants" class="btn btn-secondary">Retour à la liste</a>
    </div>
</div>

<div class="grid-2 gap-20">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Profil</h2>
        </div>
        <div style="display:flex; gap:18px; align-items:center; margin-bottom:24px;">
            <?php
            $photoPath = '';
            if (!empty($etudiant['photo'])) {
                $fullPath = __DIR__ . '/../../../uploads/photos/' . $etudiant['photo'];
                if (file_exists($fullPath)) {
                    $photoPath = BASE_URL . '/uploads/photos/' . htmlspecialchars($etudiant['photo']);
                }
            }
            ?>
            <?php if ($photoPath): ?>
                <img src="<?= $photoPath ?>" alt="Photo" class="avatar avatar-large" />
            <?php else: ?>
                <span class="avatar avatar-large avatar-initials"><?= initials($etudiant) ?></span>
            <?php endif; ?>
            <div>
                <div style="font-size:22px; font-weight:700; color:#0F172A; margin-bottom:8px;"><?= htmlspecialchars(trim(($etudiant['nom'] ?? '') . ' ' . ($etudiant['prenom'] ?? ''))) ?></div>
                <div><span class="badge <?= statusBadge($etudiant['statut'] ?? '') ?>"><?= htmlspecialchars($etudiant['statut'] ?? '') ?></span></div>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Date de naissance</label>
                <p><?= htmlspecialchars($etudiant['date_naissance'] ?? '-') ?></p>
            </div>
            <div class="form-group">
                <label>Email</label>
                <p><?= htmlspecialchars($etudiant['email'] ?? '-') ?></p>
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <p><?= htmlspecialchars($etudiant['telephone'] ?? '-') ?></p>
            </div>
            <div class="form-group">
                <label>Nationalité</label>
                <p><?= htmlspecialchars($etudiant['nationalite'] ?? '-') ?></p>
            </div>
            <div class="form-group" style="grid-column: span 2;">
                <label>Adresse</label>
                <p><?= nl2br(htmlspecialchars($etudiant['adresse'] ?? '-')) ?></p>
            </div>
            <div class="form-group">
                <label>Filière</label>
                <p><?= htmlspecialchars($etudiant['filiere_libelle'] ?? '-') ?></p>
            </div>
            <div class="form-group">
                <label>Niveau</label>
                <p><?= htmlspecialchars(($etudiant['filiere_libelle'] ?? '-') . ' — ' . ($etudiant['promotion_libelle'] ?? '-')) ?></p>
            </div>
            <div class="form-group">
                <label>Date d'inscription</label>
                <p><?= htmlspecialchars($etudiant['date_inscription'] ?? '-') ?></p>
            </div>
        </div>
    </div>

    <div>
        <div class="card mb-24">
            <div class="card-header">
                <h2 class="card-title">Statistiques</h2>
            </div>
            <div class="stats-grid">
                <div class="stat-card" style="--card-accent: #1A6FBF;">
                    <div class="stat-icon primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $overallAverage ?: '0.00' ?></div>
                        <div class="stat-label">Moyenne générale</div>
                    </div>
                    <div class="stat-trend"></div>
                </div>
                <div class="stat-card" style="--card-accent: #16A34A;">
                    <div class="stat-icon success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 10 12 2 2 10"></polyline>
                            <path d="M7 10v10a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V10"></path>
                            <polyline points="12 2 12 22"></polyline>
                        </svg>
                    </div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $creditsValidés ?>/<?= $totalCredits ?></div>
                        <div class="stat-label">Crédits validés</div>
                    </div>
                    <div class="stat-trend"></div>
                </div>
                <div class="stat-card" style="--card-accent: #0EA5E9;">
                    <div class="stat-icon secondary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                    </div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $absenceRate ?>%</div>
                        <div class="stat-label">Taux d'absentéisme</div>
                    </div>
                    <div class="stat-trend"></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="tabs" role="tablist">
                <button type="button" class="tab-button active" data-target="notes-panel">Notes</button>
                <button type="button" class="tab-button" data-target="absences-panel">Absences</button>
            </div>
            <div class="tab-panel active" id="notes-panel">
                <?php if (empty($ueStats)): ?>
                    <div class="text-center mt-24">Aucune note enregistrée pour cet étudiant.</div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>UE</th>
                                    <th>Moyenne UE</th>
                                    <th>Crédits</th>
                                    <th>Validée</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ueStats as $ue): ?>
                                    <tr class="ue-row">
                                        <td><strong><?= htmlspecialchars($ue['ue_code'] . ' - ' . $ue['ue_libelle']) ?></strong></td>
                                        <td><?= htmlspecialchars(number_format($ue['average'], 2)) ?></td>
                                        <td><?= htmlspecialchars($ue['ue_credits']) ?></td>
                                        <td>
                                            <?php if ($ue['validated']): ?>
                                                <span class="badge badge-success" style="display:inline-flex; align-items:center; gap:6px;">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline; vertical-align:middle;">
                                                        <polyline points="20 6 9 17 4 12"></polyline>
                                                    </svg>
                                                    Oui
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-danger" style="display:inline-flex; align-items:center; gap:6px;">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline; vertical-align:middle;">
                                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                                    </svg>
                                                    Non
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php foreach ($ue['notes'] as $ec): ?>
                                        <tr class="sub-row">
                                            <td style="padding-left:32px;"><?= htmlspecialchars($ec['ec_code'] . ' - ' . $ec['ec_libelle']) ?></td>
                                            <td><?= htmlspecialchars(number_format($ec['valeur'], 2)) ?> / 20</td>
                                            <td><?= htmlspecialchars($ec['ec_coefficient']) ?> coef</td>
                                            <td><?= htmlspecialchars($ec['ec_coefficient']) ?>h</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="tab-panel" id="absences-panel">
                <?php if (empty($absences)): ?>
                    <div class="text-center mt-24">Aucune absence enregistrée.</div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Cours</th>
                                    <th>Heures</th>
                                    <th>Justifiée</th>
                                    <th>Motif</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($absences as $absence): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($absence['date_absence']) ?></td>
                                        <td><?= htmlspecialchars($absence['ue_code'] . ' - ' . $absence['ue_libelle']) ?></td>
                                        <td><?= htmlspecialchars($absence['nb_heures']) ?></td>
                                        <td><?= $absence['justifiee'] ? 'Oui' : 'Non' ?></td>
                                        <td><?= htmlspecialchars($absence['motif'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-16"><strong>Total heures :</strong> <?= htmlspecialchars(number_format($totalAbsenceHours ?? 0, 2)) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabPanels = document.querySelectorAll('.tab-panel');
    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabPanels.forEach(panel => panel.classList.remove('active'));
            button.classList.add('active');
            document.getElementById(button.dataset.target).classList.add('active');
        });
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>