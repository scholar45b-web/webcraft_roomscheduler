/*
 * responsive_tables.js — loaded on every page by footer.php.
 *
 * On a phone, base.css shows each table row as a card instead of a wide
 * table (so the page never scrolls sideways). A card has no column
 * headings above it, so each cell needs its own little label, e.g.
 * "Email" next to the email address. This copies the text of each
 * column heading (<th>) into data-label="..." on every cell of that
 * column; the CSS shows it with td::before { content: attr(data-label) }.
 *
 * Without JavaScript the cards still work, just without the labels.
 */
(function () {
  document.querySelectorAll('.table-wrap table').forEach(function (table) {
    var headings = Array.from(table.querySelectorAll('thead th')).map(function (th) {
      return th.textContent.trim();
    });
    table.querySelectorAll('tbody tr').forEach(function (row) {
      Array.from(row.cells).forEach(function (cell, i) {
        // A cell spanning several columns (e.g. "No rooms found") gets no label
        cell.dataset.label = cell.colSpan > 1 ? '' : (headings[i] || '');
      });
    });
  });
})();
