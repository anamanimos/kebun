<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="TaniSync - Aplikasi Pencatatan Pekerja Tani Harian">
  <title><?= isset($page_title) ? $page_title . ' — TaniSync' : 'TaniSync'; ?></title>
  <meta name="base-url" content="<?= base_url(); ?>">

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Select2 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <!-- Flatpickr CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <!-- Custom CSS -->
  <link href="<?= base_url('assets/css/style.css'); ?>" rel="stylesheet">
  
  <!-- PWA Manifest -->
  <link rel="manifest" href="<?= base_url('manifest.json'); ?>">
  <meta name="theme-color" content="#034694">
  <link rel="apple-touch-icon" href="<?= base_url('assets/img/icon-192.png'); ?>">
  
  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('<?= base_url('sw.js'); ?>')
          .then(reg => console.log('Service Worker Registered'))
          .catch(err => console.log('Service Worker Failed', err));
      });
    }
  </script>
</head>
<body>

<!-- Sidebar Overlay (Mobile) -->
<div class="ts-sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<aside class="ts-sidebar" id="sidebar">
  <div class="ts-sidebar-brand">
    <div class="ts-stat-icon purple" style="width:36px;height:36px;font-size:1rem;border-radius:8px;">
      <i class="bi bi-tree"></i>
    </div>
    <div>
      <h5>TaniSync</h5>
      <small>Pencatatan Harian</small>
    </div>
  </div>

  <nav class="ts-sidebar-nav">
    <div class="ts-sidebar-label">Menu Utama</div>
    <a href="<?= base_url('dashboard'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == '' || $this->uri->segment(1) == 'dashboard') ? 'active' : ''; ?>">
      <i class="bi bi-grid-1x2-fill"></i>
      <span>Dashboard</span>
    </a>
    <a href="<?= base_url('jurnal'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'jurnal') ? 'active' : ''; ?>">
      <i class="bi bi-journal-text"></i>
      <span>Jurnal Harian</span>
    </a>
    <a href="<?= base_url('chat'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'chat') ? 'active' : ''; ?>">
      <i class="bi bi-stars"></i>
      <span>Chat AI</span>
      <span class="badge bg-primary-subtle text-primary ms-auto" style="font-size:0.6rem">BETA</span>
    </a>

    <?php if (!is_investor()): ?>
    <div class="ts-sidebar-label">Master Data</div>
    <a href="<?= base_url('pegawai'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'pegawai') ? 'active' : ''; ?>">
      <i class="bi bi-people-fill"></i>
      <span>Pegawai</span>
    </a>
    <a href="<?= base_url('kebun'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'kebun') ? 'active' : ''; ?>">
      <i class="bi bi-geo-alt-fill"></i>
      <span>Kebun</span>
    </a>
    <a href="<?= base_url('kegiatan'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'kegiatan') ? 'active' : ''; ?>">
      <i class="bi bi-clipboard2-check-fill"></i>
      <span>Kegiatan</span>
    </a>
    <?php endif; ?>

    <?php if (has_permission('manage_users') || has_permission('manage_roles')): ?>
    <div class="ts-sidebar-label">Sistem</div>
    <a href="<?= base_url('user'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'user') ? 'active' : ''; ?>">
      <i class="bi bi-person-gear"></i>
      <span>Manajemen User</span>
    </a>
    <a href="<?= base_url('ai_settings'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'ai_settings') ? 'active' : ''; ?>">
      <i class="bi bi-robot"></i>
      <span>Pengaturan AI</span>
    </a>
    <a href="<?= base_url('whatsapp'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'whatsapp') ? 'active' : ''; ?>">
      <i class="bi bi-whatsapp"></i>
      <span>WhatsApp Bot</span>
    </a>
    <a href="<?= base_url('api_docs'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'api_docs') ? 'active' : ''; ?>">
      <i class="bi bi-file-earmark-code"></i>
      <span>Dokumentasi API</span>
    </a>
    <?php endif; ?>
    <?php if (has_permission('manage_roles')): ?>
    <a href="<?= base_url('role'); ?>" class="ts-nav-item <?= ($this->uri->segment(1) == 'role') ? 'active' : ''; ?>">
      <i class="bi bi-shield-lock"></i>
      <span>Manajemen Role</span>
    </a>
    <?php endif; ?>
  </nav>

  <div class="ts-sidebar-footer" style="padding: 16px; border-top: 1px solid var(--glass-border);">
    <a href="<?= base_url('auth/logout'); ?>" class="ts-nav-item text-danger">
      <i class="bi bi-box-arrow-left"></i>
      <span>Keluar</span>
    </a>
  </div>
</aside>

<!-- Header -->
<header class="ts-header">
  <div class="d-flex align-items-center gap-3">
    <button class="ts-hamburger" id="sidebarToggle">
      <i class="bi bi-list"></i>
    </button>
    <h1 class="ts-header-title"><?= isset($page_title) ? $page_title : 'Dashboard'; ?></h1>
  </div>
    <div class="ts-header-actions">
      <div class="ts-theme-toggle" id="themeToggle" title="Toggle Light/Dark Mode">
        <div class="ts-theme-toggle-circle">
          <i class="bi bi-sun-fill"></i>
        </div>
      </div>
      
      <div class="ts-sep"></div>
      
      <div class="ts-user-profile d-flex align-items-center gap-2">
        <div class="text-end d-none d-sm-block">
          <div style="font-size: 0.85rem; font-weight: 600;"><?= $this->session->userdata('full_name'); ?></div>
          <div style="font-size: 0.75rem; color: var(--text-muted); text-transform: capitalize;"><?= $this->session->userdata('role'); ?></div>
        </div>
        <div class="ts-avatar">
          <i class="bi bi-person-circle" style="font-size: 1.5rem;"></i>
        </div>
      </div>
    </div>
</header>

<!-- Main Content -->
<main class="ts-main">
