<?php
/**
 * Vue hiérarchique pour les étudiants :
 * - $mode === 'filieres' : affiche les filières actives
 * - $mode === 'niveaux'  : affiche les niveaux d'une filière
 * - $mode === 'liste'    : affiche la liste des étudiants d'un niveau
 */
require __DIR__ . '/../layout/header.php';

// Defaults for variables that may not be set for every mode
$mode = $mode ?? 'filieres';
$niveaux = $niveaux ?? [];
$filieres = $filieres ?? [];
$promotions = $promotions ?? [];
$filiere = $filiere ?? [];
$etudiants = $etudiants ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$promotion = $promotion ?? [];
$pendingCount = $pendingCount ?? 0;

function badgeClass(string $statut): string {
    return match ($statut) {
        'actif' => 'badge-success',
        'suspendu' => 'badge-warning',
        'diplome' => 'badge-primary',
        'abandon' => 'badge-danger',
        'en_attente' => 'badge-warning',
        default => 'badge-info',
    };
}

function avatarInitials(array $student): string {
    $label = trim(($student['nom'] ?? '') . ' ' . ($student['prenom'] ?? ''));
    $parts = preg_split('/\s+/', $label);
    if (count($parts) >= 2) {
        return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }
    return strtoupper(substr($label, 0, 2));
}
?>

<div class="page-header">
    <h1>Étudiants</h1>
    <div style="display:flex; gap:12px; align-items:center;">
        <a href="<?= BASE_URL ?>/etudiants/attente"
           class="btn btn-secondary"
           style="position:relative; display:inline-flex;
                  align-items:center; gap:8px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            Inscriptions en attente
            <?php if (($pendingCount ?? 0) > 0): ?>
            <span style="background:#EF4444; color:white; font-size:10px;
                         font-weight:700; padding:2px 7px; border-radius:999px;
                         line-height:1.4;">
                <?= $pendingCount ?>
            </span>
            <?php endif; ?>
        </a>
        <a href="<?= BASE_URL ?>/etudiants/import" class="btn btn-primary">Importer</a>
    </div>
</div>

<?php if (($mode ?? '') === 'filieres'): ?>
    <div style="display:grid;
                grid-template-columns:repeat(auto-fill, minmax(240px,1fr));
                gap:16px;">
        <?php foreach ($filieres as $filiere): ?>
        <a href="<?= BASE_URL ?>/etudiants?filiere_id=<?= $filiere['id'] ?>"
           style="text-decoration:none;">
            <div class="card" style="padding:24px; cursor:pointer;
                 border-left:4px solid #1A6FBF; transition:all 0.2s;"
                 onmouseover="this.style.transform='translateY(-3px)'"
                 onmouseout="this.style.transform='translateY(0)'">
                <div style="display:flex; justify-content:space-between;
                            align-items:flex-start; margin-bottom:12px;"}
                    <span style="background:rgba(26,111,191,0.1);
                                 color:#1A6FBF; font-size:11px; font-weight:700;
                                 padding:3px 10px; border-radius:999px;
                                 letter-spacing:0.5px;">
                        <?= htmlspecialchars($filiere['niveau']) ?>
                    </span>
                    <span style="font-size:11px; color:#64748B;">
                        <?= $filiere['duree_annees'] ?> ans
                    </span>
                </div>
                <div style="font-weight:700; font-size:17px;
                             color:#0F172A; margin-bottom:4px;">
                    <?= htmlspecialchars($filiere['libelle']) ?>
                </div>
                <div style="font-size:12px; color:#64748B;
                            margin-bottom:16px;">
                    Code : <?= htmlspecialchars($filiere['code']) ?>
                </div>
                <div style="display:flex; gap:20px;
                            padding-top:12px;
                            border-top:1px solid #F1F5F9;">
                    <div style="text-align:center;">
                        <div style="font-size:18px; font-weight:700;
                                    color:#1A6FBF;">
                            <?= $filiere['nb_niveaux'] ?>
                        </div>
                        <div style="font-size:11px; color:#64748B;">
                            niveau(x)
                        </div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-size:18px; font-weight:700;
                                    color:#16A34A;">
                            <?= $filiere['nb_etudiants'] ?>
                        </div>
                        <div style="font-size:11px; color:#64748B;">
                            étudiant(s)
                        </div>
                    </div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($filieres)): ?>
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="22 10 12 2 2 10"></polyline>
                <path d="M7 10v10a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V10"></path>
                <polyline points="12 2 12 22"></polyline>
            </svg>
        </div>
        <div class="empty-state-title">Aucune filière active</div>
        <a href="<?= BASE_URL ?>/admin/filieres"
           class="btn btn-primary" style="margin-top:16px;">
            Créer une filière
        </a>
    </div>
    <?php endif; ?>

<?php elseif (($mode ?? '') === 'niveaux'): ?>
    <div class="breadcrumb">
        <a href="<?= BASE_URL ?>/etudiants">Étudiants</a>
        <span class="breadcrumb-sep">›</span>
        <span><?= htmlspecialchars($filiere['libelle'] ?? '') ?></span>
    </div>

    <h2 style="font-size:18px; font-weight:600; margin-bottom:16px;">
        Filière <?= htmlspecialchars($filiere['libelle'] ?? '') ?>
        — Choisissez un niveau
    </h2>

    <div style="display:grid;
                grid-template-columns:repeat(auto-fill, minmax(180px,1fr));
                gap:12px;">
        <?php if (empty($niveaux)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                        <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                    </svg>
                </div>
                <div class="empty-state-title">Aucun niveau pour cette filière</div>
                <a href="<?= BASE_URL ?>/admin/promotions" class="btn btn-primary" style="margin-top:16px;">
                    Créer un niveau
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($niveaux as $niv): ?>
                <a href="<?= BASE_URL ?>/etudiants?promotion_id=<?= $niv['id'] ?>"
                   style="text-decoration:none;">
                    <div class="card" style="padding:20px; text-align:center;
                         cursor:pointer; border-top:4px solid #0EA5E9;
                         transition:all 0.2s;"
                         onmouseover="this.style.transform='translateY(-3px)'"
                         onmouseout="this.style.transform='translateY(0)'">
                        <div style="font-size:28px; font-weight:800;
                                     color:#0EA5E9; margin-bottom:6px;">
                            <?= htmlspecialchars($niv['libelle']) ?>
                        </div>
                        <div style="font-size:12px; color:#64748B;
                                    margin-bottom:12px;">
                            <?= htmlspecialchars($niv['annee_libelle'] ?? '') ?>
                        </div>
                        <div style="font-size:22px; font-weight:700;
                                    color:#0F172A;">
                            <?= $niv['nb_etudiants'] ?>
                        </div>
                        <div style="font-size:11px; color:#64748B;">
                            étudiant(s)
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

<?php elseif (($mode ?? '') === 'liste'): ?>
    <div class="card">
        <div class="card-header"><h2>Niveau : <?= htmlspecialchars(($promotion['filiere_libelle'] ?? '') . ' — ' . ($promotion['libelle'] ?? '')) ?></h2></div>
        <div class="card-body">
            <?php if (empty($etudiants)): ?>
                <div class="text-center">Aucun étudiant.</div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Photo</th>
                                <th>Matricule</th>
                                <th>Nom complet</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($etudiants as $i => $e): ?>
                                <tr>
                                    <td><?= ($page - 1) * 20 + $i + 1 ?></td>
                                    <td>
                                    <?php
                                    $photoPath = '';
                                    if (!empty($e['photo'])) {
                                        $fullPath = __DIR__ . '/../../../uploads/photos/' . $e['photo'];
                                        if (file_exists($fullPath)) {
                                            $photoPath = BASE_URL . '/uploads/photos/' . htmlspecialchars($e['photo']);
                                        }
                                    }
                                    ?>
                                    <?php if ($photoPath): ?>
                                        <img src="<?= $photoPath ?>" alt="Photo" class="avatar" />
                                    <?php else: ?>
                                        <span class="avatar avatar-initials"><?= avatarInitials($e) ?></span>
                                    <?php endif; ?>
                                </td>
                                    <td><span class="badge badge-info monospace"><?= htmlspecialchars($e['matricule'] ?? '') ?></span></td>
                                    <td><?= htmlspecialchars(trim(($e['nom'] ?? '') . ' ' . ($e['prenom'] ?? ''))) ?></td>
                                    <td><span class="badge <?= badgeClass($e['statut'] ?? '') ?>"><?= htmlspecialchars($e['statut'] ?? '') ?></span></td>
                                    <td style="white-space:nowrap;">
                                        <div style="display:flex; gap:6px; align-items:center;">

                                            <!-- Voir -->
                                            <a href="<?= BASE_URL ?>/etudiants/show/<?= $e['id'] ?>"
                                               title="Voir la fiche"
                                               style="display:inline-flex; align-items:center; justify-content:center;
                                                      width:32px; height:32px; border-radius:8px;
                                                      background:rgba(14,165,233,0.08); color:#0EA5E9;
                                                      border:1px solid rgba(14,165,233,0.2);
                                                      transition:all 0.2s; text-decoration:none;"
                                               onmouseover="this.style.background='rgba(14,165,233,0.18)'"
                                               onmouseout="this.style.background='rgba(14,165,233,0.08)'">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                     stroke="currentColor" stroke-width="2"
                                                     stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                            </a>

                                            <!-- Modifier -->
                                            <a href="<?= BASE_URL ?>/etudiants/edit/<?= $e['id'] ?>"
                                               title="Modifier le dossier"
                                               style="display:inline-flex; align-items:center; justify-content:center;
                                                      width:32px; height:32px; border-radius:8px;
                                                      background:rgba(26,111,191,0.08); color:#1A6FBF;
                                                      border:1px solid rgba(26,111,191,0.2);
                                                      transition:all 0.2s; text-decoration:none;"
                                               onmouseover="this.style.background='rgba(26,111,191,0.18)'"
                                               onmouseout="this.style.background='rgba(26,111,191,0.08)'">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                     stroke="currentColor" stroke-width="2"
                                                     stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                </svg>
                                            </a>

                                            <!-- Supprimer -->
                                            <form action="<?= BASE_URL ?>/etudiants/delete/<?= $e['id'] ?>"
                                                  method="post" style="display:inline-flex;">
                                                <button type="submit"
                                                        title="Supprimer"
                                                        onclick="return confirm('Supprimer cet étudiant ?')"
                                                        style="display:inline-flex; align-items:center;
                                                               justify-content:center; width:32px; height:32px;
                                                               border-radius:8px; border:1px solid rgba(220,38,38,0.2);
                                                               background:rgba(220,38,38,0.08); color:#DC2626;
                                                               cursor:pointer; transition:all 0.2s;"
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
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php $pages = (int)ceil($total / 20); if ($pages > 1): ?>
                    <div class="pagination mt-24">
                        <?php if ($page > 1): ?>
                            <a href="<?= BASE_URL ?>/etudiants?promotion_id=<?= (int)($_GET['promotion_id'] ?? 0) ?>&page=<?= $page - 1 ?>" class="btn btn-secondary btn-sm">Précédent</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <a href="<?= BASE_URL ?>/etudiants?promotion_id=<?= (int)($_GET['promotion_id'] ?? 0) ?>&page=<?= $i ?>" class="btn btn-secondary btn-sm<?= $i === $page ? ' active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $pages): ?>
                            <a href="<?= BASE_URL ?>/etudiants?promotion_id=<?= (int)($_GET['promotion_id'] ?? 0) ?>&page=<?= $page + 1 ?>" class="btn btn-secondary btn-sm">Suivant</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

<?php else: ?>
    <div class="text-center">Mode inconnu.</div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>