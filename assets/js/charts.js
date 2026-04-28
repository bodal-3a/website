/**
 * ============================================================
 * Graphiques Chart.js – Dashboard Admin
 * Ce fichier attend que Chart.js soit chargé avant lui.
 * ============================================================
 */

/* ── Couleurs du design system ────────────────────────────────── */
const COLORS = {
  primary:   '#1a73e8',
  secondary: '#00bcd4',
  success:   '#2e7d32',
  warning:   '#f57c00',
  danger:    '#c62828',
  info:      '#0277bd',
  gray:      '#94a3b8',
};

/**
 * Initialise le graphique d'évolution des revenus (ligne)
 * @param {string} canvasId  ID du canvas
 * @param {object} data      { labels: [], revenues: [], counts: [] }
 */
function initRevenueChart(canvasId, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  const ctx = canvas.getContext('2d');

  // Gradient bleu
  const gradient = ctx.createLinearGradient(0, 0, 0, 300);
  gradient.addColorStop(0, 'rgba(26,115,232,.30)');
  gradient.addColorStop(1, 'rgba(26,115,232,.00)');

  return new Chart(ctx, {
    type: 'line',
    data: {
      labels: data.labels,
      datasets: [
        {
          label: 'Revenus (€)',
          data: data.revenues,
          borderColor: COLORS.primary,
          backgroundColor: gradient,
          borderWidth: 2.5,
          pointRadius: 4,
          pointBackgroundColor: COLORS.primary,
          pointHoverRadius: 6,
          tension: 0.4,
          fill: true,
          yAxisID: 'y',
        },
        {
          label: 'Réservations',
          data: data.counts,
          borderColor: COLORS.secondary,
          backgroundColor: 'transparent',
          borderWidth: 2,
          borderDash: [5, 4],
          pointRadius: 3,
          pointBackgroundColor: COLORS.secondary,
          tension: 0.4,
          yAxisID: 'y1',
        },
      ],
    },
    options: {
      responsive: true,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: {
          position: 'top',
          labels: { usePointStyle: true, pointStyle: 'circle', font: { family: 'Inter', size: 12 } },
        },
        tooltip: {
          callbacks: {
            label: (ctx) => {
              if (ctx.datasetIndex === 0) {
                return ` ${ctx.parsed.y.toFixed(2)} €`;
              }
              return ` ${ctx.parsed.y} réservations`;
            },
          },
          backgroundColor: '#1e293b',
          titleFont: { family: 'Inter', size: 13 },
          bodyFont:  { family: 'Inter', size: 12 },
          padding: 12,
          cornerRadius: 8,
        },
      },
      scales: {
        x: {
          grid: { color: 'rgba(0,0,0,.04)' },
          ticks: { font: { family: 'Inter', size: 11 } },
        },
        y: {
          type: 'linear',
          display: true,
          position: 'left',
          grid: { color: 'rgba(0,0,0,.06)' },
          ticks: {
            font: { family: 'Inter', size: 11 },
            callback: (v) => v + ' €',
          },
        },
        y1: {
          type: 'linear',
          display: true,
          position: 'right',
          grid: { drawOnChartArea: false },
          ticks: { font: { family: 'Inter', size: 11 } },
        },
      },
    },
  });
}

/**
 * Initialise le graphique de distribution des statuts (donut)
 * @param {string} canvasId  ID du canvas
 * @param {object} data      { labels: [], counts: [] }
 */
function initStatusChart(canvasId, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  return new Chart(canvas.getContext('2d'), {
    type: 'doughnut',
    data: {
      labels: data.labels,
      datasets: [{
        data: data.counts,
        backgroundColor: [
          COLORS.success,
          COLORS.warning,
          COLORS.info,
          COLORS.danger,
        ],
        borderWidth: 3,
        borderColor: '#ffffff',
        hoverBorderWidth: 0,
        hoverOffset: 6,
      }],
    },
    options: {
      responsive: true,
      cutout: '65%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            padding: 16,
            font: { family: 'Inter', size: 12 },
          },
        },
        tooltip: {
          callbacks: {
            label: (ctx) => ` ${ctx.label}: ${ctx.raw} (${((ctx.raw / data.counts.reduce((a,b)=>a+b,0))*100).toFixed(1)}%)`,
          },
          backgroundColor: '#1e293b',
          bodyFont: { family: 'Inter', size: 12 },
          padding: 12,
          cornerRadius: 8,
        },
      },
    },
  });
}

/**
 * Graphique barres – Revenus par méthode de paiement
 */
function initPaymentChart(canvasId, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  return new Chart(canvas.getContext('2d'), {
    type: 'bar',
    data: {
      labels: data.labels,
      datasets: [{
        label: 'Revenus (€)',
        data: data.revenues,
        backgroundColor: [COLORS.primary, COLORS.secondary, COLORS.success],
        borderRadius: 8,
        borderSkipped: false,
      }],
    },
    options: {
      responsive: true,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: { label: (c) => ` ${c.raw.toFixed(2)} €` },
          backgroundColor: '#1e293b',
          bodyFont: { family: 'Inter' },
          padding: 10,
          cornerRadius: 8,
        },
      },
      scales: {
        y: {
          grid: { color: 'rgba(0,0,0,.06)' },
          ticks: { callback: (v) => v + ' €', font: { family: 'Inter', size: 11 } },
        },
        x: {
          grid: { display: false },
          ticks: { font: { family: 'Inter', size: 11 } },
        },
      },
    },
  });
}
