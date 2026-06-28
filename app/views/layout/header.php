<?php $attente = $GLOBALS['app_stats']['inscriptions_attente'] ?? 0; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'UIYA - Gestion Étudiants') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="wrapper">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
            <div>
                <div class="logo-title">UIYA</div>
                <div class="logo-sub">Système de gestion éducative</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="section-title">MENU</div>
            <a href="<?= BASE_URL ?>/dashboard" class="nav-link" data-page="dashboard">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                Tableau de bord
            </a>

            <div class="section-title">ACADÉMIQUE</div>
            <a href="<?= BASE_URL ?>/etudiants" class="nav-link" data-page="etudiants">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Étudiants
            </a>
            <a href="<?= BASE_URL ?>/notes" class="nav-link" data-page="notes">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Notes
            </a>
            <a href="<?= BASE_URL ?>/absences" class="nav-link" data-page="absences">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                Absences
            </a>

            <div class="section-title">SYSTÈME</div>
            <a href="<?= BASE_URL ?>/admin" class="nav-link" data-page="admin">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M12 1v6m0 6v6M4.22 4.22l4.24 4.24m5.08 5.08l4.24 4.24M1 12h6m6 0h6M4.22 19.78l4.24-4.24m5.08-5.08l4.24-4.24"></path></svg>
                Administration
            </a>
            <a href="<?= BASE_URL ?>/logout" class="nav-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                Déconnexion
            </a>
        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main">
        <header class="topbar">
            <button class="hamburger" id="hamburger-btn" onclick="toggleSidebar()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
            <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Tableau de bord') ?></div>
            <div class="topbar-right">
                <button type="button"
                        onclick="openProfilModal()"
                        style="display:flex; align-items:center; gap:12px;
                               background:none; border:none; cursor:pointer;
                               padding:6px 10px; border-radius:12px;
                               transition:background 0.2s;"
                        onmouseover="this.style.background='#F1F5F9'"
                        onmouseout="this.style.background='none'">
                    <div class="admin-avatar">
                        <?= strtoupper(substr($_SESSION['user_nom'] ?? 'A', 0, 1)) ?>
                    </div>
                    <div class="admin-info">
                        <span class="admin-name">
                            <?= htmlspecialchars($_SESSION['user_nom'] ?? 'Admin') ?>
                        </span>
                        <span class="badge badge-info" style="font-size:10px;">
                            <?= htmlspecialchars($_SESSION['user_role'] ?? '') ?>
                        </span>
                    </div>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                         stroke="#94A3B8" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
            </div>
        </header>

        <!-- MODAL PROFIL -->
        <div class="modal" id="profil-modal">
            <div class="modal-panel" style="max-width:480px;">

                <!-- En-tête avec avatar grand -->
                <div style="text-align:center; padding:8px 0 24px;">
                    <div style="width:72px; height:72px; border-radius:50%;
                                background:linear-gradient(135deg,#1A6FBF,#0EA5E9);
                                display:flex; align-items:center; justify-content:center;
                                font-size:28px; font-weight:700; color:white;
                                margin:0 auto 12px;">
                        <?= strtoupper(substr($_SESSION['user_nom'] ?? 'A', 0, 1)) ?>
                    </div>
                    <div style="font-size:18px; font-weight:700; color:#0F172A;">
                        <?= htmlspecialchars($_SESSION['user_nom'] ?? '') ?>
                    </div>
                    <div style="margin-top:6px;">
                        <span class="badge badge-info">
                            <?= htmlspecialchars($_SESSION['user_role'] ?? '') ?>
                        </span>
                    </div>
                </div>

                <!-- Onglets -->
                <div class="tabs" style="margin-bottom:24px;">
                    <button class="tab-button active"
                            onclick="switchProfilTab('infos', this)">
                        Informations
                    </button>
                    <button class="tab-button"
                            onclick="switchProfilTab('password', this)">
                        Mot de passe
                    </button>
                </div>

                <!-- TAB 1 : Informations -->
                <div id="profil-tab-infos" class="tab-panel active">
                    <form method="POST"
                          action="<?= BASE_URL ?>/admin/updateProfil">

                        <div style="display:grid; grid-template-columns:1fr 1fr;
                                    gap:16px;">
                            <div class="form-group">
                                <label>Nom</label>
                                <input type="text" name="nom"
                                       value="<?= htmlspecialchars(
                                           explode(' ', $_SESSION['user_nom'] ?? '')[0] ?? ''
                                       ) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Prénom</label>
                                <input type="text" name="prenom"
                                       value="<?= htmlspecialchars(
                                           explode(' ', $_SESSION['user_nom'] ?? '', 2)[1] ?? ''
                                       ) ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email"
                                   id="profil-email" value="" required>
                        </div>

                        <div class="form-group">
                            <label>Login</label>
                            <input type="text" name="login"
                                   id="profil-login" value=""
                                   style="background:#F8FAFC; color:#64748B;"
                                   readonly>
                            <p style="font-size:11px; color:#94A3B8; margin-top:4px;">
                                Le login ne peut pas être modifié.
                            </p>
                        </div>

                        <!-- Infos en lecture seule -->
                        <div style="background:#F8FAFC; border:1px solid #E2E8F0;
                                    border-radius:12px; padding:16px;
                                    margin-bottom:20px;">
                            <div style="font-size:11px; font-weight:700;
                                        color:#64748B; letter-spacing:1px;
                                        text-transform:uppercase; margin-bottom:12px;">
                                Informations du compte
                            </div>
                            <div style="display:flex; flex-direction:column; gap:8px;">
                                <div style="display:flex; justify-content:space-between;
                                            font-size:13px;">
                                    <span style="color:#64748B;">Rôle</span>
                                    <span style="font-weight:600; color:#0F172A;">
                                        <?= htmlspecialchars(
                                            ucfirst($_SESSION['user_role'] ?? '')
                                        ) ?>
                                    </span>
                                </div>
                                <div style="display:flex; justify-content:space-between;
                                            font-size:13px;">
                                    <span style="color:#64748B;">
                                        Dernière connexion
                                    </span>
                                    <span id="profil-last-connexion"
                                          style="font-weight:600; color:#0F172A;">
                                        —
                                    </span>
                                </div>
                                <div style="display:flex; justify-content:space-between;
                                            font-size:13px;">
                                    <span style="color:#64748B;">Statut</span>
                                    <span class="badge badge-success">Actif</span>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex; gap:12px; justify-content:flex-end;">
                            <button type="button"
                                    class="btn btn-secondary btn-sm"
                                    onclick="closeModal('profil-modal')">
                                Annuler
                            </button>
                            <button type="submit" class="btn btn-primary btn-sm">
                                Enregistrer
                            </button>
                        </div>
                    </form>
                </div>

                <!-- TAB 2 : Mot de passe -->
                <div id="profil-tab-password" class="tab-panel">
                    <form method="POST"
                          action="<?= BASE_URL ?>/admin/updatePassword">

                        <div class="form-group">
                            <label>Mot de passe actuel</label>
                            <div style="position:relative;">
                                <input type="password" name="password_actuel"
                                       id="pwd-actuel"
                                       placeholder="Votre mot de passe actuel"
                                       required>
                                <button type="button"
                                        onclick="togglePwd('pwd-actuel')"
                                        style="position:absolute; right:12px; top:50%;
                                               transform:translateY(-50%);
                                               background:none; border:none;
                                               cursor:pointer; color:#94A3B8;">
                                    <svg width="16" height="16" viewBox="0 0 24 24"
                                         fill="none" stroke="currentColor"
                                         stroke-width="2" stroke-linecap="round"
                                         stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Nouveau mot de passe</label>
                            <div style="position:relative;">
                                <input type="password" name="password_nouveau"
                                       id="pwd-nouveau"
                                       placeholder="Min. 8 caractères"
                                       required minlength="8"
                                       oninput="checkPwdStrength(this.value)">
                                <button type="button"
                                        onclick="togglePwd('pwd-nouveau')"
                                        style="position:absolute; right:12px; top:50%;
                                               transform:translateY(-50%);
                                               background:none; border:none;
                                               cursor:pointer; color:#94A3B8;">
                                    <svg width="16" height="16" viewBox="0 0 24 24"
                                         fill="none" stroke="currentColor"
                                         stroke-width="2" stroke-linecap="round"
                                         stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                            <!-- Indicateur force mot de passe -->
                            <div style="margin-top:8px;">
                                <div style="height:4px; background:#E2E8F0;
                                            border-radius:999px; overflow:hidden;">
                                    <div id="pwd-strength-bar"
                                         style="height:100%; width:0; border-radius:999px;
                                                transition:all 0.3s; background:#E2E8F0;">
                                    </div>
                                </div>
                                <p id="pwd-strength-label"
                                   style="font-size:11px; color:#94A3B8;
                                          margin-top:4px;"></p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Confirmer le nouveau mot de passe</label>
                            <input type="password" name="password_confirm"
                                   id="pwd-confirm"
                                   placeholder="Répétez le nouveau mot de passe"
                                   required
                                   oninput="checkPwdMatch()">
                            <p id="pwd-match-msg"
                               style="font-size:11px; margin-top:4px;"></p>
                        </div>

                        <div style="display:flex; gap:12px; justify-content:flex-end;">
                            <button type="button"
                                    class="btn btn-secondary btn-sm"
                                    onclick="closeModal('profil-modal')">
                                Annuler
                            </button>
                            <button type="submit" id="btn-change-pwd"
                                    class="btn btn-primary btn-sm"
                                    disabled>
                                Changer le mot de passe
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>

        <div class="page-content">
            <?php \App\Helpers\FlashHelper::render(); ?>
