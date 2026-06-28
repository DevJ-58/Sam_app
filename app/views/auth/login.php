<?php
try {
    $_pdo = getDB();
    $_n = $_pdo->query("SELECT COUNT(*) FROM etudiants")->fetchColumn();
    $deco_nb_etudiants = number_format($_n, 0, ',', ' ');
} catch (\Exception $e) {
    $deco_nb_etudiants = '—';
}

// Nom de la première filière (pill décoratif)
try {
    $deco_filiere = (string) $_pdo->query("SELECT nom FROM filieres ORDER BY id LIMIT 1")->fetchColumn();
    if (!$deco_filiere) $deco_filiere = 'Filière';
    if (mb_strlen($deco_filiere) > 28) $deco_filiere = mb_substr($deco_filiere, 0, 26) . '…';
} catch (\Exception $e) {
    $deco_filiere = 'Filières';
}

// Taux de réussite global — mention != 'AJ' (Ajourné)
// Si la colonne s'appelle autrement (ex: statut, decision), adapter le nom ici
try {
    $deco_taux = (int) $_pdo->query("
        SELECT COALESCE(ROUND(
            SUM(CASE WHEN mention != 'AJ' THEN 1 ELSE 0 END) * 100.0
            / NULLIF(COUNT(*), 0)
        ), 0)
        FROM resultats_semestre
    ")->fetchColumn();
    $deco_taux = max(0, min(100, $deco_taux));
} catch (\Exception $e) {
    $deco_taux = 0;
}

// Inscriptions en attente de validation
try {
    $deco_nb_attente = (int) $_pdo->query(
        "SELECT COUNT(*) FROM inscriptions WHERE statut = 'attente'"
    )->fetchColumn();
} catch (\Exception $e) {
    $deco_nb_attente = 0;
}

// Année académique active (fallback sur l'année civile courante)
try {
    $deco_annee = (string) $_pdo->query(
        "SELECT libelle FROM annees WHERE actif = 1 LIMIT 1"
    )->fetchColumn();
    if (!$deco_annee) throw new \Exception();
} catch (\Exception $e) {
    $y = (int) date('Y');
    $s = (int) date('m') >= 9 ? $y : $y - 1;
    $deco_annee = $s . ' — ' . ($s + 1);
}

unset($_pdo, $_n);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — UIYA SIGE</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #EBF0F7;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            width: 700px;
            height: 700px;
            border-radius: 50%;
            background: radial-gradient(circle,
                rgba(26, 111, 191, 0.10) 0%,
                transparent 65%);
            top: -260px;
            right: -180px;
            pointer-events: none;
        }

        body::after {
            content: '';
            position: fixed;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle,
                rgba(14, 165, 233, 0.08) 0%,
                transparent 65%);
            bottom: -180px;
            left: -120px;
            pointer-events: none;
        }

        .login-layout {
            display: grid;
            grid-template-columns: 1fr minmax(420px, 480px) 1fr;
            min-height: 100vh;
            width: 100%;
            align-items: center;
        }

        .login-card {
            background: transparent;
            border: none;
            border-radius: 0;
            box-shadow: none;
            padding: 48px 40px;
            width: 100%;
            max-width: none;
            position: relative;
            z-index: 1;
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .login-logo-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px; height: 64px;
            background: linear-gradient(135deg,
                rgba(26,111,191,0.1), rgba(14,165,233,0.1));
            border: 1px solid rgba(26,111,191,0.15);
            border-radius: 18px;
            margin-bottom: 20px;
        }

        .login-title {
            font-size: 46px;
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -1.5px;
            margin-bottom: 8px;
        }

        .login-subtitle {
            font-size: 14px;
            color: #64748B;
            line-height: 1.5;
        }

        .login-divider {
            height: 1px;
            background: linear-gradient(90deg,
                transparent, #E2E8F0, transparent);
            margin: 0 0 32px;
        }

        .step-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(14,165,233,0.08);
            color: #0EA5E9;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 24px;
        }

        .login-error {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(220,38,38,0.06);
            border: 1px solid rgba(220,38,38,0.15);
            border-left: 3px solid #DC2626;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 24px;
            font-size: 14px;
            color: #DC2626;
        }

        .form-group { margin-bottom: 20px; }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            color: #94A3B8;
            pointer-events: none;
            display: flex;
        }

        .input-wrap input {
            width: 100%;
            padding: 14px 16px 14px 46px;
            border: 1.5px solid #E2E8F0;
            border-radius: 14px;
            background: #FFFFFF;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            color: #0F172A;
            transition: all 0.2s;
            outline: none;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.07);
        }

        .input-wrap input:focus {
            border-color: #1A6FBF;
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(26, 111, 191, 0.10),
                        0 2px 10px rgba(15, 23, 42, 0.07);
        }

        .input-wrap input::placeholder { color: #CBD5E1; }

        .toggle-pwd {
            position: absolute; right: 14px;
            background: none; border: none;
            cursor: pointer; color: #94A3B8;
            display: flex; align-items: center;
            padding: 4px; transition: color 0.2s;
        }

        .toggle-pwd:hover { color: #1A6FBF; }

        .user-recap {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(26,111,191,0.06);
            border: 1px solid rgba(26,111,191,0.12);
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            color: #1A6FBF;
        }

        .user-recap button {
            background: none; border: none;
            color: #0EA5E9; cursor: pointer;
            font-size: 12px; font-weight: 600;
            margin-left: auto;
            font-family: 'Inter', sans-serif;
            padding: 2px 8px;
            border-radius: 6px;
            transition: background 0.2s;
        }

        .user-recap button:hover {
            background: rgba(14,165,233,0.1);
        }

        .btn-next {
            width: 100%;
            padding: 15px 24px;
            background: linear-gradient(135deg, #1A6FBF, #0EA5E9);
            color: white;
            border: none;
            border-radius: 14px;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.25s;
            box-shadow: 0 4px 16px rgba(26,111,191,0.25);
            margin-top: 4px;
        }

        .btn-next:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,111,191,0.35);
        }

        .btn-next:active { transform: translateY(0); }

        .btn-submit {
            width: 100%;
            padding: 15px 24px;
            background: #0F172A;
            color: white;
            border: none;
            border-radius: 14px;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.25s;
            margin-top: 4px;
        }

        .btn-submit:hover {
            background: #1E293B;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(15,23,42,0.25);
        }

        .btn-submit:active { transform: translateY(0); }

        #login-form { position: relative; overflow: hidden; }

        .login-step { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }

        #step-1 {
            transform: translateX(0);
            opacity: 1;
            position: relative;
        }

        #step-2 {
            transform: translateX(80px);
            opacity: 0;
            position: absolute;
            top: 0; left: 0; right: 0;
            pointer-events: none;
        }

        #step-2.active {
            transform: translateX(0);
            opacity: 1;
            position: relative;
            pointer-events: all;
        }

        #step-1.hidden {
            transform: translateX(-80px);
            opacity: 0;
            position: absolute;
            top: 0; left: 0; right: 0;
            pointer-events: none;
        }

        .login-footer {
            text-align: center;
            margin-top: 28px;
            font-size: 12px;
            color: #94A3B8;
        }

        .login-footer strong {
            color: #64748B;
            font-weight: 600;
        }

        /* ============================================================
           COLONNES DÉCORATIVES — FLOATING IN VOID
           ============================================================ */
        .deco-col {
            pointer-events: none;
            user-select: none;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 32px;
            padding: 80px 0;
            position: relative;
        }

        .deco-left  { align-items: flex-end;   padding-right: 40px; }
        .deco-right { align-items: flex-start; padding-left:  40px; }

        .deco-item {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255, 255, 255, 0.70);
            border: 1px solid rgba(226, 232, 240, 0.88);
            border-radius: 16px;
            padding: 14px 18px;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.05);
            opacity: 0.60;
            max-width: 220px;
            transform: rotate(var(--r, 0deg));
            animation: decoFloat var(--dur, 7s) ease-in-out infinite;
            animation-delay: var(--delay, 0s);
        }

        @keyframes decoFloat {
            0%, 100% { transform: rotate(var(--r, 0deg)) translateY(0px); }
            50%       { transform: rotate(var(--r, 0deg)) translateY(-9px); }
        }

        .deco-stat-icon { font-size: 22px; flex-shrink: 0; }

        .deco-stat-body { display: flex; flex-direction: column; }

        .deco-stat-val {
            font-size: 20px;
            font-weight: 700;
            color: #0F172A;
            line-height: 1.2;
        }

        .deco-stat-lbl {
            font-size: 11px;
            color: #64748B;
            font-weight: 500;
            margin-top: 2px;
        }

        .deco-pill {
            border-radius: 999px;
            padding: 10px 18px;
            background: rgba(26, 111, 191, 0.07);
            border-color: rgba(26, 111, 191, 0.20);
            font-size: 12px;
            font-weight: 600;
            color: #1A6FBF;
        }

        .deco-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #0EA5E9;
            flex-shrink: 0;
            display: inline-block;
        }

        .deco-skeleton { opacity: 0.32 !important; }

        .sk-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(90deg,
                #E2E8F0 25%, #F1F5F9 50%, #E2E8F0 75%);
            background-size: 200% 100%;
            animation: shimmer 2.2s ease-in-out infinite;
            flex-shrink: 0;
        }

        .sk-lines {
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1;
        }

        .sk-line {
            height: 9px;
            border-radius: 999px;
            background: linear-gradient(90deg,
                #E2E8F0 25%, #F1F5F9 50%, #E2E8F0 75%);
            background-size: 200% 100%;
            animation: shimmer 2.2s ease-in-out infinite;
        }

        @keyframes shimmer {
            0%   { background-position:  200% 0; }
            100% { background-position: -200% 0; }
        }

        .deco-notif {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
            border-left: 3px solid #1A6FBF;
            border-radius: 4px 16px 16px 4px;
            padding: 12px 16px;
        }

        .deco-notif-title {
            font-size: 12px;
            font-weight: 600;
            color: #0F172A;
        }

        .deco-notif-sub {
            font-size: 10px;
            color: #94A3B8;
            font-weight: 500;
        }

        .deco-prog-wrap {
            flex-direction: column;
            align-items: flex-start;
            gap: 7px;
        }

        .deco-prog-label {
            font-size: 10px;
            font-weight: 600;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .deco-prog-bar {
            width: 160px;
            height: 5px;
            background: #E2E8F0;
            border-radius: 999px;
            overflow: hidden;
        }

        .deco-prog-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #1A6FBF, #0EA5E9);
        }

        .deco-prog-num {
            font-size: 18px;
            font-weight: 700;
            color: #0F172A;
        }

        .deco-year {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }

        .deco-year-val {
            font-size: 15px;
            font-weight: 700;
            color: #0F172A;
            letter-spacing: -0.3px;
        }

        .deco-year-lbl {
            font-size: 10px;
            color: #64748B;
            font-weight: 500;
        }

        @media (max-width: 900px) {
            .deco-col { display: none; }

            .login-layout {
                grid-template-columns: 1fr;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                padding: 24px;
            }

            .login-card {
                max-width: 460px;
                width: 100%;
                padding: 40px 28px;
            }

            .login-title {
                font-size: 34px;
            }
        }

        @media (min-width: 901px) and (max-width: 1100px) {
            .login-layout {
                grid-template-columns: 120px minmax(400px, 460px) 120px;
            }
            .deco-left  { padding-right: 16px; }
            .deco-right { padding-left:  16px; }
            .deco-item  { max-width: 160px; }
        }

        @media (max-width: 520px) {
            .login-card { padding: 32px 24px; }
            .login-divider { margin: 0 -24px 24px; }
        }
    </style>
</head>
<body>

<div class="login-layout">
    <div class="deco-col deco-left" aria-hidden="true">
        <div class="deco-item" style="--r:-2deg; --dur:8s; --delay:0s;">
            <span class="deco-stat-icon">🎓</span>
            <div class="deco-stat-body">
                <div class="deco-stat-val"><?= $deco_nb_etudiants ?></div>
                <div class="deco-stat-lbl">Étudiants inscrits</div>
            </div>
        </div>

        <div class="deco-item deco-pill" style="--r:1deg; --dur:6.5s; --delay:1s;">
            <?= htmlspecialchars($deco_filiere, ENT_QUOTES, 'UTF-8') ?>
        </div>

        <div class="deco-item deco-skeleton" style="--r:-1deg; --dur:7.5s; --delay:2s;">
            <span class="sk-avatar"></span>
            <div class="sk-lines">
                <span class="sk-line" style="width: 100%;"></span>
                <span class="sk-line" style="width: 80%;"></span>
            </div>
        </div>
    </div>

    <div class="login-card">

    <div class="login-header">
        <div class="login-logo-wrap">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none"
                 stroke="#1A6FBF" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <polyline points="22 10 12 2 2 10"/>
                <path d="M7 10v10a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V10"/>
            </svg>
        </div>
        <h1 class="login-title">UIYA — SIGE</h1>
        <p class="login-subtitle">
            Système de Gestion des Étudiants<br>
            <span style="color:#94A3B8;font-size:12px;">
                Espace réservé aux administrateurs
            </span>
        </p>
    </div>

    <div class="login-divider"></div>

    <?php if (!empty($error)): ?>
    <div class="login-error">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/login" id="login-form">

        <div class="login-step" id="step-1">
            <div class="step-label">
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="16"/>
                    <line x1="8" y1="12" x2="16" y2="12"/>
                </svg>
                Étape 1 — Identifiant
            </div>

            <div class="form-group">
                <label for="login-input">Votre identifiant</label>
                <div class="input-wrap">
                    <span class="input-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    </span>
                    <input type="text" id="login-input" name="login"
                           placeholder="ex: admin"
                           autocomplete="username"
                           value="<?= htmlspecialchars($_POST['login'] ?? '') ?>">
                </div>
            </div>

            <button type="button" class="btn-next" onclick="goToStep2()">
                Continuer
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </button>
        </div>

        <div class="login-step" id="step-2">
            <div class="step-label">
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                Étape 2 — Mot de passe
            </div>

            <div class="user-recap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <span id="recap-login-text"></span>
                <button type="button" onclick="goToStep1()">
                    Modifier
                </button>
            </div>

            <div class="form-group">
                <label for="password-input">Mot de passe</label>
                <div class="input-wrap">
                    <span class="input-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </span>
                    <input type="password" id="password-input"
                           name="password"
                           placeholder="Votre mot de passe"
                           autocomplete="current-password">
                    <button type="button" class="toggle-pwd"
                            onclick="togglePassword()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                    <polyline points="10 17 15 12 10 7"/>
                    <line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
                Se connecter
            </button>
        </div>

    </form>

    <div class="login-footer">
        <strong>UIYA</strong> — Université Internationale de Yamoussoukro
    </div>

    </div>

    <div class="deco-col deco-right" aria-hidden="true">
        <div class="deco-item deco-notif" style="--r:2deg; --dur:7s; --delay:0s;">
            <span class="deco-notif-title">
                <?= $deco_nb_attente > 0
                    ? $deco_nb_attente . ' inscription' . ($deco_nb_attente > 1 ? 's' : '') . ' en attente'
                    : 'Inscriptions à jour' ?>
            </span>
            <span class="deco-notif-sub">
                <?= $deco_nb_attente > 0
                    ? 'En attente de validation'
                    : 'Aucune demande en cours' ?>
            </span>
        </div>

        <div class="deco-item" style="--r:-1deg; --dur:6.5s; --delay:1s;">
            <div class="deco-prog-wrap">
                <span class="deco-prog-label">Taux de réussite</span>
                <div class="deco-prog-bar">
                    <span class="deco-prog-fill" style="width: <?= $deco_taux ?>%;"></span>
                </div>
            </div>
            <span class="deco-prog-num"><?= $deco_taux ?>%</span>
        </div>

        <div class="deco-item deco-year" style="--r:1.5deg; --dur:8.5s; --delay:2s;">
            <span class="deco-year-val"><?= htmlspecialchars($deco_annee, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="deco-year-lbl">Année académique en cours</span>
        </div>
    </div>
</div>

<script>
function goToStep2() {
    const loginVal = document.getElementById('login-input').value.trim();
    if (!loginVal) {
        const input = document.getElementById('login-input');
        input.focus();
        input.style.borderColor = '#DC2626';
        input.style.boxShadow = '0 0 0 4px rgba(220,38,38,0.10)';
        return;
    }
    document.getElementById('login-input').style.borderColor = '';
    document.getElementById('login-input').style.boxShadow = '';
    document.getElementById('recap-login-text').textContent = loginVal;

    document.getElementById('step-1').classList.add('hidden');
    setTimeout(() => {
        document.getElementById('step-2').classList.add('active');
        document.getElementById('password-input').focus();
    }, 50);
}

function goToStep1() {
    const step2 = document.getElementById('step-2');
    step2.classList.remove('active');
    step2.style.transform = 'translateX(80px)';
    step2.style.opacity = '0';
    setTimeout(() => {
        document.getElementById('step-1').classList.remove('hidden');
        step2.style.transform = '';
        step2.style.opacity = '';
        document.getElementById('login-input').focus();
    }, 50);
}

function togglePassword() {
    const input = document.getElementById('password-input');
    input.type = input.type === 'password' ? 'text' : 'password';
}

document.getElementById('login-input')
    .addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); goToStep2(); }
    });

<?php if (!empty($error)): ?>
window.addEventListener('DOMContentLoaded', () => {
    const loginVal = document.getElementById('login-input').value;
    document.getElementById('recap-login-text').textContent = loginVal || 'admin';
    document.getElementById('step-1').classList.add('hidden');
    document.getElementById('step-2').classList.add('active');
    document.getElementById('password-input').focus();
});
<?php endif; ?>
</script>

</body>
</html>
