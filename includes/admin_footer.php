<?php
/**
 * includes/admin_footer.php
 *
 * Penutup halaman Admin: wadah flash message, toast, dan pemuatan JavaScript.
 */
$pageScripts = $pageScripts ?? [];
?>
        </main>
    </div>
</div>

<?php if (!empty($flash)): ?>
    <div id="flash-data" hidden data-type="<?= e($flash['type']) ?>" data-message="<?= e($flash['message']) ?>"></div>
<?php endif; ?>
<div class="toast-wrap" id="toast-wrap" aria-live="polite" aria-atomic="false"></div>

<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($pageScripts as $script): ?>
    <script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
