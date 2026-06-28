        </div> <!-- /page-content -->
    </div> <!-- /main -->
</div> <!-- /wrapper -->

<!-- Canvas particules en arrière-plan -->
<canvas id="particles-canvas"></canvas>

<script src="<?= BASE_URL ?>/public/js/app.js"></script>
<script>
function openProfilModal() {
    fetch('<?= BASE_URL ?>/admin/getProfil')
        .then(r => r.json())
        .then(data => {
            if (data.email)
                document.getElementById('profil-email').value = data.email;
            if (data.login)
                document.getElementById('profil-login').value = data.login;
            if (data.derniere_connexion)
                document.getElementById('profil-last-connexion')
                    .textContent = data.derniere_connexion;
        })
        .catch(() => {});
    document.getElementById('profil-modal').classList.add('active');
}

function switchProfilTab(tab, btn) {
    document.querySelectorAll('#profil-modal .tab-panel')
        .forEach(p => p.classList.remove('active'));
    document.querySelectorAll('#profil-modal .tab-button')
        .forEach(b => b.classList.remove('active'));
    document.getElementById('profil-tab-' + tab).classList.add('active');
    btn.classList.add('active');
}

function togglePwd(id) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
}

function checkPwdStrength(val) {
    const bar   = document.getElementById('pwd-strength-bar');
    const label = document.getElementById('pwd-strength-label');
    let score = 0;
    if (val.length >= 8)  score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const configs = [
        { w:'0%',   c:'#E2E8F0', t:'' },
        { w:'25%',  c:'#EF4444', t:'Faible' },
        { w:'50%',  c:'#F59E0B', t:'Moyen' },
        { w:'75%',  c:'#3B82F6', t:'Bon' },
        { w:'100%', c:'#22C55E', t:'Excellent' },
    ];
    bar.style.width      = configs[score].w;
    bar.style.background = configs[score].c;
    label.textContent    = configs[score].t;
    label.style.color    = configs[score].c;
    checkPwdMatch();
}

function checkPwdMatch() {
    const n = document.getElementById('pwd-nouveau').value;
    const c = document.getElementById('pwd-confirm').value;
    const msg = document.getElementById('pwd-match-msg');
    const btn = document.getElementById('btn-change-pwd');

    if (!c) { msg.textContent = ''; btn.disabled = true; return; }

    if (n === c) {
        msg.textContent = '✓ Les mots de passe correspondent';
        msg.style.color = '#16A34A';
        btn.disabled = n.length < 8;
    } else {
        msg.textContent = '✗ Les mots de passe ne correspondent pas';
        msg.style.color = '#DC2626';
        btn.disabled = true;
    }
}
</script>
</body>
</html>
