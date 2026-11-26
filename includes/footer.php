<?php
/**
 * e-FIND IT - Footer Partial
 */
?>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fallback if CDN fails
        if (typeof bootstrap === 'undefined') {
            var script = document.createElement('script');
            script.src = '<?= APP_URL ?>/assets/js/bootstrap.bundle.min.js';
            document.head.appendChild(script);
        }
    </script>
    <script src="<?= APP_URL ?>/assets/js/main.js?v=<?= APP_VERSION ?>"></script>
    <?= isset($extraJs) ? $extraJs : '' ?>
</body>
</html>