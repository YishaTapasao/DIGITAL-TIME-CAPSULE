-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 08, 2026 at 04:10 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `test`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `created_at`) VALUES
(1, 2, 'Created a new staff account.', '2026-02-22 11:36:50'),
(2, 2, 'Logged in to the system successfully.', '2026-02-22 11:39:00'),
(3, 2, 'Logged in to the system successfully.', '2026-02-22 11:46:15'),
(4, 2, 'Logged in to the system successfully.', '2026-02-22 11:46:47'),
(5, 2, 'Logged in to the system successfully.', '2026-02-22 11:47:02'),
(6, 2, 'Logged in to the system successfully.', '2026-02-22 11:48:23'),
(7, 3, 'Created a new staff account.', '2026-02-22 11:50:59'),
(8, 2, 'Logged in to the system successfully.', '2026-02-22 11:51:14'),
(9, 2, 'Banned user account ID: 3', '2026-02-22 11:51:20'),
(10, 3, 'Logged in to the system successfully.', '2026-02-22 11:52:50'),
(11, 4, 'Created a new user account.', '2026-02-22 11:59:21'),
(12, 2, 'Logged in to the system successfully.', '2026-02-22 11:59:39'),
(13, 2, 'Approved user account ID: 4', '2026-02-22 11:59:41'),
(14, 4, 'Logged in to the system successfully.', '2026-02-22 12:00:23'),
(15, 4, 'Sealed a new Time Capsule: Old me', '2026-02-21 12:11:45'),
(16, 4, 'Logged in to the system successfully.', '2026-02-21 12:14:18'),
(17, 4, 'Sealed a new Time Capsule: ff', '2026-02-21 12:15:00'),
(18, 4, 'Sealed a new Time Capsule: Old you', '2026-02-21 12:18:12'),
(19, 4, 'Sealed a new Time Capsule: Your old dog', '2026-02-21 12:19:31'),
(20, 5, 'Created a new user account.', '2026-02-21 12:20:19'),
(21, 4, 'Logged in to the system successfully.', '2026-02-21 12:21:04'),
(22, 4, 'Sealed a new Time Capsule: your old friends', '2026-02-21 12:22:07'),
(23, 5, 'Logged in to the system successfully.', '2026-02-21 12:22:35'),
(24, 2, 'Logged in to the system successfully.', '2026-02-21 12:24:47'),
(25, 5, 'Logged in to the system successfully.', '2026-02-21 12:26:49'),
(26, 4, 'Logged in to the system successfully.', '2026-02-21 12:31:20'),
(27, 4, 'Submitted a support request for Capsule ID: 3', '2026-02-21 12:36:57'),
(28, 3, 'Logged in to the system successfully.', '2026-02-21 12:37:27'),
(29, 2, 'Logged in to the system successfully.', '2026-02-21 12:38:45'),
(30, 4, 'Logged in to the system successfully.', '2026-02-21 12:41:30'),
(31, 5, 'Logged in to the system successfully.', '2026-02-22 12:47:29'),
(32, 5, 'Sealed a new Time Capsule: Nature', '2026-02-22 12:57:48'),
(33, 4, 'Logged in to the system successfully.', '2026-02-22 12:58:08'),
(34, 2, 'Logged in to the system successfully.', '2026-02-22 13:00:11'),
(35, 3, 'Logged in to the system successfully.', '2026-02-22 13:00:46'),
(36, 3, 'Resolved User Report ID 1.', '2026-02-22 13:01:07'),
(37, 3, 'Logged in to the system successfully.', '2026-02-22 13:01:29'),
(38, 4, 'Logged in to the system successfully.', '2026-02-22 13:01:56'),
(39, 5, 'Logged in to the system successfully.', '2026-02-22 13:02:43'),
(40, 4, 'Logged in to the system successfully.', '2026-02-22 13:04:21'),
(41, 5, 'Logged in to the system successfully.', '2026-02-22 13:04:38'),
(42, 5, 'Sealed a new Time Capsule: Us back then', '2026-02-22 13:05:43'),
(43, 4, 'Logged in to the system successfully.', '2026-02-22 13:06:12'),
(44, 5, 'Logged in to the system successfully.', '2026-02-22 13:07:02'),
(48, 2, 'Logged in to the system successfully.', '2026-02-22 13:19:59'),
(49, 2, 'Logged in to the system successfully.', '2026-02-22 13:25:32'),
(50, 2, 'Logged in to the system successfully.', '2026-02-22 13:27:09'),
(51, 3, 'Logged in to the system successfully.', '2026-02-22 13:40:07'),
(52, 2, 'Logged in to the system successfully.', '2026-02-22 13:41:16'),
(53, 4, 'Logged in to the system successfully.', '2026-02-22 13:41:41'),
(54, 2, 'Logged in to the system successfully.', '2026-02-22 13:43:24'),
(55, 3, 'Logged in to the system successfully.', '2026-02-22 13:48:11'),
(56, 2, 'Logged in to the system successfully.', '2026-02-22 13:50:02'),
(57, 3, 'Logged in to the system successfully.', '2026-02-22 13:51:05'),
(58, 2, 'Logged in to the system successfully.', '2026-02-22 13:52:37'),
(59, 3, 'Logged in to the system successfully.', '2026-02-22 13:56:13'),
(60, 3, 'Logged in to the system successfully.', '2026-02-22 14:03:27'),
(61, 2, 'Logged in to the system successfully.', '2026-02-22 14:05:07'),
(62, 2, 'Banned user account ID: 3', '2026-02-22 14:05:18'),
(63, 2, 'Reactivated user ID: 3', '2026-02-22 14:05:21'),
(64, 3, 'Logged in to the system successfully.', '2026-02-22 14:05:35'),
(65, 4, 'Logged in to the system successfully.', '2026-02-22 14:06:03'),
(66, 4, 'Sealed a new Time Capsule: sample', '2026-02-22 14:06:50'),
(67, 3, 'Logged in to the system successfully.', '2026-02-22 14:07:08'),
(68, 3, 'Removed Capsule ID 8 from the Public Gallery.', '2026-02-22 14:07:12'),
(69, 4, 'Logged in to the system successfully.', '2026-02-22 14:07:27'),
(70, 4, 'Logged in to the system successfully.', '2026-02-22 14:08:04'),
(71, 5, 'Logged in to the system successfully.', '2026-02-22 14:08:18'),
(72, 5, 'Sealed a new Time Capsule: sample', '2026-02-22 14:08:48'),
(73, 3, 'Logged in to the system successfully.', '2026-02-22 14:09:05'),
(74, 8, 'Created a new user account.', '2026-03-08 15:03:45'),
(75, 8, 'Logged in to the system successfully.', '2026-03-08 15:03:52'),
(76, 8, 'Logged in to the system successfully.', '2026-03-08 15:04:17'),
(77, 8, 'Sealed a new Time Capsule: something', '2026-03-08 15:06:01'),
(78, 2, 'Logged in to the system successfully.', '2026-03-08 15:07:19'),
(79, 2, 'Banned user account ID: 8', '2026-03-08 15:07:34'),
(80, 2, 'Reactivated user account ID: 8', '2026-03-08 15:07:38'),
(81, 3, 'Logged in to the system successfully.', '2026-03-08 15:08:29');

-- --------------------------------------------------------

--
-- Table structure for table `capsules`
--

CREATE TABLE `capsules` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) NOT NULL,
  `open_date` date NOT NULL,
  `privacy_level` varchar(20) NOT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `share_link` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `capsules`
--

INSERT INTO `capsules` (`id`, `user_id`, `title`, `description`, `category`, `open_date`, `privacy_level`, `cover_image`, `share_link`, `created_at`) VALUES
(3, 4, 'Old you', 'hi this is ikaw back then', 'Other', '2026-02-22', 'private', '../assets/uploads/cover_6999a2842a67d.jpg', 'vault_6999a2842a671', '2026-02-21 12:18:12'),
(4, 4, 'Your old dog', 'hi this is your old dog', 'Other', '2026-02-22', 'public', '../assets/uploads/cover_6999a2d3bce26.jpg', 'vault_6999a2d3bce17', '2026-02-21 12:19:31'),
(5, 4, 'your old friends', 'hi amigo nimo sauna', 'Other', '2026-02-22', 'shared', '../assets/uploads/cover_6999a36fb0c7f.webp', 'vault_6999a36fb0c77', '2026-02-21 12:22:07'),
(6, 5, 'Nature', 'Nature back then', 'Other', '2026-02-23', 'private', '../assets/uploads/cover_699afd4c4b49f.jpg', 'vault_699afd4c4b478', '2026-02-22 12:57:48'),
(7, 5, 'Us back then', 'hi this is kita back then', 'Family', '2026-02-23', 'shared', '../assets/uploads/cover_699aff27e5200.jpg', 'vault_699aff27e51f8', '2026-02-22 13:05:43'),
(8, 4, 'sample', 'sample', 'Personal', '2026-02-23', 'private', '../assets/uploads/cover_699b0d7a935db.jpg', 'vault_699b0d7a935d0', '2026-02-22 14:06:50'),
(9, 5, 'sample', 'sample', 'Personal', '2026-02-26', 'public', '../assets/uploads/cover_699b0df02029e.jpg', 'vault_699b0df020291', '2026-02-22 14:08:48'),
(10, 8, 'something', 'dsfger', 'Personal', '2026-03-09', 'public', '../assets/uploads/cover_69ad9059881b79.52366493.png', 'vault_69ad90598737b7.69131334', '2026-03-08 15:06:01');

-- --------------------------------------------------------

--
-- Table structure for table `capsule_files`
--

CREATE TABLE `capsule_files` (
  `id` int(11) NOT NULL,
  `capsule_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(50) NOT NULL,
  `file_size` int(11) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `capsule_files`
--

INSERT INTO `capsule_files` (`id`, `capsule_id`, `file_path`, `file_type`, `file_size`, `uploaded_at`) VALUES
(1, 3, '../assets/uploads/cap_3_6999a2842de44.webp', 'document', 6082, '2026-02-21 12:18:12'),
(2, 3, '../assets/uploads/cap_3_6999a2842ec19.jpg', 'image', 137482, '2026-02-21 12:18:12'),
(3, 4, '../assets/uploads/cap_4_6999a2d3c1787.jpg', 'image', 20365, '2026-02-21 12:19:31'),
(4, 4, '../assets/uploads/cap_4_6999a2d3c2b0e.jpg', 'image', 107821, '2026-02-21 12:19:31'),
(5, 5, '../assets/uploads/cap_5_6999a36fb422a.jpg', 'image', 567258, '2026-02-21 12:22:07'),
(6, 5, '../assets/uploads/cap_5_6999a36fb522d.jpg', 'image', 1845164, '2026-02-21 12:22:07'),
(7, 6, '../assets/uploads/cap_6_699afd4c55171.jpg', 'image', 20365, '2026-02-22 12:57:48'),
(8, 6, '../assets/uploads/cap_6_699afd4c57368.jpg', 'image', 107821, '2026-02-22 12:57:48'),
(9, 6, '../assets/uploads/cap_6_699afd4c583d2.webp', 'document', 6082, '2026-02-22 12:57:48'),
(10, 6, '../assets/uploads/cap_6_699afd4c5b40b.jpg', 'image', 137482, '2026-02-22 12:57:48'),
(11, 7, '../assets/uploads/cap_7_699aff27e8b83.jpg', 'image', 20365, '2026-02-22 13:05:43'),
(12, 7, '../assets/uploads/cap_7_699aff27ea3ae.jpg', 'image', 107821, '2026-02-22 13:05:43'),
(13, 7, '../assets/uploads/cap_7_699aff27ebd9f.webp', 'document', 6082, '2026-02-22 13:05:43'),
(14, 7, '../assets/uploads/cap_7_699aff27ecf43.jpg', 'image', 137482, '2026-02-22 13:05:43'),
(15, 7, '../assets/uploads/cap_7_699aff27edf7d.webp', 'document', 11590, '2026-02-22 13:05:43'),
(16, 8, '../assets/uploads/cap_8_699b0d7a9607a.jpg', 'image', 20365, '2026-02-22 14:06:50'),
(17, 8, '../assets/uploads/cap_8_699b0d7a9739f.jpg', 'image', 107821, '2026-02-22 14:06:50'),
(18, 9, '../assets/uploads/cap_9_699b0df02317f.jpg', 'image', 567258, '2026-02-22 14:08:48'),
(19, 10, '../assets/uploads/cap_10_69ad90599247c4.28471329.pdf', 'document', 692287, '2026-03-08 15:06:01');

-- --------------------------------------------------------

--
-- Table structure for table `capsule_shares`
--

CREATE TABLE `capsule_shares` (
  `id` int(11) NOT NULL,
  `capsule_id` int(11) NOT NULL,
  `shared_with_user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `capsule_shares`
--

INSERT INTO `capsule_shares` (`id`, `capsule_id`, `shared_with_user_id`) VALUES
(1, 5, 5),
(2, 7, 4);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `is_read`, `created_at`) VALUES
(1, 5, 'user1 shared a new Time Capsule with you: \'your old friends\'', 1, '2026-02-21 12:22:07'),
(2, 4, 'user2@gmail.com shared a new Time Capsule with you: \'Us back then\'', 1, '2026-02-22 13:05:43');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `capsule_id` int(11) NOT NULL,
  `reported_by` int(11) NOT NULL,
  `reason` text NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `capsule_id`, `reported_by`, `reason`, `status`, `created_at`) VALUES
(1, 3, 4, 'hi error sya', 'resolved', '2026-02-21 12:36:57');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL,
  `staff_id` varchar(50) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `staff_id`, `status`, `created_at`) VALUES
(2, 'admin1', 'admin1@gmail.com', '$2y$10$4JGaC76.aPEr6zrUgPQ2K.v.7UMaforsOJ8wbpfoLljtq4zHpV5Ei', 'admin', '1234', 'active', '2026-02-22 11:36:50'),
(3, 'staff', 'staff@gmail.com', '$2y$10$kszgDVEiocBT3ymdTC8f7OSZG.yY5WJbwp1PvEAsiZP6wkaiqdZuC', 'staff', '1234', 'active', '2026-02-22 11:50:59'),
(4, 'user1', 'user1@gmail.com', '$2y$10$cU236KUHQPYdKpD5ZDBvnuGiOpSLdhMp7qrj4sMv63jSBCxOi2.KS', 'user', NULL, 'active', '2026-02-22 11:59:21'),
(5, 'user2@gmail.com', 'user2@gmail.com', '$2y$10$KRVDG51x/n37aIxGvJBDOOQGH86PMOHBQ59I2oa3..GHQEDKwcwgm', 'user', NULL, 'active', '2026-02-21 12:20:19'),
(8, 'Yisha', 'qwe123@gmail.com', '$2y$10$XIkyNDBKZ1l7yuLEzhAn.Ots3ULeFQyIvtQfxTjstNEoZgUiXoaP2', 'user', NULL, 'active', '2026-03-08 15:03:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `capsules`
--
ALTER TABLE `capsules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `share_link` (`share_link`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `capsule_files`
--
ALTER TABLE `capsule_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `capsule_id` (`capsule_id`);

--
-- Indexes for table `capsule_shares`
--
ALTER TABLE `capsule_shares`
  ADD PRIMARY KEY (`id`),
  ADD KEY `capsule_id` (`capsule_id`),
  ADD KEY `shared_with_user_id` (`shared_with_user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `capsule_id` (`capsule_id`),
  ADD KEY `reported_by` (`reported_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `capsules`
--
ALTER TABLE `capsules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `capsule_files`
--
ALTER TABLE `capsule_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `capsule_shares`
--
ALTER TABLE `capsule_shares`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `capsules`
--
ALTER TABLE `capsules`
  ADD CONSTRAINT `capsules_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `capsule_files`
--
ALTER TABLE `capsule_files`
  ADD CONSTRAINT `capsule_files_ibfk_1` FOREIGN KEY (`capsule_id`) REFERENCES `capsules` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `capsule_shares`
--
ALTER TABLE `capsule_shares`
  ADD CONSTRAINT `capsule_shares_ibfk_1` FOREIGN KEY (`capsule_id`) REFERENCES `capsules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `capsule_shares_ibfk_2` FOREIGN KEY (`shared_with_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`capsule_id`) REFERENCES `capsules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
