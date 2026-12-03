/*
 * requests.js — the Approve / Reject buttons on admin/requests.php.
 *
 * - data-confirm="...":  asks "are you sure?" before sending.
 * - data-needs-remarks:  (Reject) the Remarks box must not be empty. The
 *   browser shows its "Please fill out this field" bubble on the box and
 *   nothing is sent. Approve leaves Remarks optional.
 *
 * request_decide.php checks the remarks again on the server, so this is
 * only for convenience (it also works if someone skips this script).
 */
document.querySelectorAll('button[data-confirm]').forEach(function (btn) {
  btn.addEventListener('click', function (ev) {
    var remarks = btn.form.querySelector('[data-remarks]');

    if (remarks) {
      remarks.value = remarks.value.trim();          // spaces only = empty
      remarks.required = btn.hasAttribute('data-needs-remarks');
      if (remarks.required && remarks.value === '') {
        ev.preventDefault();
        remarks.setCustomValidity('Please write why this booking is rejected, so the staff member knows.');
        remarks.reportValidity();
        remarks.addEventListener('input', function () { remarks.setCustomValidity(''); }, { once: true });
        remarks.focus();
        return;
      }
      remarks.setCustomValidity('');
    }

    if (!confirm(btn.dataset.confirm)) ev.preventDefault();
  });
});
