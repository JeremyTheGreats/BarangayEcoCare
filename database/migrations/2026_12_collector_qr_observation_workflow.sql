-- Links collector QR grade submissions to one in-progress collection route.
-- Existing grade records remain unlinked and are preserved.
ALTER TABLE `purok_grades`
  ADD COLUMN `schedule_id` int(11) DEFAULT NULL AFTER `collector_id`,
  ADD UNIQUE KEY `uq_purok_grade_schedule` (`schedule_id`),
  ADD CONSTRAINT `fk_purok_grade_schedule`
    FOREIGN KEY (`schedule_id`) REFERENCES `collection_schedules` (`schedule_id`)
    ON DELETE SET NULL ON UPDATE CASCADE;
