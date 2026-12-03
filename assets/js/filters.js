/*
 * filters.js — filter lists while typing, without reloading the page.
 *
 * 1. <input data-filter-table="tableId" data-filter-empty="msgId">
 *    Hides the table rows that don't contain the typed text.
 *    (The rows are already on the page, so no request goes to the server.)
 * 2. <form data-autosubmit>
 *    Submits the filter form as soon as a dropdown or number changes,
 *    and shortly after the user stops typing in a text box.
 */
document.querySelectorAll('[data-filter-table]').forEach(function (input) {
  var table = document.getElementById(input.dataset.filterTable);
  var emptyMsg = document.getElementById(input.dataset.filterEmpty || '');
  if (!table) return;

  function apply() {
    var q = input.value.trim().toLowerCase();
    var shown = 0;
    table.querySelectorAll('tbody tr').forEach(function (row) {
      var match = row.textContent.toLowerCase().indexOf(q) !== -1;
      row.hidden = !match;
      if (match) shown++;
    });
    if (emptyMsg) emptyMsg.hidden = shown > 0;
  }

  input.addEventListener('input', apply);
  apply();
});

document.querySelectorAll('form[data-autosubmit]').forEach(function (form) {
  var timer = null;

  // The page reloads on submit, so remember which box had the cursor and
  // put it back afterwards (otherwise typing would be interrupted).
  function submitFrom(field) {
    try { sessionStorage.setItem('refocus', field.name); } catch (e) {}
    form.submit();
  }
  try {
    var name = sessionStorage.getItem('refocus');
    sessionStorage.removeItem('refocus');
    var field = name && form.elements[name];
    if (field && field.focus) {
      field.focus();
      if (field.type === 'text' || field.type === 'search') field.setSelectionRange(field.value.length, field.value.length);
    }
  } catch (e) {}

  // Boxes you type into wait for a pause; dropdowns and dates submit at once
  function typedIn(el) { return ['text', 'number', 'search'].indexOf(el.type) !== -1; }

  form.addEventListener('change', function (ev) {
    if (typedIn(ev.target)) return;   // these use the timer below
    submitFrom(ev.target);
  });
  form.addEventListener('input', function (ev) {
    if (!typedIn(ev.target)) return;
    clearTimeout(timer);
    timer = setTimeout(function () { submitFrom(ev.target); }, 600);   // wait until typing pauses
  });
});
