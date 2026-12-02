// booking_form.js — keeps the attendee box in step with the chosen room.
// Each <option> carries data-capacity; when the room changes, the
// attendee input's max and the "(maximum N for this room)" hint follow.
// The server (booking_save.php) checks capacity again, so this is only
// for a faster, friendlier message.
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('room_id');
    const attendees = document.getElementById('attendee_count');
    const hint = document.getElementById('capacityHint');

    if (!select || !attendees) return;

    function applyCapacity() {
        const option = select.options[select.selectedIndex];
        const capacity = option ? option.dataset.capacity : '';

        if (capacity) {
            attendees.max = capacity;
            if (hint) hint.textContent = '(maximum ' + capacity + ' for this room)';
        } else {
            attendees.removeAttribute('max');
            if (hint) hint.textContent = '';
        }
    }

    select.addEventListener('change', applyCapacity);
    applyCapacity();
});
