-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 05, 2026 at 03:29 PM
-- Server version: 8.0.31
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `plantera_sagely`
--

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id_assignment` int NOT NULL,
  `id_course` int NOT NULL,
  `judul` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_general_ci,
  `deadline` datetime NOT NULL,
  `status` enum('belum','dikerjakan','selesai') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'belum'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignments_status_history`
--

CREATE TABLE `assignments_status_history` (
  `id_status` int NOT NULL,
  `id_assignment` int NOT NULL,
  `status` enum('belum','dikerjakan','selesai') COLLATE utf8mb4_general_ci NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id_course` int NOT NULL,
  `id_semester` int NOT NULL,
  `nama_mata_kuliah` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `sks` tinyint NOT NULL,
  `dosen` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `courses_schedules`
--

CREATE TABLE `courses_schedules` (
  `id_schedule` int NOT NULL,
  `id_course` int NOT NULL,
  `id_room` int DEFAULT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') COLLATE utf8mb4_general_ci NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cvs`
--

CREATE TABLE `cvs` (
  `id_cv` int NOT NULL,
  `id_user` int NOT NULL,
  `judul_cv` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `template` enum('classic','modern','minimal') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'classic',
  `ringkasan` text COLLATE utf8mb4_general_ci,
  `no_telepon` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kota` varchar(80) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `linkedin` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cv_educations`
--

CREATE TABLE `cv_educations` (
  `id_education` int NOT NULL,
  `id_cv` int NOT NULL,
  `institusi` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `jurusan` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tahun_mulai` year DEFAULT NULL,
  `tahun_selesai` year DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cv_experiences`
--

CREATE TABLE `cv_experiences` (
  `id_experience` int NOT NULL,
  `id_cv` int NOT NULL,
  `jenis` enum('organisasi','magang','proyek','kepanitiaan','lainnya') COLLATE utf8mb4_general_ci NOT NULL,
  `judul` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_general_ci,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cv_skills`
--

CREATE TABLE `cv_skills` (
  `id_skill` int NOT NULL,
  `id_cv` int NOT NULL,
  `nama_skill` varchar(80) COLLATE utf8mb4_general_ci NOT NULL,
  `level` enum('pemula','menengah','mahir') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'menengah'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `materials`
--

CREATE TABLE `materials` (
  `id_material` int NOT NULL,
  `id_course` int NOT NULL,
  `judul` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `tipe` enum('pdf','ppt','doc','video','link','lainnya') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pdf',
  `file_url` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id_room` int NOT NULL,
  `nama_ruangan` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `gedung` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `semesters`
--

CREATE TABLE `semesters` (
  `id_semester` int NOT NULL,
  `id_user` int NOT NULL,
  `tahun_ajaran` varchar(9) COLLATE utf8mb4_general_ci NOT NULL,
  `semester_ke` tinyint NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `study_goals`
--

CREATE TABLE `study_goals` (
  `id_goal` int NOT NULL,
  `id_user` int NOT NULL,
  `target` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `deadline` date DEFAULT NULL,
  `status` enum('berjalan','tercapai','dibatalkan') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'berjalan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `study_sessions`
--

CREATE TABLE `study_sessions` (
  `id_session` int NOT NULL,
  `id_goal` int NOT NULL,
  `tanggal` date NOT NULL,
  `durasi` int NOT NULL,
  `catatan` text COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('mahasiswa','admin') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'mahasiswa',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `npm` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `email`, `password`, `role`, `created_at`, `npm`) VALUES
(1, 'Fatihah Az Zahra El Fahmy', 'fatihahelfahmy@gmail.com', '$2y$10$miQeMKDIZ/UG21BwxjPHl.wRr0g/dxxUrslRH87UuwlO/ci7wZxaG', 'mahasiswa', '2026-12-05 10:20:52', '2506459'),
(2, 'Thiyaa Zahra', 'ubuduybunga@gmail.com', '$2y$10$gc2ilnfC5FF4.FzR1vUAK.kaBTjtQQiFJWg/DsueavOLVqXrPrqUe', 'mahasiswa', '2026-12-05 15:06:48', '2500089');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id_assignment`),
  ADD KEY `id_course` (`id_course`);

--
-- Indexes for table `assignments_status_history`
--
ALTER TABLE `assignments_status_history`
  ADD PRIMARY KEY (`id_status`),
  ADD KEY `id_assignment` (`id_assignment`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id_course`),
  ADD KEY `id_semester` (`id_semester`);

--
-- Indexes for table `courses_schedules`
--
ALTER TABLE `courses_schedules`
  ADD PRIMARY KEY (`id_schedule`),
  ADD KEY `id_course` (`id_course`),
  ADD KEY `id_room` (`id_room`);

--
-- Indexes for table `cvs`
--
ALTER TABLE `cvs`
  ADD PRIMARY KEY (`id_cv`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `cv_educations`
--
ALTER TABLE `cv_educations`
  ADD PRIMARY KEY (`id_education`),
  ADD KEY `id_cv` (`id_cv`);

--
-- Indexes for table `cv_experiences`
--
ALTER TABLE `cv_experiences`
  ADD PRIMARY KEY (`id_experience`),
  ADD KEY `id_cv` (`id_cv`);

--
-- Indexes for table `cv_skills`
--
ALTER TABLE `cv_skills`
  ADD PRIMARY KEY (`id_skill`),
  ADD KEY `id_cv` (`id_cv`);

--
-- Indexes for table `materials`
--
ALTER TABLE `materials`
  ADD PRIMARY KEY (`id_material`),
  ADD KEY `id_course` (`id_course`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id_room`);

--
-- Indexes for table `semesters`
--
ALTER TABLE `semesters`
  ADD PRIMARY KEY (`id_semester`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `study_goals`
--
ALTER TABLE `study_goals`
  ADD PRIMARY KEY (`id_goal`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD PRIMARY KEY (`id_session`),
  ADD KEY `id_goal` (`id_goal`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `npm` (`npm`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id_assignment` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assignments_status_history`
--
ALTER TABLE `assignments_status_history`
  MODIFY `id_status` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id_course` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `courses_schedules`
--
ALTER TABLE `courses_schedules`
  MODIFY `id_schedule` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cvs`
--
ALTER TABLE `cvs`
  MODIFY `id_cv` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cv_educations`
--
ALTER TABLE `cv_educations`
  MODIFY `id_education` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cv_experiences`
--
ALTER TABLE `cv_experiences`
  MODIFY `id_experience` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cv_skills`
--
ALTER TABLE `cv_skills`
  MODIFY `id_skill` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `materials`
--
ALTER TABLE `materials`
  MODIFY `id_material` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id_room` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `semesters`
--
ALTER TABLE `semesters`
  MODIFY `id_semester` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `study_goals`
--
ALTER TABLE `study_goals`
  MODIFY `id_goal` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `study_sessions`
--
ALTER TABLE `study_sessions`
  MODIFY `id_session` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`id_course`) REFERENCES `courses` (`id_course`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `assignments_status_history`
--
ALTER TABLE `assignments_status_history`
  ADD CONSTRAINT `assignments_status_history_ibfk_1` FOREIGN KEY (`id_assignment`) REFERENCES `assignments` (`id_assignment`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`id_semester`) REFERENCES `semesters` (`id_semester`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `courses_schedules`
--
ALTER TABLE `courses_schedules`
  ADD CONSTRAINT `courses_schedules_ibfk_1` FOREIGN KEY (`id_course`) REFERENCES `courses` (`id_course`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `courses_schedules_ibfk_2` FOREIGN KEY (`id_room`) REFERENCES `rooms` (`id_room`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `cvs`
--
ALTER TABLE `cvs`
  ADD CONSTRAINT `cvs_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `cv_educations`
--
ALTER TABLE `cv_educations`
  ADD CONSTRAINT `cv_educations_ibfk_1` FOREIGN KEY (`id_cv`) REFERENCES `cvs` (`id_cv`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `cv_experiences`
--
ALTER TABLE `cv_experiences`
  ADD CONSTRAINT `cv_experiences_ibfk_1` FOREIGN KEY (`id_cv`) REFERENCES `cvs` (`id_cv`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `cv_skills`
--
ALTER TABLE `cv_skills`
  ADD CONSTRAINT `cv_skills_ibfk_1` FOREIGN KEY (`id_cv`) REFERENCES `cvs` (`id_cv`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `materials`
--
ALTER TABLE `materials`
  ADD CONSTRAINT `materials_ibfk_1` FOREIGN KEY (`id_course`) REFERENCES `courses` (`id_course`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `semesters`
--
ALTER TABLE `semesters`
  ADD CONSTRAINT `semesters_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `study_goals`
--
ALTER TABLE `study_goals`
  ADD CONSTRAINT `study_goals_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD CONSTRAINT `study_sessions_ibfk_1` FOREIGN KEY (`id_goal`) REFERENCES `study_goals` (`id_goal`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
