-- 006: Pending parent-child link requests (D-013, approved in D-018).
-- studentparenttable keeps holding APPROVED links only; requests wait here until a principal
-- decides. The workflow code that uses this table is B1-12 (not part of B1-07).

-- migrate:up
CREATE TABLE `parent_link_requests` (
  `requestID` int(11) NOT NULL AUTO_INCREMENT,
  `parentID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `relationship` varchar(30) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `decided_at` datetime DEFAULT NULL,
  `decided_by` int(11) DEFAULT NULL,
  `decision_note` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`requestID`),
  UNIQUE KEY `uq_link_request_pair` (`parentID`, `studentID`),
  KEY `idx_link_request_status` (`status`, `requested_at`),
  KEY `idx_link_request_student` (`studentID`),
  KEY `idx_link_request_decider` (`decided_by`),
  CONSTRAINT `fk_link_request_parent` FOREIGN KEY (`parentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE,
  CONSTRAINT `fk_link_request_student` FOREIGN KEY (`studentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE,
  CONSTRAINT `fk_link_request_decider` FOREIGN KEY (`decided_by`) REFERENCES `usertable` (`userID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- migrate:down
DROP TABLE `parent_link_requests`;
