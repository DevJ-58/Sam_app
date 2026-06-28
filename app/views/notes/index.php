<?php
$pageTitle = 'Notes';
require __DIR__ . '/../layout/header.php'; ?>
<div class="page-header">
    <div>
        <h1>Notes</h1>
        <p class="text-muted">Gérez la saisie des notes et le suivi des semestres.</p>
    </div>
</div>

<div class="card mb-24">
    <form class="filter-row" method="get" action="<?= BASE_URL ?>/notes">
        <div class="form-group" style="min-width:180px; flex: 1;">
            <label for="annee_academique_id">Année académique</label>
            <?php
            $annees = [];
            foreach ($promotions as $p) {
                $annees[(int)$p['annee_academique_id']] = $p['annee_libelle'];
            }
            $defaultAnneeId = $filters['annee_academique_id'] ?: (int)key($annees);
            ?>
            <select id="annee_academique_id" name="annee_academique_id">
                <option value="">Toutes</option>
                <?php
                foreach ($annees as $anneeId => $anneeLibelle) {
                    $selected = ($filters['annee_academique_id'] === $anneeId || (!$filters['annee_academique_id'] && $anneeId === $defaultAnneeId)) ? 'selected' : '';
                    echo '<option value="' . htmlspecialchars($anneeId) . '" ' . $selected . '>' . htmlspecialchars($anneeLibelle) . '</option>';
                }
                ?>
            </select>
        </div>
        <div class="form-group" style="min-width:200px; flex: 1;">
            <label for="promotion_id">Niveau</label>
            <select id="promotion_id" name="promotion_id">
                <option value="">Tous les niveaux</option>
                <?php foreach ($promotions as $promo): ?>
                    <option value="<?= $promo['id'] ?>" <?= $filters['promotion_id'] === (int)$promo['id'] ? 'selected' : '' ?>><?= htmlspecialchars($promo['libelle'] . ' / ' . $promo['filiere_libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="min-width:140px; flex: 1;">
            <label for="semestre">Semestre</label>
            <select id="semestre" name="semestre">
                <option value="">Tous</option>
                <?php for ($i = 1; $i <= 10; $i++): ?>
                    <option value="<?= $i ?>" <?= $filters['semestre'] === $i ? 'selected' : '' ?>><?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group" style="min-width:180px; flex: 1;">
            <label for="session">Session</label>
            <select id="session" name="session">
                <option value="normale" <?= $filters['session'] === 'normale' ? 'selected' : '' ?>>Normale</option>
                <option value="rattrapage" <?= $filters['session'] === 'rattrapage' ? 'selected' : '' ?>>Rattrapage</option>
            </select>
        </div>
        <div class="form-group" style="align-self:flex-end; margin-bottom:0;">
            <button type="submit" class="btn btn-primary">Afficher la grille</button>
        </div>
    </form>
</div>

<?php if (empty($filters['promotion_id']) || empty($filters['semestre']) || empty($filters['annee_academique_id'])): ?>
    <div class="card" style="text-align:center; padding: 48px 20px; margin-top: 20px;">
        <div style="font-size:40px; margin-bottom:16px;">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
            </svg>
        </div>
        <p style="font-size:16px; font-weight:600; color:var(--color-text-primary); margin-bottom:8px;">
            Sélectionnez les filtres pour afficher la grille
        </p>
        <p style="color:var(--color-text-secondary); font-size:14px;">
            Choisissez une <strong>année académique</strong>,
            un <strong>niveau</strong> et un <strong>semestre</strong>,
            puis cliquez sur <strong>Afficher la grille</strong>.
        </p>
    </div>
<?php elseif (empty($grille)): ?>
    <div class="card" style="text-align:center; padding: 48px 20px; margin-top: 20px;">
        <div style="font-size:40px; margin-bottom:16px;">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
        </div>
        <p style="font-size:16px; font-weight:600; color:var(--color-text-primary); margin-bottom:8px;">
            Aucun module trouvé pour ces critères
        </p>
        <p style="color:var(--color-text-secondary); font-size:14px;">
            Vérifiez que des <strong>UE et modules</strong> sont bien créés
            dans Administration pour cette filière et ce semestre.
        </p>
        <a href="<?= BASE_URL ?>/admin/modules"
           class="btn btn-primary btn-sm" style="margin-top:16px;">
            Aller créer les modules
        </a>
    </div>
<?php else: ?>
    <div class="stats-grid mb-24">
        <div class="stat-card" style="--card-accent: #1A6FBF;">
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
            <div class="stat-body">
                <div class="stat-value"><?= number_format($stats['student_count']) ?></div>
                <div class="stat-label">Étudiants du niveau</div>
            </div>
            <div class="stat-trend"></div>
        </div>
        <div class="stat-card" style="--card-accent: #0EA5E9;">
            <div class="stat-icon secondary">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
            </div>
            <div class="stat-body">
                <div class="stat-value"><?= number_format($stats['ec_count']) ?></div>
                <div class="stat-label">Module à saisir ce semestre</div>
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
                <div class="stat-value"><?= number_format($stats['percent_notes']) ?>%</div>
                <div class="stat-label">Notes déjà saisies</div>
            </div>
            <div class="stat-trend"></div>
        </div>
        <div class="stat-card" style="--card-accent: #D97706;">
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 10 12 2 2 10"></polyline>
                    <path d="M7 10v10a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V10"></path>
                    <polyline points="12 2 12 22"></polyline>
                </svg>
            </div>
            <div class="stat-body">
                <div class="stat-value"><?= number_format($stats['validated_count']) ?></div>
                <div class="stat-label">Étudiants semestre validé</div>
            </div>
            <div class="stat-trend"></div>
        </div>
    </div>

    <?php foreach ($grille as $ue): ?>
        <div class="card mb-24">
            <div class="card-header">
                <div>
                    <div class="card-title"><?= htmlspecialchars($ue['code'] . ' — ' . $ue['libelle']) ?></div>
                    <div class="text-muted">Crédits : <?= htmlspecialchars($ue['credits_ects']) ?> • Coefficient : <?= htmlspecialchars($ue['coeff']) ?></div>
                </div>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Type</th>
                            <th>Coeff</th>
                            <th>Notes saisies</th>
                            <th>Statut saisie</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ue['rows'] as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['libelle']) ?></td>
                                <td><?= htmlspecialchars($row['type_cours']) ?></td>
                                <td><?= htmlspecialchars($row['coeff']) ?></td>
                                <td><?= htmlspecialchars($row['entered']) ?>/<?= htmlspecialchars($row['expected']) ?></td>
                                <td>
                                    <span class="badge <?= $row['status'] === 'Complet' ? 'badge-success' : ($row['status'] === 'En cours' ? 'badge-warning' : 'badge-info') ?>"><?= htmlspecialchars($row['status']) ?></span>
                                </td>
                                <td>
                                    <a href="<?= BASE_URL ?>/notes/saisie?promotion_id=<?= $filters['promotion_id'] ?>&semestre=<?= $filters['semestre'] ?>&annee_academique_id=<?= $filters['annee_academique_id'] ?>&session=<?= $filters['session'] ?>&ec_id=<?= $row['ec_id'] ?>"
                                       title="Saisir les notes"
                                       style="display:inline-flex; align-items:center; gap:6px;
                                              padding:8px 12px; border-radius:10px;
                                              background:rgba(59,130,246,0.1); color:#3B82F6;
                                              border:1px solid rgba(59,130,246,0.2);
                                              text-decoration:none; transition:all 0.2s;"
                                       onmouseover="this.style.background='rgba(59,130,246,0.16)'"
                                       onmouseout="this.style.background='rgba(59,130,246,0.1)'">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                             stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>
                                        </svg>
                                        <span>Saisir</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="card mb-24">
        <div class="card-header">
            <div class="card-title">Export</div>
        </div>
        <div class="form-grid">
            <div>
                <a href="<?= BASE_URL ?>/notes?promotion_id=<?= $filters['promotion_id'] ?>&semestre=<?= $filters['semestre'] ?>&annee_academique_id=<?= $filters['annee_academique_id'] ?>&session=<?= $filters['session'] ?>&export=csv" class="btn btn-primary">Exporter toutes les notes CSV</a>
            </div>
            <div>
                <button type="button" class="btn btn-secondary" onclick="alert('Générer les bulletins individuels depuis la page relevé de chaque étudiant.')">Générer les bulletins PDF</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
const allPromotions = <?= json_encode($promotions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

const anneeSelect = document.querySelector('[name="annee_academique_id"]');
const promotionSelect = document.querySelector('[name="promotion_id"]');

if (anneeSelect && promotionSelect) {
    anneeSelect.addEventListener('change', function() {
        const anneeId = parseInt(this.value, 10);
        const currentVal = promotionSelect.value;

        promotionSelect.innerHTML = '<option value="">Toutes</option>';
        allPromotions.forEach(p => {
            if (!anneeId || parseInt(p.annee_academique_id, 10) === anneeId) {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = p.libelle + ' — ' + p.filiere_libelle;
                if (p.id == currentVal) opt.selected = true;
                promotionSelect.appendChild(opt);
            }
        });
    });

    window.addEventListener('DOMContentLoaded', () => {
        if (anneeSelect.value) {
            anneeSelect.dispatchEvent(new Event('change'));
        }
    });
}
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
