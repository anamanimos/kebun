/* ============================================
   TaniSync - App JavaScript
   ============================================ */
document.addEventListener('DOMContentLoaded', function () {

  // ==========================================
  // Dark Mode Toggle
  // ==========================================
  const themeToggle = document.getElementById('themeToggle');
  const html = document.documentElement;

  // Load saved theme
  const savedTheme = localStorage.getItem('ts-theme') || 'light';
  html.setAttribute('data-bs-theme', savedTheme);
  updateToggleIcon(savedTheme);

  if (themeToggle) {
    themeToggle.addEventListener('click', function () {
      const current = html.getAttribute('data-bs-theme');
      const next = current === 'light' ? 'dark' : 'light';
      html.setAttribute('data-bs-theme', next);
      localStorage.setItem('ts-theme', next);
      updateToggleIcon(next);
    });
  }

  function updateToggleIcon(theme) {
    const circle = document.querySelector('.ts-theme-toggle-circle');
    if (!circle) return;
    circle.innerHTML = theme === 'dark' ? '<i class="bi bi-moon-fill"></i>' : '<i class="bi bi-sun-fill"></i>';
  }

  // ==========================================
  // Sidebar Toggle (Mobile)
  // ==========================================
  const hamburger = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');

  if (hamburger) {
    hamburger.addEventListener('click', function () {
      sidebar.classList.toggle('show');
      overlay.classList.toggle('show');
    });
  }

  if (overlay) {
    overlay.addEventListener('click', function () {
      sidebar.classList.remove('show');
      overlay.classList.remove('show');
    });
  }

  // ==========================================
  // Toast Notification Helper
  // ==========================================
  window.tsToast = function(message, type = 'success') {
    // Remove existing toast
    const existing = document.querySelector('.ts-toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.className = `ts-toast ${type}`;
    toast.innerHTML = `
      <i class="bi bi-${type === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'}"></i>
      <span>${message}</span>
    `;
    document.body.appendChild(toast);

    // Trigger show animation
    requestAnimationFrame(() => {
      toast.classList.add('show');
    });

    // Auto-hide after 3 seconds
    setTimeout(() => {
      toast.classList.remove('show');
      setTimeout(() => toast.remove(), 400);
    }, 3000);
  };

  // ==========================================
  // Format Rupiah Helper
  // ==========================================
  window.formatRupiah = function(number) {
    return new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      minimumFractionDigits: 0,
      maximumFractionDigits: 0
    }).format(number);
  };

  // ==========================================
  // Confirm Delete Helper
  // ==========================================
  window.tsConfirmDelete = function(callback) {
    if (confirm('Apakah Anda yakin ingin menghapus data ini?')) {
      callback();
    }
  };

});
