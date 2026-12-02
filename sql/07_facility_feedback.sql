-- =====================================================================
-- 07_facility_feedback.sql — FCSHD Room Booking System (KMK3393)
-- Creates Facility_Feedback: staff report how a room's facility is
-- working (e.g. "projector not working"); admins track the fix.
-- Seeds 3 sample reports for the demo.
--
-- Run AFTER 01-05 (it points at User, Room and Room_Facility, and the
-- sample rows use facilities from 05). Safe to re-run.
-- On a database that already has 01-05 loaded (e.g. the live site),
-- importing just this file adds the feature without touching other data.
-- =====================================================================

DROP TABLE IF EXISTS Facility_Feedback;

CREATE TABLE Facility_Feedback (
  Feedback_ID             INT AUTO_INCREMENT PRIMARY KEY,
  Feedback_User_ID        INT          NOT NULL,           -- the staff member reporting
  Feedback_Room_ID        INT          NOT NULL,
  Feedback_Facility_ID    INT          NULL,               -- NULL = the room in general
  Feedback_Condition      ENUM('Working well','Needs maintenance','Not working') NOT NULL,
  Feedback_Comment        VARCHAR(500) NULL,               -- required by PHP unless 'Working well'
  -- Open -> In progress -> Resolved for problems.
  -- 'Noted' = a "Working well" report: nothing to fix, kept as a record.
  Feedback_Status         ENUM('Open','In progress','Resolved','Noted') NOT NULL DEFAULT 'Open',
  Feedback_Admin_Response VARCHAR(255) NULL,               -- shown to the staff member
  Feedback_Created_At     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  Feedback_Handled_By     INT          NULL,               -- last admin who updated it
  Feedback_Handled_At     DATETIME     NULL,
  CONSTRAINT fk_feedback_user FOREIGN KEY (Feedback_User_ID)
    REFERENCES `User`(User_ID) ON DELETE RESTRICT,         -- users are never deleted anyway
  CONSTRAINT fk_feedback_room FOREIGN KEY (Feedback_Room_ID)
    REFERENCES Room(Room_ID) ON DELETE RESTRICT,           -- keep the report history
  -- Two-column foreign key: the (room, facility) PAIR must exist in
  -- Room_Facility, so nobody can report a facility that room doesn't have.
  -- When Feedback_Facility_ID is NULL (whole room) this check is skipped.
  CONSTRAINT fk_feedback_room_facility FOREIGN KEY (Feedback_Room_ID, Feedback_Facility_ID)
    REFERENCES Room_Facility(Room_ID, Facility_ID) ON DELETE RESTRICT,
  CONSTRAINT fk_feedback_admin FOREIGN KEY (Feedback_Handled_By)
    REFERENCES `User`(User_ID) ON DELETE RESTRICT,         -- keep who handled it
  INDEX idx_feedback_status (Feedback_Status, Feedback_Created_At)
) ENGINE=InnoDB AUTO_INCREMENT=7001 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample reports (users 1003-1008 are staff, 1001 is an admin).
--   7001: TR1 projector broken, still Open
--   7002: MIMM eye tracker, admin is working on it
--   7003: MT microphones fine (a "Working well" report = Noted)
INSERT INTO Facility_Feedback
  (Feedback_ID, Feedback_User_ID, Feedback_Room_ID, Feedback_Facility_ID, Feedback_Condition,
   Feedback_Comment, Feedback_Status, Feedback_Admin_Response, Feedback_Created_At,
   Feedback_Handled_By, Feedback_Handled_At)
VALUES
  (7001, 1004, 2001, 3001, 'Not working',
   'Projector turns on but shows no picture from the HDMI cable.', 'Open', NULL, '2026-11-30 10:15:00',
   NULL, NULL),
  (7002, 1005, 2019, 3009, 'Needs maintenance',
   'One of the two eye trackers loses calibration after a few minutes.', 'In progress',
   'Technician booked for this week.', '2026-11-27 14:40:00',
   1001, '2026-11-28 09:05:00'),
  (7003, 1006, 2016, 3002, 'Working well',
   'All four microphones worked fine for the seminar.', 'Noted', NULL, '2026-11-26 17:20:00',
   NULL, NULL);

ALTER TABLE Facility_Feedback AUTO_INCREMENT = 7004;
