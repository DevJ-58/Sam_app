<?php
/** @var array $parametres */
require __DIR__ . '/../layout/header.php'; ?>

<div class="page-header">
    <h1>Paramètres système</h1>
</div>

<form action="<?= BASE_URL ?>/admin/update" method="post">
    <input type="hidden" name="entity" value="parametres">
    <?php
    $allowedParams = [
        'credits_par_semestre' => ['label' => 'Crédits par semestre', 'section' => 'Paramètres académiques', 'type' => 'number', 'step' => '1'],
        'seuil_compensation' => ['label' => 'Seuil de compensation UE', 'section' => 'Paramètres académiques', 'type' => 'number', 'step' => '0.1'],
        'seuil_absence_alerte' => ['label' => 'Seuil d’alerte absence', 'section' => 'Paramètres académiques', 'type' => 'number', 'step' => '1'],
        'email_expediteur' => ['label' => 'Email expéditeur', 'section' => 'Informations de contact', 'type' => 'email'],
        'nom_universite' => ['label' => 'Nom de l’établissement', 'section' => 'Informations de contact', 'type' => 'text'],
    ];

    $paramMap = [];
    foreach ($parametres as $param) {
        if (isset($allowedParams[$param['cle']])) {
            $paramMap[$param['cle']] = $param['valeur'];
        }
    }

    $activeAnneeAcademiqueId = 0;
    foreach ($anneesAcademiques as $annee) {
        if (!empty($annee['active'])) {
            $activeAnneeAcademiqueId = (int)$annee['id'];
            break;
        }
    }
    ?>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Paramètres académiques</h2>
        </div>
        <div class="form-grid">
            <div class="form-group">
                <div class="alert alert-info" style="margin-bottom:0; display:flex; align-items:center; gap:10px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                    <span>Pour gérer les années académiques (créer, activer, supprimer),</span>
                    <a href="<?= BASE_URL ?>/admin/annees" style="font-weight:600; margin-left:6px;">cliquez ici →</a>
                </div>
            </div>

            <?php foreach ($allowedParams as $key => $meta): ?>
                <?php if ($meta['section'] !== 'Paramètres académiques') continue; ?>
                <div class="form-group">
                    <label for="param-<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($meta['label']) ?></label>
                    <input id="param-<?= htmlspecialchars($key) ?>" name="param_<?= htmlspecialchars($key) ?>" type="<?= htmlspecialchars($meta['type']) ?>" step="<?= htmlspecialchars($meta['step'] ?? '1') ?>" value="<?= htmlspecialchars($paramMap[$key] ?? '') ?>" required>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card" style="margin-top:24px;">
        <div class="card-header">
            <h2 class="card-title">Informations de contact</h2>
        </div>
        <div class="form-grid">
            <?php foreach ($allowedParams as $key => $meta): ?>
                <?php if ($meta['section'] !== 'Informations de contact') continue; ?>
                <div class="form-group">
                    <label for="param-<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($meta['label']) ?></label>
                    <input id="param-<?= htmlspecialchars($key) ?>" name="param_<?= htmlspecialchars($key) ?>" type="<?= htmlspecialchars($meta['type']) ?>" value="<?= htmlspecialchars($paramMap[$key] ?? '') ?>" required>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="modal-actions" style="margin-top:16px;">
        <button type="submit" class="btn btn-primary">Mettre à jour les paramètres</button>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
