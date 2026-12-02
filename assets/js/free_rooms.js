
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('freeRoomsForm');
    const results = document.getElementById('roomResults');
    const message = document.getElementById('searchMessage');

    if (!form) return;

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const formData = new FormData(form);

        const date = formData.get('date');
        const startTime = formData.get('start_time');
        const endTime = formData.get('end_time');

        message.textContent = '';
        results.textContent = 'Searching for available rooms...';

        if (!date) {
            message.textContent = 'Please select a booking date.';
            results.textContent = '';
            return;
        }

        if ((startTime && !endTime) || (!startTime && endTime)) {
            message.textContent =
                'Please enter both start time and end time.';
            results.textContent = '';
            return;
        }

        if (startTime && endTime && startTime >= endTime) {
            message.textContent =
                'Start time must be earlier than end time.';
            results.textContent = '';
            return;
        }

        try {
            const params = new URLSearchParams(formData);

            const response = await fetch(
                '../api/free_rooms.php?' + params.toString(),
                {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            const result = await response.json();

            if (!response.ok || !result.ok) {
                throw new Error(result.error || 'Unable to search rooms.');
            }

            results.replaceChildren();

            if (!result.data || result.data.length === 0) {
                results.textContent = 'No available rooms found.';
                return;
            }

            result.data.forEach(function (room) {
                const card = document.createElement('div');
                card.className = 'card';

                const heading = document.createElement('h3');
                heading.textContent = room.Room_Name;

                const code = document.createElement('p');
                code.textContent = 'Room Code: ' + room.Room_Code;

                const type = document.createElement('p');
                type.textContent = 'Type: ' + room.Room_Type;

                const capacity = document.createElement('p');
                capacity.textContent =
                    'Capacity: ' + room.Room_Capacity;

                const location = document.createElement('p');
                location.textContent =
                    'Location: ' + room.Room_Location;

                // Times already taken that day (Approved bookings only)
                const slots = document.createElement('p');
                slots.className = 'muted';
                slots.textContent = room.Booked_Slots && room.Booked_Slots.length
                    ? 'Already booked: ' + room.Booked_Slots.join(', ')
                    : 'No approved bookings on this day.';

                // Someone else has a Pending request for the same time
                const pending = document.createElement('p');
                if (room.Has_Pending) {
                    pending.className = 'badge badge-pending';
                    pending.textContent = 'Others have requested this time — you would be queued';
                }

                const link = document.createElement('a');
                link.className = 'btn btn-small';

                const bookingParams = new URLSearchParams({
                    room_id: room.Room_ID,
                    date: date,
                    start_time: startTime,
                    end_time: endTime,
                    attendee_count: formData.get('attendee_count') || ''
                });

                link.href = 'book.php?' + bookingParams.toString();
                link.textContent = 'Book this';

                card.append(
                    heading,
                    code,
                    type,
                    capacity,
                    location,
                    slots,
                    pending,
                    link
                );

                results.appendChild(card);
            });

            message.textContent =
                result.data.length + ' available room(s) found.';

        } catch (error) {
            results.textContent = '';
            message.textContent = error.message;
        }
    });
});