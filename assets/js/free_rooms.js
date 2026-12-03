/*
 * free_rooms.js — the "Find a room" page (staff/free_rooms.php).
 *
 * 1. "More filters" button: folds the optional filters (times, attendees,
 *    floor) open and closed. Booking Date and Room Name are always shown.
 * 2. Search: asks api/free_rooms.php which rooms are free, then
 *      - colours them green on the 3D map (the others fade),
 *      - shows "· 3 free" on each floor button,
 *      - lists them as cards under the map.
 *    It runs by itself as soon as a date (and both times, if any) are
 *    picked, so the map updates without pressing "Search Rooms".
 * 3. Clicking a room on the map:
 *      - before a search: puts its name in "Room Name" (narrows the search);
 *        clicking the same room again deselects it and clears "Room Name";
 *      - after a search, green room + a time picked: opens its booking form;
 *      - after a search, green room + no time: opens its day timetable;
 *      - after a search, faded room: says it isn't free.
 */
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('freeRoomsForm');
    const results = document.getElementById('roomResults');
    const message = document.getElementById('searchMessage');
    const summary = document.getElementById('filterSummary');
    const toggle = document.getElementById('filterToggle');

    if (!form) return;

    // The latest successful search: {date, start, end, attendees, rooms: {Room_Code: room}}
    // null = no search yet (or the filters were changed into something incomplete)
    let lastSearch = null;

    // ---------- 1. "More filters" button ----------
    const more = document.getElementById('moreFilters');
    const setFilters = function (open) {
        more.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) document.getElementById('start_time').focus();
    };
    toggle.addEventListener('click', function () { setFilters(more.hidden); });

    // ---------- 3D floor maps ----------
    // The map pages are on the same site, so this page can call the
    // window.floorMap functions they define (see fcshd-floor1-viewer.html).
    // One iframe is used; its src changes when another floor is shown.
    const frame = document.getElementById('floorMap');
    const nameInput = document.getElementById('room_name');
    const floorSelect = document.getElementById('floor');
    const mapPick = document.getElementById('mapPick');
    const mapNotice = document.getElementById('mapNotice');
    const floorTabs = document.querySelectorAll('[data-map-floor]');

    const maps = JSON.parse(frame.dataset.maps || '{}');              // {"Floor 1": ".../fcshd-floor1-viewer.html?embed=1", ...}
    const roomNames = JSON.parse(frame.dataset.rooms || '{}');        // {TR6: "Tutorial Room 6", ...}
    const roomFloors = JSON.parse(frame.dataset.roomFloors || '{}');  // {TR6: "Floor 1", ...} = which MAP shows the room

    // The floor shown on the map right now
    const currentFloor = function () {
        return frame.dataset.floor;
    };

    // The map's functions, or null while it is still loading
    const getMap = function () {
        try {
            return frame.contentWindow.floorMap || null;
        } catch (err) {
            return null;
        }
    };

    // Green labels on the map = the rooms of the latest search
    const freeCodes = function () {
        return lastSearch ? Object.keys(lastSearch.rooms) : null;
    };
    const paintMap = function () {
        const map = getMap();
        if (map && map.markAvailable) map.markAvailable(freeCodes());
    };

    // "Floor 1 · 3 free" on the floor buttons (plain "Floor 1" with no search)
    const paintTabs = function () {
        floorTabs.forEach(function (tab) {
            const floor = tab.dataset.mapFloor;
            const n = lastSearch
                ? Object.keys(lastSearch.rooms).filter(code => roomFloors[code] === floor).length
                : 0;
            tab.textContent = lastSearch ? floor + ' · ' + n + ' free' : floor;
        });
    };

    // Show the map of one floor (does nothing if it is already showing)
    const showFloor = function (floor) {
        if (!maps[floor]) return;
        frame.hidden = false;
        mapNotice.hidden = true;
        floorTabs.forEach(function (tab) {
            tab.setAttribute('aria-pressed', tab.dataset.mapFloor === floor ? 'true' : 'false');
        });
        if (floor === currentFloor()) return;
        frame.dataset.floor = floor;
        frame.title = '3D map of ' + floor;
        frame.src = maps[floor];       // connectMap() runs again when it has loaded
        mapPick.textContent = '';
    };

    // Links to the booking form / the room's day timetable. Full addresses
    // (new URL(..., document.baseURI)): a click on the map starts inside the
    // map's frame in assets/, and a short "book.php" would be looked up there.
    const pageUrl = function (path) {
        return new URL(path, document.baseURI).href;
    };
    const bookUrl = function (room) {
        return pageUrl('book.php?') + new URLSearchParams({
            room_id: room.Room_ID,
            date: lastSearch.date,
            start_time: lastSearch.start,
            end_time: lastSearch.end,
            attendee_count: lastSearch.attendees
        }).toString();
    };
    const timesUrl = function (room) {
        return pageUrl('room_availability.php?') + new URLSearchParams({
            id: room.Room_ID,
            date: lastSearch.date
        }).toString();
    };

    // ---------- 3. A room was clicked on the map ----------
    const onPick = function (room) {
        const dbName = roomNames[room.code];
        if (!dbName) {
            mapPick.textContent = room.label + ' is not a bookable room.';
            return;
        }

        // After a search: green rooms open straight away
        if (lastSearch) {
            const free = lastSearch.rooms[room.code];
            if (!free) {
                mapPick.textContent = dbName + ' is not free for this search'
                    + (lastSearch.start ? ' at ' + lastSearch.start + '–' + lastSearch.end : '')
                    + '. Pick a green room, or change the filters.';
                return;
            }
            if (lastSearch.start) {
                mapPick.textContent = 'Opening the booking form for ' + dbName + '…';
                window.location.href = bookUrl(free);
            } else {
                mapPick.textContent = 'Opening the timetable of ' + dbName + '…';
                window.location.href = timesUrl(free);
            }
            return;
        }

        // Before a search: the click only fills in the room name
        nameInput.value = dbName;
        // "All floors": the room name already narrows the search, and a few
        // rooms' floor in the database differs from the map they are on.
        floorSelect.value = '';
        getMap().filter(dbName);
        mapPick.textContent = 'Selected: ' + room.label + ' (' + dbName + ', ' + room.code + ').'
            + ' Pick a date (and a time under More filters) to book it. Click it again to deselect.';
    };

    // The selected room was clicked again: undo the selection
    const onUnpick = function () {
        nameInput.value = '';
        const map = getMap();
        if (map) map.filter('');
        mapPick.textContent = '';
        if (lastSearch) search(true);   // the list was narrowed to that room: widen it again
    };

    const connectMap = function () {
        const map = getMap();
        if (!map) return;
        map.setRoomNames(roomNames);
        map.onPick = onPick;
        map.onUnpick = onUnpick;
        map.filter(nameInput.value);
        paintMap();
    };
    frame.addEventListener('load', connectMap);
    connectMap();   // in case the map finished loading before this script ran

    // Floor buttons above the map
    floorTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            showFloor(tab.dataset.mapFloor);
        });
    });

    // Search bar -> map: typing a name hides labels that don't match.
    // If the matching rooms are all on another floor, show that floor's map.
    nameInput.addEventListener('input', function () {
        mapPick.textContent = '';
        const text = nameInput.value.trim().toLowerCase();

        if (text !== '' && floorSelect.value === '') {
            const floors = Object.keys(roomNames)
                .filter(code => (code + ' ' + roomNames[code]).toLowerCase().includes(text))
                .map(code => roomFloors[code]);
            if (floors.length && !floors.includes(currentFloor())) {
                const other = floors.find(f => maps[f]);
                if (other) showFloor(other);   // filter is applied when it has loaded
            }
        }

        const map = getMap();
        if (map) map.filter(nameInput.value);
    });

    // Floor dropdown -> map: show that floor, or a note if it has no 3D model
    floorSelect.addEventListener('change', function () {
        const floor = floorSelect.value;
        if (floor === '' || maps[floor]) {
            showFloor(floor || currentFloor());
            return;
        }
        frame.hidden = true;
        mapNotice.hidden = false;
        mapNotice.textContent = 'There is no 3D map for ' + floor + ' yet.';
    });

    // ---------- 2. Search ----------
    // Forget the last search: map back to normal colours, list emptied
    const clearSearch = function (text) {
        lastSearch = null;
        paintMap();
        paintTabs();
        results.replaceChildren();
        summary.textContent = text;
    };

    // One card in the list under the map
    const roomCard = function (room) {
        const card = document.createElement('div');
        card.className = 'card';

        const heading = document.createElement('h3');
        heading.textContent = room.Room_Name;

        const line = function (text, className) {
            const p = document.createElement('p');
            p.textContent = text;
            if (className) p.className = className;
            return p;
        };

        // Someone else has a Pending request for the same time
        const pending = document.createElement('p');
        if (room.Has_Pending) {
            pending.className = 'badge badge-pending';
            pending.textContent = 'Others have requested this time — you would be queued';
        }

        const link = document.createElement('a');
        link.className = 'btn btn-small';
        link.href = bookUrl(room);
        link.textContent = 'Book this';

        // This room's whole day (free and booked times) plus its facilities
        const timesLink = document.createElement('a');
        timesLink.className = 'btn btn-small btn-secondary';
        timesLink.href = timesUrl(room);
        timesLink.textContent = 'See available times';

        const buttons = document.createElement('p');
        buttons.className = 'actions';
        buttons.append(link, timesLink);

        card.append(
            heading,
            line('Room Code: ' + room.Room_Code),
            line('Type: ' + room.Room_Type),
            line('Capacity: ' + room.Room_Capacity),
            line('Location: ' + room.Room_Location),
            // Times already taken that day (Approved bookings only)
            line(room.Booked_Slots && room.Booked_Slots.length
                ? 'Already booked: ' + room.Booked_Slots.join(', ')
                : 'No approved bookings on this day.', 'muted'),
            pending,
            buttons
        );
        return card;
    };

    // quiet = true when it runs by itself after a change (no "please pick a
    // date" nagging while the person is still filling in the form)
    const search = async function (quiet) {
        const formData = new FormData(form);
        const date = formData.get('date');
        const startTime = formData.get('start_time');
        const endTime = formData.get('end_time');

        message.textContent = '';

        if (!date) {
            if (!quiet) message.textContent = 'Please select a booking date.';
            clearSearch('Pick a date: the free rooms turn green on the map. Add a time under More filters to book straight from the map.');
            return false;
        }
        if ((startTime && !endTime) || (!startTime && endTime)) {
            if (!quiet) message.textContent = 'Please enter both start time and end time.';
            clearSearch('Pick both a start and an end time (or neither).');
            return false;
        }
        if (startTime && endTime && startTime >= endTime) {
            message.textContent = 'Start time must be earlier than end time.';
            clearSearch('The start time must be before the end time.');
            return false;
        }

        summary.textContent = 'Searching for free rooms…';

        try {
            const response = await fetch(
                '../api/free_rooms.php?' + new URLSearchParams(formData).toString(),
                { method: 'GET', headers: { 'Accept': 'application/json' } }
            );
            const result = await response.json();

            if (!response.ok || !result.ok) {
                throw new Error(result.error || 'Unable to search rooms.');
            }

            const rooms = {};
            (result.data || []).forEach(function (room) { rooms[room.Room_Code] = room; });
            lastSearch = {
                date: date,
                start: startTime || '',
                end: endTime || '',
                attendees: formData.get('attendee_count') || '',
                rooms: rooms
            };
            paintMap();
            paintTabs();

            // Sentence above the map, e.g. "Thu 10 Dec, 10:00–12:00: 5 free rooms..."
            const day = new Date(date + 'T00:00').toLocaleDateString('en-GB',
                { weekday: 'short', day: 'numeric', month: 'short' });
            const when = day + (startTime ? ', ' + startTime + '–' + endTime : ' (any time)');
            const count = (result.data || []).length;
            summary.textContent = count === 0
                ? when + ': no free rooms. Try another time or fewer filters.'
                : when + ': ' + count + ' free room' + (count === 1 ? '' : 's') + ', green on the map. '
                    + (startTime ? 'Click a green room name to book it.'
                                 : 'Click a green room to see its free times, or add a time under More filters to book directly.');

            results.replaceChildren();
            if (count === 0) {
                results.textContent = 'No available rooms found.';
            } else {
                result.data.forEach(room => results.appendChild(roomCard(room)));
            }
            return true;
        } catch (error) {
            clearSearch('The search did not work. Please try again.');
            message.textContent = error.message;
            return false;
        }
    };

    // "Search Rooms" button: search, then fold the extra filters away so the map shows
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (await search(false)) {
            setFilters(false);
            frame.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // Changing a filter searches again by itself (while typing, a room name
    // only filters the map labels, see above; it searches when you press
    // Enter or leave the box)
    ['booking_date', 'room_name', 'start_time', 'end_time', 'attendee_count', 'floor'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', function () { search(true); });
    });
});
