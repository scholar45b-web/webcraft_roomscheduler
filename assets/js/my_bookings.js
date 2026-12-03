/*
 * my_bookings.js — the phone-only "Filter" tab on staff/my_bookings.php.
 *
 * The tab on the left edge slides the Upcoming / Past / All drawer in
 * and out. Tapping the dark backdrop or pressing Esc closes it.
 *
 * Without JavaScript the page still works: the filter links are plain
 * links, and "Add booking" / the nav bar still lead everywhere.
 */
(function () {
  // ---------- Filter drawer ----------
  var tab = document.getElementById('filterToggle');
  var panel = document.getElementById('filterPanel');
  var backdrop = document.getElementById('filterBackdrop');

  function setDrawer(open) {
    panel.classList.toggle('open', open);
    backdrop.hidden = !open;
    tab.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  tab.addEventListener('click', function () { setDrawer(!panel.classList.contains('open')); });
  backdrop.addEventListener('click', function () { setDrawer(false); });

  // Esc closes it.
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') setDrawer(false);
  });
})();
