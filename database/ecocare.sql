-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 10, 2026 at 06:13 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.37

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
  `barangay_id` int NOT NULL,
  `barangay_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `zone_label` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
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
  `schedule_id` int NOT NULL,
  `collector_id` int DEFAULT NULL,
  `area_purok` varchar(120) COLLATE utf8mb4_general_ci NOT NULL,
  `schedule_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `waste_type` varchar(80) COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('scheduled','in_progress','completed','cancelled') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'scheduled',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `collection_schedules`
--

INSERT INTO `collection_schedules` (`schedule_id`, `collector_id`, `area_purok`, `schedule_date`, `start_time`, `end_time`, `waste_type`, `status`, `created_at`) VALUES
(1, 1003, 'Purok 5 - Camia', '2026-11-27', '08:00:00', '17:00:00', 'Basura', 'completed', '2026-11-27 15:07:08'),
(2, 1003, 'Purok 5 - Camia', '2026-12-15', '08:00:00', '17:00:00', 'Basura', 'completed', '2026-11-27 15:10:46'),
(3, 1003, 'Purok 3 - Gumamela', '2026-12-09', '08:00:00', '12:05:00', 'Collecting Basura', 'in_progress', '2026-12-08 18:14:33'),
(4, 1003, 'Purok 1 - Sampaguita', '2026-12-09', '07:46:00', '11:41:00', 'Basura', 'in_progress', '2026-12-08 18:41:20'),
(5, 1003, 'Purok 13 - Marigold', '2026-12-10', '14:30:00', '17:30:00', 'Collecting Basura', 'completed', '2026-12-10 05:31:16'),
(6, 1003, 'Purok 14 - Hibiscus', '2026-12-10', '14:30:00', '17:30:00', 'Collecting Basura', 'completed', '2026-12-10 05:31:16'),
(7, 1003, 'Purok 15 - Magnolia', '2026-12-10', '14:30:00', '17:30:00', 'Collecting Basura', 'completed', '2026-12-10 05:31:16'),
(8, 1003, 'Purok 10 - Calachuchi', '2026-12-10', '15:05:00', '16:05:00', 'Collecting Basura', 'completed', '2026-12-10 06:05:16'),
(9, 1003, 'Purok 11 - Cattleya', '2026-12-10', '15:05:00', '16:05:00', 'Collecting Basura', 'completed', '2026-12-10 06:05:16'),
(10, 1003, 'Purok 12 - Dahlia', '2026-12-10', '15:05:00', '16:05:00', 'Collecting Basura', 'completed', '2026-12-10 06:05:16');

-- --------------------------------------------------------

--
-- Table structure for table `point_transactions`
--

CREATE TABLE `point_transactions` (
  `tx_id` int NOT NULL,
  `user_id` int NOT NULL,
  `report_id` int DEFAULT NULL,
  `purok_grade_id` int DEFAULT NULL,
  `points_delta` int NOT NULL,
  `remarks` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `point_transactions`
--

INSERT INTO `point_transactions` (`tx_id`, `user_id`, `report_id`, `purok_grade_id`, `points_delta`, `remarks`, `created_at`) VALUES
(1, 1002, NULL, NULL, 50, 'Verified segregation observation, purok 5 (5/5 bins)', '2026-11-27 15:09:58'),
(2, 1002, 10004, NULL, 50, 'Points awarded for resolved waste report', '2026-12-08 17:52:08'),
(3, 1002, NULL, NULL, -100, 'Reward claim: Grocery Small', '2026-12-08 18:00:06'),
(4, 1002, NULL, NULL, 50, 'Verified segregation observation, Purok 10 - Calachuchi (5/5 bins)', '2026-12-08 18:40:40'),
(5, 1002, 10002, NULL, 50, 'Points awarded for resolved waste report', '2026-12-08 18:56:56'),
(6, 1002, 10000, NULL, 50, 'Points awarded for resolved waste report', '2026-12-08 18:57:01'),
(7, 1002, 10001, NULL, 50, 'Points awarded for resolved waste report', '2026-12-08 18:57:01'),
(8, 1002, NULL, NULL, -150, 'Reward claim: Seedling kit', '2026-12-08 18:58:18'),
(9, 1002, 10006, NULL, 50, 'Points awarded for resolved waste report', '2026-12-10 05:41:11'),
(10, 1002, 10003, NULL, 50, 'Points awarded for resolved waste report', '2026-12-10 05:42:04'),
(11, 1002, NULL, 4, 40, 'Purok grade B - Good for Purok 10 - Calachuchi', '2026-12-10 06:06:00');

-- --------------------------------------------------------

--
-- Table structure for table `purok_grades`
--

CREATE TABLE `purok_grades` (
  `grade_id` int NOT NULL,
  `collector_id` int NOT NULL,
  `schedule_id` int DEFAULT NULL,
  `area_purok` varchar(120) COLLATE utf8mb4_general_ci NOT NULL,
  `grade_label` varchar(40) COLLATE utf8mb4_general_ci NOT NULL,
  `points_per_resident` int NOT NULL,
  `resident_count` int NOT NULL,
  `notes` varchar(500) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `photo_path` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `request_token` char(64) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purok_grades`
--

INSERT INTO `purok_grades` (`grade_id`, `collector_id`, `schedule_id`, `area_purok`, `grade_label`, `points_per_resident`, `resident_count`, `notes`, `photo_path`, `request_token`, `created_at`) VALUES
(1, 1003, 5, 'Purok 13 - Marigold', 'A - Excellent', 50, 0, 'very good', 'uploads/purok-grades/4e6982eede05170c4065460338347bb0.jpg', 'e1d5edcbf2146860ad2de8b90bd73e3ba620eead21ef2139e0c5743ab56ff308', '2026-12-10 05:37:28'),
(2, 1003, 6, 'Purok 14 - Hibiscus', 'B - Good', 50, 0, 'Naay Basura wala ma butang og tarong', 'uploads/purok-grades/cc99a87bbfd58648f10f24828827a363.jpg', '0f8bb49a925c947e4962df469bdf508679b0033b2adb3adb0c6914866828da94', '2026-12-10 05:38:32'),
(3, 1003, 7, 'Purok 15 - Magnolia', 'A - Excellent', 50, 0, 'Segregation: 3/3 bins sorted', 'uploads/purok-grades/5bebb4b9ec64e0964bb802869a79ca4e.jpg', '501b92a3950fd7e939a9c54980405b2fb0e8042912dec11281f834f15ec953bd', '2026-12-10 05:53:57'),
(4, 1003, 8, 'Purok 10 - Calachuchi', 'B - Good', 40, 1, 'Segregation: 3/5 bins sorted', 'uploads/purok-grades/5e52f6d4e09eb82791a58809d96210cd.jpg', '9da14f5ec6f03832b6675d1f2f66d4c94f4758d1728ce7f12cd167e869fd1da6', '2026-12-10 06:06:00'),
(5, 1003, 9, 'Purok 11 - Cattleya', 'A - Excellent', 50, 0, 'Segregation: 1/1 bins sorted', 'uploads/purok-grades/d9ceac8f2edae5005d63d85b1ccb5757.jpg', 'e1284882693a6c080423d858d322c13e7e81c34f79c8d35b627572b06ee49134', '2026-12-10 06:08:03'),
(6, 1003, 10, 'Purok 12 - Dahlia', 'C - Needs improvement', 30, 0, 'Segregation: 1/3 bins sorted', 'uploads/purok-grades/efdf572361217f43641ab9d162196acd.jpg', 'a01aad84ae2db3a7f1be2fff212055e5f6e17ce3b32ffe1fef8c21dd8578fe83', '2026-12-10 06:10:59');

-- --------------------------------------------------------

--
-- Table structure for table `resident_notifications`
--

CREATE TABLE `resident_notifications` (
  `notification_id` int NOT NULL,
  `user_id` int NOT NULL,
  `collector_id` int DEFAULT NULL,
  `area_purok` varchar(120) COLLATE utf8mb4_general_ci NOT NULL,
  `report_id` int DEFAULT NULL,
  `purok_grade_id` int DEFAULT NULL,
  `notification_type` varchar(32) COLLATE utf8mb4_general_ci NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_general_ci NOT NULL,
  `message` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL,
  `event_key` char(64) COLLATE utf8mb4_general_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resident_notifications`
--

INSERT INTO `resident_notifications` (`notification_id`, `user_id`, `collector_id`, `area_purok`, `report_id`, `purok_grade_id`, `notification_type`, `title`, `message`, `event_key`, `read_at`, `created_at`) VALUES
(1, 1002, NULL, 'Purok 10 - Calachuchi', 10006, NULL, 'points_awarded', 'Waste report resolved and points awarded', 'Your waste report has been resolved. You earned 50 points.', 'e77c16548beb4a81c41bcfb014a5ca84adec9ba488f5a891e69b7051b545e30a', NULL, '2026-12-10 05:41:11'),
(2, 1002, NULL, 'Purok 10 - Calachuchi', 10003, NULL, 'points_awarded', 'Waste report resolved and points awarded', 'Your waste report has been resolved. You earned 50 points.', '0624d6cc5a0c054402f3c2857767ba87ceff40669403637e8147bb7e8b18b117', NULL, '2026-12-10 05:42:04'),
(3, 1002, 1003, 'Purok 10 - Calachuchi', NULL, NULL, 'collection_arrival', 'Collector is on the way', 'Collection for Purok 10 - Calachuchi is underway. Please prepare your garbage for pickup.', '0ed3ad333c406926aad1fbd60fb863db668db107a134f9bd71cc02d59253a845', NULL, '2026-12-10 06:05:25'),
(4, 1002, 1003, 'Purok 10 - Calachuchi', NULL, 4, 'purok_grade', 'Your purok has been graded', 'Your purok Purok 10 - Calachuchi received grade B - Good (3/5 bins sorted). You earned 40 points.', 'e00ac0887308e3ba1bdcbba178b2ea29350e52cb5ff76034e1b3664e00329616', NULL, '2026-12-10 06:06:00'),
(5, 1002, 1003, 'Purok 10 - Calachuchi', NULL, NULL, 'schedule_update', 'Collection completed', 'Collection for Purok 10 - Calachuchi has been completed.', '0e721e006eb68cb04b504b172d662aa7989323a9df191005e3cd601d37298b51', NULL, '2026-12-10 06:06:35'),
(6, 1011, 1003, 'Purok 1 - Sampaguita', NULL, NULL, 'collection_arrival', 'Collector is on the way', 'Collection for Purok 1 - Sampaguita is underway. Please prepare your garbage for pickup.', 'd8ba2bf1c481683cde52e0c5cfb571a2915d6755b7037dac6335124aea755cfb', NULL, '2026-12-10 06:10:22');

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `reward_id` int NOT NULL,
  `reward_name` varchar(120) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `points_required` int NOT NULL,
  `stock_qty` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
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
  `claim_id` int NOT NULL,
  `user_id` int NOT NULL,
  `reward_id` int NOT NULL,
  `points_spent` int NOT NULL,
  `status` enum('pending','claimed','cancelled') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `claimed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reward_claims`
--

INSERT INTO `reward_claims` (`claim_id`, `user_id`, `reward_id`, `points_spent`, `status`, `claimed_at`) VALUES
(1, 1002, 4, 100, 'claimed', '2026-12-08 18:00:06'),
(2, 1002, 3, 150, 'claimed', '2026-12-08 18:58:18');

-- --------------------------------------------------------

--
-- Table structure for table `segregation_observations`
--

CREATE TABLE `segregation_observations` (
  `observation_id` int NOT NULL,
  `collector_id` int NOT NULL,
  `resident_id` int NOT NULL,
  `area_purok` varchar(120) COLLATE utf8mb4_general_ci NOT NULL,
  `location_details` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `proper_bins` int NOT NULL DEFAULT '0',
  `total_bins` int NOT NULL DEFAULT '0',
  `notes` text COLLATE utf8mb4_general_ci,
  `photo_path` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `segregation_observations`
--

INSERT INTO `segregation_observations` (`observation_id`, `collector_id`, `resident_id`, `area_purok`, `location_details`, `proper_bins`, `total_bins`, `notes`, `photo_path`, `status`, `created_at`) VALUES
(101, 1003, 1002, 'Purok 10 - Calachuchi', 'Purok 10 - Calachuchi', 5, 5, 'Good', 'uploads/reports/dbe07d1ee2c714e7dd1cc28ae3b4b8e2.jpg', 'approved', '2026-12-08 18:28:47'),
(102, 1003, 1002, 'Purok 10 - Calachuchi', 'Purok 10 - Calachuchi', 3, 5, 'Segregation: 3/5 bins sorted', 'uploads/purok-grades/5e52f6d4e09eb82791a58809d96210cd.jpg', 'approved', '2026-12-10 06:06:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `ID` int NOT NULL,
  `fname` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` text COLLATE utf8mb4_general_ci NOT NULL,
  `lname` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `provider` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'local',
  `provider_id` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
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
  `report_id` int NOT NULL,
  `user_id` int NOT NULL,
  `category` varchar(80) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci NOT NULL,
  `photo_path` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `location_details` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('pending','verified','resolved','rejected') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_reports`
--

INSERT INTO `waste_reports` (`report_id`, `user_id`, `category`, `description`, `photo_path`, `location_details`, `status`, `created_at`, `resolved_at`) VALUES
(10000, 1002, 'Uncollected garbage', 'Wala ma collect ang basura', NULL, 'purok 5', 'resolved', '2026-11-27 15:14:05', '2026-12-08 11:57:01'),
(10001, 1002, 'Overflowing bin', 'basura wala ma labay tarong', NULL, 'purok 1', 'resolved', '2026-12-08 16:10:00', '2026-12-08 11:57:01'),
(10002, 1002, 'Illegal dumping', '123', 'uploads/reports/76ffda94354f56ab9476c34eb7d1433f.jpg', 'Lapu Lapu', 'resolved', '2026-12-08 16:11:51', '2026-12-08 11:57:02'),
(10003, 1002, 'Illegal dumping', 'Patakag labay', 'uploads/reports/cca0c82327997ba90c73c7e21ef455ff.jpg', 'Purok 5 - Camia', 'resolved', '2026-12-08 16:47:31', '2026-12-09 21:42:04'),
(10004, 1002, 'Clogged canal', 'Ang kanal nag Overflow', 'uploads/reports/90e420cf79ad59be2c8c3a75cd576b12.jpg', 'Purok 1 - Sampaguita', 'resolved', '2026-12-08 16:48:54', '2026-12-08 11:56:59'),
(10005, 1002, 'Uncollected garbage', 'Wala ma collect ang basura', 'uploads/reports/5a6be8180789ea0686c89bd53485d442.jpg', 'Purok 9 - Sunflower', 'pending', '2026-12-08 19:04:45', NULL),
(10006, 1002, 'Illegal dumping', 'Pataka lang og labay', 'uploads/reports/59eb885d29e2be235d7a2be92fbe16de.jpg', 'Purok 4 - Santan', 'resolved', '2026-12-10 05:40:06', '2026-12-09 21:41:11');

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
-- Indexes for table `purok_grades`
--
ALTER TABLE `purok_grades`
  ADD PRIMARY KEY (`grade_id`),
  ADD UNIQUE KEY `uq_purok_grade_request` (`request_token`),
  ADD UNIQUE KEY `uq_purok_grade_schedule` (`schedule_id`),
  ADD KEY `idx_purok_grades_area_created` (`area_purok`,`created_at`),
  ADD KEY `fk_purok_grade_collector` (`collector_id`);

--
-- Indexes for table `resident_notifications`
--
ALTER TABLE `resident_notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD UNIQUE KEY `uq_notification_event_user` (`event_key`,`user_id`),
  ADD KEY `idx_notification_user_read_created` (`user_id`,`read_at`,`created_at`),
  ADD KEY `idx_notification_area_created` (`area_purok`,`created_at`),
  ADD KEY `fk_notification_collector` (`collector_id`),
  ADD KEY `fk_notification_report` (`report_id`),
  ADD KEY `fk_notification_grade` (`purok_grade_id`);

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
  MODIFY `barangay_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=100016;

--
-- AUTO_INCREMENT for table `collection_schedules`
--
ALTER TABLE `collection_schedules`
  MODIFY `schedule_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `point_transactions`
--
ALTER TABLE `point_transactions`
  MODIFY `tx_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `purok_grades`
--
ALTER TABLE `purok_grades`
  MODIFY `grade_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `resident_notifications`
--
ALTER TABLE `resident_notifications`
  MODIFY `notification_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `reward_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reward_claims`
--
ALTER TABLE `reward_claims`
  MODIFY `claim_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `segregation_observations`
--
ALTER TABLE `segregation_observations`
  MODIFY `observation_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1013;

--
-- AUTO_INCREMENT for table `waste_reports`
--
ALTER TABLE `waste_reports`
  MODIFY `report_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10007;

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
  ADD CONSTRAINT `fk_point_tx_purok_grade` FOREIGN KEY (`purok_grade_id`) REFERENCES `purok_grades` (`grade_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_point_tx_report` FOREIGN KEY (`report_id`) REFERENCES `waste_reports` (`report_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_point_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `purok_grades`
--
ALTER TABLE `purok_grades`
  ADD CONSTRAINT `fk_purok_grade_collector` FOREIGN KEY (`collector_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_purok_grade_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `collection_schedules` (`schedule_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `resident_notifications`
--
ALTER TABLE `resident_notifications`
  ADD CONSTRAINT `fk_notification_collector` FOREIGN KEY (`collector_id`) REFERENCES `users` (`ID`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notification_grade` FOREIGN KEY (`purok_grade_id`) REFERENCES `purok_grades` (`grade_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notification_report` FOREIGN KEY (`report_id`) REFERENCES `waste_reports` (`report_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;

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
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
