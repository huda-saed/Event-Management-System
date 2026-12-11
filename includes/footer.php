    </main>
    <footer class="app-footer">&copy; <?= date('Y') ?> <?= e(setting('site_name', 'Event Management System')) ?>. All rights reserved.</footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<?php if (!empty($useCharts)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script>window.FLASH = <?= json_encode(pull_flash(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
