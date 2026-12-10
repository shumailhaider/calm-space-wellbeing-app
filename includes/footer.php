<?php
/** Shared page footer (presentation tier). */
?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. A student project for COM6011.</p>
        <p class="footer-note">
            This site offers general wellbeing ideas, not medical advice.
            If you are struggling, please contact your GP or a support service such as
            <a href="https://www.samaritans.org/" rel="noopener" target="_blank">Samaritans</a>.
        </p>
    </div>
</footer>
<?php foreach ($pageScripts ?? [] as $script): ?>
    <script src="<?= e(asset($script)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
