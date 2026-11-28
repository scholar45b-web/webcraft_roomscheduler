-- =====================================================================
-- 06_password_reset.sql — FCSHD Room Booking System (KMK3393)
-- Creates Password_Reset_Request: "forgot password" requests that an
-- admin handles by setting a temporary password.
--
-- Run AFTER 01-04 (it points at the User table). Safe to re-run.
-- On a database that already has 01-04 loaded (e.g. the live site),
-- importing just this file adds the feature without touching other data.
--
-- Why not an emailed reset link: InfinityFree's free plan can't send email,
-- so the admin resets the password and tells the user in person/by phone.
-- =====================================================================

DROP TABLE IF EXISTS Password_Reset_Request;

CREATE TABLE Password_Reset_Request (
  Reset_Request_ID         INT AUTO_INCREMENT PRIMARY KEY,
  Reset_Request_User_ID    INT          NOT NULL,          -- whose password
  Reset_Request_Note       VARCHAR(255) NULL,              -- optional message from the user
  Reset_Request_Status     ENUM('Pending','Done','Dismissed') NOT NULL DEFAULT 'Pending',
  Reset_Request_Created_At DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  Reset_Request_Handled_By INT          NULL,              -- the admin who acted (NULL while Pending)
  Reset_Request_Handled_At DATETIME     NULL,
  CONSTRAINT fk_reset_user FOREIGN KEY (Reset_Request_User_ID)
    REFERENCES `User`(User_ID) ON DELETE RESTRICT,         -- users are never deleted anyway
  CONSTRAINT fk_reset_admin FOREIGN KEY (Reset_Request_Handled_By)
    REFERENCES `User`(User_ID) ON DELETE RESTRICT,         -- keep who handled it
  INDEX idx_reset_status (Reset_Request_Status, Reset_Request_Created_At)
) ENGINE=InnoDB AUTO_INCREMENT=6001 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
