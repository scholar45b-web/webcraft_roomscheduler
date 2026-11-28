-- =====================================================================
-- 05_seed_facilities.sql — FCSHD Room Booking System (KMK3393)
-- Seeds: Facility (12), Room_Facility (18)   [Stretch A]
-- Needs 03 (rooms) loaded first.
-- Room_ID values: 2001 = TR1, 2011 = CL1, 2016 = MT, 2017 = SR,
--                 2019 = MIMM, 2020 = MRM, 2024 = DK, 2027 = BMU, 2033 = BPC
-- Facility_ID values: 3001-3012
-- Dates in notes are written YYYY-MM-DD so nobody misreads 11/12 as
-- 12 November vs 11 December.
-- =====================================================================
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM `Facility`;
ALTER TABLE `Facility` AUTO_INCREMENT = 3001;

DELETE FROM `Room_Facility`;
ALTER TABLE `Room_Facility` AUTO_INCREMENT = 1;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO Facility (Facility_ID, Facility_Name, Facility_Type, Facility_Description) VALUES
  (3001, 'Projector',              'Electronics',          'Ceiling-mounted LCD projector with HDMI input'),
  (3002, 'Wireless microphone',    'Electronics',          'Handheld wireless microphone'),
  (3003, 'PA speaker system',      'Electronics',          'Two speakers with mixer'),
  (3004, 'Smart TV',               'Electronics',          '65-inch display for presentations'),
  (3005, 'Whiteboard',             'Furniture',            'Wall-mounted magnetic whiteboard'),
  (3006, 'Conference table',       'Furniture',            'Seats up to 20 people'),
  (3007, 'Desktop PC',             'Computing',            'Lab PC with SPSS and Python installed'),
  (3008, 'VR headset',             'Specialist equipment', 'Standalone VR headset'),
  (3009, 'Eye tracker',            'Specialist equipment', 'Screen-based eye tracker for usability studies'),
  (3010, 'Printer',                'Electronics',          'Epson L3250 ink tank printer'),
  (3011, 'Air conditioner',        'Building',             'Split-unit air conditioner'),
  (3012, 'Video conferencing kit', 'Electronics',          'Webcam and speakerphone for hybrid meetings');

INSERT INTO Room_Facility (Room_ID, Facility_ID, Room_Facility_Quantity, Room_Facility_Notes) VALUES
  (2001, 3001,  1, 'Last maintained 2025-12-11'),
  (2001, 3005,  1, NULL),
  (2011, 3007, 40, NULL),
  (2011, 3001,  1, NULL),
  (2016, 3001,  2, 'Dual projectors'),
  (2016, 3002,  4, NULL),
  (2016, 3003,  1, NULL),
  (2017, 3001,  1, NULL),
  (2017, 3002,  2, NULL),
  (2019, 3009,  2, 'Calibrate before each session'),
  (2019, 3007, 10, NULL),
  (2020, 3008, 10, NULL),
  (2024, 3003,  1, NULL),
  (2024, 3002,  4, NULL),
  (2027, 3006,  1, NULL),
  (2027, 3012,  1, NULL),
  (2027, 3004,  1, NULL),
  (2033, 3010,  2, NULL);

ALTER TABLE Facility AUTO_INCREMENT = 3013;

