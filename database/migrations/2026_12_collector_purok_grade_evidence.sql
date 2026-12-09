-- Adds photo evidence to collector purok grades. Existing grade history is preserved.
ALTER TABLE `purok_grades`
  ADD COLUMN `photo_path` varchar(255) DEFAULT NULL AFTER `notes`;
