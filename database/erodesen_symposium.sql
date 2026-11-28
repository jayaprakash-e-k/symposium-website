-- =============================================================================
--  Symposium Website - database schema + sample data
--  Database : erodesen_symposium   (name taken from config.php)
--  Target   : MySQL 8.0+, InnoDB, utf8mb4
--
--  This schema was RECONSTRUCTED from the PHP source; no original dump existed.
--  Design choice: "legacy-compatible" - column types accept exactly what the
--  current code writes (e.g. '' into MAX_MEM, '-1' from unselected <select>s),
--  so the app runs unchanged under MySQL STRICT mode. Only primary keys and
--  lookup indexes are defined - no FOREIGN KEY / UNIQUE(email) constraints,
--  because the code renames/deletes rows without cascading and would crash.
--  Constraint gaps are tracked as findings in the review, not fixed here.
--
--  Columns marked [added] are not referenced by the code; they are surrogate
--  keys / timestamps added for sane row identity. Defaults marked [inferred]
--  are not visible in the code and were chosen from how the code behaves.
--
--  Import:  mysql -u root -p < database/erodesen_symposium.sql
--  Re-running the file drops and recreates every table (sample data is reset).
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

CREATE DATABASE IF NOT EXISTS `erodesen_symposium`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `erodesen_symposium`;

-- -----------------------------------------------------------------------------
--  Sample-data configuration - edit this block to re-target the seed data.
--  Everything below derives from these values.
-- -----------------------------------------------------------------------------
SET @symp_name      = 'TECHNOVA';                      -- symposium name (also the master row in `event`)
SET @symp_date      = '2026-12-18 09:30:00';           -- symposium start; drives countdown + event times
SET @symp_year      = CONCAT('2K', DATE_FORMAT(@symp_date, '%y'));  -- e.g. 2K26 (format the admin page uses)
SET @admin_email    = 'admin@example.com';             -- admin login; also the "From" address for all mail
SET @app_pass       = '';                              -- Gmail app password (unused with Mailpit)
SET @vision         = 'To bring together young technologists from across the nation to share ideas, compete, and learn from one another.';
SET @whatsapp       = 'https://chat.whatsapp.com/example';
SET @instagram      = 'https://instagram.com/example';
SET @fac1           = 'DR. R. KAVITHA';   SET @fac1_num = '9000000001';
SET @fac2           = 'PROF. S. MURALI';  SET @fac2_num = '9000000002';
SET @std1           = 'HARISH K';         SET @std1_num = '9000000003';
SET @std2           = 'NANDHINI R';       SET @std2_num = '9000000004';
SET @reg_mode       = 'ONLINE';                        -- ONLINE | ONSPOT (stored as users.MODE column DEFAULT)
-- bcrypt (cost 12) of the shared test password "Test@1234" - same algorithm the app uses
SET @pass_hash      = '$2y$12$DIfFG4BooCqeFT.6Z3M0p.fTLYbi.3YTuAXFLpBHf8Zfl/rUB30RO';

-- =============================================================================
--  SCHEMA
-- =============================================================================

DROP TABLE IF EXISTS `feedback`;
DROP TABLE IF EXISTS `ppt_files`;
DROP TABLE IF EXISTS `user_reg_event`;
DROP TABLE IF EXISTS `event`;
DROP TABLE IF EXISTS `coordinator`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `admin`;

-- Single-row settings table + admin login.
-- Read by sympDetail.php (SELECT * FROM admin) on every page;
-- written by admin/symposiumInfoUpdate.php (always WHERE NAME='admin').
CREATE TABLE `admin` (
  `ID`            INT UNSIGNED NOT NULL AUTO_INCREMENT,         -- used for $_SESSION['ID'] at admin login
  `NAME`          VARCHAR(50)  NOT NULL DEFAULT 'admin',        -- must stay 'admin': every UPDATE filters on it
  `EMAIL`         VARCHAR(150) NOT NULL,                        -- admin login + mail "From"/contact address
  `PASS`          VARCHAR(255) NOT NULL,                        -- bcrypt
  `SYMP_NAME`     VARCHAR(100) NOT NULL,
  `YEAR`          VARCHAR(10)  NOT NULL,                        -- e.g. '2K26'
  `DATE`          VARCHAR(25)  DEFAULT NULL,                    -- raw datetime-local string ('YYYY-MM-DDTHH:MM'), may be ''
  `VISION`        TEXT,
  `WHATSAPP`      VARCHAR(255) DEFAULT NULL,
  `INSTA`         VARCHAR(255) DEFAULT NULL,
  `FACULTY_1`     VARCHAR(100) DEFAULT NULL,
  `FACULTY_1_NUM` VARCHAR(20)  DEFAULT NULL,
  `FACULTY_2`     VARCHAR(100) DEFAULT NULL,
  `FACULTY_2_NUM` VARCHAR(20)  DEFAULT NULL,
  `STD_1`         VARCHAR(100) DEFAULT NULL,
  `STD_1_NUM`     VARCHAR(20)  DEFAULT NULL,
  `STD_2`         VARCHAR(100) DEFAULT NULL,
  `STD_2_NUM`     VARCHAR(20)  DEFAULT NULL,
  `APP_PASS`      VARCHAR(255) DEFAULT NULL,                    -- Gmail SMTP app password (plaintext - see review)
  PRIMARY KEY (`ID`),
  KEY `idx_admin_email` (`EMAIL`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Participants. ID format 'ESEC0001' generated in register.php / uploadUserCSV.php.
CREATE TABLE `users` (
  `ID`         VARCHAR(10)  NOT NULL,
  `NAME`       VARCHAR(150) NOT NULL,
  `EMAIL`      VARCHAR(150) NOT NULL,                           -- login id (NOT unique by design of current code)
  `PHONE`      VARCHAR(20)  DEFAULT NULL,
  `PASS`       VARCHAR(255) NOT NULL,                           -- bcrypt
  `COLLEGE`    VARCHAR(255) DEFAULT NULL,
  `DEPARTMENT` VARCHAR(150) DEFAULT NULL,
  `DEGREE`     VARCHAR(20)  DEFAULT NULL,                       -- BE / BTECH / ME / MTECH (or '-1' if unselected)
  `YEAR`       VARCHAR(5)   DEFAULT NULL,                       -- I..V (or '-1')
  `CLG_ROLL`   VARCHAR(50)  DEFAULT NULL,
  `OTP`        VARCHAR(10)  DEFAULT NULL,                       -- 6-digit verification / reset code
  `VERIFY`     TINYINT(1)   NOT NULL DEFAULT 0,                 -- 1 = email verified  [default inferred]
  `MODE`       VARCHAR(10)  NOT NULL DEFAULT 'ONLINE',          -- column DEFAULT doubles as the global registration
                                                                --   mode: read via DEFAULT(MODE), changed at runtime
                                                                --   by ALTER TABLE in admin/onspotRegistration.php
  `PAYMENT`    VARCHAR(10)  NOT NULL DEFAULT 'NOTPAID',         -- PAID / NOTPAID  [default inferred]
  `REG_TIME`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP, -- used for "recent registrations" marquee
  PRIMARY KEY (`ID`),
  KEY `idx_users_email` (`EMAIL`),
  KEY `idx_users_payment` (`PAYMENT`),
  KEY `idx_users_reg_time` (`REG_TIME`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Event / overall coordinators. EVENT = an event name or the literal 'ENTIRE EVENT'.
CREATE TABLE `coordinator` (
  `ROLLNO`     VARCHAR(30)  NOT NULL,                           -- used as $_SESSION['ID'] for coordinators
  `NAME`       VARCHAR(150) NOT NULL,
  `EMAIL`      VARCHAR(150) NOT NULL,
  `PHONE`      VARCHAR(20)  DEFAULT NULL,
  `PASS`       VARCHAR(255) NOT NULL,                           -- bcrypt
  `POSITION`   VARCHAR(20)  DEFAULT NULL,                       -- STUDENT / FACULTY
  `DEPARTMENT` VARCHAR(100) DEFAULT NULL,
  `EVENT`      VARCHAR(150) DEFAULT NULL,                       -- event name (soft reference to event.EVENTS)
  `OTP`        VARCHAR(10)  DEFAULT NULL,                       -- password-reset code
  PRIMARY KEY (`ROLLNO`),
  KEY `idx_coordinator_email` (`EMAIL`),
  KEY `idx_coordinator_event` (`EVENT`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Events. NOTE: one row whose EVENTS = admin.SYMP_NAME is the symposium "master"
-- row - its DATE drives the countdown and its STATUS toggles public registration.
-- The event NAME (EVENTS) is used as the join key everywhere (no FK).
CREATE TABLE `event` (
  `EVENT_ID`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `EVENTS`      VARCHAR(150) NOT NULL,
  `TYPE`        VARCHAR(20)  DEFAULT NULL,                      -- TECHNICAL / NON_TECHNICAL
  `DEPARTMENT`  VARCHAR(100) DEFAULT NULL,
  `STATUS`      VARCHAR(10)  NOT NULL DEFAULT 'CLOSE',          -- OPEN / CLOSE  [default inferred]
  `TEAM`        VARCHAR(5)   NOT NULL DEFAULT '0',              -- '0' individual, '1' team (string: form posts '-1' too)
  `MAX_MEM`     VARCHAR(5)   DEFAULT NULL,                      -- string: code writes '' for individual events
  `DATE`        DATETIME     DEFAULT NULL,
  `VENUE`       VARCHAR(150) DEFAULT NULL,
  `DESCRIPTION` TEXT,
  `FIRST`       VARCHAR(10)  DEFAULT NULL,                      -- winner users.ID
  `SECOND`      VARCHAR(10)  DEFAULT NULL,
  `THIRD`       VARCHAR(10)  DEFAULT NULL,
  PRIMARY KEY (`EVENT_ID`),
  KEY `idx_event_events` (`EVENTS`),
  KEY `idx_event_status_type` (`STATUS`, `TYPE`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Participant <-> event registrations + attendance.
CREATE TABLE `user_reg_event` (
  `ID`         INT UNSIGNED NOT NULL AUTO_INCREMENT,           -- [added]
  `SYMPID`     VARCHAR(10)  NOT NULL,                           -- users.ID
  `EVENT`      VARCHAR(150) NOT NULL,                           -- event.EVENTS
  `DEP`        VARCHAR(50)  DEFAULT NULL,                       -- always 'CSE' in user/eventReg.php
  `ATTENDANCE` VARCHAR(10)  NOT NULL DEFAULT 'PRESENT',         -- PRESENT / ABSENT  [default inferred: only absentees get marked]
  `FEEDBACK`   TEXT,                                            -- written by dead handler in user/feedback.php
  `REG_TIME`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP, -- [added]
  PRIMARY KEY (`ID`),
  KEY `idx_ure_sympid_event` (`SYMPID`, `EVENT`),
  KEY `idx_ure_event_attendance` (`EVENT`, `ATTENDANCE`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Paper-presentation uploads.
-- NOTE: user/uploadFile.php never sets SYMPID, but admin/coordinator download,
-- zip and mail features filter on SYMPID - kept nullable to mirror real data.
CREATE TABLE `ppt_files` (
  `ID`          INT UNSIGNED NOT NULL AUTO_INCREMENT,          -- [added]
  `SYMPID`      VARCHAR(10)  DEFAULT NULL,
  `TL`          VARCHAR(10)  NOT NULL,                          -- team leader users.ID
  `TEAM_2`      VARCHAR(10)  DEFAULT NULL,
  `TEAM_3`      VARCHAR(10)  DEFAULT NULL,
  `TOPIC`       VARCHAR(255) DEFAULT NULL,
  `ABSTRACT`    TEXT,
  `FILENAME`    VARCHAR(255) NOT NULL,                          -- e.g. ESEC0001.pptx
  `PATH`        VARCHAR(255) NOT NULL DEFAULT '../ppt/',
  `RESULT`      VARCHAR(10)  DEFAULT NULL,                      -- NULL (pending) / SELECTED / REJECTED
  `UPLOADED_AT` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,-- [added]
  PRIMARY KEY (`ID`),
  KEY `idx_ppt_tl` (`TL`),
  KEY `idx_ppt_sympid` (`SYMPID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Event feedback ratings (averaged per submission).
-- NOTE: user/feedbackValidation.php inserts into `FEEDBACK` (upper-case); on
-- Linux MySQL (lower_case_table_names=0) that fails - see review. The table
-- is created lower-case because 4 of 5 references use `feedback`.
CREATE TABLE `feedback` (
  `ID`         INT UNSIGNED NOT NULL AUTO_INCREMENT,           -- [added]
  `SYMPID`     VARCHAR(10)  NOT NULL,
  `EVENT`      VARCHAR(150) NOT NULL,
  `DEP`        VARCHAR(100) DEFAULT NULL,
  `RATING`     DOUBLE       NOT NULL DEFAULT 0,                 -- DOUBLE: code accepts unbounded values
  `CREATED_AT` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP, -- [added]
  PRIMARY KEY (`ID`),
  KEY `idx_feedback_event` (`EVENT`),
  KEY `idx_feedback_sympid` (`SYMPID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Global registration mode lives in the column default (see users.MODE).
SET @sql = CONCAT('ALTER TABLE `users` ALTER `MODE` SET DEFAULT ''', @reg_mode, '''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- =============================================================================
--  SAMPLE DATA   (all logins use password: Test@1234)
-- =============================================================================

-- ---- admin / symposium settings ---------------------------------------------
INSERT INTO `admin`
  (`NAME`, `EMAIL`, `PASS`, `SYMP_NAME`, `YEAR`, `DATE`, `VISION`, `WHATSAPP`, `INSTA`,
   `FACULTY_1`, `FACULTY_1_NUM`, `FACULTY_2`, `FACULTY_2_NUM`,
   `STD_1`, `STD_1_NUM`, `STD_2`, `STD_2_NUM`, `APP_PASS`)
VALUES
  ('admin', @admin_email, @pass_hash, @symp_name, @symp_year,
   DATE_FORMAT(@symp_date, '%Y-%m-%dT%H:%i'), @vision, @whatsapp, @instagram,
   @fac1, @fac1_num, @fac2, @fac2_num, @std1, @std1_num, @std2, @std2_num, @app_pass);

-- ---- events (first row = symposium master row) -------------------------------
INSERT INTO `event`
  (`EVENTS`, `TYPE`, `DEPARTMENT`, `STATUS`, `TEAM`, `MAX_MEM`, `DATE`, `VENUE`, `DESCRIPTION`, `FIRST`, `SECOND`, `THIRD`)
VALUES
  (@symp_name, NULL, 'CSE & AI&DS', 'OPEN', '0', '', @symp_date, 'MAIN BLOCK',
     'National level technical symposium.', NULL, NULL, NULL),
  ('PAPER PRESENTATION', 'TECHNICAL', 'CSE', 'OPEN', '1', '3', DATE_ADD(@symp_date, INTERVAL 30 MINUTE), 'SEMINAR HALL 1',
     'Present your research paper in 5 minutes (max 15 slides). Teams of 1-3. Upload your PPT and abstract before the deadline.', NULL, NULL, NULL),
  ('PROJECT EXPO', 'TECHNICAL', 'AI&DS', 'OPEN', '1', '4', DATE_ADD(@symp_date, INTERVAL 60 MINUTE), 'MAIN BLOCK LAB 2',
     'Showcase a working hardware or software project to a panel of judges.', NULL, NULL, NULL),
  ('CODE DEBUGGING', 'TECHNICAL', 'CSE', 'OPEN', '0', '', DATE_ADD(@symp_date, INTERVAL 90 MINUTE), 'CSE LAB 1',
     'Find and fix bugs in C, Java and Python snippets against the clock.', 'ESEC0004', 'ESEC0011', 'ESEC0017'),
  ('TECHNICAL QUIZ', 'TECHNICAL', 'IT', 'OPEN', '1', '2', DATE_ADD(@symp_date, INTERVAL 150 MINUTE), 'SEMINAR HALL 2',
     'Three rounds of rapid-fire questions on computing, electronics and current tech.', NULL, NULL, NULL),
  ('WEB DESIGN', 'TECHNICAL', 'CSE', 'OPEN', '0', '', DATE_ADD(@symp_date, INTERVAL 210 MINUTE), 'CSE LAB 3',
     'Build a responsive landing page from a brief in 90 minutes. No frameworks.', NULL, NULL, NULL),
  ('CONNEXIONS', 'NON_TECHNICAL', 'AI&DS', 'OPEN', '1', '2', DATE_ADD(@symp_date, INTERVAL 120 MINUTE), 'CLASSROOM 204',
     'Connect the pictures to guess the word or phrase.', NULL, NULL, NULL),
  ('TREASURE HUNT', 'NON_TECHNICAL', 'CSE', 'OPEN', '1', '4', DATE_ADD(@symp_date, INTERVAL 270 MINUTE), 'CAMPUS GROUNDS',
     'Solve clues hidden around the campus. First team to the treasure wins.', NULL, NULL, NULL),
  ('PHOTOGRAPHY', 'NON_TECHNICAL', 'ECE', 'OPEN', '0', '', DATE_ADD(@symp_date, INTERVAL 45 MINUTE), 'ANYWHERE ON CAMPUS',
     'Capture the theme announced on the day. Mobile phones allowed.', NULL, NULL, NULL),
  ('E-SPORTS', 'NON_TECHNICAL', 'CSE', 'CLOSE', '1', '4', DATE_ADD(@symp_date, INTERVAL 300 MINUTE), 'AUDITORIUM',
     'Squad battle royale. Registrations closed.', NULL, NULL, NULL);

-- ---- coordinators -------------------------------------------------------------
INSERT INTO `coordinator` (`ROLLNO`, `NAME`, `EMAIL`, `PHONE`, `PASS`, `POSITION`, `DEPARTMENT`, `EVENT`) VALUES
  ('FAC001',  @fac1,              'faculty.overall@example.com', @fac1_num,   @pass_hash, 'FACULTY', 'CSE',   'ENTIRE EVENT'),
  ('FAC002',  @fac2,              'faculty.ppt@example.com',     @fac2_num,   @pass_hash, 'FACULTY', 'CSE',   'PAPER PRESENTATION'),
  ('FAC003',  'PROF. A. DEEPA',   'faculty.expo@example.com',    '9000000005', @pass_hash, 'FACULTY', 'AI&DS', 'PROJECT EXPO'),
  ('21CS052', 'ARUN KUMAR V',     'coord.overall@example.com',   '9000000006', @pass_hash, 'STUDENT', 'CSE',   'ENTIRE EVENT'),
  ('21CS014', @std1,              'coord.ppt@example.com',       @std1_num,   @pass_hash, 'STUDENT', 'CSE',   'PAPER PRESENTATION'),
  ('21CS027', @std2,              'coord.debug@example.com',     @std2_num,   @pass_hash, 'STUDENT', 'CSE',   'CODE DEBUGGING'),
  ('21AD009', 'PRAVEEN S',        'coord.quiz@example.com',      '9000000007', @pass_hash, 'STUDENT', 'AI&DS', 'TECHNICAL QUIZ'),
  ('21CS041', 'SWETHA M',         'coord.hunt@example.com',      '9000000008', @pass_hash, 'STUDENT', 'CSE',   'TREASURE HUNT'),
  ('21EC018', 'KARTHIK P',        'coord.photo@example.com',     '9000000009', @pass_hash, 'STUDENT', 'ECE',   'PHOTOGRAPHY');

-- ---- participants -------------------------------------------------------------
-- 23 verified, 2 unverified (ESEC0024 has a pending OTP, ESEC0025 was CSV-imported).
INSERT INTO `users`
  (`ID`, `NAME`, `EMAIL`, `PHONE`, `PASS`, `COLLEGE`, `DEPARTMENT`, `DEGREE`, `YEAR`, `CLG_ROLL`, `OTP`, `VERIFY`, `MODE`, `PAYMENT`, `REG_TIME`)
VALUES
  ('ESEC0001','AKASH R',        'student01@example.com','9100000001',@pass_hash,'ERODE SENGUNTHAR ENGINEERING COLLEGE','COMPUTER SCIENCE AND ENGINEERING','BE','III','22CS001',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 40 DAY)),
  ('ESEC0002','BHAVANA S',      'student02@example.com','9100000002',@pass_hash,'ERODE SENGUNTHAR ENGINEERING COLLEGE','COMPUTER SCIENCE AND ENGINEERING','BE','III','22CS017',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 39 DAY)),
  ('ESEC0003','CHANDRU M',      'student03@example.com','9100000003',@pass_hash,'ERODE SENGUNTHAR ENGINEERING COLLEGE','ARTIFICIAL INTELLIGENCE AND DATA SCIENCE','BTECH','III','22AD004',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 39 DAY)),
  ('ESEC0004','DHARANI K',      'student04@example.com','9100000004',@pass_hash,'SUNRISE INSTITUTE OF TECHNOLOGY','INFORMATION TECHNOLOGY','BTECH','IV','21IT045',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 37 DAY)),
  ('ESEC0005','ESWAR P',        'student05@example.com','9100000005',@pass_hash,'GREENFIELD COLLEGE OF ENGINEERING','COMPUTER SCIENCE AND ENGINEERING','BE','IV','21CS112',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 35 DAY)),
  ('ESEC0006','FATHIMA N',      'student06@example.com','9100000006',@pass_hash,'GREENFIELD COLLEGE OF ENGINEERING','COMPUTER SCIENCE AND ENGINEERING','BE','IV','21CS118',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 35 DAY)),
  ('ESEC0007','GOKUL V',        'student07@example.com','9100000007',@pass_hash,'RIVERSIDE ENGINEERING COLLEGE','ELECTRONICS AND COMMUNICATION ENGINEERING','BE','II','23EC022',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 33 DAY)),
  ('ESEC0008','HARINI J',       'student08@example.com','9100000008',@pass_hash,'RIVERSIDE ENGINEERING COLLEGE','ELECTRONICS AND COMMUNICATION ENGINEERING','BE','II','23EC031',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 33 DAY)),
  ('ESEC0009','IMRAN A',        'student09@example.com','9100000009',@pass_hash,'HILLTOP INSTITUTE OF TECHNOLOGY','ARTIFICIAL INTELLIGENCE AND DATA SCIENCE','BTECH','III','22AD019',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 30 DAY)),
  ('ESEC0010','JANANI T',       'student10@example.com','9100000010',@pass_hash,'HILLTOP INSTITUTE OF TECHNOLOGY','COMPUTER SCIENCE AND ENGINEERING','BE','I','24CS008',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 28 DAY)),
  ('ESEC0011','KEERTHANA B',    'student11@example.com','9100000011',@pass_hash,'ERODE SENGUNTHAR ENGINEERING COLLEGE','INFORMATION TECHNOLOGY','BTECH','II','23IT010',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 26 DAY)),
  ('ESEC0012','LOKESH G',       'student12@example.com','9100000012',@pass_hash,'SUNRISE INSTITUTE OF TECHNOLOGY','MECHANICAL ENGINEERING','BE','III','22ME033',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 24 DAY)),
  ('ESEC0013','MADHUMITHA R',   'student13@example.com','9100000013',@pass_hash,'LAKEVIEW COLLEGE OF TECHNOLOGY','COMPUTER SCIENCE AND ENGINEERING','ME','I','25MCS02',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 22 DAY)),
  ('ESEC0014','NAVEEN KUMAR S', 'student14@example.com','9100000014',@pass_hash,'LAKEVIEW COLLEGE OF TECHNOLOGY','COMPUTER SCIENCE AND ENGINEERING','BE','IV','21CS077',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 20 DAY)),
  ('ESEC0015','OVIYA L',        'student15@example.com','9100000015',@pass_hash,'ERODE SENGUNTHAR ENGINEERING COLLEGE','ARTIFICIAL INTELLIGENCE AND DATA SCIENCE','BTECH','II','23AD027',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 18 DAY)),
  ('ESEC0016','PRASANTH D',     'student16@example.com','9100000016',@pass_hash,'GREENFIELD COLLEGE OF ENGINEERING','ELECTRICAL AND ELECTRONICS ENGINEERING','BE','III','22EE014',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 16 DAY)),
  ('ESEC0017','RAGAVI M',       'student17@example.com','9100000017',@pass_hash,'RIVERSIDE ENGINEERING COLLEGE','COMPUTER SCIENCE AND ENGINEERING','BE','III','22CS090',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 14 DAY)),
  ('ESEC0018','SANJAY K',       'student18@example.com','9100000018',@pass_hash,'HILLTOP INSTITUTE OF TECHNOLOGY','INFORMATION TECHNOLOGY','BTECH','IV','21IT066',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 12 DAY)),
  ('ESEC0019','THENMOZHI V',    'student19@example.com','9100000019',@pass_hash,'SUNRISE INSTITUTE OF TECHNOLOGY','COMPUTER SCIENCE AND ENGINEERING','BE','II','23CS051',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 10 DAY)),
  ('ESEC0020','UDHAYA KUMAR R', 'student20@example.com','9100000020',@pass_hash,'ERODE SENGUNTHAR ENGINEERING COLLEGE','COMPUTER SCIENCE AND ENGINEERING','BE','IV','21CS003',NULL,1,'ONLINE','PAID',   DATE_SUB(@symp_date, INTERVAL 8 DAY)),
  ('ESEC0021','VARSHA P',       'student21@example.com','9100000021',@pass_hash,'LAKEVIEW COLLEGE OF TECHNOLOGY','ARTIFICIAL INTELLIGENCE AND DATA SCIENCE','BTECH','I','24AD012',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 6 DAY)),
  ('ESEC0022','YOGESH S',       'student22@example.com','9100000022',@pass_hash,'GREENFIELD COLLEGE OF ENGINEERING','INFORMATION TECHNOLOGY','BTECH','III','22IT029',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 4 DAY)),
  ('ESEC0023','ZAREENA F',      'student23@example.com','9100000023',@pass_hash,'RIVERSIDE ENGINEERING COLLEGE','COMPUTER SCIENCE AND ENGINEERING','MTECH','II','24MCS07',NULL,1,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 3 DAY)),
  ('ESEC0024','ABINAYA C',      'student24@example.com','9100000024',@pass_hash,'SUNRISE INSTITUTE OF TECHNOLOGY','COMPUTER SCIENCE AND ENGINEERING','BE','II','23CS060','482913',0,'ONLINE','NOTPAID',DATE_SUB(@symp_date, INTERVAL 2 DAY)),
  ('ESEC0025','BALAJI N',       'student25@example.com','9100000025',@pass_hash,'HILLTOP INSTITUTE OF TECHNOLOGY','MECHANICAL ENGINEERING','BE','IV','21ME041',NULL,0,'ONSPOT','NOTPAID',DATE_SUB(@symp_date, INTERVAL 1 DAY));

-- ---- event registrations (DEP is always 'CSE' - mirrors user/eventReg.php) ---
INSERT INTO `user_reg_event` (`SYMPID`, `EVENT`, `DEP`, `ATTENDANCE`) VALUES
  ('ESEC0001','PAPER PRESENTATION','CSE','PRESENT'),
  ('ESEC0002','PAPER PRESENTATION','CSE','PRESENT'),
  ('ESEC0003','PAPER PRESENTATION','CSE','PRESENT'),
  ('ESEC0005','PAPER PRESENTATION','CSE','PRESENT'),
  ('ESEC0006','PAPER PRESENTATION','CSE','PRESENT'),
  ('ESEC0009','PAPER PRESENTATION','CSE','ABSENT'),
  ('ESEC0001','CODE DEBUGGING','CSE','PRESENT'),
  ('ESEC0004','CODE DEBUGGING','CSE','PRESENT'),
  ('ESEC0010','CODE DEBUGGING','CSE','PRESENT'),
  ('ESEC0011','CODE DEBUGGING','CSE','PRESENT'),
  ('ESEC0014','CODE DEBUGGING','CSE','ABSENT'),
  ('ESEC0017','CODE DEBUGGING','CSE','PRESENT'),
  ('ESEC0020','CODE DEBUGGING','CSE','PRESENT'),
  ('ESEC0003','PROJECT EXPO','CSE','PRESENT'),
  ('ESEC0007','PROJECT EXPO','CSE','PRESENT'),
  ('ESEC0008','PROJECT EXPO','CSE','PRESENT'),
  ('ESEC0015','PROJECT EXPO','CSE','PRESENT'),
  ('ESEC0016','PROJECT EXPO','CSE','ABSENT'),
  ('ESEC0004','TECHNICAL QUIZ','CSE','PRESENT'),
  ('ESEC0011','TECHNICAL QUIZ','CSE','PRESENT'),
  ('ESEC0013','TECHNICAL QUIZ','CSE','PRESENT'),
  ('ESEC0018','TECHNICAL QUIZ','CSE','PRESENT'),
  ('ESEC0022','TECHNICAL QUIZ','CSE','PRESENT'),
  ('ESEC0002','WEB DESIGN','CSE','PRESENT'),
  ('ESEC0013','WEB DESIGN','CSE','PRESENT'),
  ('ESEC0019','WEB DESIGN','CSE','PRESENT'),
  ('ESEC0023','WEB DESIGN','CSE','PRESENT'),
  ('ESEC0006','CONNEXIONS','CSE','PRESENT'),
  ('ESEC0010','CONNEXIONS','CSE','PRESENT'),
  ('ESEC0012','CONNEXIONS','CSE','PRESENT'),
  ('ESEC0021','CONNEXIONS','CSE','ABSENT'),
  ('ESEC0005','TREASURE HUNT','CSE','PRESENT'),
  ('ESEC0007','TREASURE HUNT','CSE','PRESENT'),
  ('ESEC0012','TREASURE HUNT','CSE','PRESENT'),
  ('ESEC0016','TREASURE HUNT','CSE','PRESENT'),
  ('ESEC0019','TREASURE HUNT','CSE','PRESENT'),
  ('ESEC0008','PHOTOGRAPHY','CSE','PRESENT'),
  ('ESEC0015','PHOTOGRAPHY','CSE','PRESENT'),
  ('ESEC0020','PHOTOGRAPHY','CSE','PRESENT'),
  ('ESEC0022','PHOTOGRAPHY','CSE','PRESENT'),
  ('ESEC0014','E-SPORTS','CSE','PRESENT'),
  ('ESEC0018','E-SPORTS','CSE','PRESENT');

-- ---- paper-presentation uploads (SYMPID left NULL exactly as uploadFile.php does) --
-- The referenced files are NOT shipped in ppt/; downloads of these rows will 404.
INSERT INTO `ppt_files` (`SYMPID`, `TL`, `TEAM_2`, `TEAM_3`, `TOPIC`, `ABSTRACT`, `FILENAME`, `PATH`, `RESULT`) VALUES
  (NULL, 'ESEC0001', 'ESEC0002', 'ESEC0003', 'EDGE AI FOR CROP DISEASE DETECTION',
   'A lightweight CNN deployed on a low-cost microcontroller identifies leaf diseases in the field without internet access.',
   'ESEC0001.pptx', '../ppt/', NULL),
  (NULL, 'ESEC0005', 'ESEC0006', '', 'BLOCKCHAIN BASED ACADEMIC CREDENTIAL VERIFICATION',
   'A permissioned ledger lets universities issue tamper-proof certificates that employers can verify instantly.',
   'ESEC0005.pdf', '../ppt/', 'SELECTED'),
  (NULL, 'ESEC0009', '', '', 'FEDERATED LEARNING FOR PRIVACY-PRESERVING HEALTHCARE',
   'Hospitals collaboratively train a diagnostic model without sharing raw patient records.',
   'ESEC0009.pptx', '../ppt/', 'REJECTED');

-- ---- feedback (RATING = average of the form's rate-N fields) -----------------
INSERT INTO `feedback` (`SYMPID`, `EVENT`, `DEP`, `RATING`) VALUES
  ('ESEC0001','CODE DEBUGGING','CSE',5),
  ('ESEC0004','CODE DEBUGGING','CSE',4),
  ('ESEC0011','CODE DEBUGGING','CSE',4),
  ('ESEC0003','PROJECT EXPO','AI&DS',5),
  ('ESEC0007','PROJECT EXPO','AI&DS',3),
  ('ESEC0004','TECHNICAL QUIZ','IT',4),
  ('ESEC0013','TECHNICAL QUIZ','IT',5),
  ('ESEC0006','CONNEXIONS','AI&DS',3),
  ('ESEC0005','TREASURE HUNT','CSE',5),
  ('ESEC0012','TREASURE HUNT','CSE',4);
