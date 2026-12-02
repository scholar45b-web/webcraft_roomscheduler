
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('freeRoomsForm');
    const results = document.getElementById('roomResults');
    const message = document.getElementById('searchMessage');

    if (!form) return;

    // ---------- 3D floor map (the iframe at the bottom of the page) ----------
    // The map page is on the same site, so this page can call the
    // window.floorMap functions it defines (see fcshd-floor1-viewer.html).
    const frame = document.getElementById('floorMap');
    const nameInput = document.getElementById('room_name');
    const floorSelect = document.getElementById('floor');
    const mapPick = document.getElementById('mapPick');
    const mapNotice = document.getElementById('mapNotice');

    if (frame) {
        const mapFloor = frame.dataset.floor;                        // "Floor 1"
        const roomNames = JSON.parse(frame.dataset.rooms || '{}');  // {TR6: "Tutorial Room 6", ...}

        // The map's functions, or null while it is still loading
        const getMap = function () {
            try {
                return frame.contentWindow.floorMap || null;
            } catch (err) {
                return null;
            }
        };

        // Map -> search bar: a room was clicked on the map
        const onPick = function (room) {
            const dbName = roomNames[room.code];
            if (!dbName) {
                mapPick.textContent = room.label + ' is not a bookable room.';
                return;
            }
            nameInput.value = dbName;
            if ([...floorSelect.options].some(o => o.value === mapFloor)) {
                floorSelect.value = mapFloor;
            }
            getMap().filter(dbName);
            mapPick.textContent = 'Selected: ' + room.label + ' (' + dbName + ', ' + room.code + ').'
                + ' Choose a date and press Search Rooms to book it.';
        };

        const connectMap = function () {
            const map = getMap();
            if (!map) return;
            map.setRoomNames(roomNames);
            map.onPick = onPick;
            map.filter(nameInput.value);
        };
        frame.addEventListener('load', connectMap);
        connectMap();   // in case the map finished loading before this script ran

        // Search bar -> map: typing a name hides labels that don't match
        nameInput.addEventListener('input', function () {
            mapPick.textContent = '';
            const map = getMap();
            if (map) map.filter(nameInput.value);
        });

        // Only Floor 1 has a 3D model, so hide the map for other floors
        floorSelect.addEventListener('change', function () {
            const show = floorSelect.value === '' || floorSelect.value === mapFloor;
            frame.hidden = !show;
            mapNotice.hidden = show;
            mapNotice.textContent = show ? '' : 'There is no 3D map for ' + floorSelect.value + ' yet.';
        });
    }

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