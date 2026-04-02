</main>

<!-- Footer -->
<footer class="ts-footer">
  &copy; <?= date('Y'); ?> TaniSync &mdash; Aplikasi Pencatatan Pekerja Tani Harian
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery (untuk AJAX) -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- Flatpickr -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
<!-- Custom JS -->
<script src="<?= base_url('assets/js/app.js'); ?>"></script>

<?php if (isset($extra_js)): ?>
  <?= $extra_js; ?>
<?php endif; ?>

</body>
</html>
