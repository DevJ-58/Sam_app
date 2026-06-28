<?php
$pageTitle = "Tableau de bord";
require_once __DIR__ . '/../layout/header.php';
?>

<!-- SECTION 1 : CARTES STATISTIQUES -->
<div class="stats-grid">
    <!-- Carte 1 : Total Étudiants -->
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
            <div class="stat-value"><?= $stats['total_etudiants'] ?? 0 ?></div>
            <div class="stat-label">Total Étudiants</div>
        </div>
        <div class="stat-trend"><span class="trend-up">↑ +12%</span></div>
    </div>

    <!-- Carte 2 : Inscrits ce mois -->
    <div class="stat-card" style="--card-accent: #0EA5E9;">
        <div class="stat-icon secondary">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><polyline points="13 2 13 9 20 9"></polyline></svg>
        </div>
        <div class="stat-body">
            <div class="stat-value"><?= $stats['total_inscriptions_mois'] ?? 0 ?></div>
            <div class="stat-label">Inscrits ce mois</div>
        </div>
        <div class="stat-trend"><span class="trend-up">↑ +8%</span></div>
    </div>

    <!-- Carte 3 : Taux de réussite -->
    <div class="stat-card" style="--card-accent: #16A34A;">
        <div class="stat-icon success">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline></svg>
        </div>
        <div class="stat-body">
            <div class="stat-value"><?= number_format($stats['taux_reussite'] ?? 0, 1) ?>%</div>
            <div class="stat-label">Taux de réussite</div>
        </div>
        <div class="stat-trend"><span class="trend-up">↑ +3%</span></div>
    </div>

    <!-- Carte 4 : Absences critiques -->
    <div class="stat-card" style="--card-accent: #DC2626;">
        <div class="stat-icon danger">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3.05h16.94a2 2 0 0 0 1.71-3.05L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
        </div>
        <div class="stat-body">
            <div class="stat-value"><?= $stats['etudiants_absences_critiques'] ?? 0 ?></div>
            <div class="stat-label">Absences critiques</div>
        </div>
        <div class="stat-trend"><span class="trend-down">↓ -5%</span></div>
    </div>

    <!-- Carte 5 : Filières actives -->
    <div class="stat-card" style="--card-accent: #A855F7;">
        <div class="stat-icon purple">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H6.5a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"></path></svg>
        </div>
        <div class="stat-body">
            <div class="stat-value"><?= $stats['total_filieres'] ?? 0 ?></div>
            <div class="stat-label">Filières actives</div>
        </div>
        <div class="stat-trend"><span style="color: var(--color-text-secondary);">Gestion académique</span></div>
    </div>

    <!-- Carte 6 : Année académique -->
    <div class="stat-card" style="--card-accent: #D97706;">
        <div class="stat-icon warning">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
        </div>
        <div class="stat-body">
            <div class="stat-value" style="font-size:20px; line-height:1.2;"><?= htmlspecialchars($stats['annee_active'] ?? '2024-2025') ?></div>
            <div class="stat-label">Année académique</div>
        </div>
        <div class="stat-trend"><span style="color: var(--color-text-secondary);">En cours</span></div>
    </div>
</div>

<!-- SECTION 2 : GRAPHIQUES -->
<div class="grid-2 mt-24">
    <!-- Graphique 1 : Répartition par filière -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Répartition par filière</h3>
        </div>
        <div style="position: relative; height: 300px;">
            <canvas id="chartFilieres"></canvas>
        </div>
    </div>

    <!-- Graphique 2 : Évolution des inscriptions -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Évolution des inscriptions</h3>
        </div>
        <div style="position: relative; height: 300px;">
            <canvas id="chartInscriptions"></canvas>
        </div>
    </div>
</div>

<!-- SECTION 3 : TABLEAUX RÉCENTS -->
<div class="grid-2 mt-24 mb-24">
    <!-- Tableau 1 : Dernières inscriptions -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Dernières inscriptions</h3>
            <a href="<?= BASE_URL ?>/etudiants" class="btn btn-sm btn-secondary">Voir tous</a>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Matricule</th>
                        <th>Nom complet</th>
                        <th>Filière</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($etudiants_recents)): ?>
                        <?php foreach ($etudiants_recents as $etudiant): ?>
                            <tr>
                                <td><span class="badge badge-primary"><?= htmlspecialchars($etudiant['matricule'] ?? 'N/A') ?></span></td>
                                <td><?= htmlspecialchars(($etudiant['nom'] ?? '') . ' ' . ($etudiant['prenom'] ?? '')) ?></td>
                                <td><?= htmlspecialchars($etudiant['libelle_filiere'] ?? 'N/A') ?></td>
                                <td><?= date('d/m/Y', strtotime($etudiant['date_inscription'] ?? 'now')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted" style="padding: 32px 0;">
                                Aucune inscription récente
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tableau 2 : Absences récentes -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Absences récentes</h3>
            <a href="<?= BASE_URL ?>/absences" class="btn btn-sm btn-secondary">Voir tous</a>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Cours</th>
                        <th>Heures</th>
                        <th>Justifiée</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($absences_recentes)): ?>
                        <?php foreach ($absences_recentes as $absence): ?>
                            <tr>
                                <td><?= htmlspecialchars($absence['nom_etudiant'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($absence['libelle_ec'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($absence['heures_absence'] ?? '0') ?>h</td>
                                <td>
                                    <?php if ($absence['justifiee'] ?? false): ?>
                                        <span class="badge badge-success">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: inline; margin-right: 4px;"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            Oui
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: inline; margin-right: 4px;"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                            Non
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted" style="padding: 32px 0;">
                                Aucune absence récente
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Configuration Chart.js
const chartColors = {
    primary: '#1A6FBF',
    secondary: '#00B4D8',
    success: '#22C55E',
    danger: '#EF4444',
    warning: '#F59E0B',
    purple: '#A855F7'
};

// Graphique 1 : Répartition par filière (Doughnut)
const ctxFilieres = document.getElementById('chartFilieres');
if (ctxFilieres) {
    new Chart(ctxFilieres, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($stats['repartition_filieres'] ?? [], 'libelle')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($stats['repartition_filieres'] ?? [], 'nombre')) ?>,
                backgroundColor: [
                    chartColors.primary,
                    chartColors.secondary,
                    chartColors.success,
                    chartColors.warning,
                    chartColors.purple,
                    chartColors.danger
                ],
                borderColor: 'rgba(10, 22, 40, 1)',
                borderWidth: 2,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#F0F4FF',
                        font: { size: 12, weight: '500' },
                        padding: 16
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#F0F4FF',
                    bodyColor: '#F0F4FF',
                    borderColor: '#00B4D8',
                    borderWidth: 1,
                    padding: 12,
                    borderRadius: 8
                }
            }
        }
    });
}

// Graphique 2 : Évolution des inscriptions (Line)
const ctxInscriptions = document.getElementById('chartInscriptions');
if (ctxInscriptions) {
    const months = <?= json_encode($stats['mois_inscriptions'] ?? ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun']) ?>;
    const data = <?= json_encode($stats['donnees_inscriptions'] ?? [10, 20, 15, 30, 25, 35]) ?>;

    const gradient = ctxInscriptions.getContext('2d').createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(0, 180, 216, 0.3)');
    gradient.addColorStop(1, 'rgba(0, 180, 216, 0)');

    new Chart(ctxInscriptions, {
        type: 'line',
        data: {
            labels: months,
            datasets: [{
                label: 'Inscriptions',
                data: data,
                borderColor: chartColors.secondary,
                backgroundColor: gradient,
                tension: 0.4,
                fill: true,
                pointRadius: 5,
                pointBackgroundColor: chartColors.secondary,
                pointBorderColor: '#0A1628',
                pointBorderWidth: 2,
                pointHoverRadius: 8,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: '#F0F4FF',
                        font: { size: 12, weight: '500' }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#F0F4FF',
                    bodyColor: '#F0F4FF',
                    borderColor: '#00B4D8',
                    borderWidth: 1,
                    padding: 12,
                    borderRadius: 8
                }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#8BA3C7', font: { size: 12 } },
                    beginAtZero: true
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#8BA3C7', font: { size: 12 } }
                }
            }
        }
    });
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
