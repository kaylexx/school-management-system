-- 008: sms_notifications, read by principal/communications.php (6 queries) but never created
-- or written by any code. Columns are exactly those the queries use. No code writes to it yet,
-- so the Communications metrics stay at zero until a writer is approved (UD-06).

-- migrate:up
CREATE TABLE `sms_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `message_type` varchar(50) NOT NULL,
  `message_content` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  `response_received` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_sms_notif_created` (`created_at`),
  KEY `idx_sms_notif_parent` (`parent_id`),
  KEY `idx_sms_notif_student` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- migrate:down
DROP TABLE `sms_notifications`;
