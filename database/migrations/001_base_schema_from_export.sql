-- 001: Base schema (structure only) extracted from the legacy SQL export portal/baltimoreschool.sql
-- (phpMyAdmin 5.2.1, MariaDB 10.4.32). Only CREATE TABLE and ALTER TABLE statements were taken;
-- no INSERT row was used. AUTO_INCREMENT start values were removed.
-- This file reproduces the export as-is; all corrections are made by later migrations.

-- migrate:up
CREATE TABLE `assignments` (
  `assignmentID` int(11) NOT NULL,
  `assignmentName` varchar(200) NOT NULL,
  `subjectID` int(11) NOT NULL,
  `assignmentType` enum('quiz','test','homework','project','exam','essay','lab','presentation') DEFAULT 'homework',
  `totalPoints` decimal(5,2) NOT NULL,
  `weightPercentage` decimal(5,2) DEFAULT 10.00,
  `dueDate` date DEFAULT NULL,
  `assignedDate` date DEFAULT curdate(),
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `attendance` (
  `attendanceID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `classID` int(11) NOT NULL,
  `teacherID` int(11) NOT NULL,
  `status` enum('present','absent','late') NOT NULL,
  `date` date NOT NULL,
  `period` varchar(20) NOT NULL,
  `notes` text DEFAULT NULL,
  `marked_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `categorytable` (
  `categoryID` int(11) NOT NULL,
  `category` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `classtable` (
  `classID` int(11) NOT NULL,
  `className` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `coursetable` (
  `courseID` int(11) NOT NULL,
  `courseCode` varchar(5) NOT NULL,
  `courseName` varchar(50) NOT NULL,
  `courseUnit` int(2) NOT NULL,
  `gradeID` int(10) NOT NULL,
  `classID` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `gendertable` (
  `genderID` int(11) NOT NULL,
  `gender` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `gradetable` (
  `gradeID` int(11) NOT NULL,
  `gradeName` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `parent` (
  `parentID` int(11) NOT NULL,
  `apartment` varchar(5) NOT NULL,
  `street` int(11) NOT NULL,
  `city` int(11) NOT NULL,
  `zip` int(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `registrationtable` (
  `registrationID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `subjectID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `schooltable` (
  `schoolID` int(11) NOT NULL,
  `schoolName` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `principal` int(11) NOT NULL,
  `phone` int(11) NOT NULL,
  `fax` int(11) NOT NULL,
  `website` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `schoolyeartable` (
  `yearID` int(11) NOT NULL,
  `yearName` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `sectiontable` (
  `sectionID` int(11) NOT NULL,
  `sectionName` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `sms_replies` (
  `id` int(11) NOT NULL,
  `studentID` int(11) DEFAULT NULL,
  `parentID` int(11) DEFAULT NULL,
  `phone_number` varchar(20) NOT NULL,
  `message_body` text NOT NULL,
  `message_type` varchar(50) DEFAULT 'reply',
  `status` enum('unread','read','replied') DEFAULT 'unread',
  `teacher_notified` tinyint(1) DEFAULT 0,
  `twilio_message_sid` varchar(100) DEFAULT NULL,
  `received_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL,
  `teacher_response` text DEFAULT NULL,
  `response_sent_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `stafftable` (
  `staffID` int(11) NOT NULL,
  `surname` varchar(255) NOT NULL,
  `firstname` varchar(255) NOT NULL,
  `middlename` varchar(255) NOT NULL,
  `gender` varchar(50) NOT NULL,
  `phone` int(11) NOT NULL,
  `categoryID` int(11) NOT NULL,
  `schoolID` int(11) NOT NULL,
  `email` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `student` (
  `studentID` int(11) NOT NULL,
  `address` varchar(255) NOT NULL,
  `classID` int(11) NOT NULL,
  `gradeID` int(11) NOT NULL,
  `schoolyear` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `studentparenttable` (
  `recordID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `parentid` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `studentschedule` (
  `scheduleID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `classID` int(11) NOT NULL,
  `subjectID` int(11) NOT NULL,
  `dayOfWeek` varchar(10) NOT NULL,
  `period` varchar(10) NOT NULL,
  `startTime` time NOT NULL,
  `endTime` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `student_grades` (
  `gradeID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `assignmentID` int(11) NOT NULL,
  `pointsEarned` decimal(5,2) DEFAULT NULL,
  `letterGrade` varchar(3) DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `submittedDate` date DEFAULT NULL,
  `gradedDate` date DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `student_subjects` (
  `enrollmentID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `subjectID` int(11) NOT NULL,
  `academicYear` varchar(9) DEFAULT '2024-2025',
  `semester` enum('Fall','Spring','Summer') DEFAULT 'Spring',
  `enrollmentDate` date DEFAULT curdate(),
  `status` enum('active','dropped','completed') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `subjects` (
  `subjectID` int(11) NOT NULL,
  `subjectName` varchar(100) NOT NULL,
  `subjectCode` varchar(10) NOT NULL,
  `credits` int(11) DEFAULT 1,
  `gradeID` int(11) DEFAULT NULL,
  `teacherID` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `teacherschedule` (
  `scheduleID` int(11) NOT NULL,
  `teacherID` int(11) NOT NULL,
  `classID` int(11) NOT NULL,
  `subjectID` int(11) NOT NULL,
  `dayOfWeek` varchar(10) NOT NULL,
  `period` varchar(10) NOT NULL,
  `startTime` time NOT NULL,
  `endTime` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `teacherstudenttable` (
  `recordID` int(11) NOT NULL,
  `studentID` int(11) DEFAULT NULL,
  `teacherID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `termtable` (
  `termID` int(11) NOT NULL,
  `term` varchar(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `userrole` (
  `roleid` int(11) NOT NULL,
  `rolename` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `usertable` (
  `userID` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `surName` varchar(50) NOT NULL,
  `firstName` varchar(50) NOT NULL,
  `middleName` varchar(50) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `categoryID` int(255) NOT NULL,
  `gender` varchar(10) NOT NULL,
  `title` varchar(10) NOT NULL,
  `password` text NOT NULL,
  `logincount` int(11) NOT NULL,
  `schoolID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`assignmentID`),
  ADD KEY `subjectID` (`subjectID`);
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendanceID`);
ALTER TABLE `categorytable`
  ADD PRIMARY KEY (`categoryID`);
ALTER TABLE `classtable`
  ADD PRIMARY KEY (`classID`);
ALTER TABLE `coursetable`
  ADD PRIMARY KEY (`courseID`);
ALTER TABLE `gendertable`
  ADD PRIMARY KEY (`genderID`);
ALTER TABLE `gradetable`
  ADD PRIMARY KEY (`gradeID`);
ALTER TABLE `parent`
  ADD PRIMARY KEY (`parentID`);
ALTER TABLE `registrationtable`
  ADD PRIMARY KEY (`registrationID`);
ALTER TABLE `schooltable`
  ADD PRIMARY KEY (`schoolID`);
ALTER TABLE `schoolyeartable`
  ADD PRIMARY KEY (`yearID`);
ALTER TABLE `sectiontable`
  ADD PRIMARY KEY (`sectionID`);
ALTER TABLE `sms_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_studentID` (`studentID`),
  ADD KEY `idx_parentID` (`parentID`),
  ADD KEY `idx_phone_number` (`phone_number`),
  ADD KEY `idx_received_at` (`received_at`),
  ADD KEY `idx_status` (`status`);
ALTER TABLE `stafftable`
  ADD PRIMARY KEY (`staffID`);
ALTER TABLE `student`
  ADD PRIMARY KEY (`studentID`);
ALTER TABLE `studentparenttable`
  ADD PRIMARY KEY (`recordID`);
ALTER TABLE `studentschedule`
  ADD PRIMARY KEY (`scheduleID`);
ALTER TABLE `student_grades`
  ADD PRIMARY KEY (`gradeID`),
  ADD UNIQUE KEY `unique_student_assignment` (`studentID`,`assignmentID`);
ALTER TABLE `student_subjects`
  ADD PRIMARY KEY (`enrollmentID`),
  ADD UNIQUE KEY `unique_student_subject_year` (`studentID`,`subjectID`,`academicYear`,`semester`);
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subjectID`);
ALTER TABLE `teacherschedule`
  ADD PRIMARY KEY (`scheduleID`);
ALTER TABLE `teacherstudenttable`
  ADD PRIMARY KEY (`recordID`);
ALTER TABLE `termtable`
  ADD PRIMARY KEY (`termID`);
ALTER TABLE `userrole`
  ADD PRIMARY KEY (`roleid`);
ALTER TABLE `usertable`
  ADD PRIMARY KEY (`userID`);
ALTER TABLE `assignments`
  MODIFY `assignmentID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `attendance`
  MODIFY `attendanceID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `categorytable`
  MODIFY `categoryID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `classtable`
  MODIFY `classID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `coursetable`
  MODIFY `courseID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `gendertable`
  MODIFY `genderID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `gradetable`
  MODIFY `gradeID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `registrationtable`
  MODIFY `registrationID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `schooltable`
  MODIFY `schoolID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `schoolyeartable`
  MODIFY `yearID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `sectiontable`
  MODIFY `sectionID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `sms_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `stafftable`
  MODIFY `staffID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `studentparenttable`
  MODIFY `recordID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `studentschedule`
  MODIFY `scheduleID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `student_grades`
  MODIFY `gradeID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `student_subjects`
  MODIFY `enrollmentID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `subjects`
  MODIFY `subjectID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `teacherschedule`
  MODIFY `scheduleID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `teacherstudenttable`
  MODIFY `recordID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `termtable`
  MODIFY `termID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `userrole`
  MODIFY `roleid` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `usertable`
  MODIFY `userID` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`subjectID`) REFERENCES `subjects` (`subjectID`) ON DELETE CASCADE;

-- migrate:down
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `assignments`, `attendance`, `categorytable`, `classtable`, `coursetable`,
  `gendertable`, `gradetable`, `parent`, `registrationtable`, `schooltable`, `schoolyeartable`,
  `sectiontable`, `sms_replies`, `stafftable`, `student`, `studentparenttable`, `studentschedule`,
  `student_grades`, `student_subjects`, `subjects`, `teacherschedule`, `teacherstudenttable`,
  `termtable`, `userrole`, `usertable`;
SET FOREIGN_KEY_CHECKS = 1;
