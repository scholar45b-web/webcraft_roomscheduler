<?php
/*
 * footer.php — closes the <main> opened in header.php and ends the page.
 */
// Typed-in values from a failed submit are only for the very next page.
// Clearing them here means they can't leak into a different form later.
clear_old();
?>
</main>
<footer class="site-footer">
  <div class="container">FCSHD Faculty Room Booking System · UNIMAS</div>
</footer>
<?php // Phone: gives each table cell its column name, for the card layout in base.css ?>
<script src="<?= e(url('assets/js/responsive_tables.js')) ?>" defer></script>
</body>
</html>
