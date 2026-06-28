<?php defined('BASE_URL') || define('BASE_URL', ''); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — UIYA</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css">
    <style>
        body {
            background: #F8FAFC;
            min-height: 100vh;
            margin: 0;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #0F172A;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }

        .form-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 20px;
            padding: 48px;
            box-shadow: 0 4px 24px rgba(15,23,42,0.08);
            max-width: 860px;
            width: 100%;
            margin: 40px auto;
        }

        .form-header {
            text-align: center;
            margin-bottom: 36px;
            padding-bottom: 24px;
            border-bottom: 1px solid #E2E8F0;
        }

        .form-header .logo-icon svg {
            width: 48px;
            height: 48px;
            color: #1A6FBF;
            margin-bottom: 12px;
        }

        .form-header h1 {
            font-size: 24px;
            font-weight: 700;
            color: #0F172A;
            margin-bottom: 4px;
        }

        .form-header p {
            font-size: 14px;
            color: #64748B;
            margin: 4px 0;
        }

        .form-section {
            margin-bottom: 32px;
        }

        .form-section-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #1A6FBF;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 2px solid #EFF6FF;
        }

        .form-section-label svg {
            width: 14px;
            height: 14px;
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 13px;
            color: #334155;
            margin-bottom: 10px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            background: #F8FAFC;
            color: #0F172A;
            padding: 14px 16px;
            font-size: 14px;
            outline: none;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 110px;
        }

        .form-full {
            grid-column: 1 / -1;
        }

        .required-star {
            color: #DC2626;
        }

        select:disabled {
            background: #F1F5F9;
            color: #94A3B8;
            cursor: not-allowed;
        }

        .form-hint {
            font-size: 11px;
            color: #94A3B8;
            margin-top: 8px;
        }

        .btn-primary {
            width: 100%;
            padding: 16px 18px;
            border: none;
            border-radius: 14px;
            background: #1A6FBF;
            color: #FFFFFF;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .btn-primary:hover {
            background: #1558A1;
        }

        .alert {
            border: 1px solid #F5C2C7;
            background: #FEF3F2;
            color: #842029;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 24px;
        }

        @media (max-width: 600px) {
            .form-grid-2 {
                grid-template-columns: 1fr;
            }
            .form-card {
                padding: 24px 16px;
                margin: 16px;
            }
        }
    </style>
</head>
<body>
<div class="form-card">
    <div class="form-header">
        <div class="logo-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="22 10 12 2 2 10"/>
                <path d="M7 10v10a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V10"/>
            </svg>
        </div>
        <h1>UIYA</h1>
        <p>Université Internationale de Yamoussoukro</p>
        <p>Formulaire d'inscription</p>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert" style="border-color:#D1E7DD;background:#ECFDF5;color:#0F5132;">
            Votre inscription a bien été envoyée et reste en attente de validation par l'administration.
        </div>
    <?php else: ?>

        <?php if (!empty($error)): ?>
            <div class="alert"><?= $error ?></div>
        <?php endif; ?>

        <?php if (empty($filieres)): ?>
            <div class="alert">
                Aucun filière actif n'est disponible pour l'instant. Veuillez contacter l'administration.
            </div>
        <?php else: ?>

            <form method="POST" action="<?= BASE_URL ?>/inscription/store" enctype="multipart/form-data">

                <div class="form-section">
                    <div class="form-section-label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        Identité
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label>Nom <span class="required-star">*</span></label>
                            <input type="text" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Prénom <span class="required-star">*</span></label>
                            <input type="text" name="prenom" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Date de naissance <span class="required-star">*</span></label>
                            <input type="date" name="date_naissance" value="<?= htmlspecialchars($_POST['date_naissance'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Lieu de naissance</label>
                            <input type="text" name="lieu_naissance" value="<?= htmlspecialchars($_POST['lieu_naissance'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Sexe <span class="required-star">*</span></label>
                            <select name="sexe" required>
                                <option value="">— Choisir —</option>
                                <option value="M" <?= ($_POST['sexe'] ?? '') === 'M' ? 'selected' : '' ?>>M</option>
                                <option value="F" <?= ($_POST['sexe'] ?? '') === 'F' ? 'selected' : '' ?>>F</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nationalité</label>
                            <input type="text" name="nationalite" value="<?= htmlspecialchars($_POST['nationalite'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 A19.5 19.5 0 0 1 4.15 12 19.79 19.79 0 0 1 1.07 3.38 2 2 0 0 1 3.07 1h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.09 8.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21 16.92z"/>
                        </svg>
                        Contact
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label>Email <span class="required-star">*</span></label>
                            <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="tel" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group form-full">
                        <label>Adresse</label>
                        <textarea name="adresse"><?= htmlspecialchars($_POST['adresse'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 10 12 2 2 10"/>
                            <path d="M7 10v10a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V10"/>
                        </svg>
                        Orientation souhaitée
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label>Filière <span class="required-star">*</span></label>
                            <select name="filiere_id" id="select-filiere" required onchange="chargerNiveaux(this.value)">
                                <option value="">— Choisir une filière —</option>
                                <?php foreach ($filieres as $f): ?>
                                    <option value="<?= $f['id'] ?>" <?= ((int)($_POST['filiere_id'] ?? 0) === (int)$f['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($f['libelle']) ?> (<?= htmlspecialchars($f['code']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Niveau <span class="required-star">*</span></label>
                            <select name="promotion_id" id="select-niveau" required disabled>
                                <option value="">— Choisir d'abord une filière —</option>
                            </select>
                            <p class="form-hint">Sélectionnez d'abord votre filière.</p>
                        </div>
                    </div>
                    <div class="form-group form-full">
                        <label>Photo (optionnel)</label>
                        <input type="file" name="photo" accept="image/*">
                    </div>
                </div>

                <button type="submit" class="btn-primary">Soumettre ma demande d'inscription</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
async function chargerNiveaux(filiereId) {
    const selectNiveau = document.getElementById('select-niveau');
    selectNiveau.disabled = true;
    selectNiveau.innerHTML = '<option value="">Chargement...</option>';

    if (!filiereId) {
        selectNiveau.innerHTML = '<option value="">— Choisir d\'abord une filière —</option>';
        return;
    }

    try {
        const response = await fetch('<?= BASE_URL ?>/inscription/getniveaux?filiere_id=' + encodeURIComponent(filiereId));
        const niveaux = await response.json();

        selectNiveau.innerHTML = '<option value="">— Choisir un niveau —</option>';

        if (!Array.isArray(niveaux) || niveaux.length === 0) {
            selectNiveau.innerHTML = '<option value="">Aucun niveau disponible</option>';
            return;
        }

        niveaux.forEach(n => {
            const opt = document.createElement('option');
            opt.value = n.id;
            opt.textContent = n.libelle;
            if (n.id == <?= (int)($_POST['promotion_id'] ?? 0) ?>) {
                opt.selected = true;
            }
            selectNiveau.appendChild(opt);
        });

        selectNiveau.disabled = false;
    } catch (e) {
        selectNiveau.innerHTML = '<option value="">Erreur de chargement</option>';
    }
}

window.addEventListener('DOMContentLoaded', () => {
    const filiereId = document.getElementById('select-filiere').value;
    if (filiereId) {
        chargerNiveaux(filiereId);
    }
});
</script>
</body>
</html>
