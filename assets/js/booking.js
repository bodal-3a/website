/**
 * ============================================================
 * Calcul de prix & Logique de réservation
 * ============================================================
 */

(function initBooking() {
  const typeRadios     = document.querySelectorAll('input[name="duration_type"]');
  const durationInput  = document.getElementById('duration_value');
  const priceHourEl   = document.getElementById('price_hour');
  const priceDayEl    = document.getElementById('price_day');
  const totalDisplay  = document.getElementById('booking_total');
  const totalInput    = document.getElementById('total_price');
  const startInput    = document.getElementById('start_time');
  const endDisplay    = document.getElementById('end_time_display');
  const endInput      = document.getElementById('end_time');

  if (!typeRadios.length || !durationInput) return;

  const priceHour = parseFloat(priceHourEl?.dataset.price ?? priceHourEl?.textContent ?? '0');
  const priceDay  = parseFloat(priceDayEl?.dataset.price  ?? priceDayEl?.textContent  ?? '0');

  function getType() {
    const checked = document.querySelector('input[name="duration_type"]:checked');
    return checked ? checked.value : 'hour';
  }

  function calculate() {
    const type  = getType();
    const value = Math.max(1, parseInt(durationInput.value) || 1);
    const price = type === 'hour' ? priceHour * value : priceDay * value;

    if (totalDisplay) {
      totalDisplay.textContent = new Intl.NumberFormat('fr-FR', {
        style: 'currency', currency: 'EUR'
      }).format(price);
    }
    if (totalInput) totalInput.value = price.toFixed(2);

    // Met à jour le label de duration
    const label = document.getElementById('duration_label');
    if (label) label.textContent = type === 'hour' ? 'heure(s)' : 'jour(s)';

    // Calcule la date de fin
    updateEndTime(type, value);
  }

  function updateEndTime(type, value) {
    if (!startInput || !endDisplay) return;
    const start = new Date(startInput.value);
    if (isNaN(start)) return;
    const millis = type === 'hour'
      ? value * 3600 * 1000
      : value * 86400 * 1000;
    const end = new Date(start.getTime() + millis);

    const fmt = new Intl.DateTimeFormat('fr-FR', {
      day: '2-digit', month: '2-digit', year: 'numeric',
      hour: '2-digit', minute: '2-digit'
    });
    endDisplay.textContent = fmt.format(end);
    if (endInput) {
      // Format MySQL datetime
      endInput.value = end.toISOString().slice(0, 19).replace('T', ' ');
    }
  }

  // Limites du champ duration selon le type
  function updateLimits() {
    const type = getType();
    if (type === 'hour') {
      durationInput.min = 1;
      durationInput.max = 24;
    } else {
      durationInput.min = 1;
      durationInput.max = 30;
    }
    durationInput.value = 1;
    calculate();
  }

  typeRadios.forEach((r) => r.addEventListener('change', updateLimits));
  durationInput?.addEventListener('input', calculate);
  startInput?.addEventListener('change', calculate);

  // Initialisation
  // Définir start_time minimum = maintenant
  if (startInput && !startInput.value) {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    startInput.min   = now.toISOString().slice(0, 16);
    startInput.value = now.toISOString().slice(0, 16);
  }
  calculate();
})();

/* ── Paiement simulé ──────────────────────────────────────────── */
(function initPayment() {
  const methodRadios = document.querySelectorAll('input[name="payment_method"]');
  const cardFields   = document.getElementById('card_fields');

  if (!methodRadios.length) return;

  function toggleCardFields() {
    const method = document.querySelector('input[name="payment_method"]:checked')?.value;
    if (cardFields) {
      cardFields.style.display = method === 'card' ? 'block' : 'none';
    }
  }

  methodRadios.forEach((r) => r.addEventListener('change', toggleCardFields));
  toggleCardFields();

  // Formatage numéro de carte (espaces tous les 4)
  const cardNumInput = document.getElementById('card_number');
  if (cardNumInput) {
    cardNumInput.addEventListener('input', (e) => {
      const val = e.target.value.replace(/\D/g, '').slice(0, 16);
      e.target.value = val.replace(/(.{4})/g, '$1 ').trim();
    });
  }

  // Formatage expiration MM/YY
  const cardExpInput = document.getElementById('card_expiry');
  if (cardExpInput) {
    cardExpInput.addEventListener('input', (e) => {
      let val = e.target.value.replace(/\D/g, '').slice(0, 4);
      if (val.length >= 2) val = val.slice(0, 2) + '/' + val.slice(2);
      e.target.value = val;
    });
  }
})();

/* ── Validation formulaire de réservation ────────────────────── */
(function initFormValidation() {
  const form = document.getElementById('booking_form');
  if (!form) return;

  form.addEventListener('submit', (e) => {
    let valid = true;
    form.querySelectorAll('[required]').forEach((field) => {
      if (!field.value.trim()) {
        field.classList.add('is-invalid');
        valid = false;
      } else {
        field.classList.remove('is-invalid');
        field.classList.add('is-valid');
      }
    });
    if (!valid) {
      e.preventDefault();
      const first = form.querySelector('.is-invalid');
      first?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });

  // Reset validation on input
  form.querySelectorAll('input, select').forEach((field) => {
    field.addEventListener('input', () => {
      field.classList.remove('is-invalid');
    });
  });
})();
