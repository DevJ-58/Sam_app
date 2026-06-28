<?php
// Ce fichier est inclus depuis AdminController, les variables $inscriptions et $pageTitle sont disponibles
?>
<?php ob_start(); ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Inscriptions en attente</h2>
        <span class="badge badge-warning"><?= count($inscriptions) ?> en attente</span>
    </div>

    <?php if (empty($inscriptions)): ?>
    <div style="text-align:center;padding:48px;color:var(--color-text-secondary)">
        <div style="font-size:40px;margin-bottom:12px;">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>
        <p>Aucune inscription en attente de validation.</p>
    </div>
    <?php else: ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Nom complet</th>
                    <th>Email</th>
                    <th>Filière</th>
                    <th>Date de demande</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($inscriptions as $i): ?>
                <tr>
                    <td><?= htmlspecialchars($i['nom'] . ' ' . $i['prenom']) ?></td>
                    <td><?= htmlspecialchars($i['email']) ?></td>
                    <td><?= htmlspecialchars($i['filiere_libelle']) ?></td>
                    <td><?= date('d/m/Y', strtotime($i['date_inscription'] ?? '-')) ?></td>
                    <td style="display:flex;gap:8px">
                        <a href="<?= BASE_URL ?>/admin/valider_inscription?id=<?= $i['id'] ?>"
                           class="btn btn-primary btn-sm"
                           onclick="return confirm('Valider cette inscription ?')">
                           <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline; vertical-align:middle; margin-right:6px;">
                               <polyline points="20 6 9 17 4 12"></polyline>
                           </svg>
                           Valider
                        </a>
                        <a href="<?= BASE_URL ?>/admin/rejeter_inscription?id=<?= $i['id'] ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Rejeter et supprimer cette demande ?')">
                           <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline; vertical-align:middle; margin-right:6px;">
                               <line x1="18" y1="6" x2="6" y2="18"></line>
                               <line x1="6" y1="6" x2="18" y2="18"></line>
                           </svg>
                           Rejeter
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php $content = ob_get_clean(); ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?= $content ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
