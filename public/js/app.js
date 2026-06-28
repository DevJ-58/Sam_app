/* ============================================================
   SIGE - JavaScript Premium
   Animations, Particules, Compteurs, Responsive
   ============================================================ */

// ============================================================
// 1. PARTICULES DE FOND
// ============================================================
class Particle {
    constructor(canvas) {
        this.canvas = canvas;
        this.x = Math.random() * canvas.width;
        this.y = Math.random() * canvas.height;
        this.size = Math.random() * 3 + 1;
        this.speedX = (Math.random() - 0.5) * 0.5;
        this.speedY = (Math.random() - 0.5) * 0.5;
    }

    update() {
        this.x += this.speedX;
        this.y += this.speedY;

        // Rebond sur les bords
        if (this.x > this.canvas.width) this.x = 0;
        if (this.x < 0) this.x = this.canvas.width;
        if (this.y > this.canvas.height) this.y = 0;
        if (this.y < 0) this.y = this.canvas.height;
    }

    draw(ctx) {
        ctx.fillStyle = 'rgba(0, 180, 216, 0.3)';
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
        ctx.fill();
    }
}

class ParticleSystem {
    constructor() {
        this.canvas = document.getElementById('particles-canvas');
        if (!this.canvas) return;

        this.ctx = this.canvas.getContext('2d');
        this.particles = [];
        this.particleCount = 45;

        this.resizeCanvas();
        this.initParticles();
        this.animate();

        window.addEventListener('resize', () => this.resizeCanvas());
    }

    resizeCanvas() {
        this.canvas.width = window.innerWidth;
        this.canvas.height = window.innerHeight;
    }

    initParticles() {
        this.particles = [];
        for (let i = 0; i < this.particleCount; i++) {
            this.particles.push(new Particle(this.canvas));
        }
    }

    animate() {
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

        for (let particle of this.particles) {
            particle.update();
            particle.draw(this.ctx);
        }

        requestAnimationFrame(() => this.animate());
    }
}

// Lancer le système de particules au chargement
document.addEventListener('DOMContentLoaded', () => {
    new ParticleSystem();
});

// ============================================================
// 2. COMPTEUR ANIMÉ
// ============================================================
function easeOutCubic(t) {
    return 1 - Math.pow(1 - t, 3);
}

function animateCount(element, target, duration = 1500) {
    const start = Date.now();
    const initial = 0;

    function update() {
        const elapsed = Date.now() - start;
        const progress = Math.min(elapsed / duration, 1);
        const eased = easeOutCubic(progress);
        const current = Math.floor(initial + (target - initial) * eased);

        element.textContent = current.toLocaleString('fr-FR');

        if (progress < 1) {
            requestAnimationFrame(update);
        }
    }

    requestAnimationFrame(update);
}

// Animer les compteurs au chargement
document.addEventListener('DOMContentLoaded', () => {
    const statValues = document.querySelectorAll('.stat-value');
    statValues.forEach(el => {
        const target = parseInt(el.textContent.replace(/\s/g, '')) || 0;
        if (target > 0) {
            el.textContent = '0';
            setTimeout(() => animateCount(el, target), 300);
        }
    });
});

// ============================================================
// 3. SIDEBAR RESPONSIVE
// ============================================================
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
        sidebar.classList.toggle('open');
    }
}

// Fermer la sidebar au clic en dehors
document.addEventListener('click', (e) => {
    const sidebar = document.getElementById('sidebar');
    const hamburger = document.getElementById('hamburger-btn');

    if (sidebar && hamburger && window.innerWidth <= 768) {
        if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    }
});

// ============================================================
// 4. ANIMATION ENTRÉE DES CARTES (Intersection Observer)
// ============================================================
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, index) => {
        if (entry.isIntersecting) {
            // L'animation est déjà appliquée par CSS, juste pour assurer la visibilité
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.stat-card, .card');
    cards.forEach(card => {
        observer.observe(card);
    });
});

// ============================================================
// 5. ACTIVE LINK SIDEBAR
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('.sidebar-nav a');

    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        // Vérifier si le lien correspond au chemin actuel
        if (href && currentPath.includes(href.replace(window.location.origin, '').replace(/.*APP_Samsom/, ''))) {
            link.classList.add('active');
        }
    });
});

// ============================================================
// 6. SMOOTH TRANSITIONS
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    // Ajouter des transitions fluides aux éléments interactifs
    const allButtons = document.querySelectorAll('button, a, input, select');
    allButtons.forEach(el => {
        el.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
    });
});

// ============================================================
// 7. FORME ACTIF AU CHARGEMENT
// ============================================================
window.addEventListener('load', () => {
    const currentPage = window.location.pathname.split('/').pop() || 'dashboard';
    const navLink = document.querySelector(`[data-page="${currentPage}"]`);
    if (navLink) {
        navLink.classList.add('active');
    }
});
