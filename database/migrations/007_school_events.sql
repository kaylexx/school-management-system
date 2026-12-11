-- 007: school_events, until now created at runtime by principal/schedule.php handleAddEvent().
-- Definition copied from that code so the runtime CREATE TABLE IF NOT EXISTS becomes a no-op;
-- removing the runtime statement from page code is scheduled for Batch 02.

-- migrate:up
CREATE TABLE `school_events` (
  `eventID` int(11) NOT NULL AUTO_INCREMENT,
  `eventName` varchar(255) NOT NULL,
  `eventType` enum('exam','holiday','assembly','meeting','other') DEFAULT 'other',
  `eventDate` date NOT NULL,
  `startTime` time DEFAULT NULL,
  `endTime` time DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `createdBy` int(11) DEFAULT NULL,
  `createdDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','cancelled') DEFAULT 'active',
  PRIMARY KEY (`eventID`),
  KEY `idx_event_date` (`eventDate`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- migrate:down
DROP TABLE `school_events`;
