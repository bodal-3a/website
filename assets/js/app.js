/**
 * ScootBladi — Main JavaScript
 * Handles: animations, filters, favorites, PDF invoice, toasts, modals
 */

(function () {
  'use strict';

  /* ============================================================
     NAVBAR SCROLL EFFECT
  ============================================================ */
  const navbar = document.querySelector('.navbar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 40);
    }, { passive: true });
  }

  /* ============================================================
     MOBILE NAV
  ============================================================ */
  const hamburger = document.querySelector('.nav-hamburger');
  const mobileNav = document.querySelector('.mobile-nav');
  if (hamburger && mobileNav) {
    hamburger.addEventListener('click', () => mobileNav.classList.toggle('open'));
    document.addEventListener('click', (e) => {
      if (!hamburger.contains(e.target) && !mobileNav.contains(e.target)) {
        mobileNav.classList.remove('open');
      }
    });
  }

  /* ============================================================
     SCROLL ANIMATIONS (IntersectionObserver)
  ============================================================ */
  const animateEls = document.querySelectorAll('.animate-in');
  if (animateEls.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('visible');
          io.unobserve(e.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    animateEls.forEach(el => io.observe(el));
  }

  /* ============================================================
     COUNTER ANIMATION
  ============================================================ */
  function animateCounter(el) {
    const target = parseInt(el.dataset.target || el.textContent, 10);
    const suffix = el.dataset.suffix || '';
    const duration = 1800;
    const start = performance.now();
    const startVal = 0;
    function step(now) {
      const progress = Math.min((now - start) / duration, 1);
      const ease = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.floor(startVal + ease * (target - startVal)) + suffix;
      if (progress < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }

  const counters = document.querySelectorAll('.stat-num[data-target]');
  if (counters.length) {
    const io2 = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          animateCounter(e.target);
          io2.unobserve(e.target);
        }
      });
    }, { threshold: 0.5 });
    counters.forEach(c => io2.observe(c));
  }

  /* ============================================================
     TOAST NOTIFICATIONS
  ============================================================ */
  window.ScootToast = {
    container: null,
    init() {
      if (!this.container) {
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        document.body.appendChild(this.container);
      }
    },
    show(title, msg = '', type = 'success', duration = 4000) {
      this.init();
      const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
      const toast = document.createElement('div');
      toast.className = `toast ${type}`;
      toast.innerHTML = `
        <span class="toast-icon">${icons[type] || '🔔'}</span>
        <div class="toast-content">
          <div class="toast-title">${title}</div>
          ${msg ? `<div class="toast-msg">${msg}</div>` : ''}
        </div>
        <span class="toast-close">✕</span>
      `;
      toast.querySelector('.toast-close').addEventListener('click', () => this.remove(toast));
      this.container.appendChild(toast);
      if (duration > 0) setTimeout(() => this.remove(toast), duration);
      return toast;
    },
    remove(toast) {
      toast.classList.add('removing');
      setTimeout(() => toast.remove(), 300);
    }
  };

  /* ============================================================
     MODAL SYSTEM
  ============================================================ */
  window.ScootModal = {
    open(id) {
      const overlay = document.getElementById(id);
      if (overlay) overlay.classList.add('open');
    },
    close(id) {
      const overlay = document.getElementById(id);
      if (overlay) overlay.classList.remove('open');
    }
  };

  // Close modal on overlay click
  document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) {
      e.target.classList.remove('open');
    }
    if (e.target.dataset.modalOpen) {
      ScootModal.open(e.target.dataset.modalOpen);
    }
    if (e.target.dataset.modalClose) {
      ScootModal.close(e.target.dataset.modalClose);
    }
  });

  // Close modal on Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
    }
  });

  /* ============================================================
     FAVORITES SYSTEM (localStorage)
  ============================================================ */
  window.ScootFav = {
    key: 'scootbladi_favorites',
    getAll() {
      try { return JSON.parse(localStorage.getItem(this.key)) || []; } catch { return []; }
    },
    toggle(scooterId) {
      let favs = this.getAll();
      const idx = favs.indexOf(String(scooterId));
      if (idx > -1) {
        favs.splice(idx, 1);
        ScootToast.show('Retiré des favoris', '', 'info', 2500);
      } else {
        favs.push(String(scooterId));
        ScootToast.show('Ajouté aux favoris ❤️', '', 'success', 2500);
      }
      localStorage.setItem(this.key, JSON.stringify(favs));
      return favs;
    },
    has(scooterId) {
      return this.getAll().includes(String(scooterId));
    }
  };

  // Initialize fav buttons
  function initFavButtons() {
    document.querySelectorAll('.fav-btn').forEach(btn => {
      const id = btn.dataset.id;
      if (ScootFav.has(id)) btn.classList.add('active');
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        ScootFav.toggle(id);
        this.classList.toggle('active');
      });
    });
  }
  initFavButtons();

  /* ============================================================
     SCOOTER FILTER & SORT (scooters.php)
  ============================================================ */
  const scooterGrid = document.getElementById('scooterGrid');
  if (scooterGrid) {
    const searchInput   = document.getElementById('searchInput');
    const sortSelect    = document.getElementById('sortSelect');
    const filterStatus  = document.getElementById('filterStatus');
    const filterCat     = document.querySelectorAll('.cat-tab');
    const priceRange    = document.getElementById('priceRange');
    const priceRangeVal = document.getElementById('priceRangeVal');
    const cards         = [...scooterGrid.querySelectorAll('.scooter-card-wrap')];

    let activeCategory = 'all';

    function getCardData(card) {
      return {
        name:    (card.dataset.name || '').toLowerCase(),
        price:   parseFloat(card.dataset.price || 0),
        status:  card.dataset.status || '',
        cat:     card.dataset.category || '',
        popular: parseInt(card.dataset.popular || 0),
        date:    parseInt(card.dataset.date || 0),
      };
    }

    function filterAndSort() {
      const q           = searchInput ? searchInput.value.toLowerCase() : '';
      const sortVal     = sortSelect ? sortSelect.value : 'popular';
      const statusFilter = filterStatus ? filterStatus.value : '';
      const maxPrice    = priceRange ? parseFloat(priceRange.value) : 999;

      let visible = cards.filter(card => {
        const d = getCardData(card);
        if (q && !d.name.includes(q)) return false;
        if (activeCategory !== 'all' && d.cat !== activeCategory) return false;
        if (statusFilter && d.status !== statusFilter) return false;
        if (d.price > maxPrice) return false;
        return true;
      });

      // sort
      visible.sort((a, b) => {
        const da = getCardData(a), db = getCardData(b);
        if (sortVal === 'price-asc')  return da.price - db.price;
        if (sortVal === 'price-desc') return db.price - da.price;
        if (sortVal === 'newest')     return db.date - da.date;
        return db.popular - da.popular; // popular
      });

      // hide all
      cards.forEach(c => { c.classList.add('hidden'); });

      // reorder & show
      visible.forEach((c, i) => {
        c.classList.remove('hidden');
        c.style.animationDelay = `${i * 0.05}s`;
        scooterGrid.appendChild(c);
      });

      // empty state
      const empty = document.getElementById('emptyState');
      if (empty) empty.classList.toggle('hidden', visible.length > 0);
    }

    if (searchInput)  searchInput.addEventListener('input', filterAndSort);
    if (sortSelect)   sortSelect.addEventListener('change', filterAndSort);
    if (filterStatus) filterStatus.addEventListener('change', filterAndSort);

    if (priceRange) {
      priceRange.addEventListener('input', () => {
        if (priceRangeVal) priceRangeVal.textContent = priceRange.value + ' DH';
        filterAndSort();
      });
    }

    filterCat.forEach(tab => {
      tab.addEventListener('click', () => {
        filterCat.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        activeCategory = tab.dataset.cat;
        filterAndSort();
      });
    });
  }

  /* ============================================================
     BOOKING FORM — Duration & Price Calculator
  ============================================================ */
  const bookingForm = document.getElementById('bookingForm');
  if (bookingForm) {
    const startInput  = document.getElementById('start_date');
    const endInput    = document.getElementById('end_date');
    const priceHour   = parseFloat(bookingForm.dataset.priceHour || 0);
    const priceDay    = parseFloat(bookingForm.dataset.priceDay || 0);
    const totalEl     = document.getElementById('totalPrice');
    const durationEl  = document.getElementById('durationDisplay');

    function calcTotal() {
      if (!startInput.value || !endInput.value) return;
      const start = new Date(startInput.value);
      const end   = new Date(endInput.value);
      if (end <= start) {
        ScootToast.show('Date invalide', 'La date de fin doit être après la date de début', 'error');
        return;
      }
      const diffMs   = end - start;
      const diffH    = diffMs / 3600000;
      const diffDays = Math.floor(diffH / 24);
      const remHours = Math.ceil(diffH % 24);

      let total = 0;
      if (diffDays >= 1) {
        total = diffDays * priceDay + remHours * priceHour;
      } else {
        total = Math.ceil(diffH) * priceHour;
      }

      if (durationEl) {
        durationEl.textContent = diffDays > 0
          ? `${diffDays}j ${remHours}h`
          : `${Math.ceil(diffH)}h`;
      }
      if (totalEl) totalEl.textContent = total.toFixed(2) + ' DH';

      const hiddenTotal = document.getElementById('hidden_total');
      if (hiddenTotal) hiddenTotal.value = total.toFixed(2);
    }

    if (startInput) startInput.addEventListener('change', calcTotal);
    if (endInput)   endInput.addEventListener('change', calcTotal);
  }

  /* ============================================================
     PDF INVOICE GENERATOR (jsPDF)
  ============================================================ */
  window.generateInvoicePDF = function (data) {
    if (typeof window.jspdf === 'undefined') {
      ScootToast.show('PDF non disponible', 'jsPDF non chargé', 'error');
      return;
    }
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ unit: 'mm', format: 'a4' });
    const W = 210, marginL = 20, marginR = 20;

    // Background header band
    doc.setFillColor(0, 217, 126);
    doc.rect(0, 0, W, 45, 'F');

    // Company name
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(26);
    doc.setTextColor(0, 0, 0);
    doc.text('ScootBladi', marginL, 22);
    doc.setFontSize(10);
    doc.setFont('helvetica', 'normal');
    doc.text('ELECTRIC MOBILITY · MOROCCO', marginL, 30);

    // Invoice label
    doc.setFontSize(22);
    doc.setFont('helvetica', 'bold');
    doc.setTextColor(0, 0, 0);
    doc.text('FACTURE', W - marginR, 22, { align: 'right' });
    doc.setFontSize(11);
    doc.setFont('helvetica', 'normal');
    doc.text(`#${data.invoiceId}`, W - marginR, 31, { align: 'right' });

    let y = 60;

    // Client info block
    doc.setFillColor(22, 22, 22);
    doc.setTextColor(255, 255, 255);
    doc.roundedRect(marginL, y, 80, 40, 3, 3, 'F');
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9);
    doc.text('CLIENT', marginL + 8, y + 10);
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(10);
    doc.text(data.clientName, marginL + 8, y + 18);
    doc.setFontSize(9);
    doc.setTextColor(180, 180, 180);
    doc.text(data.clientEmail, marginL + 8, y + 26);
    doc.text(data.clientPhone || '', marginL + 8, y + 33);
    if (data.clientCin) {
      doc.setTextColor(180, 180, 180);
      doc.setFontSize(9);
      doc.text('CIN: ' + data.clientCin, marginL + 8, y + 39);
    }

    // Date block
    doc.setFillColor(22, 22, 22);
    doc.setTextColor(255, 255, 255);
    doc.roundedRect(W - marginR - 80, y, 80, 40, 3, 3, 'F');
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9);
    doc.text('DÉTAILS', W - marginR - 72, y + 10);
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9);
    doc.setTextColor(180, 180, 180);
    doc.text('Date:', W - marginR - 72, y + 18);
    doc.text('Début:', W - marginR - 72, y + 25);
    doc.text('Fin:', W - marginR - 72, y + 32);
    doc.setTextColor(255, 255, 255);
    doc.text(data.invoiceDate, W - marginR - 40, y + 18);
    doc.text(data.startDate, W - marginR - 40, y + 25);
    doc.text(data.endDate, W - marginR - 40, y + 32);

    y += 55;

    // Items table header
    doc.setFillColor(0, 217, 126);
    doc.rect(marginL, y, W - marginL - marginR, 10, 'F');
    doc.setTextColor(0, 0, 0);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9);
    doc.text('ARTICLE', marginL + 4, y + 6.5);
    doc.text('QTÉ', 120, y + 6.5);
    doc.text('PRIX UNIT.', 145, y + 6.5);
    doc.text('TOTAL', W - marginR - 4, y + 6.5, { align: 'right' });

    y += 10;
    doc.setFillColor(20, 20, 20);
    doc.rect(marginL, y, W - marginL - marginR, 14, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(10);
    doc.text(data.scooterName, marginL + 4, y + 9);
    doc.setFontSize(9);
    doc.text(data.duration, 120, y + 9);
    doc.text(data.pricePerHour + ' DH/h', 145, y + 9);
    doc.text(data.subtotal + ' DH', W - marginR - 4, y + 9, { align: 'right' });

    y += 24;
    // Total area
    doc.setFillColor(0, 217, 126);
    doc.roundedRect(W - marginR - 70, y, 70, 22, 3, 3, 'F');
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.setTextColor(0, 0, 0);
    doc.text('TOTAL: ' + data.total + ' DH', W - marginR - 35, y + 13, { align: 'center' });

    y += 38;
    // Footer note
    doc.setFillColor(12, 12, 12);
    doc.rect(0, 262, W, 35, 'F');
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(8);
    doc.setTextColor(120, 120, 120);
    doc.text('Merci de votre confiance ! ScootBladi — Berrechid, Maroc', W / 2, 276, { align: 'center' });
    doc.text('contact@scootbladi.ma | +212 5XX-XXXXXX', W / 2, 284, { align: 'center' });

    doc.save(`ScootBladi_Facture_${data.invoiceId}.pdf`);
    ScootToast.show('Facture téléchargée !', `Facture #${data.invoiceId}`, 'success');
  };

  /* ============================================================
     PDF REÇU DE PAIEMENT GENERATOR (jsPDF)
  ============================================================ */
  window.generateReceiptPDF = function (data) {
    if (typeof window.jspdf === 'undefined') {
      ScootToast.show('PDF non disponible', 'jsPDF non chargé', 'error');
      return;
    }
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ unit: 'mm', format: 'a4' });
    const W = 210, mL = 20, mR = 20;

    // ── Header band ──
    doc.setFillColor(0, 217, 126);
    doc.rect(0, 0, W, 42, 'F');

    // Logo text
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(28);
    doc.setTextColor(0, 0, 0);
    doc.text('ScootBladi', mL, 22);
    doc.setFontSize(10);
    doc.setFont('helvetica', 'normal');
    doc.text('Location de trottinettes électriques', mL, 32);

    // Doc title
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(18);
    doc.text('REÇU DE PAIEMENT', W / 2, 58, { align: 'center' });

    // Underline
    doc.setDrawColor(0, 217, 126);
    doc.setLineWidth(0.8);
    doc.line(mL, 62, W - mR, 62);

    let y = 72;

    // Receipt number & date
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(10);
    doc.setTextColor(30, 30, 30);
    doc.text('Numéro du reçu :', mL, y);
    doc.setFont('helvetica', 'normal');
    doc.text(`RP-${data.rentalId}`, mL + 40, y);

    y += 8;
    doc.setFont('helvetica', 'bold');
    doc.text('Date :', mL, y);
    doc.setFont('helvetica', 'normal');
    doc.text(data.rentalDate, mL + 40, y);

    y += 14;
    // Client section
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.text('Client :', mL, y);
    y += 8;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(10);
    doc.text('Nom :', mL, y);
    doc.setFont('helvetica', 'normal');
    doc.text(data.clientName || '..................', mL + 20, y);
    y += 7;
    doc.setFont('helvetica', 'bold');
    doc.text('Email :', mL, y);
    doc.setFont('helvetica', 'normal');
    doc.text(data.clientEmail || '..................', mL + 20, y);
    if (data.clientPhone) {
      y += 7;
      doc.setFont('helvetica', 'bold');
      doc.text('Tél :', mL, y);
      doc.setFont('helvetica', 'normal');
      doc.text(data.clientPhone, mL + 20, y);
    }

    y += 14;
    // Payment details box
    doc.setFillColor(245, 245, 245);
    doc.roundedRect(mL, y, W - mL - mR, 52, 3, 3, 'F');
    doc.setDrawColor(0, 217, 126);
    doc.setLineWidth(0.5);
    doc.roundedRect(mL, y, W - mL - mR, 52, 3, 3, 'S');

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.setTextColor(30, 30, 30);
    y += 10;
    doc.text('Détails du paiement :', mL + 6, y);

    y += 10;
    doc.setFontSize(10);
    // Bullet items
    const items = [
      ['Service :', 'Location de trottinette — ' + data.scooterName],
      ['Montant payé :', data.paidAmount ? data.paidAmount + ' DH' : data.total + ' DH'],
      ['Période :', data.startDate + ' → ' + data.endDate],
      ['Mode de paiement :', data.paymentMethod === 'cash' ? '💵 Espèces' : data.paymentMethod === 'card' ? '💳 Carte bancaire' : 'Carte / Espèces'],
    ];
    items.forEach(([label, val]) => {
      doc.setFont('helvetica', 'bold');
      doc.text('• ' + label, mL + 6, y);
      doc.setFont('helvetica', 'normal');
      const valLines = doc.splitTextToSize(val, 95);
      doc.text(valLines, mL + 48, y);
      y += Math.max(9, valLines.length * 6);
    });

    y += 4;
    if (data.transactionId) {
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(9);
      doc.text('ID Transaction :', mL, y);
      doc.setFont('helvetica', 'normal');
      doc.text(data.transactionId, mL + 38, y);
      y += 8;
    }

    y += 6;
    // Reference
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(10);
    doc.text('Référence :', mL, y);
    doc.setFont('helvetica', 'normal');
    doc.text(`Location N° ${data.rentalId}`, mL + 28, y);

    y += 20;
    // Signature lines
    doc.setDrawColor(180, 180, 180);
    doc.setLineWidth(0.3);
    doc.line(mL, y, mL + 60, y);
    doc.line(W - mR - 60, y, W - mR, y);
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9);
    doc.setTextColor(120, 120, 120);
    doc.text('Signature du système', mL, y + 6);
    doc.text("Cachet de l'entreprise", W - mR - 60, y + 6);

    // Footer
    doc.setFillColor(12, 12, 12);
    doc.rect(0, 262, W, 35, 'F');
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(8);
    doc.setTextColor(120, 120, 120);
    doc.text('ScootBladi — Berrechid, Maroc', W / 2, 276, { align: 'center' });
    doc.text('contact@scootbladi.ma', W / 2, 284, { align: 'center' });

    doc.save(`ScootBladi_Recu_${data.rentalId}.pdf`);
    ScootToast.show('Reçu téléchargé !', `Reçu RP-${data.rentalId}`, 'success');
  };

  /* ============================================================
     PDF CONTRAT DE LOCATION GENERATOR (jsPDF)
  ============================================================ */
  window.generateContractPDF = function (data) {
    if (typeof window.jspdf === 'undefined') {
      ScootToast.show('PDF non disponible', 'jsPDF non chargé', 'error');
      return;
    }
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ unit: 'mm', format: 'a4' });
    const W = 210, mL = 22, mR = 22;

    // ── Header band ──
    doc.setFillColor(0, 217, 126);
    doc.rect(0, 0, W, 42, 'F');
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(28);
    doc.setTextColor(0, 0, 0);
    doc.text('ScootBladi', mL, 22);
    doc.setFontSize(10);
    doc.setFont('helvetica', 'normal');
    doc.text('Location de trottinettes électriques', mL, 32);

    // Title
    let y = 58;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(16);
    doc.setTextColor(20, 20, 20);
    doc.text('Contrat de Location de Trottinette Électrique', W / 2, y, { align: 'center' });

    doc.setDrawColor(0, 217, 126);
    doc.setLineWidth(0.8);
    doc.line(mL, y + 5, W - mR, y + 5);

    y = 74;
    // Parties
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.setTextColor(20, 20, 20);
    doc.text('Entre les soussignés :', mL, y);
    y += 8;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(10);
    doc.text('La société : ScootBladi — Berrechid, Maroc', mL + 4, y);
    y += 7;
    doc.text(`Le client : ${data.clientName}`, mL + 4, y);
    if (data.clientCin) {
      y += 6;
      doc.text(`CIN / ID : ${data.clientCin}`, mL + 4, y);
    }
    if (data.clientPhone) {
      y += 6;
      doc.text(`Tél : ${data.clientPhone}`, mL + 4, y);
    }
    if (data.clientEmail) {
      y += 6;
      doc.text(`Email : ${data.clientEmail}`, mL + 4, y);
    }

    y += 12;
    // Articles
    const articles = [
      {
        title: 'Article 1 : Objet',
        body:  "Le présent contrat a pour objet la location d'une trottinette électrique de marque/modèle : " + data.scooterName + '.'
      },
      {
        title: 'Article 2 : Durée',
        body:  `La location est accordée du ${data.startDate} au ${data.endDate} (${data.duration}).`
      },
      {
        title: 'Article 3 : Prix',
        body:  `Le prix de la location est fixé à ${data.total} DH (TVA incluse). Tarif : ${data.pricePerHour} DH/heure.`
      },
      {
        title: 'Article 4 : Responsabilités',
        body:  "Le client s'engage à utiliser la trottinette de manière responsable, à respecter le code de la route, et à restituer l'engin en bon état. Toute dégradation sera à la charge du client."
      },
      {
        title: 'Article 5 : Résiliation',
        body:  "En cas de non-respect des présentes conditions, ScootBladi se réserve le droit de mettre fin au contrat sans remboursement."
      },
    ];

    articles.forEach(art => {
      // Title
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(10);
      doc.setTextColor(0, 150, 90);
      doc.text(art.title, mL, y);
      y += 6;
      // Body — wrap long text
      doc.setFont('helvetica', 'normal');
      doc.setTextColor(40, 40, 40);
      const lines = doc.splitTextToSize(art.body, W - mL - mR);
      doc.text(lines, mL + 4, y);
      y += lines.length * 6 + 6;
    });

    // Signature section
    y += 6;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.setTextColor(20, 20, 20);
    doc.text('Article 6 : Signature', mL, y);
    y += 8;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(10);
    doc.text(`Fait à Berrechid, le ${data.rentalDate}`, mL, y);

    y += 18;
    doc.setDrawColor(180, 180, 180);
    doc.setLineWidth(0.3);
    doc.line(mL, y, mL + 65, y);
    doc.line(W - mR - 65, y, W - mR, y);
    y += 5;
    doc.setFontSize(9);
    doc.setTextColor(120, 120, 120);
    doc.text('Signature du client', mL, y);
    doc.text("Signature de l'administrateur", W - mR - 65, y);

    // Numéro contrat
    y += 12;
    doc.setFont('helvetica', 'italic');
    doc.setFontSize(8);
    doc.setTextColor(160, 160, 160);
    doc.text(`Réf. contrat : CTR-${data.rentalId} | Statut : ${data.status}`, mL, y);

    // Footer
    doc.setFillColor(12, 12, 12);
    doc.rect(0, 262, W, 35, 'F');
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(8);
    doc.setTextColor(120, 120, 120);
    doc.text('ScootBladi — Berrechid, Maroc · contact@scootbladi.ma', W / 2, 276, { align: 'center' });
    doc.text('Ce document est généré automatiquement et engage les deux parties.', W / 2, 284, { align: 'center' });

    doc.save(`ScootBladi_Contrat_${data.rentalId}.pdf`);
    ScootToast.show('Contrat téléchargé !', `Contrat CTR-${data.rentalId}`, 'success');
  };

  /* ============================================================
     CONFIRM DIALOGS
  ============================================================ */
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function (e) {
      if (!confirm(this.dataset.confirm || 'Confirmer cette action ?')) {
        e.preventDefault();
        e.stopPropagation();
      }
    });
  });

  /* ============================================================
     TABS
  ============================================================ */
  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const group = this.dataset.tabGroup;
      const target = this.dataset.tabTarget;
      document.querySelectorAll(`[data-tab-group="${group}"]`).forEach(b => b.classList.remove('active'));
      document.querySelectorAll(`[data-tab-panel="${group}"]`).forEach(p => p.classList.add('hidden'));
      this.classList.add('active');
      const panel = document.querySelector(`[data-tab-panel="${group}"][data-tab-id="${target}"]`);
      if (panel) panel.classList.remove('hidden');
    });
  });

  /* ============================================================
     AUTO-DISMISS ALERTS
  ============================================================ */
  document.querySelectorAll('.alert-auto-dismiss').forEach(alert => {
    setTimeout(() => {
      alert.style.opacity = '0';
      alert.style.transition = 'opacity 0.5s';
      setTimeout(() => alert.remove(), 500);
    }, 4000);
  });

  /* ============================================================
     PRICE RANGE SLIDER INIT
  ============================================================ */
  const slider = document.getElementById('priceRange');
  const sliderVal = document.getElementById('priceRangeVal');
  if (slider && sliderVal) {
    sliderVal.textContent = slider.value + ' DH';
    slider.addEventListener('input', () => {
      sliderVal.textContent = slider.value + ' DH';
    });
  }

  /* ============================================================
     ACTIVE NAV LINK HIGHLIGHT
  ============================================================ */
  const currentPath = window.location.pathname;
  document.querySelectorAll('.nav-links a, .mobile-nav a').forEach(link => {
    if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href').split('?')[0])) {
      link.classList.add('active');
    }
  });

  console.log('%c🛴 ScootBladi', 'color: #00D97E; font-size: 18px; font-weight: bold;');
  console.log('%cElectric Mobility · Morocco', 'color: #777; font-size: 11px;');
})();