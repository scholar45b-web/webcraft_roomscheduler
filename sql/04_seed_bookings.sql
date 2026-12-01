-- =====================================================================
-- 04_seed_bookings.sql — FCSHD Room Booking System (KMK3393)
-- Seeds: Booking (17), Booking_Approval (11)
-- Needs 02 (users) and 03 (rooms) loaded first.
--
-- Booking_Room_ID / Booking_Requester_ID hold the INTERNAL IDs:
--   rooms  : 2001 = TR1, 2002 = TR2, 2005 = TR5, 2011 = CL1, 2016 = MT,
--            2017 = SR, 2018 = MKB, 2019 = MIMM, 2020 = MRM, 2021 = LBY,
--            2024 = DK, 2025 = BSW1, 2027 = BMU, 2028 = BME1
--   users  : 1003 = Hafiz, 1004 = Chong, 1005 = Jenny, 1006 = Rajesh,
--            1007 = Siti, 1008 = Alvin, 1009 = Mohd Faris (INACTIVE);
--            admins 1001 = Nurul, 1002 = Daniel
--
-- Test cases built in (use them when testing Parts 3, 4 and 5):
--   #4001         Rejected, with a remark
--   #4003 + #4004 two Pending requests competing for the SAME slot (SR, 10 Dec)
--                 -> #4003 was queued first, so it is first in line
--   #4005 + #4006 #4006 is Pending but WAITLISTED behind Approved #4005 (DK, 12 Dec)
--   #4007 + #4008 back-to-back Approved bookings (CL1, 10:00) -> NOT a clash
--   #4009         a past booking (20 Nov)
--   #4010         Cancelled while still Pending -> no approval row
--   #4011         Approved, then Cancelled -> keeps its approval row, slot is free
--   #4012         edited Pending request: Queued_At reset to the edit time
--   #4014         Approved booking owned by INACTIVE user 1009
--   #4015         a plain Pending request
-- All times are within 8am-5pm and attendees <= room capacity.
-- =====================================================================
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM `Booking`;
ALTER TABLE `Booking` AUTO_INCREMENT = 4001;

DELETE FROM `Booking_Approval`;
ALTER TABLE `Booking_Approval` AUTO_INCREMENT = 5001;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO Booking
  (Booking_ID, Booking_Room_ID, Booking_Requester_ID, Booking_Title,
   Booking_Date, Booking_Start_Time, Booking_End_Time, Booking_Attendee_Count,
   Booking_Special_Requests, Booking_Status,
   Booking_Created_At, Booking_Updated_At, Booking_Queued_At)
VALUES
  (4001, 2001, 1003, 'Debate club sparring session #3',     '2026-12-03', '13:00:00', '17:00:00',  20, NULL,
    'Rejected',  '2026-11-25 20:15:00', '2026-11-25 20:23:00', '2026-11-25 20:15:00'),
  (4002, 2016, 1004, 'KMK3393 final project presentations', '2026-12-09', '09:00:00', '12:00:00', 120, 'Need two wireless microphones',
    'Approved',  '2026-11-20 10:05:00', '2026-11-21 09:30:00', '2026-11-20 10:05:00'),
  (4003, 2017, 1005, 'Postgraduate research colloquium',    '2026-12-10', '14:00:00', '16:00:00',  60, NULL,
    'Pending',   '2026-11-22 11:00:00', '2026-11-22 11:00:00', '2026-11-22 11:00:00'),
  (4004, 2017, 1006, 'Industry talk: UX careers',           '2026-12-10', '14:00:00', '16:00:00',  70, 'Projector and mic',
    'Pending',   '2026-11-23 15:40:00', '2026-11-23 15:40:00', '2026-11-23 15:40:00'),
  (4005, 2024, 1003, 'FSKPM convocation briefing',          '2026-12-12', '09:00:00', '13:00:00', 180, 'Stage and PA system',
    'Approved',  '2026-11-18 09:00:00', '2026-11-19 10:00:00', '2026-11-18 09:00:00'),
  (4006, 2024, 1007, 'Student club orientation',            '2026-12-12', '10:00:00', '12:00:00', 150, NULL,
    'Pending',   '2026-11-24 14:20:00', '2026-11-24 14:20:00', '2026-11-24 14:20:00'),
  (4007, 2011, 1008, 'Python workshop (part 1)',            '2026-12-04', '08:00:00', '10:00:00',  35, NULL,
    'Approved',  '2026-11-21 16:30:00', '2026-11-22 11:15:00', '2026-11-21 16:30:00'),
  (4008, 2011, 1004, 'SPSS lab session',                    '2026-12-04', '10:00:00', '12:00:00',  30, 'SPSS licence on all PCs',
    'Approved',  '2026-11-21 16:45:00', '2026-11-22 11:20:00', '2026-11-21 16:45:00'),
  (4009, 2005, 1003, 'Tutorial replacement class',          '2026-11-20', '10:00:00', '12:00:00',  30, NULL,
    'Approved',  '2026-11-10 08:30:00', '2026-11-11 09:00:00', '2026-11-10 08:30:00'),
  (4010, 2018, 1006, 'AI reading group',                    '2026-12-05', '15:00:00', '17:00:00',  12, NULL,
    'Cancelled', '2026-11-19 13:10:00', '2026-11-21 08:30:00', '2026-11-19 13:10:00'),
  (4011, 2027, 1005, 'Department meeting',                  '2026-12-08', '09:00:00', '11:00:00',  20, 'Coffee break setup',
    'Cancelled', '2026-11-19 10:00:00', '2026-11-24 17:05:00', '2026-11-19 10:00:00'),
  (4012, 2019, 1007, 'HCI usability testing session',       '2026-12-11', '13:00:00', '16:00:00',  15, 'Eye trackers set up before 1pm',
    'Pending',   '2026-11-21 10:00:00', '2026-11-24 16:00:00', '2026-11-24 16:00:00'),
  (4013, 2028, 1008, 'Robotics club AGM',                   '2026-12-02', '15:00:00', '17:00:00',  18, NULL,
    'Rejected',  '2026-11-22 09:00:00', '2026-11-23 10:10:00', '2026-11-22 09:00:00'),
  (4014, 2020, 1009, 'VR demo for school visit',            '2026-12-07', '10:00:00', '12:00:00',  20, 'Charge all 10 headsets',
    'Approved',  '2026-11-23 08:50:00', '2026-11-24 09:45:00', '2026-11-23 08:50:00'),
  (4015, 2002, 1008, 'Group consultation hour',             '2026-12-14', '14:00:00', '15:00:00',  10, NULL,
    'Pending',   '2026-11-25 10:30:00', '2026-11-25 10:30:00', '2026-11-25 10:30:00'),
  (4016, 2025, 1007, 'Thesis defence rehearsal',            '2026-12-16', '09:00:00', '10:30:00',   8, NULL,
    'Approved',  '2026-11-24 15:00:00', '2026-11-25 11:00:00', '2026-11-24 15:00:00'),
  (4017, 2021, 1006, 'Charity bake sale',                   '2026-12-04', '08:00:00', '17:00:00',  80, 'Two folding tables',
    'Rejected',  '2026-11-24 12:00:00', '2026-11-25 15:30:00', '2026-11-24 12:00:00');

-- One decision per decided booking (Approved / Rejected, plus #4011 which was
-- Approved and later cancelled by the staff member). Pending bookings and
-- #4010 (cancelled before any decision) have no row here.
INSERT INTO Booking_Approval
  (Booking_Approval_ID, Booking_Approval_Booking_ID, Booking_Approval_Admin_ID,
   Booking_Approval_Decision, Booking_Approval_Remarks, Booking_Approval_Reviewed_At)
VALUES
  (5001, 4001, 1002, 'Rejected', 'Ongoing class scheduled for KMK3019 Philosophy of Mind', '2026-11-25 20:23:00'),
  (5002, 4002, 1001, 'Approved', 'Approved. AV technician informed.',                     '2026-11-21 09:30:00'),
  (5003, 4005, 1001, 'Approved', 'Approved for convocation briefing.',                    '2026-11-19 10:00:00'),
  (5004, 4007, 1002, 'Approved', NULL,                                                    '2026-11-22 11:15:00'),
  (5005, 4008, 1002, 'Approved', NULL,                                                    '2026-11-22 11:20:00'),
  (5006, 4009, 1001, 'Approved', 'Replacement class approved.',                           '2026-11-11 09:00:00'),
  (5007, 4011, 1002, 'Approved', 'Approved.',                                             '2026-11-20 14:00:00'),
  (5008, 4013, 1001, 'Rejected', 'Room reserved for faculty board meeting.',              '2026-11-23 10:10:00'),
  (5009, 4014, 1002, 'Approved', 'Please return headsets to the lab cabinet.',            '2026-11-24 09:45:00'),
  (5010, 4016, 1001, 'Approved', NULL,                                                    '2026-11-25 11:00:00'),
  (5011, 4017, 1002, 'Rejected', 'Lobby must stay clear during exam week.',               '2026-11-25 15:30:00');

ALTER TABLE Booking          AUTO_INCREMENT = 4018;
ALTER TABLE Booking_Approval AUTO_INCREMENT = 5012;
