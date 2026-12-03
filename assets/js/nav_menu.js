/*
 * nav_menu.js — extra comfort for the "Menu" dropdown in header.php.
 *
 * The dropdown is a <details> element, so it opens and closes on its own
 * (even with JavaScript off). This file only closes it when you click
 * somewhere else on the page or press Esc.
 */
(function () {
  var menu = document.querySelector('.nav-menu');
  if (!menu) return;   // not logged in: no menu

  document.addEventListener('click', function (ev) {
    if (menu.open && !menu.contains(ev.target)) menu.open = false;
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && menu.open) {
      menu.open = false;
      menu.querySelector('summary').focus();
    }
  });
})();
