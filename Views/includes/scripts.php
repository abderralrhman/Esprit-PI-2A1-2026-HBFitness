<?php
/**
 * Views/includes/scripts.php
 * Reusable JavaScript includes (Bootstrap 5 Bundle, main.js, validation.js)
 */
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="Views/assets/js/main.js?v=3"></script>
<script src="Views/assets/js/nav-drawer.js?v=1"></script>
<script src="Views/assets/js/validation.js?v=4"></script>
<script src="Views/assets/js/blog.js?v=5"></script>
<script src="Views/assets/js/site-tour.js?v=4"></script>
<script src="Views/assets/js/accessibility.js?v=1"></script>
<script src="Views/assets/js/fitness-assistant.js?v=2"></script>
<script src="Views/assets/js/passkeys.js?v=1"></script>
<?php if (($currentPage ?? '') === 'events'): ?>
<script src="Views/assets/js/events-sponsors.js?v=4" defer></script>
<?php endif; ?>
