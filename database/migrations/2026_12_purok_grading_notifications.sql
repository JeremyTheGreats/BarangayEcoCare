-- Run once against an existing EcoCare database before deploying the related PHP changes.
-- This migration does not alter the users table.

CREATE TABLE `purok_grades` (
  `grade_id` int(11) NOT NULL AUTO_INCREMENT,
  `collector_id` int(200) NOT NULL,
  `area_purok` varchar(120) NOT NULL,
  `grade_label` varchar(40) NOT NULL,
  `points_per_resident` int(11) NOT NULL,
  `resident_count` int(11) NOT NULL,
  `notes` varchar(500) NOT NULL DEFAULT '',
  `request_token` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`grade_id`),
  UNIQUE KEY `uq_purok_grade_request` (`request_token`),
  KEY `idx_purok_grades_area_created` (`area_purok`,`created_at`),
  CONSTRAINT `fk_purok_grade_collector` FOREIGN KEY (`collector_id`) REFERENCES `users` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `point_transactions`
  ADD COLUMN `purok_grade_id` int(11) DEFAULT NULL AFTER `report_id`,
  ADD KEY `idx_point_tx_grade_user` (`purok_grade_id`,`user_id`),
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
