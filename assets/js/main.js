/**
 * ============================================================
 * ScooterRent Pro – Scripts JavaScript principaux
 * ============================================================
 */

/* ── Navbar Scroll & Mobile Menu ─────────────────────────────── */
(function initNavbar() {
  const navbar  = document.getElementById('main-navbar');
  const burger  = document.getElementById('navBurger');
  const menu    = document.getElementById('navMenu');

  // Effet scroll navbar
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 40);
    }, { passive: true });
  }

  // Burger menu mobile
  if (burger && menu) {
    burger.addEventListener('click', () => {
      menu.classList.toggle('open');
      burger.setAttribute('aria-expanded', menu.classList.contains('open'));
    });
    // Fermer en cliquant dehors
    document.addEventListener('click', (e) => {
      if (!navbar.contains(e.target)) {
        menu.classList.remove('open');
      }
    });
  }
})();

/* ── Dropdown Utilisateur ────────────────────────────────────── */
(function initDropdown() {
  const btn      = document.getElementById('userDropdownBtn');
  const dropdown = btn?.closest('.nav-dropdown');

  if (!btn || !dropdown) return;

  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    dropdown.classList.toggle('open');
  });

  document.addEventListener('click', () => {
    dropdown.classList.remove('open');
  });
})();

/* ── Flash Messages (auto-dismiss) ──────────────────────────── */
(function initFlash() {
  const container = document.getElementById('flashContainer');
  if (!container) return;

  const alerts = container.querySelectorAll('[data-auto-dismiss]');
  alerts.forEach((alert) => {
    // Disparaît après 5s
    setTimeout(() => {
      alert.style.animation = 'fadeOut .4s ease forwards';
      alert.addEventListener('animationend', () => alert.remove(), { once: true });
    }, 5000);

    // Clic pour fermer immédiatement
    alert.style.cursor = 'pointer';
    alert.addEventListener('click', () => {
      alert.style.animation = 'fadeOut .3s ease forwards';
      alert.addEventListener('animationend', () => alert.remove(), { once: true });
    });
  });
})();

/* ── Modals ──────────────────────────────────────────────────── */
window.ModalManager = (function () {
  function open(id) {
    const overlay = document.getElementById(id);
    if (!overlay) return;
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function close(id) {
    const overlay = document.getElementById(id);
    if (!overlay) return;
    overlay.classList.remove('open');
    document.body.style.overflow = '';
  }

  function closeAll() {
    document.querySelectorAll('.modal-overlay.open').forEach((el) => {
      el.classList.remove('open');
    });
    document.body.style.overflow = '';
  }

  // Fermeture par clic sur l'overlay ou bouton .modal-close
  document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) closeAll();
    if (e.target.closest('.modal-close')) {
      const overlay = e.target.closest('.modal-overlay');
      if (overlay) close(overlay.id);
    }
  });

  // Fermeture par Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAll();
  });

  return { open, close, closeAll };
})();

/* ── Confirmation Delete ─────────────────────────────────────── */
document.addEventListener('click', (e) => {
  const btn = e.target.closest('[data-confirm]');
  if (!btn) return;
  const msg = btn.dataset.confirm || 'Êtes-vous sûr de vouloir effectuer cette action ?';
  if (!confirm(msg)) e.preventDefault();
});

/* ── Recherche en temps réel (grille de cartes) ──────────────── */
function initSearchFilter(inputId, cardSelector, textSelectors) {
  const input = document.getElementById(inputId);
  if (!input) return;

  input.addEventListener('input', () => {
    const q = input.value.toLowerCase().trim();
    document.querySelectorAll(cardSelector).forEach((card) => {
      const texts = textSelectors.map((sel) => {
        const el = card.querySelector(sel);
        return el ? el.textContent.toLowerCase() : '';
      });
      const visible = !q || texts.some((t) => t.includes(q));
      card.style.display = visible ? '' : 'none';
    });
  });
}

/* ── Filtres chips ───────────────────────────────────────────── */
function initChipFilter(attrName, cardSelector) {
  document.querySelectorAll(`[data-filter="${attrName}"]`).forEach((chip) => {
    chip.addEventListener('click', () => {
      document.querySelectorAll(`[data-filter="${attrName}"]`).forEach((c) => c.classList.remove('active'));
      chip.classList.add('active');
      const value = chip.dataset.value;

      document.querySelectorAll(cardSelector).forEach((card) => {
        const cardValue = card.dataset[attrName];
        const visible   = !value || value === 'all' || cardValue === value;
        card.style.display = visible ? '' : 'none';
      });
    });
  });
}

/* ── Currency formatter ──────────────────────────────────────── */
function formatCurrency(amount) {
  return new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR',
    minimumFractionDigits: 2,
  }).format(amount);
}

/* ── Countdown Timer ─────────────────────────────────────────── */
function startCountdown(elementId, endDateString) {
  const el = document.getElementById(elementId);
  if (!el) return;
  const endDate = new Date(endDateString);

  function update() {
    const diff = endDate - Date.now();
    if (diff <= 0) { el.textContent = 'Terminé'; return; }
    const h = Math.floor(diff / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    const s = Math.floor((diff % 60000) / 1000);
    el.textContent = `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
  }
  update();
  setInterval(update, 1000);
}

/* ── Animation au scroll ─────────────────────────────────────── */
(function initScrollAnimation() {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (e.isIntersecting) {
        e.target.style.animationPlayState = 'running';
        e.target.classList.add('animate-in');
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.animate-on-scroll').forEach((el) => {
    el.style.animationPlayState = 'paused';
    observer.observe(el);
  });
})();

/* ── Admin Mobile Sidebar Toggle ─────────────────────────────── */
(function initAdminSidebar() {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.querySelector('.admin-sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  }
})();
