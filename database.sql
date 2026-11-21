-- ElecVote database
-- Run this once on a fresh server (phpMyAdmin Import tab, or MySQL Workbench: open the file and run all).
-- It does not drop anything. To start over, drop the elecvote_db database first, then run it again.

CREATE DATABASE IF NOT EXISTS elecvote_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE elecvote_db;

-- =========================================================
-- Accounts and security
-- =========================================================

-- users: the ID number is made by the server (YYYY-NNNN)
CREATE TABLE users (
  id_number          VARCHAR(9)   NOT NULL,
  first_name         VARCHAR(50)  NOT NULL,
  middle_name        VARCHAR(50)  NULL,
  family_name        VARCHAR(50)  NOT NULL,
  name_extension     VARCHAR(10)  NULL,
  birthdate          DATE         NOT NULL,
  address_street     VARCHAR(100) NOT NULL,
  address_barangay   VARCHAR(50)  NOT NULL,
  address_municipality VARCHAR(50) NOT NULL,
  address_province   VARCHAR(50)  NOT NULL,
  address_country    VARCHAR(50)  NOT NULL,
  address_zip        CHAR(4)      NOT NULL,
  email              VARCHAR(100) NOT NULL,
  username           VARCHAR(20)  NOT NULL,
  password_hash      VARCHAR(255) NOT NULL,
  sex                ENUM('Male','Female') NOT NULL,
  civil_status       ENUM('Single','Married','Widowed','Separated') NOT NULL,
  occupation         VARCHAR(40)  NOT NULL,
  contact_number_enc VARCHAR(255) NULL,  -- AES-256, test accounts have none
  role               ENUM('super_admin','admin','voter') NOT NULL DEFAULT 'voter',
  photo              VARCHAR(255) NULL,
  status             ENUM('active','inactive') NOT NULL DEFAULT 'active',
  email_verified     TINYINT(1)   NOT NULL DEFAULT 0,
  privacy_consent_at DATETIME     NOT NULL,
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_number),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_role (role)
) ENGINE=InnoDB;

-- the 3 security questions each user picked (answers are hashed)
CREATE TABLE user_answers (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_number   VARCHAR(9)   NOT NULL,
  question_no TINYINT UNSIGNED NOT NULL,
  answer_hash VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_answers_user_question (id_number, question_no),
  CONSTRAINT chk_answers_question CHECK (question_no BETWEEN 1 AND 8),
  CONSTRAINT fk_answers_user FOREIGN KEY (id_number)
    REFERENCES users (id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- last 3 password hashes, so old passwords can't be reused
CREATE TABLE password_history (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_number     VARCHAR(9)   NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pwhist_user (id_number, created_at),
  CONSTRAINT fk_pwhist_user FOREIGN KEY (id_number)
    REFERENCES users (id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- OTP codes (stored hashed)
CREATE TABLE otps (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_number  VARCHAR(9)   NOT NULL,
  purpose    ENUM('register','login','reset') NOT NULL,
  otp_hash   VARCHAR(255) NOT NULL,
  expires_at DATETIME     NOT NULL,
  attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status     ENUM('active','used','cancelled') NOT NULL DEFAULT 'active',
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_otps_lookup (id_number, purpose, status),
  CONSTRAINT fk_otps_user FOREIGN KEY (id_number)
    REFERENCES users (id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- lockout is kept by the username typed, so fake usernames act the same as real ones
CREATE TABLE login_attempts (
  username_key VARCHAR(100) NOT NULL,
  failed_count INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME     NULL,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (username_key)
) ENGINE=InnoDB;

CREATE TABLE ip_blocks (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip_address    VARCHAR(45)  NOT NULL,
  blocked_until DATETIME     NOT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ipblocks_ip (ip_address, blocked_until)
) ENGINE=InnoDB;

-- activity_log is append-only (see the app account at the bottom)
-- no foreign key on purpose, so the log stays even if a user is removed
CREATE TABLE activity_log (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_type     VARCHAR(40)  NOT NULL,
  username_typed VARCHAR(100) NULL,
  user_id        VARCHAR(9)   NULL,
  ip_address     VARCHAR(45)  NOT NULL,
  user_agent     VARCHAR(255) NULL,
  details        VARCHAR(500) NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_created (created_at),
  KEY idx_log_event (event_type, created_at),
  KEY idx_log_ip (ip_address, created_at),
  KEY idx_log_username (username_typed, created_at)
) ENGINE=InnoDB;

-- flags written by scripts/monitor.php, one per pattern, target and day
CREATE TABLE security_flags (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pattern    VARCHAR(40)  NOT NULL,
  target     VARCHAR(100) NOT NULL,
  severity   ENUM('high','medium') NOT NULL,
  details    VARCHAR(255) NULL,
  flag_date  DATE         NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_flags_day (pattern, target, flag_date)
) ENGINE=InnoDB;

-- =========================================================
-- Organizations and membership
-- =========================================================

CREATE TABLE organizations (
  id                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name                      VARCHAR(100) NOT NULL,
  description               TEXT         NULL,
  logo                      VARCHAR(255) NULL,
  status                    ENUM('active','inactive') NOT NULL DEFAULT 'active',
  registration_instructions TEXT         NULL,
  require_documents         TINYINT(1)   NOT NULL DEFAULT 0,
  created_at                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_org_name (name)
) ENGINE=InnoDB;

CREATE TABLE organization_admins (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  organization_id INT UNSIGNED NOT NULL,
  user_id         VARCHAR(9)   NOT NULL,
  assigned_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orgadmin (organization_id, user_id),
  CONSTRAINT fk_orgadmin_org FOREIGN KEY (organization_id)
    REFERENCES organizations (id) ON DELETE CASCADE,
  CONSTRAINT fk_orgadmin_user FOREIGN KEY (user_id)
    REFERENCES users (id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- member fields: max 3 per organization (sort_order is 1 to 3 and unique)
CREATE TABLE organization_fields (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  organization_id INT UNSIGNED NOT NULL,
  field_name      VARCHAR(50)  NOT NULL,
  field_values    TEXT         NOT NULL,  -- 2 to 20 values, one per line
  sort_order      TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_field_name (organization_id, field_name),
  UNIQUE KEY uq_field_order (organization_id, sort_order),
  CONSTRAINT chk_field_order CHECK (sort_order BETWEEN 1 AND 3),
  CONSTRAINT fk_fields_org FOREIGN KEY (organization_id)
    REFERENCES organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE memberships (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id             VARCHAR(9)   NOT NULL,
  organization_id     INT UNSIGNED NOT NULL,
  member_id           VARCHAR(30)  NOT NULL,
  identification_file VARCHAR(255) NULL,
  status              ENUM('pending','approved','rejected','cancelled','left','removed') NOT NULL DEFAULT 'pending',
  applied_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at          DATETIME     NULL,
  decided_by          VARCHAR(9)   NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_membership (user_id, organization_id),
  KEY idx_membership_org (organization_id, status),
  CONSTRAINT fk_member_user FOREIGN KEY (user_id)
    REFERENCES users (id_number) ON DELETE CASCADE,
  CONSTRAINT fk_member_org FOREIGN KEY (organization_id)
    REFERENCES organizations (id),
  CONSTRAINT fk_member_decider FOREIGN KEY (decided_by)
    REFERENCES users (id_number) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE membership_values (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  membership_id INT UNSIGNED NOT NULL,
  field_id      INT UNSIGNED NOT NULL,
  value         VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_member_field (membership_id, field_id),
  CONSTRAINT fk_mvalues_member FOREIGN KEY (membership_id)
    REFERENCES memberships (id) ON DELETE CASCADE,
  CONSTRAINT fk_mvalues_field FOREIGN KEY (field_id)
    REFERENCES organization_fields (id)
) ENGINE=InnoDB;

CREATE TABLE membership_documents (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  membership_id INT UNSIGNED NOT NULL,
  file_path     VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  uploaded_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_mdocs_member FOREIGN KEY (membership_id)
    REFERENCES memberships (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- Elections and voting
-- =========================================================

CREATE TABLE elections (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  organization_id   INT UNSIGNED NOT NULL,
  name              VARCHAR(150) NOT NULL,
  description       TEXT         NULL,
  start_at          DATETIME     NOT NULL,
  end_at            DATETIME     NOT NULL,
  status            ENUM('draft','open','closed') NOT NULL DEFAULT 'draft',
  results_published TINYINT(1)   NOT NULL DEFAULT 0,
  limit_field_id    INT UNSIGNED NULL,
  limit_value       VARCHAR(100) NULL,
  created_by        VARCHAR(9)   NULL,
  created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_elections_org (organization_id, status),
  CONSTRAINT chk_election_dates CHECK (end_at > start_at),
  CONSTRAINT fk_elections_org FOREIGN KEY (organization_id)
    REFERENCES organizations (id),
  CONSTRAINT fk_elections_field FOREIGN KEY (limit_field_id)
    REFERENCES organization_fields (id) ON DELETE SET NULL,
  CONSTRAINT fk_elections_creator FOREIGN KEY (created_by)
    REFERENCES users (id_number) ON DELETE SET NULL
) ENGINE=InnoDB;

-- the extra unique keys let votes check that the candidate, position and election match
CREATE TABLE positions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  name        VARCHAR(100) NOT NULL,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_position_election (id, election_id),
  CONSTRAINT fk_positions_election FOREIGN KEY (election_id)
    REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE candidates (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  position_id  INT UNSIGNED NOT NULL,
  name         VARCHAR(100) NOT NULL,
  photo        VARCHAR(255) NULL,
  biography    TEXT         NULL,
  platform     TEXT         NULL,
  achievements TEXT         NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_candidate_position (id, position_id),
  CONSTRAINT fk_candidates_position FOREIGN KEY (position_id)
    REFERENCES positions (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- who voted (and the receipt), never what they voted for
CREATE TABLE voter_participation (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  user_id     VARCHAR(9)   NOT NULL,
  receipt_ref VARCHAR(20)  NOT NULL,
  voted_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_one_vote (election_id, user_id),
  UNIQUE KEY uq_receipt (receipt_ref),
  CONSTRAINT fk_part_election FOREIGN KEY (election_id)
    REFERENCES elections (id),
  CONSTRAINT fk_part_user FOREIGN KEY (user_id)
    REFERENCES users (id_number)
) ENGINE=InnoDB;

-- votes has no user column on purpose (secret ballot)
CREATE TABLE votes (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id  INT UNSIGNED NOT NULL,
  position_id  INT UNSIGNED NOT NULL,
  candidate_id INT UNSIGNED NOT NULL,
  cast_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_votes_tally (election_id, position_id, candidate_id),
  CONSTRAINT fk_votes_position FOREIGN KEY (position_id, election_id)
    REFERENCES positions (id, election_id),
  CONSTRAINT fk_votes_candidate FOREIGN KEY (candidate_id, position_id)
    REFERENCES candidates (id, position_id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    VARCHAR(9)   NOT NULL,
  type       ENUM('new_application','application_result') NOT NULL,
  message    VARCHAR(255) NOT NULL,
  link       VARCHAR(255) NULL,
  is_read    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, is_read, created_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id)
    REFERENCES users (id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- Views (the joins the pages use)
-- No view joins votes to users or voter_participation, so the ballot stays secret.
-- =========================================================

-- applications with the voter and organization details (Admin lists, voter's organizations)
CREATE VIEW v_member_applications AS
SELECT m.id AS membership_id, m.organization_id, o.name AS organization_name,
       m.user_id, u.first_name, u.middle_name, u.family_name, u.email,
       m.member_id, m.status, m.applied_at, m.decided_at
FROM memberships m
JOIN users u         ON u.id_number = m.user_id
JOIN organizations o ON o.id = m.organization_id;

-- Admins of each organization (Super Admin Admins page)
CREATE VIEW v_org_admins AS
SELECT oa.organization_id, o.name AS organization_name,
       oa.user_id, u.first_name, u.family_name, u.email,
       u.status AS user_status, oa.assigned_at
FROM organization_admins oa
JOIN organizations o ON o.id = oa.organization_id
JOIN users u         ON u.id_number = oa.user_id;

-- election, positions and candidates together (the ballot)
CREATE VIEW v_ballot AS
SELECT e.id AS election_id, e.organization_id, e.name AS election_name, e.status,
       p.id AS position_id, p.name AS position_name, p.sort_order,
       c.id AS candidate_id, c.name AS candidate_name,
       c.photo, c.biography, c.platform, c.achievements
FROM elections e
JOIN positions p  ON p.election_id = e.id
JOIN candidates c ON c.position_id = p.id;

-- votes per candidate, with 0 for candidates nobody voted for (show only after the election is closed)
CREATE VIEW v_vote_tally AS
SELECT p.election_id, p.id AS position_id, p.name AS position_name,
       c.id AS candidate_id, c.name AS candidate_name,
       COUNT(v.id) AS total_votes
FROM positions p
JOIN candidates c ON c.position_id = p.id
LEFT JOIN votes v ON v.candidate_id = c.id
GROUP BY p.election_id, p.id, p.name, c.id, c.name;

-- voted / not voted for every approved member of the election's organization
CREATE VIEW v_voter_turnout AS
SELECT e.id AS election_id, m.user_id, u.first_name, u.family_name, m.member_id,
       IF(vp.id IS NULL, 'not voted', 'voted') AS vote_status, vp.voted_at
FROM elections e
JOIN memberships m ON m.organization_id = e.organization_id AND m.status = 'approved'
JOIN users u       ON u.id_number = m.user_id
LEFT JOIN voter_participation vp ON vp.election_id = e.id AND vp.user_id = m.user_id;

-- failed log-ins per IP in the last 24 hours, with the blocked flag (Security Monitor)
CREATE VIEW v_failed_ips_24h AS
SELECT l.ip_address, COUNT(DISTINCT l.id) AS failures,
       COALESCE(MAX(b.blocked_until) > NOW(), 0) AS is_blocked
FROM activity_log l
LEFT JOIN ip_blocks b ON b.ip_address = l.ip_address
WHERE l.event_type = 'LOGIN_FAILED' AND l.created_at >= NOW() - INTERVAL 24 HOUR
GROUP BY l.ip_address;

-- =========================================================
-- Test data
-- Super Admin password: Admin@12345
-- Voter passwords: Voter@12345
-- Security answers for all three: Q1 bantay, Q4 maria, Q7 central elementary school
-- Change the emails to inboxes you can open, because OTPs are sent there.
-- =========================================================

INSERT INTO users
  (id_number, first_name, middle_name, family_name, name_extension, birthdate,
   address_street, address_barangay, address_municipality, address_province, address_country, address_zip,
   email, username, password_hash, sex, civil_status, occupation, contact_number_enc,
   role, status, email_verified, privacy_consent_at)
VALUES
('2026-1001', 'Leojnn', NULL, 'Sabayle', NULL, '1990-01-15', 'Purok 1', 'Barangay Sample', 'Sample City', 'Sample Province', 'Philippines', '1000', 'leojnnsabayle07@gmail.com', 'Leojnn Sabayle', '$2y$10$naffkN5f2ZpbrK03Q2XvyumJmOTe2rC1oqYYrFIYkC5XKocjAsTJ6', 'Male', 'Single', 'Administrator', NULL, 'super_admin', 'active', 1, NOW()),
('2026-4821', 'Unn', NULL, 'Sabayle', NULL, '2000-05-20', 'Purok 1', 'Barangay Sample', 'Sample City', 'Sample Province', 'Philippines', '1000', 'leojnnaugustmig.sabayle@csucc.edu.ph', 'Unn Sabayle', '$2y$10$0DhrppT865Wj77iDAJBkl./bgW16a/lYOYeJmTyJHuFzqwn/yaH9.', 'Male', 'Single', 'Student', NULL, 'voter', 'active', 1, NOW()),
('2026-7305', 'Eon', NULL, 'Sabayle', NULL, '1998-11-03', 'Purok 1', 'Barangay Sample', 'Sample City', 'Sample Province', 'Philippines', '1000', 'eon.sab.02@gmail.com', 'Eon Sabayle', '$2y$10$Y5vQtWEyp4Z0.RqtiJ/ogezFCFPmL2JwPufTnO2n75WGoxJMTQ4gq', 'Male', 'Single', 'Teacher', NULL, 'voter', 'active', 1, NOW());

INSERT INTO user_answers (id_number, question_no, answer_hash) VALUES
('2026-1001', 1, '$2y$10$QKqVTkVTq9dCDdlpA2He4OzJix.gYxw/Rq/xiwL1bZ5ulKTbFVfIe'),
('2026-1001', 4, '$2y$10$Aa5Ns.xuw/9gKzGtl5jqFOOPOsIXwYgwNapYjc0NEUo04rRKQwUjq'),
('2026-1001', 7, '$2y$10$cjXLe24n0aV8w7ImiAX60ekJXUZDtOHhBS40yqJ5SRdVvUuqe.57G'),
('2026-4821', 1, '$2y$10$0L39hqReiTTmDZFWftC4eua2POoiefpfOSjanaZ81h3mE1WHrpaqC'),
('2026-4821', 4, '$2y$10$Yx8YU05i6NYUVzuSrgPCeejVoI.OEDxfqywVWPWv5q7JeFBFlFqfC'),
('2026-4821', 7, '$2y$10$GUmmqykzLmrqB4F.Vv8.hOv6BiZP13SH9YPcKE7M5dkJyL7lEAAAe'),
('2026-7305', 1, '$2y$10$ENy.EM6AZJuSzsEOW1e1RudPUp8pL9UcY7w2tOApjxRa4unbB4tuS'),
('2026-7305', 4, '$2y$10$JsSPFxrh373.lwCkomGL0u8C3oiXCbuT2vJGDiL6F2Zd0IoMhGlz6'),
('2026-7305', 7, '$2y$10$fwK6X/oAVGX6dLUagYMQ0eIWPI/GKeFSGE/KLLK1F4POvWw2Ew/36');

INSERT INTO password_history (id_number, password_hash) VALUES
('2026-1001', '$2y$10$naffkN5f2ZpbrK03Q2XvyumJmOTe2rC1oqYYrFIYkC5XKocjAsTJ6'),
('2026-4821', '$2y$10$0DhrppT865Wj77iDAJBkl./bgW16a/lYOYeJmTyJHuFzqwn/yaH9.'),
('2026-7305', '$2y$10$Y5vQtWEyp4Z0.RqtiJ/ogezFCFPmL2JwPufTnO2n75WGoxJMTQ4gq');

-- one sample organization with one member field
INSERT INTO organizations (name, description, status, registration_instructions, require_documents)
VALUES ('Sample Organization', 'A sample organization for testing.', 'active',
        'Enter your member ID and choose your group. Upload a valid ID.', 0);

INSERT INTO organization_fields (organization_id, field_name, field_values, sort_order)
VALUES (1, 'Group', 'Group A\nGroup B\nGroup C', 1);

-- =========================================================
-- App database account
-- The app uses this account, not root. It can only add rows to activity_log.
-- Change the password here and in config.php.
-- =========================================================

CREATE USER IF NOT EXISTS 'elecvote_app'@'localhost' IDENTIFIED BY 'Eon$abayle_070809';

GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.users               TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.user_answers        TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.password_history    TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.otps                TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.login_attempts      TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.ip_blocks           TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT                 ON elecvote_db.activity_log        TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.security_flags      TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.organizations       TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.organization_admins TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.organization_fields TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.memberships         TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.membership_values   TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.membership_documents TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.elections           TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.positions           TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.candidates          TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT                 ON elecvote_db.voter_participation TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT                 ON elecvote_db.votes               TO 'elecvote_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON elecvote_db.notifications       TO 'elecvote_app'@'localhost';
GRANT SELECT ON elecvote_db.v_member_applications TO 'elecvote_app'@'localhost';
GRANT SELECT ON elecvote_db.v_org_admins TO 'elecvote_app'@'localhost';
GRANT SELECT ON elecvote_db.v_ballot TO 'elecvote_app'@'localhost';
GRANT SELECT ON elecvote_db.v_vote_tally TO 'elecvote_app'@'localhost';
GRANT SELECT ON elecvote_db.v_voter_turnout TO 'elecvote_app'@'localhost';
GRANT SELECT ON elecvote_db.v_failed_ips_24h TO 'elecvote_app'@'localhost';
FLUSH PRIVILEGES;
