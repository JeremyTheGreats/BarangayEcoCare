-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 09:10 PM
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
-- Database: `ecocare`
--

-- --------------------------------------------------------

--
-- Table structure for table `barangays`
--

CREATE TABLE `barangays` (
  `barangay_id` int(11) NOT NULL,
  `barangay_name` varchar(100) NOT NULL,
  `zone_label` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barangays`
--

INSERT INTO `barangays` (`barangay_id`, `barangay_name`, `zone_label`, `created_at`) VALUES
(100001, 'Purok 1 - Sampaguita', 'Zone 1', '2026-12-08 16:18:10'),
(100002, 'Purok 2 - Rosal', 'Zone 1', '2026-12-08 16:18:10'),
(100003, 'Purok 3 - Gumamela', 'Zone 1', '2026-12-08 16:18:10'),
(100004, 'Purok 4 - Santan', 'Zone 2', '2026-12-08 16:18:10'),
(100005, 'Purok 5 - Camia', 'Zone 2', '2026-12-08 16:18:10'),
(100006, 'Purok 6 - Orchids', 'Zone 2', '2026-12-08 16:18:10'),
(100007, 'Purok 7 - Jasmin', 'Zone 3', '2026-12-08 16:18:10'),
(100008, 'Purok 8 - Bougainvillea', 'Zone 3', '2026-12-08 16:18:10'),
(100009, 'Purok 9 - Sunflower', 'Zone 3', '2026-12-08 16:18:10'),
(100010, 'Purok 10 - Calachuchi', 'Zone 4', '2026-12-08 16:18:10'),
(100011, 'Purok 11 - Cattleya', 'Zone 4', '2026-12-08 16:18:10'),
(100012, 'Purok 12 - Dahlia', 'Zone 4', '2026-12-08 16:18:10'),
(100013, 'Purok 13 - Marigold', 'Zone 5', '2026-12-08 16:18:10'),
(100014, 'Purok 14 - Hibiscus', 'Zone 5', '2026-12-08 16:18:10'),
(100015, 'Purok 15 - Magnolia', 'Zone 5', '2026-12-08 16:18:10');

-- --------------------------------------------------------

--
-- Table structure for table `collection_schedules`
--

CREATE TABLE `collection_schedules` (
  `schedule_id` int(11) NOT NULL,
  `collector_id` int(11) DEFAULT NULL,
  `area_purok` varchar(120) NOT NULL,
  `schedule_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `waste_type` varchar(80) NOT NULL,
  `status` enum('scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `collection_schedules`
--

INSERT INTO `collection_schedules` (`schedule_id`, `collector_id`, `area_purok`, `schedule_date`, `start_time`, `end_time`, `waste_type`, `status`, `created_at`) VALUES
(1, 1003, 'Purok 5 - Camia', '2026-11-27', '08:00:00', '17:00:00', 'Basura', 'completed', '2026-11-27 15:07:08'),
(2, 1003, 'Purok 5 - Camia', '2026-12-15', '08:00:00', '17:00:00', 'Basura', 'completed', '2026-11-27 15:10:46'),
(3, 1003, 'Purok 3 - Gumamela', '2026-12-09', '08:00:00', '12:05:00', 'Collecting Basura', 'scheduled', '2026-12-08 18:14:33'),
(4, 1003, 'Purok 1 - Sampaguita', '2026-12-09', '07:46:00', '11:41:00', 'Basura', 'scheduled', '2026-12-08 18:41:20');

-- --------------------------------------------------------

--
-- Table structure for table `point_transactions`
--

CREATE TABLE `point_transactions` (
  `tx_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `report_id` int(11) DEFAULT NULL,
  `purok_grade_id` int(11) DEFAULT NULL,
  `points_delta` int(11) NOT NULL,
  `remarks` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `point_transactions`
--

INSERT INTO `point_transactions` (`tx_id`, `user_id`, `report_id`, `points_delta`, `remarks`, `created_at`) VALUES
(1, 1002, NULL, 50, 'Verified segregation observation, purok 5 (5/5 bins)', '2026-11-27 15:09:58'),
(2, 1002, 10004, 50, 'Points awarded for resolved waste report', '2026-12-08 17:52:08'),
(3, 1002, NULL, -100, 'Reward claim: Grocery Small', '2026-12-08 18:00:06'),
(4, 1002, NULL, 50, 'Verified segregation observation, Purok 10 - Calachuchi (5/5 bins)', '2026-12-08 18:40:40'),
(5, 1002, 10002, 50, 'Points awarded for resolved waste report', '2026-12-08 18:56:56'),
(6, 1002, 10000, 50, 'Points awarded for resolved waste report', '2026-12-08 18:57:01'),
(7, 1002, 10001, 50, 'Points awarded for resolved waste report', '2026-12-08 18:57:01'),
(8, 1002, NULL, -150, 'Reward claim: Seedling kit', '2026-12-08 18:58:18');

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `reward_id` int(11) NOT NULL,
  `reward_name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `points_required` int(11) NOT NULL,
  `stock_qty` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rewards`
--

INSERT INTO `rewards` (`reward_id`, `reward_name`, `description`, `points_required`, `stock_qty`, `is_active`, `created_at`) VALUES
(1, 'Grocery pack', 'A barangay grocery incentive pack.', 500, 25, 1, '2026-11-27 15:06:01'),
(2, 'Reusable eco bag', 'Reusable shopping bag.', 200, 50, 1, '2026-11-27 15:06:01'),
(3, 'Seedling kit', 'A seedling kit for home or community planting.', 150, 29, 1, '2026-11-27 15:06:01'),
(4, 'Grocery Small', 'Noodles, Delata, Sabon', 100, 14, 1, '2026-11-27 15:13:01');

-- --------------------------------------------------------

--
-- Table structure for table `reward_claims`
--

CREATE TABLE `reward_claims` (
  `claim_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reward_id` int(11) NOT NULL,
  `points_spent` int(11) NOT NULL,
  `status` enum('pending','claimed','cancelled') NOT NULL DEFAULT 'pending',
  `claimed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reward_claims`
--

INSERT INTO `reward_claims` (`claim_id`, `user_id`, `reward_id`, `points_spent`, `status`, `claimed_at`) VALUES
(1, 1002, 4, 100, 'claimed', '2026-12-08 18:00:06'),
(2, 1002, 3, 150, 'pending', '2026-12-08 18:58:18');

-- --------------------------------------------------------

--
-- Table structure for table `segregation_observations`
--

CREATE TABLE `segregation_observations` (
  `observation_id` int(11) NOT NULL,
  `collector_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `area_purok` varchar(120) NOT NULL,
  `location_details` varchar(255) NOT NULL,
  `proper_bins` int(11) NOT NULL DEFAULT 0,
  `total_bins` int(11) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `segregation_observations`
--

INSERT INTO `segregation_observations` (`observation_id`, `collector_id`, `resident_id`, `area_purok`, `location_details`, `proper_bins`, `total_bins`, `notes`, `photo_path`, `status`, `created_at`) VALUES
(101, 1003, 1002, 'Purok 10 - Calachuchi', 'Purok 10 - Calachuchi', 5, 5, 'Good', 'uploads/reports/dbe07d1ee2c714e7dd1cc28ae3b4b8e2.jpg', 'approved', '2026-12-08 18:28:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `ID` int(200) NOT NULL,
  `fname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` text NOT NULL,
  `lname` varchar(50) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `provider` varchar(20) NOT NULL DEFAULT 'local',
  `provider_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`ID`, `fname`, `email`, `phone`, `address`, `password`, `role`, `lname`, `status`, `provider`, `provider_id`) VALUES
(1001, 'Jeremy', 'rabanesjeremy@gmail.com', '09636939205', NULL, '$2y$10$Ampx82aHdJwqsUD423Uoaue0IbfO/IOOd8SNugYopHF1Thzk.vCtm', 'Admin', 'Rabanes', 'Active', 'google', '110445179267481487338'),
(1002, 'Brendon', 'brendon@gmail.com', '09645312354', 'Purok 10 - Calachuchi', '$2y$10$6upqqRwwlicj8/0/Fb4y9u0HhISSqQtMH99JnJ8ZAavMNFJY2v496', 'Resident', 'Benitez', 'Active', 'local', NULL),
(1003, 'test', 'test@gmail.com', '09645312354', 'Purok 10 - Calachuchi', '$2y$10$eJKnVjoE59E9IRUWnBBDKOBmwmjoVMbnhuICFm1CwLgpQ060oscGK', 'Collector', 'Admin', 'Active', 'local', NULL),
(1004, 'kim', 'kim@gmail.com', '09645133313', 'Purok 6 - Orchids', '$2y$10$1uQvlCiO7bkaQyRHMRU3M.Fwp7SSQhOd1kJqL8ziI8QqomKReSrK.', 'Official', 'herbias', 'active', 'local', NULL),
(1007, 'ella', 'ella@gmail.com', '09645133313', 'Purok 6 - Orchids', '$2y$10$POl2EN.KnvCp7QVwH2br8uGKfO/xahtA.ed/MpO7CUXEp966lV5.K', 'Resident', 'danica', 'active', 'local', NULL),
(1009, 'layla', 'layla@gmail.com', '09645133313', 'Purok 2 - Rosal', '$2y$10$.AZF9Z0f8lf9VvnF6yRsteVxan.q8S/lW/hX3bcFsaGDUSbhhe4Ie', 'Resident', 'layla', 'active', 'local', NULL),
(1010, 'kimberly', 'kimberlyanneherbias08@gmail.com', NULL, NULL, NULL, 'Resident', 'herbias', 'inactive', 'google', '103491089276363176921'),
(1011, 'Jeremy', 'rabanez.jerzmy@yahoo.com', '0963641543', 'Purok 1 - Sampaguita', '$2y$10$Z43G7mRXgKGN0pfAq5v1nuxUJC81gGsMsMJRfTTHCEkCQ61tma9na', 'Resident', 'Rabanes', 'active', 'facebook', '3613637492130559'),
(1012, 'Fatima', 'fatima@gmail.com', '09231546411', 'Purok 7 - Jasmin', '$2y$10$YVl7Fzig5HahiXMBGN9Vbev5SYc0BOrT8PjJ4I1HaIl.NUue9wjFi', 'Resident', 'Merida', 'inactive', 'local', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `waste_reports`
--

CREATE TABLE `waste_reports` (
  `report_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category` varchar(80) NOT NULL,
  `description` text NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `location_details` varchar(255) DEFAULT NULL,
  `status` enum('pending','verified','resolved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_reports`
--

INSERT INTO `waste_reports` (`report_id`, `user_id`, `category`, `description`, `photo_path`, `location_details`, `status`, `created_at`, `resolved_at`) VALUES
(10000, 1002, 'Uncollected garbage', 'Wala ma collect ang basura', NULL, 'purok 5', 'resolved', '2026-11-27 15:14:05', '2026-12-08 11:57:01'),
(10001, 1002, 'Overflowing bin', 'basura wala ma labay tarong', NULL, 'purok 1', 'resolved', '2026-12-08 16:10:00', '2026-12-08 11:57:01'),
(10002, 1002, 'Illegal dumping', '123', 'uploads/reports/76ffda94354f56ab9476c34eb7d1433f.jpg', 'Lapu Lapu', 'resolved', '2026-12-08 16:11:51', '2026-12-08 11:57:02'),
(10003, 1002, 'Illegal dumping', 'Patakag labay', 'uploads/reports/cca0c82327997ba90c73c7e21ef455ff.jpg', 'Purok 5 - Camia', 'verified', '2026-12-08 16:47:31', NULL),
(10004, 1002, 'Clogged canal', 'Ang kanal nag Overflow', 'uploads/reports/90e420cf79ad59be2c8c3a75cd576b12.jpg', 'Purok 1 - Sampaguita', 'resolved', '2026-12-08 16:48:54', '2026-12-08 11:56:59'),
(10005, 1002, 'Uncollected garbage', 'Wala ma collect ang basura', 'uploads/reports/5a6be8180789ea0686c89bd53485d442.jpg', 'Purok 9 - Sunflower', 'pending', '2026-12-08 19:04:45', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barangays`
--
ALTER TABLE `barangays`
  ADD PRIMARY KEY (`barangay_id`);

--
-- Indexes for table `collection_schedules`
--
ALTER TABLE `collection_schedules`
  ADD PRIMARY KEY (`schedule_id`),
  ADD KEY `fk_collection_schedules_collector` (`collector_id`);

--
-- Indexes for table `point_transactions`
--
ALTER TABLE `point_transactions`
  ADD PRIMARY KEY (`tx_id`),
  ADD KEY `fk_point_tx_user` (`user_id`),
  ADD KEY `fk_point_tx_report` (`report_id`),
  ADD KEY `idx_point_tx_grade_user` (`purok_grade_id`,`user_id`);

--
-- Indexes for table `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`reward_id`);

--
-- Indexes for table `reward_claims`
--
ALTER TABLE `reward_claims`
  ADD PRIMARY KEY (`claim_id`),
  ADD KEY `fk_reward_claims_user` (`user_id`),
  ADD KEY `fk_reward_claims_reward` (`reward_id`);

--
-- Indexes for table `segregation_observations`
--
ALTER TABLE `segregation_observations`
  ADD PRIMARY KEY (`observation_id`),
  ADD KEY `fk_observation_collector` (`collector_id`),
  ADD KEY `fk_observation_resident` (`resident_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- Indexes for table `waste_reports`
--
ALTER TABLE `waste_reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `fk_waste_reports_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barangays`
--
ALTER TABLE `barangays`
  MODIFY `barangay_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=100016;

--
-- AUTO_INCREMENT for table `collection_schedules`
--
ALTER TABLE `collection_schedules`
  MODIFY `schedule_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `point_transactions`
--
ALTER TABLE `point_transactions`
  MODIFY `tx_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `reward_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reward_claims`
--
ALTER TABLE `reward_claims`
  MODIFY `claim_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `segregation_observations`
--
ALTER TABLE `segregation_observations`
  MODIFY `observation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=102;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `ID` int(200) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1013;

--
-- AUTO_INCREMENT for table `waste_reports`
--
ALTER TABLE `waste_reports`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10006;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `collection_schedules`
--
ALTER TABLE `collection_schedules`
  ADD CONSTRAINT `fk_collection_schedules_collector` FOREIGN KEY (`collector_id`) REFERENCES `users` (`ID`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `point_transactions`
--
ALTER TABLE `point_transactions`
  ADD CONSTRAINT `fk_point_tx_report` FOREIGN KEY (`report_id`) REFERENCES `waste_reports` (`report_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_point_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reward_claims`
--
ALTER TABLE `reward_claims`
  ADD CONSTRAINT `fk_reward_claims_reward` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`reward_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reward_claims_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `segregation_observations`
--
ALTER TABLE `segregation_observations`
  ADD CONSTRAINT `fk_observation_collector` FOREIGN KEY (`collector_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_observation_resident` FOREIGN KEY (`resident_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `waste_reports`
--
ALTER TABLE `waste_reports`
  ADD CONSTRAINT `fk_waste_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;

-- Purok-wide grading and resident notifications; users table remains unchanged.
CREATE TABLE `purok_grades` (
  `grade_id` int(11) NOT NULL AUTO_INCREMENT,
  `collector_id` int(200) NOT NULL,
  `area_purok` varchar(120) NOT NULL,
  `grade_label` varchar(40) NOT NULL,
  `points_per_resident` int(11) NOT NULL,
  `resident_count` int(11) NOT NULL,
  `notes` varchar(500) NOT NULL DEFAULT '',
  `photo_path` varchar(255) DEFAULT NULL,
  `request_token` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`grade_id`),
  UNIQUE KEY `uq_purok_grade_request` (`request_token`),
  KEY `idx_purok_grades_area_created` (`area_purok`,`created_at`),
  CONSTRAINT `fk_purok_grade_collector` FOREIGN KEY (`collector_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `point_transactions`
  ADD CONSTRAINT `fk_point_tx_purok_grade` FOREIGN KEY (`purok_grade_id`) REFERENCES `purok_grades` (`grade_id`) ON DELETE SET NULL ON UPDATE CASCADE;

CREATE TABLE `resident_notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(200) NOT NULL,
  `collector_id` int(200) DEFAULT NULL,
  `area_purok` varchar(120) NOT NULL,
  `report_id` int(11) DEFAULT NULL,
  `purok_grade_id` int(11) DEFAULT NULL,
  `notification_type` varchar(32) NOT NULL,
  `title` varchar(120) NOT NULL,
  `message` varchar(1000) NOT NULL,
  `event_key` char(64) NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  UNIQUE KEY `uq_notification_event_user` (`event_key`,`user_id`),
  KEY `idx_notification_user_read_created` (`user_id`,`read_at`,`created_at`),
  KEY `idx_notification_area_created` (`area_purok`,`created_at`),
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notification_collector` FOREIGN KEY (`collector_id`) REFERENCES `users` (`ID`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notification_report` FOREIGN KEY (`report_id`) REFERENCES `waste_reports` (`report_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notification_grade` FOREIGN KEY (`purok_grade_id`) REFERENCES `purok_grades` (`grade_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
