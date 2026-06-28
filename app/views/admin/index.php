<?php
/** @var int $filieresCount */
/** @var int $uesCount */
/** @var int $ecsCount */
/** @var int $promotionsCount */
/** @var int $pendingInscriptionsCount */
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <div>
        <h1>Administration</h1>
        <p class="text-muted">Pilotez les filières, les unités, les modules et les niveaux depuis un tableau de bord central.</p>
    </div>
    <div>
        <a href="<?= BASE_URL ?>/admin/inscriptions_attente" class="btn btn-primary">Voir les inscriptions en attente</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon primary">F</div>
        <div class="stat-value"><?= $filieresCount ?></div>
        <div class="stat-label">Filières actives</div>
        <div class="stat-trend"><span class="trend-up">+ stable</span></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon secondary">U</div>
        <div class="stat-value"><?= $uesCount ?></div>
        <div class="stat-label">Unités d'enseignement</div>
        <div class="stat-trend"><span class="trend-up">+ clair</span></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon success">E</div>
        <div class="stat-value"><?= $ecsCount ?></div>
        <div class="stat-label">Modules</div>
        <div class="stat-trend"><span class="trend-up">+ précis</span></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon warning">P</div>
        <div class="stat-value"><?= $promotionsCount ?></div>
        <div class="stat-label">Niveaux</div>
        <div class="stat-trend"><span class="trend-up">+ prévision</span></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon danger">I</div>
        <div class="stat-value"><?= $pendingInscriptionsCount ?></div>
        <div class="stat-label">Inscriptions en attente</div>
        <div class="stat-trend"><span class="trend-down">Action requise</span></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Accès rapide</h2>
    </div>
    <div class="grid-2 gap-20">
        <a href="<?= BASE_URL ?>/admin/filieres" class="btn btn-secondary">Gérer les filières</a>
        <a href="<?= BASE_URL ?>/admin/ues" class="btn btn-secondary">Gérer les UE</a>
        <a href="<?= BASE_URL ?>/admin/ecs" class="btn btn-secondary">Gérer les modules</a>
        <a href="<?= BASE_URL ?>/admin/promotions" class="btn btn-secondary">Gérer les niveaux</a>
        <a href="<?= BASE_URL ?>/admin/parametres" class="btn btn-secondary">Paramètres système</a>
        <a href="<?= BASE_URL ?>/admin/annees" class="admin-nav-card" style="display:flex; align-items:center; gap:12px; padding:12px 16px; background:#fff; border:1px solid var(--color-border); border-radius:10px; text-decoration:none; color:inherit;">
            <div class="nav-icon" style="font-size:20px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
            </div>
            <div style="flex:1;">
                <div class="nav-label" style="font-weight:600;">Années académiques</div>
                <div class="nav-count" style="font-size:12px; color:var(--color-text-secondary);"><?= $stats['nb_annees'] ?? 0 ?> année(s)</div>
            </div>
        </a>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
