/*
 * my_bookings.js — the two phone-only toggles on staff/my_bookings.php.
 *
 * 1. Floating "..." button (bottom right): opens/closes the Back / Home /
 *    Exit menu. Back = the previous page in the browser history.
 * 2. "Filter" tab (left edge): slides the Upcoming / Past / All drawer in
 *    and out. Tapping the dark backdrop or pressing Esc closes it.
 *
 * Without JavaScript the page still works: the filter links are plain
 * links, and "Add booking" / the nav bar still lead everywhere.
 */
(function () {
  // ---------- 1. Floating menu ----------
  var fab = document.getElementById('fab');
  var fabToggle = document.getElementById('fabToggle');
  var fabMenu = document.getElementById('fabMenu');

  function setFab(open) {
    fabMenu.hidden = !open;
    fab.classList.toggle('open', open);
    fabToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    fabToggle.setAttribute('aria-label', open ? 'Close quick menu' : 'Open quick menu');
  }
  fabToggle.addEventListener('click', function () { setFab(fabMenu.hidden); });
  document.getElementById('fabBack').addEventListener('click', function () { history.back(); });

  // ---------- 2. Filter drawer ----------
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

  // Esc closes whichever is open.
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') { setDrawer(false); setFab(false); }
  });
})();
