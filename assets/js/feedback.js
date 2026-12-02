// feedback.js — on staff/feedback.php, the Facility dropdown only lists
// what the chosen room has. All rooms' facilities arrive with the page as
// JSON in data-facilities ({"2001": [{id, name, qty}, ...], ...}), so no
// extra request is needed. feedback_save.php checks the pair again on the
// server (and the database's foreign key checks it a third time).
document.addEventListener('DOMContentLoaded', function () {
    const room = document.getElementById('room_id');
    const facility = document.getElementById('facility_id');
    if (!room || !facility) return;

    const byRoom = JSON.parse(facility.dataset.facilities || '{}');

    function fill(keepSelected) {
        const list = byRoom[room.value] || [];
        const selected = keepSelected ? facility.dataset.selected : '';

        // textContent (not innerHTML), so a facility name can never run as code
        facility.replaceChildren();
        const general = document.createElement('option');
        general.value = '';
        general.textContent = 'The room in general';
        facility.append(general);

        list.forEach(function (f) {
            const opt = document.createElement('option');
            opt.value = f.id;
            opt.textContent = f.name + ' (' + f.qty + ')';
            if (String(f.id) === selected) opt.selected = true;
            facility.append(opt);
        });
    }

    room.addEventListener('change', function () { fill(false); });
    fill(true);
});
