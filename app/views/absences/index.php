<?php
/** @var array $absences */
/** @var array $promotions */
/** @var array $ecs */
/** @var array $annees */
/** @var array $stats */
/** @var int $page */
/** @var int $totalPages */
require __DIR__ . '/../layout/header.php';
$selectedPromotion = (int)($_GET['promotion_id'] ?? 0);
$selectedEc = (int)($_GET['ec_id'] ?? 0);
$selectedAnnee = (int)($_GET['annee_academique_id'] ?? 0);
$selectedEtudiant = (int)($_GET['etudiant_id'] ?? 0);
$selectedJustifiee = isset($_GET['justifiee']) && $_GET['justifiee'] !== '' ? $_GET['justifiee'] : '';
$dateDebut = $_GET['date_debut'] ?? '';
$dateFin = $_GET['date_fin'] ?? '';
$exportQuery = http_build_query(array_filter([
    'promotion_id' => $selectedPromotion,
    'ec_id' => $selectedEc,
    'annee_academique_id' => $selectedAnnee,
    'etudiant_id' => $selectedEtudiant,
    'justifiee' => $selectedJustifiee,
    'date_debut' => $dateDebut,
    'date_fin' => $dateFin,
]));
?>
<div class="page-header">
    <h1>Absences</h1>
    <div>
        <a href="<?= BASE_URL ?>/absences/saisie" class="btn btn-primary">Déclarer une absence</a>
        <a href="<?= BASE_URL ?>/absences/exportcsv<?= $exportQuery ? '?' . $exportQuery : '' ?>" class="btn btn-secondary">Exporter CSV</a>
    </div>
</div>

<div class="stats-grid mb-24">
    <div class="stat-card" style="--card-accent: #DC2626;">
        <div class="stat-icon danger">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
                <line x1="10" y1="14" x2="14" y2="18"></line>
                <line x1="14" y1="14" x2="10" y2="18"></line>
            </svg>
        </div>
        <div class="stat-body">
            <div class="stat-value"><?= htmlspecialchars($stats['absences_auj']) ?></div>
            <div class="stat-label">Absences aujourd'hui</div>
        </div>
        <div class="stat-trend"></div>
    </div>
    <div class="stat-card" style="--card-accent: #D97706;">
        <div class="stat-icon warning">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
        </div>
        <div class="stat-body">
            <div class="stat-value"><?= htmlspecialchars($stats['etudiants_alertes']) ?></div>
            <div class="stat-label">Étudiants alertés</div>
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
            <div class="stat-value"><?= htmlspecialchars(number_format($stats['heures_mois'], 1)) ?> h</div>
            <div class="stat-label">Heures perdues ce mois</div>
        </div>
        <div class="stat-trend"></div>
    </div>
    <div class="stat-card" style="--card-accent: #16A34A;">
        <div class="stat-icon success">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>
        <div class="stat-body">
            <div class="stat-value"><?= htmlspecialchars($stats['taux_global']) ?>%</div>
            <div class="stat-label">Taux d'absentéisme</div>
        </div>
        <div class="stat-trend"></div>
    </div>
</div>

<div class="card mb-24">
    <div class="card-header">
        <div class="card-title">Filtres</div>
    </div>
    <form method="get" class="filter-row">
        <div class="form-group" style="flex:1; min-width:180px;">
            <label for="promotion_id">Niveau</label>
            <select id="promotion_id" name="promotion_id">
                <option value="">Tous</option>
                <?php foreach ($promotions as $promotion): ?>
                    <option value="<?= $promotion['id'] ?>" <?= $promotion['id'] === $selectedPromotion ? 'selected' : '' ?>>
                        <?= htmlspecialchars($promotion['libelle'] . ' - ' . $promotion['filiere_libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1; min-width:180px;">
            <label for="annee_academique_id">Année académique</label>
            <select id="annee_academique_id" name="annee_academique_id">
                <option value="">Toutes</option>
                <?php foreach ($annees as $annee): ?>
                    <option value="<?= $annee['id'] ?>" <?= $annee['id'] === $selectedAnnee ? 'selected' : '' ?>>
                        <?= htmlspecialchars($annee['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1; min-width:180px;">
            <label for="ec_id">Module</label>
            <select id="ec_id" name="ec_id">
                <option value="">Tous</option>
                <?php foreach ($ecs as $ec): ?>
                    <option value="<?= $ec['id'] ?>" <?= $ec['id'] === $selectedEc ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ec['code'] . ' - ' . $ec['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1; min-width:160px;">
            <label for="justifiee">Justifiée</label>
            <select id="justifiee" name="justifiee">
                <option value="">Toutes</option>
                <option value="1" <?= $selectedJustifiee === '1' ? 'selected' : '' ?>>Oui</option>
                <option value="0" <?= $selectedJustifiee === '0' ? 'selected' : '' ?>>Non</option>
            </select>
        </div>
        <div class="form-group" style="flex:1; min-width:160px;">
            <label for="date_debut">Date début</label>
            <input type="date" id="date_debut" name="date_debut" value="<?= htmlspecialchars($dateDebut) ?>">
        </div>
        <div class="form-group" style="flex:1; min-width:160px;">
            <label for="date_fin">Date fin</label>
            <input type="date" id="date_fin" name="date_fin" value="<?= htmlspecialchars($dateFin) ?>">
        </div>
        <div style="display:flex; align-items:flex-end; gap:12px;">
            <button type="submit" class="btn btn-primary">Appliquer</button>
            <a href="<?= BASE_URL ?>/absences" class="btn btn-secondary">Réinitialiser</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Liste des absences</div>
        <span class="badge badge-info"><?= $totalRows ?> enregistrements</span>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Étudiant</th>
                    <th>Niveau</th>
                    <th>Module / UE</th>
                    <th>Heures</th>
                    <th>Justifiée</th>
                    <th>Alerte</th>
                    <th>Motif</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($absences)): ?>
                    <tr>
                        <td colspan="9" class="text-center">Aucune absence trouvée.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($absences as $absence): ?>
                        <tr>
                            <td><?= htmlspecialchars($absence['date_absence']) ?></td>
                            <td><?= htmlspecialchars($absence['matricule'] . ' - ' . $absence['etudiant_nom'] . ' ' . $absence['etudiant_prenom']) ?></td>
                            <td><?= htmlspecialchars($absence['promotion_libelle'] . ' / ' . $absence['filiere_libelle']) ?></td>
                            <td><?= htmlspecialchars($absence['ec_code'] . ' - ' . $absence['ec_libelle'] . ' / ' . $absence['ue_libelle']) ?></td>
                            <td><?= htmlspecialchars($absence['nb_heures']) ?> h</td>
                            <td><span class="badge <?= $absence['justifiee'] ? 'badge-success' : 'badge-warning' ?>"><?= $absence['justifiee'] ? 'Oui' : 'Non' ?></span></td>
                            <td><span class="badge <?= $absence['alerte_envoyee'] ? 'badge-danger' : 'badge-info' ?>"><?= $absence['alerte_envoyee'] ? 'Envoyée' : 'Aucune' ?></span></td>
                            <td><?= htmlspecialchars($absence['motif'] ?: '-') ?></td>
                            <td style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                                <a href="<?= BASE_URL ?>/absences/edit/<?= $absence['id'] ?>"
                                   title="Modifier"
                                   style="display:inline-flex; align-items:center; justify-content:center;
                                          width:32px; height:32px; border-radius:8px;
                                          background:rgba(26,111,191,0.08); color:#1A6FBF;
                                          border:1px solid rgba(26,111,191,0.2);
                                          text-decoration:none; transition:all 0.2s;"
                                   onmouseover="this.style.background='rgba(26,111,191,0.18)'"
                                   onmouseout="this.style.background='rgba(26,111,191,0.08)'">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor" stroke-width="2"
                                         stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 20h9"/>
                                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>
                                    </svg>
                                </a>
                                <a href="<?= BASE_URL ?>/absences/paretudiant/<?= $absence['etudiant_id'] ?>" class="btn btn-secondary btn-sm">Fiche</a>
                                <form method="post" action="<?= BASE_URL ?>/absences/delete/<?= $absence['id'] ?>" onsubmit="return confirm('Supprimer cette absence ?');" style="margin:0;">
                                    <button type="submit"
                                            title="Supprimer"
                                            style="display:inline-flex; align-items:center; justify-content:center;
                                                   width:32px; height:32px; border-radius:8px;
                                                   background:rgba(220,38,38,0.08); color:#DC2626;
                                                   border:1px solid rgba(220,38,38,0.2);
                                                   cursor:pointer; transition:all 0.2s; border:none;"
                                            onmouseover="this.style.background='rgba(220,38,38,0.18)'"
                                            onmouseout="this.style.background='rgba(220,38,38,0.08)'">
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
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="<?= BASE_URL ?>/absences?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="btn <?= $i === $page ? 'active' : 'btn-secondary' ?> btn-sm"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>