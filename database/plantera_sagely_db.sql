-- Plantera Sagely: Personal Academic Planner Mahasiswa
-- Kelompok 7 - Pilkom 3C
-- Urutan pembuatan: dari users sampai cv_skills

CREATE DATABASE IF NOT EXISTS plantera_sagely
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE plantera_sagely;

-- 1. USERS
CREATE TABLE users (
  id_user     INT AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(100) NOT NULL,
  email       VARCHAR(100) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,           -- simpan hasil password_hash(), bukan teks asli
  role        ENUM('mahasiswa','admin') NOT NULL DEFAULT 'mahasiswa',
  ipk         DECIMAL(3,2) DEFAULT NULL,
  npm         VARCHAR(30) DEFAULT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. SEMESTERS (user 1 : N semesters)
CREATE TABLE semesters (
  id_semester     INT AUTO_INCREMENT PRIMARY KEY,
  id_user         INT NOT NULL,
  tahun_ajaran    VARCHAR(9) NOT NULL,         
  semester_ke     TINYINT NOT NULL,
  tanggal_mulai   DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  FOREIGN KEY (id_user) REFERENCES users(id_user)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. COURSES (semester 1 : N courses)
CREATE TABLE courses (
  id_course        INT AUTO_INCREMENT PRIMARY KEY,
  id_semester      INT NOT NULL,
  nama_mata_kuliah VARCHAR(150) NOT NULL,
  sks              TINYINT NOT NULL,
  dosen            VARCHAR(100),
  FOREIGN KEY (id_semester) REFERENCES semesters(id_semester)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. ROOMS
CREATE TABLE rooms (
  id_room       INT AUTO_INCREMENT PRIMARY KEY,
  nama_ruangan  VARCHAR(50) NOT NULL,
  gedung        VARCHAR(50)
) ENGINE=InnoDB;

-- 5. COURSES_SCHEDULES (course 1 : N schedules, room 1 : N schedules)
CREATE TABLE courses_schedules (
  id_schedule  INT AUTO_INCREMENT PRIMARY KEY,
  id_course    INT NOT NULL,
  id_room      INT NULL,
  hari         ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  jam_mulai    TIME NOT NULL,
  jam_selesai  TIME NOT NULL,
  FOREIGN KEY (id_course) REFERENCES courses(id_course)
    ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (id_room) REFERENCES rooms(id_room)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. MATERIALS (course 1 : N materials)
CREATE TABLE materials (
  id_material  INT AUTO_INCREMENT PRIMARY KEY,
  id_course    INT NOT NULL,
  judul        VARCHAR(150) NOT NULL,
  tipe         ENUM('pdf','ppt','doc','video','link','lainnya') NOT NULL DEFAULT 'pdf',
  file_url     VARCHAR(255),
  FOREIGN KEY (id_course) REFERENCES courses(id_course)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. ASSIGNMENTS (course 1 : N assignments)
CREATE TABLE assignments (
  id_assignment INT AUTO_INCREMENT PRIMARY KEY,
  id_course     INT NOT NULL,
  judul         VARCHAR(150) NOT NULL,
  deskripsi     TEXT,
  deadline      DATETIME NOT NULL,
  status        ENUM('belum','dikerjakan','selesai') NOT NULL DEFAULT 'belum',
  FOREIGN KEY (id_course) REFERENCES courses(id_course)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 8. ASSIGNMENTS_STATUS_HISTORY (assignment 1 : N history)
CREATE TABLE assignments_status_history (
  id_status     INT AUTO_INCREMENT PRIMARY KEY,
  id_assignment INT NOT NULL,
  status        ENUM('belum','dikerjakan','selesai') NOT NULL,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_assignment) REFERENCES assignments(id_assignment)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 9. STUDY_GOALS (user 1 : N goals)
CREATE TABLE study_goals (
  id_goal    INT AUTO_INCREMENT PRIMARY KEY,
  id_user    INT NOT NULL,
  target     VARCHAR(255) NOT NULL,
  deadline   DATE,
  status     ENUM('berjalan','tercapai','dibatalkan') NOT NULL DEFAULT 'berjalan',
  FOREIGN KEY (id_user) REFERENCES users(id_user)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 10. STUDY_SESSIONS (goal 1 : N sessions)
CREATE TABLE study_sessions (
  id_session  INT AUTO_INCREMENT PRIMARY KEY,
  id_goal     INT NOT NULL,
  tanggal     DATE NOT NULL,
  durasi      INT NOT NULL,                    
  catatan     TEXT,
  FOREIGN KEY (id_goal) REFERENCES study_goals(id_goal)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;


-- 11. CVS (user 1 : N cv)
--    Menyimpan judul, template, ringkasan, dan data kontak per CV
CREATE TABLE cvs (
  id_cv       INT AUTO_INCREMENT PRIMARY KEY,
  id_user     INT NOT NULL,
  judul_cv    VARCHAR(100) NOT NULL,
  template    ENUM('classic','modern','minimal') NOT NULL DEFAULT 'classic',
  ringkasan   TEXT,
  no_telepon  VARCHAR(20),
  kota        VARCHAR(80),
  linkedin    VARCHAR(255),
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_user) REFERENCES users(id_user)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 12. CV_EDUCATIONS (cv 1 : N pendidikan)
CREATE TABLE cv_educations (
  id_education   INT AUTO_INCREMENT PRIMARY KEY,
  id_cv          INT NOT NULL,
  institusi      VARCHAR(150) NOT NULL,
  jurusan        VARCHAR(100),
  tahun_mulai    YEAR,
  tahun_selesai  YEAR,                         -- kosongkan (NULL) jika masih berjalan
  FOREIGN KEY (id_cv) REFERENCES cvs(id_cv)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 13. CV_EXPERIENCES (cv 1 : N pengalaman)
CREATE TABLE cv_experiences (
  id_experience    INT AUTO_INCREMENT PRIMARY KEY,
  id_cv            INT NOT NULL,
  jenis            ENUM('organisasi','magang','proyek','kepanitiaan','lainnya') NOT NULL,
  judul            VARCHAR(150) NOT NULL,
  deskripsi        TEXT,
  tanggal_mulai    DATE,
  tanggal_selesai  DATE,                       -- NULL jika masih berjalan
  FOREIGN KEY (id_cv) REFERENCES cvs(id_cv)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 14. CV_SKILLS (cv 1 : N skill)
CREATE TABLE cv_skills (
  id_skill    INT AUTO_INCREMENT PRIMARY KEY,
  id_cv       INT NOT NULL,
  nama_skill  VARCHAR(80) NOT NULL,
  level       ENUM('pemula','menengah','mahir') NOT NULL DEFAULT 'menengah',
  FOREIGN KEY (id_cv) REFERENCES cvs(id_cv)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
