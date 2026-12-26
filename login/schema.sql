CREATE TABLE members (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_no   VARCHAR(20)  NOT NULL UNIQUE,
  name        VARCHAR(120) NOT NULL,
  email       VARCHAR(190) NOT NULL UNIQUE,
  designation VARCHAR(120) NOT NULL DEFAULT '',
  posting     VARCHAR(120) NOT NULL DEFAULT '',
  role        ENUM('member','treasurer','general_secretary','president') NOT NULL DEFAULT 'member',
  -- Makes someone a core member, who can read grievances. The Treasurer, General Secretary and President always are.
  council     ENUM('none','office_bearer','executive','cadre') NOT NULL DEFAULT 'none',
  status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4;

-- One row for every code asked for. An address that cannot use its code gets a row too (usable = 0, no code emailed),
-- so the website behaves the same and does not reveal who is a member.
CREATE TABLE login_codes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(190) NOT NULL,
  purpose    ENUM('login','apply') NOT NULL,
  member_id  INT UNSIGNED NULL,
  usable     TINYINT(1)   NOT NULL,
  code_hash  CHAR(64)     NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  KEY (email, created_at),
  KEY (ip, created_at),
  FOREIGN KEY (member_id) REFERENCES members (id) ON DELETE CASCADE
) DEFAULT CHARSET=utf8mb4;

-- One application for each email address. The applicant can change it only while it is returned.
CREATE TABLE applications (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email             VARCHAR(190) NOT NULL UNIQUE,
  name              VARCHAR(120) NOT NULL,
  joined_on         DATE         NOT NULL,
  first_post        VARCHAR(200) NOT NULL,
  cadre_on          DATE         NOT NULL,
  cadre_posting     VARCHAR(200) NOT NULL,
  posting           VARCHAR(120) NOT NULL,
  designation       VARCHAR(120) NOT NULL,
  mobile            VARCHAR(15)  NOT NULL,
  address           VARCHAR(500) NOT NULL,
  interests         TEXT         NOT NULL,
  introduction      TEXT         NOT NULL,
  payment_ref       VARCHAR(40)  NOT NULL,
  payment_on        DATE         NOT NULL,
  id_card           VARCHAR(40)  NOT NULL,
  photo             VARCHAR(40)  NOT NULL,
  status            ENUM('submitted','returned','approved','rejected') NOT NULL DEFAULT 'submitted',
  payment_confirmed TINYINT(1)   NOT NULL DEFAULT 0,
  KEY (status, payment_confirmed),
  KEY (payment_ref)
) DEFAULT CHARSET=utf8mb4;

-- Who did what, and when. member_id is empty when the applicant did it.
CREATE TABLE application_log (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id INT UNSIGNED NOT NULL,
  member_id      INT UNSIGNED NULL,
  action         ENUM('submitted','payment_confirmed','returned','approved','rejected') NOT NULL,
  note           VARCHAR(500) NOT NULL DEFAULT '',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE,
  FOREIGN KEY (member_id) REFERENCES members (id)
) DEFAULT CHARSET=utf8mb4;

-- Grievances and suggestions. Only the sender and the core members can open one.
CREATE TABLE grievances (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id  INT UNSIGNED NOT NULL,
  kind       ENUM('grievance','suggestion') NOT NULL,
  topic      VARCHAR(40)  NOT NULL,
  subject    VARCHAR(150) NOT NULL,
  status     ENUM('received','in_progress','closed') NOT NULL DEFAULT 'received',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (status),
  FOREIGN KEY (member_id) REFERENCES members (id)
) DEFAULT CHARSET=utf8mb4;

-- The first message, every reply, and every change of status.
CREATE TABLE grievance_messages (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  grievance_id INT UNSIGNED NOT NULL,
  member_id    INT UNSIGNED NOT NULL,
  author       ENUM('sender','member','treasurer','general_secretary','president') NOT NULL,
  body         TEXT NOT NULL,
  new_status   ENUM('received','in_progress','closed') NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (member_id, created_at),
  FOREIGN KEY (grievance_id) REFERENCES grievances (id) ON DELETE CASCADE,
  FOREIGN KEY (member_id) REFERENCES members (id)
) DEFAULT CHARSET=utf8mb4;

-- Seniority lists and meeting minutes. Members read; the President and General Secretary add, correct and remove.
-- When one is removed its file is deleted, but the row stays to show who removed it.
CREATE TABLE documents (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind       ENUM('seniority','minutes') NOT NULL,
  title      VARCHAR(150) NOT NULL,
  dated      DATE         NOT NULL,
  file       VARCHAR(40)  NOT NULL,
  size       INT UNSIGNED NOT NULL,
  removed    TINYINT(1)   NOT NULL DEFAULT 0,
  changed_by INT UNSIGNED NOT NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY (kind, removed, dated),
  FOREIGN KEY (changed_by) REFERENCES members (id)
) DEFAULT CHARSET=utf8mb4;

-- Every change an administrator makes to a member, kept for good.
CREATE TABLE member_log (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id  INT UNSIGNED NOT NULL,
  changed_by INT UNSIGNED NOT NULL,
  what       ENUM('added','member_no','name','email','designation','posting','position','removed','restored') NOT NULL,
  old_value  VARCHAR(190) NOT NULL DEFAULT '',
  new_value  VARCHAR(190) NOT NULL DEFAULT '',
  note       VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (member_id) REFERENCES members (id),
  FOREIGN KEY (changed_by) REFERENCES members (id)
) DEFAULT CHARSET=utf8mb4;
