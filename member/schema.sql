CREATE TABLE members (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_no   VARCHAR(20)  NOT NULL UNIQUE,
  name        VARCHAR(120) NOT NULL,
  email       VARCHAR(190) NOT NULL UNIQUE,
  designation VARCHAR(120) NOT NULL DEFAULT '',
  posting     VARCHAR(120) NOT NULL DEFAULT '',
  role        ENUM('member','treasurer','general_secretary','president') NOT NULL DEFAULT 'member',
  status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4;

-- One row for every code asked for. Unregistered addresses get a row too (member_id empty, nothing emailed),
-- so the website behaves the same and does not reveal who is a member.
CREATE TABLE login_codes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(190) NOT NULL,
  member_id  INT UNSIGNED NULL,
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
