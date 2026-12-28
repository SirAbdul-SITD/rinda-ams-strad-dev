<?php
/**
 * The tables of the student portal, online tests, clubs, elections and library.
 * All of them are new: nothing here changes a table the school already uses.
 * The same text is in "new database/migrations_cleanup.sql"; keep the two in step.
 * Moments used to time a test are kept as seconds (INT), so the server's time zone never matters.
 */
return [
    // Sign-in of a student: admission number + PIN. A pupil without a row here cannot sign in.
    'student_accounts' => "CREATE TABLE IF NOT EXISTS student_accounts (
  student_id INT NOT NULL PRIMARY KEY,
  pin_hash VARCHAR(255) NOT NULL,
  must_change TINYINT(1) NOT NULL DEFAULT 1,
  blocked TINYINT(1) NOT NULL DEFAULT 0,
  set_by VARCHAR(150) NOT NULL DEFAULT '',
  set_at DATETIME NOT NULL,
  last_login DATETIME NULL,
  KEY idx_last_login (last_login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // Messages between a student and a teacher. The school can read all of them.
    'student_messages' => "CREATE TABLE IF NOT EXISTS student_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  staff_id INT NOT NULL,
  from_student TINYINT(1) NOT NULL DEFAULT 0,
  sender_name VARCHAR(150) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  batch VARCHAR(20) NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY idx_student (student_id, staff_id, id),
  KEY idx_staff (staff_id, from_student, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // Online tests. kind: test | practice. status: draft | open | closed.
    'cbt_tests' => "CREATE TABLE IF NOT EXISTS cbt_tests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'test',
  class_id INT NOT NULL,
  subject_id INT NOT NULL,
  teacher_id INT NULL,
  instructions TEXT NULL,
  minutes INT NOT NULL DEFAULT 30,
  opens_at INT NULL,
  closes_at INT NULL,
  shuffle_questions TINYINT(1) NOT NULL DEFAULT 1,
  shuffle_options TINYINT(1) NOT NULL DEFAULT 1,
  show_answers TINYINT(1) NOT NULL DEFAULT 1,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  released_at DATETIME NULL,
  ca_assessment_id INT NULL,
  session VARCHAR(16) NULL,
  term INT NULL,
  created_by VARCHAR(150) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_class (class_id, status),
  KEY idx_teacher (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // type: single | multi | truefalse | blank | written. options and answer are JSON. approved 0 = an AI draft the teacher has not checked.
    'cbt_questions' => "CREATE TABLE IF NOT EXISTS cbt_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  test_id INT NOT NULL,
  position INT NOT NULL DEFAULT 0,
  type VARCHAR(12) NOT NULL DEFAULT 'single',
  body TEXT NOT NULL,
  image VARCHAR(255) NULL,
  options TEXT NULL,
  answer TEXT NULL,
  explanation TEXT NULL,
  marks DECIMAL(6,2) NOT NULL DEFAULT 1,
  approved TINYINT(1) NOT NULL DEFAULT 1,
  source VARCHAR(10) NOT NULL DEFAULT 'teacher',
  created_at DATETIME NOT NULL,
  KEY idx_test (test_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // One student taking one test. ends_at is fixed at the start (the teacher may add minutes). how: student | time | teacher.
    'cbt_attempts' => "CREATE TABLE IF NOT EXISTS cbt_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  test_id INT NOT NULL,
  student_id INT NOT NULL,
  number INT NOT NULL DEFAULT 1,
  started_at INT NOT NULL,
  ends_at INT NOT NULL,
  submitted_at INT NULL,
  how VARCHAR(10) NULL,
  layout MEDIUMTEXT NOT NULL,
  again TINYINT(1) NOT NULL DEFAULT 0,
  left_page INT NOT NULL DEFAULT 0,
  score DECIMAL(8,2) NULL,
  max_score DECIMAL(8,2) NULL,
  to_mark INT NOT NULL DEFAULT 0,
  checked_at DATETIME NULL,
  checked_by VARCHAR(150) NULL,
  UNIQUE KEY uq_attempt (test_id, student_id, number),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // answer: single and multi keep the numbers of the chosen options as JSON ([0,2]). by_teacher 1 = the marks were given by the teacher.
    'cbt_answers' => "CREATE TABLE IF NOT EXISTS cbt_answers (
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  answer TEXT NULL,
  marks DECIMAL(6,2) NULL,
  by_teacher TINYINT(1) NOT NULL DEFAULT 0,
  comment VARCHAR(500) NULL,
  saved_at INT NOT NULL,
  PRIMARY KEY (attempt_id, question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // Exam practice (WAEC, NECO, JAMB and BECE style): one row for each finished round.
    'practice_rounds' => "CREATE TABLE IF NOT EXISTS practice_rounds (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  exam VARCHAR(20) NOT NULL,
  subject VARCHAR(60) NOT NULL,
  topic VARCHAR(120) NULL,
  questions TEXT NOT NULL,
  answers TEXT NULL,
  score INT NULL,
  total INT NOT NULL,
  started_at INT NOT NULL,
  ends_at INT NULL,
  finished_at INT NULL,
  KEY idx_student (student_id, finished_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    'student_badges' => "CREATE TABLE IF NOT EXISTS student_badges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  badge VARCHAR(30) NOT NULL,
  period VARCHAR(30) NOT NULL DEFAULT '',
  earned_at DATETIME NOT NULL,
  UNIQUE KEY uq_badge (student_id, badge, period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    'clubs' => "CREATE TABLE IF NOT EXISTS clubs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  about TEXT NULL,
  meets VARCHAR(150) NULL,
  place VARCHAR(120) NULL,
  icon VARCHAR(30) NOT NULL DEFAULT 'star',
  teacher_id INT NULL,
  classes TEXT NULL,
  places INT NULL,
  joining TINYINT(1) NOT NULL DEFAULT 1,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // status: asked | member | declined | left
    'club_members' => "CREATE TABLE IF NOT EXISTS club_members (
  id INT AUTO_INCREMENT PRIMARY KEY,
  club_id INT NOT NULL,
  student_id INT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'asked',
  role VARCHAR(60) NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_member (club_id, student_id),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // Prefect elections. status: draft | open | closed | published. classes is JSON (null = every class with the portal).
    'elections' => "CREATE TABLE IF NOT EXISTS elections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  about TEXT NULL,
  classes TEXT NULL,
  opens_at INT NULL,
  closes_at INT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    'election_posts' => "CREATE TABLE IF NOT EXISTS election_posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  election_id INT NOT NULL,
  title VARCHAR(120) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  KEY idx_election (election_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // votes is a plain count: who voted for whom is never stored.
    'election_candidates' => "CREATE TABLE IF NOT EXISTS election_candidates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  student_id INT NOT NULL,
  motto VARCHAR(300) NULL,
  votes INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_candidate (post_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // That a student has voted (not for whom, and not when).
    'election_voters' => "CREATE TABLE IF NOT EXISTS election_voters (
  election_id INT NOT NULL,
  student_id INT NOT NULL,
  PRIMARY KEY (election_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    'library_books' => "CREATE TABLE IF NOT EXISTS library_books (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  author VARCHAR(200) NULL,
  category VARCHAR(80) NULL,
  isbn VARCHAR(20) NULL,
  shelf VARCHAR(40) NULL,
  about TEXT NULL,
  copies INT NOT NULL DEFAULT 1,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  KEY idx_title (title(60))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    // status: asked | out | returned | cancelled
    'library_loans' => "CREATE TABLE IF NOT EXISTS library_loans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  student_id INT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'asked',
  asked_at DATETIME NULL,
  borrowed_on DATE NULL,
  due_on DATE NULL,
  returned_on DATE NULL,
  handled_by VARCHAR(150) NULL,
  KEY idx_book (book_id, status),
  KEY idx_student (student_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
];
