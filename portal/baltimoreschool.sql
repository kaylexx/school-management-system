-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 09, 2025 at 11:04 PM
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
-- Database: `baltimoreschool`
--

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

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

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`assignmentID`, `assignmentName`, `subjectID`, `assignmentType`, `totalPoints`, `weightPercentage`, `dueDate`, `assignedDate`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Quiz #1', 1, 'quiz', 100.00, 10.00, '2025-08-14', '2025-08-08', 'Student Aced the Assignment ', '2025-08-15 17:08:16', '2025-08-15 17:08:16'),
(2, 'Homework Set 1', 1, 'homework', 50.00, 5.00, '2025-08-14', '2025-08-08', 'Passed the assignment', '2025-08-15 17:10:20', '2025-08-15 17:12:33'),
(3, 'Mid-Term Exam', 1, 'exam', 200.00, 25.00, '2025-08-13', '2025-08-13', 'Student passed', '2025-08-15 17:12:09', '2025-08-15 17:12:47'),
(4, 'Quiz #2', 1, 'quiz', 100.00, 10.00, '2025-08-14', '2025-08-15', 'Student Passed the quiz', '2025-08-15 17:14:06', '2025-08-15 17:14:06'),
(5, 'Chapter 5 test', 1, 'test', 150.00, 20.00, '2025-08-13', '2025-08-14', 'Student pass the test', '2025-08-15 17:15:28', '2025-08-15 17:15:28'),
(6, 'Essay #1', 2, 'essay', 100.00, 20.00, '2025-08-12', '2025-08-13', 'Student aced the essay', '2025-08-15 17:17:11', '2025-08-15 17:17:11'),
(7, 'Reading Quiz ', 2, 'quiz', 50.00, 10.00, '2025-08-10', '2025-08-11', 'Student passed the quiz', '2025-08-15 17:18:21', '2025-08-15 17:18:21'),
(8, 'Vocabulary Test', 2, 'test', 75.00, 15.00, '2025-08-01', '2025-08-01', NULL, '2025-08-15 17:19:18', '2025-08-15 17:19:18'),
(9, 'Book Report', 2, 'project', 100.00, 25.00, '2025-08-17', '2025-08-28', 'Waiting for submission', '2025-08-15 17:20:49', '2025-08-15 17:20:49'),
(10, 'Grammar Homework', 2, 'homework', 30.00, 5.00, '2025-08-06', '2025-08-08', 'Student submitted the homework', '2025-08-15 17:22:06', '2025-08-15 17:22:06'),
(11, 'Lab Report #1', 3, 'lab', 100.00, 20.00, '2025-08-11', '2025-08-11', 'Submitted the Labwork', '2025-08-15 17:23:39', '2025-08-15 17:23:39'),
(12, 'Chapter 3 Quiz', 3, 'quiz', 80.00, 15.00, '2025-08-13', '2025-08-13', 'Passed the quiz', '2025-08-15 17:25:05', '2025-08-15 17:25:05'),
(13, 'Project Phase 1', 3, 'project', 150.00, 30.00, '2025-08-07', '2025-08-11', 'Project completed ', '2025-08-15 17:27:14', '2025-08-15 17:27:14'),
(14, 'Unit test ', 3, 'test', 120.00, 25.00, '2025-08-12', '2025-08-13', 'Test passed', '2025-08-15 17:29:12', '2025-08-15 17:29:12'),
(15, 'Science Fair Project', 3, 'project', 200.00, 35.00, '2025-08-12', '2025-08-15', 'Project passed', '2025-08-15 17:30:39', '2025-08-15 17:30:39'),
(16, 'Chapter 5 Test', 4, 'test', 100.00, 25.00, '2025-08-01', '2025-08-01', 'Test passed', '2025-08-15 17:32:05', '2025-08-15 17:32:05'),
(17, 'Timeline Project ', 4, 'project', 80.00, 20.00, '2025-08-04', '2025-08-08', 'Project Passed', '2025-08-15 17:34:13', '2025-08-15 17:34:13'),
(18, 'Essay Assignment ', 4, 'essay', 100.00, 30.00, '2025-08-12', '2025-08-12', 'Assignment submited ', '2025-08-15 17:35:26', '2025-08-15 17:35:26'),
(19, 'Research Paper ', 4, 'project', 120.00, 25.00, '2025-08-06', '2025-08-08', 'Paper approved', '2025-08-15 17:37:20', '2025-08-15 17:37:20'),
(20, 'Map Quiz', 4, 'quiz', 50.00, 10.00, '2025-08-04', '2025-08-04', 'Quiz passed', '2025-08-15 17:38:38', '2025-08-15 17:38:38'),
(21, 'Biology Quiz', 5, 'quiz', 80.00, 10.00, '2025-08-22', '2025-08-15', 'Student passed the quiz', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(22, 'Biology Homework', 5, 'homework', 60.00, 15.00, '2025-08-23', '2025-08-15', 'Homework submitted', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(23, 'Biology Lab', 5, 'lab', 100.00, 25.00, '2025-08-24', '2025-08-16', 'Lab completed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(24, 'Biology Research Project', 5, 'project', 150.00, 25.00, '2025-08-25', '2025-08-16', 'Project delivered', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(25, 'Chemistry Quiz', 6, 'quiz', 85.00, 10.00, '2025-08-26', '2025-08-17', 'Student passed the quiz', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(26, 'Chemistry Homework', 6, 'homework', 70.00, 10.00, '2025-08-27', '2025-08-17', 'Homework turned in', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(27, 'Chemistry Lab', 6, 'lab', 100.00, 20.00, '2025-08-28', '2025-08-18', 'Lab submitted', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(28, 'Chemistry Essay', 6, 'essay', 100.00, 20.00, '2025-08-29', '2025-08-18', 'Essay graded', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(29, 'Physics Quiz', 7, 'quiz', 90.00, 10.00, '2025-08-28', '2025-08-18', 'Quiz passed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(30, 'Physics Homework', 7, 'homework', 80.00, 15.00, '2025-08-29', '2025-08-18', 'Homework submitted', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(31, 'Physics Lab', 7, 'lab', 100.00, 25.00, '2025-08-30', '2025-08-19', 'Lab completed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(32, 'Physics Project', 7, 'project', 140.00, 25.00, '2025-08-31', '2025-08-19', 'Project delivered', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(33, 'World History Quiz', 8, 'quiz', 80.00, 10.00, '2025-09-01', '2025-08-20', 'Quiz completed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(34, 'World History Essay', 8, 'essay', 100.00, 20.00, '2025-09-02', '2025-08-20', 'Essay graded', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(35, 'World History Homework', 8, 'homework', 60.00, 15.00, '2025-09-03', '2025-08-21', 'Homework submitted', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(36, 'World History Project', 8, 'project', 150.00, 25.00, '2025-09-04', '2025-08-21', 'Project delivered', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(37, 'US Gov Quiz', 9, 'quiz', 90.00, 10.00, '2025-09-05', '2025-08-22', 'Quiz completed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(38, 'US Gov Essay', 9, 'essay', 80.00, 20.00, '2025-09-06', '2025-08-22', 'Essay submitted', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(39, 'US Gov Homework', 9, 'homework', 65.00, 15.00, '2025-09-07', '2025-08-23', 'Homework submitted', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(40, 'US Gov Project', 9, 'project', 130.00, 25.00, '2025-09-08', '2025-08-23', 'Project finished', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(41, 'PE Assessment', 10, 'quiz', 70.00, 10.00, '2025-09-09', '2025-08-24', 'Assessment completed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(42, 'PE Fitness Project', 10, 'project', 200.00, 30.00, '2025-09-10', '2025-08-24', 'Project scored', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(43, 'PE Participation', 10, 'quiz', 60.00, 10.00, '2025-09-11', '2025-08-25', 'Participation graded', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(44, 'PE Homework', 10, 'homework', 50.00, 10.00, '2025-09-12', '2025-08-25', 'Homework completed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(45, 'CS Quiz', 11, 'quiz', 90.00, 10.00, '2025-09-13', '2025-08-26', 'Quiz passed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(46, 'CS Project', 11, 'project', 150.00, 30.00, '2025-09-14', '2025-08-26', 'Project delivered', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(47, 'CS Homework', 11, 'homework', 80.00, 10.00, '2025-09-15', '2025-08-27', 'Assignment submitted', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(48, 'CS Lab', 11, 'lab', 100.00, 20.00, '2025-09-16', '2025-08-27', 'Lab completed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(49, 'Spanish Quiz', 12, 'quiz', 80.00, 10.00, '2025-09-17', '2025-08-28', 'Quiz passed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(50, 'Spanish Essay', 12, 'essay', 90.00, 20.00, '2025-09-18', '2025-08-28', 'Essay graded', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(51, 'Spanish Homework', 12, 'homework', 70.00, 15.00, '2025-09-19', '2025-08-29', 'Homework completed', '2025-08-19 16:30:20', '2025-08-19 16:30:20'),
(52, 'Spanish Presentation', 12, 'project', 120.00, 25.00, '2025-09-20', '2025-08-29', 'Presentation delivered', '2025-08-19 16:30:20', '2025-08-19 16:30:20');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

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

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`attendanceID`, `studentID`, `classID`, `teacherID`, `status`, `date`, `period`, `notes`, `marked_at`) VALUES
(0, 25, 1, 4, 'late', '2025-08-11', '1st', 'Traffic', '2025-08-15 11:16:03'),
(1, 25, 1, 4, 'present', '2025-08-12', '1st', 'On time\r\n\r\n', '2025-08-15 11:18:08'),
(2, 25, 1, 4, 'absent', '2025-08-14', '2nd', 'Sick', '2025-08-15 11:16:26'),
(66257, 24, 1, 5, 'present', '2025-08-20', '1st', 'On time', '2025-08-20 07:10:00'),
(66258, 24, 1, 5, 'late', '2025-08-21', '2nd', 'Arrived late', '2025-08-21 07:20:00'),
(66259, 24, 1, 5, 'present', '2025-08-22', '1st', 'Active in class', '2025-08-22 07:08:00'),
(66260, 29, 1, 5, 'present', '2025-08-20', '2nd', 'Participated', '2025-08-20 07:17:00'),
(66261, 29, 1, 5, 'absent', '2025-08-21', '1st', 'Family issue', '2025-08-21 07:11:00'),
(66262, 29, 1, 5, 'present', '2025-08-22', '2nd', 'Asked questions', '2025-08-22 07:16:00'),
(66263, 31, 1, 5, 'late', '2025-08-22', '1st', 'Missed bus', '2025-08-22 07:22:00'),
(66264, 31, 1, 5, 'present', '2025-08-23', '2nd', 'Helped peers', '2025-08-23 07:12:00'),
(66265, 31, 1, 5, 'present', '2025-08-24', '1st', 'Present', '2025-08-24 07:14:00'),
(66266, 42, 2, 5, 'present', '2025-08-20', '1st', 'On time', '2025-08-20 07:12:00'),
(66267, 42, 2, 5, 'present', '2025-08-21', '2nd', 'Great effort', '2025-08-21 07:10:00'),
(66268, 42, 2, 5, 'absent', '2025-08-22', '1st', 'Sick', '2025-08-22 07:23:00'),
(66269, 43, 2, 5, 'present', '2025-08-23', '1st', 'Ready for class', '2025-08-23 07:09:00'),
(66270, 43, 2, 5, 'late', '2025-08-24', '2nd', 'Traffic', '2025-08-24 07:18:00'),
(66271, 43, 2, 5, 'present', '2025-08-25', '1st', 'On time', '2025-08-25 07:11:00'),
(66272, 44, 2, 4, 'absent', '2025-08-20', '1st', 'Medical', '2025-08-20 07:21:00'),
(66273, 44, 2, 4, 'present', '2025-08-21', '2nd', 'Participated', '2025-08-21 07:13:00'),
(66274, 44, 2, 4, 'late', '2025-08-22', '1st', 'Arrived late', '2025-08-22 07:19:00'),
(66275, 45, 2, 4, 'present', '2025-08-23', '2nd', 'Active', '2025-08-23 07:22:00'),
(66276, 45, 2, 4, 'present', '2025-08-24', '1st', 'Volunteered', '2025-08-24 07:18:00'),
(66277, 45, 2, 4, 'absent', '2025-08-25', '2nd', 'Family', '2025-08-25 07:20:00'),
(66278, 46, 2, 4, 'present', '2025-08-26', '1st', 'Class leader', '2025-08-26 07:10:00'),
(66279, 46, 2, 4, 'present', '2025-08-27', '2nd', 'Teamwork', '2025-08-27 07:10:00'),
(66280, 46, 2, 4, 'late', '2025-08-28', '1st', 'Transport', '2025-08-28 07:15:00'),
(66281, 47, 2, 4, 'present', '2025-08-29', '1st', 'Early arrival', '2025-08-29 07:05:00'),
(66282, 47, 2, 4, 'present', '2025-08-30', '2nd', 'On time', '2025-08-30 07:11:00'),
(66283, 47, 2, 4, 'absent', '2025-08-31', '2nd', 'Sick', '2025-08-31 07:12:00'),
(66284, 48, 2, 4, 'present', '2025-09-01', '1st', 'Perfect', '2025-09-01 07:08:00'),
(66285, 48, 2, 4, 'present', '2025-09-02', '2nd', 'Sports', '2025-09-02 07:12:00'),
(66286, 48, 2, 4, 'late', '2025-09-03', '1st', 'Overslept', '2025-09-03 07:17:00'),
(66287, 49, 3, 32, 'present', '2025-09-04', '1st', 'Quiz day', '2025-09-04 07:09:00'),
(66288, 49, 3, 32, 'present', '2025-09-05', '2nd', 'Lab session', '2025-09-05 07:10:00'),
(66289, 49, 3, 32, 'absent', '2025-09-06', '1st', 'Family', '2025-09-06 07:21:00'),
(66290, 50, 3, 32, 'present', '2025-09-07', '1st', 'Creative', '2025-09-07 07:14:00'),
(66291, 50, 3, 32, 'late', '2025-09-08', '2nd', 'Transport', '2025-09-08 07:19:00'),
(66292, 50, 3, 32, 'present', '2025-09-09', '1st', 'Very attentive', '2025-09-09 07:22:00'),
(66293, 51, 3, 32, 'present', '2025-09-10', '2nd', 'Self-starter', '2025-09-10 07:12:00'),
(66294, 51, 3, 32, 'absent', '2025-09-11', '1st', 'Medical', '2025-09-11 07:13:00'),
(66295, 51, 3, 32, 'late', '2025-09-12', '2nd', 'Wet weather', '2025-09-12 07:18:00'),
(66296, 52, 3, 32, 'present', '2025-09-13', '1st', 'Great focus', '2025-09-13 07:17:00'),
(66297, 52, 3, 32, 'present', '2025-09-14', '2nd', 'On time', '2025-09-14 07:16:00'),
(66298, 52, 3, 32, 'absent', '2025-09-15', '1st', 'Absent note', '2025-09-15 07:18:00'),
(66299, 53, 3, 32, 'late', '2025-09-16', '1st', 'Arrived late', '2025-09-16 07:12:00'),
(66300, 53, 3, 32, 'present', '2025-09-17', '2nd', 'Cheerful', '2025-09-17 07:11:00'),
(66301, 53, 3, 32, 'present', '2025-09-18', '1st', 'Nice effort', '2025-09-18 07:20:00'),
(66302, 54, 4, 33, 'absent', '2025-09-19', '2nd', 'Out sick', '2025-09-19 07:10:00'),
(66303, 54, 4, 33, 'present', '2025-09-20', '1st', 'Attentive', '2025-09-20 07:10:00'),
(66304, 54, 4, 33, 'late', '2025-09-21', '2nd', 'Traffic', '2025-09-21 07:14:00'),
(66305, 55, 4, 33, 'present', '2025-09-22', '1st', 'Completed work', '2025-09-22 07:13:00'),
(66306, 55, 4, 33, 'present', '2025-09-23', '2nd', 'Group activity', '2025-09-23 07:15:00'),
(66307, 55, 4, 33, 'late', '2025-09-24', '1st', 'Bus delay', '2025-09-24 07:17:00'),
(66308, 56, 4, 33, 'present', '2025-09-25', '2nd', 'Helped teacher', '2025-09-25 07:12:00'),
(66309, 56, 4, 33, 'absent', '2025-09-26', '1st', 'Home issue', '2025-09-26 07:16:00'),
(66310, 56, 4, 33, 'present', '2025-09-27', '2nd', 'Participated', '2025-09-27 07:15:00'),
(66311, 57, 4, 34, 'present', '2025-09-28', '1st', 'Great ideas', '2025-09-28 07:12:00'),
(66312, 57, 4, 34, 'late', '2025-09-29', '2nd', 'Missed alarm', '2025-09-29 07:18:00'),
(66313, 57, 4, 34, 'present', '2025-09-30', '1st', 'Class helper', '2025-09-30 07:14:00'),
(66314, 58, 4, 34, 'present', '2025-10-01', '2nd', 'Active student', '2025-10-01 07:20:00'),
(66315, 58, 4, 34, 'absent', '2025-10-02', '1st', 'Medical leave', '2025-10-02 07:10:00'),
(66316, 58, 4, 34, 'present', '2025-10-03', '2nd', 'On time', '2025-10-03 07:09:00'),
(66317, 59, 4, 34, 'present', '2025-10-04', '1st', 'Contributed', '2025-10-04 07:08:00'),
(66318, 59, 4, 34, 'late', '2025-10-05', '2nd', 'Traffic jam', '2025-10-05 07:18:00'),
(66319, 59, 4, 34, 'present', '2025-10-06', '1st', 'Participated', '2025-10-06 07:17:00'),
(66320, 60, 4, 34, 'absent', '2025-10-07', '2nd', 'Doctor appointment', '2025-10-07 07:19:00'),
(66321, 60, 4, 34, 'present', '2025-10-08', '1st', 'On time', '2025-10-08 07:11:00'),
(66322, 60, 4, 34, 'present', '2025-10-09', '2nd', 'Showed leadership', '2025-10-09 07:12:00'),
(66323, 45, 1, 4, 'absent', '2025-09-08', '5th', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-08 12:44:37'),
(66324, 44, 1, 4, 'absent', '2025-09-08', '5th', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-08 12:44:37'),
(66325, 48, 1, 4, 'absent', '2025-09-08', '5th', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-08 12:44:37'),
(66326, 46, 1, 4, 'absent', '2025-09-08', '5th', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-08 12:44:37'),
(66327, 47, 1, 4, 'absent', '2025-09-08', '5th', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-08 12:44:37'),
(66328, 44, 1, 4, 'present', '2025-09-08', '1st', 'Present in class', '2025-09-08 13:36:41'),
(66329, 45, 1, 4, 'present', '2025-09-08', '1st', 'Present in class', '2025-09-08 13:36:41'),
(66330, 46, 1, 4, 'present', '2025-09-08', '1st', 'Present in class', '2025-09-08 13:36:41'),
(66331, 47, 1, 4, 'present', '2025-09-08', '1st', 'Present in class', '2025-09-08 13:36:41'),
(66332, 48, 1, 4, 'present', '2025-09-08', '1st', 'Present in class', '2025-09-08 13:36:41'),
(66333, 45, 1, 4, 'absent', '2025-09-08', '1st', 'Marked absent by teacher', '2025-09-08 13:39:04'),
(66334, 45, 1, 4, 'absent', '2025-09-08', '1st', 'Marked absent by teacher', '2025-09-08 13:42:38'),
(66335, 44, 1, 4, 'absent', '2025-09-08', '1st', 'Marked absent by teacher', '2025-09-08 13:43:01'),
(66336, 75, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66337, 131, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66338, 49, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66339, 52, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66340, 17, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66341, 117, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66342, 89, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66343, 43, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66344, 61, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66345, 46, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66346, 29, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66347, 103, 1, 33, 'absent', '2025-09-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-09 22:59:47'),
(66348, 25, 1, 10, 'absent', '2025-09-16', '1st', 'Marked absent by teacher', '2025-09-16 06:01:03'),
(66349, 42, 1, 10, 'absent', '2025-09-16', '1st', 'Marked absent by teacher', '2025-09-16 06:01:03'),
(66350, 45, 1, 10, 'absent', '2025-09-16', '1st', 'Marked absent by teacher', '2025-09-16 06:01:03'),
(66351, 51, 1, 10, 'absent', '2025-09-16', '1st', 'Marked absent by teacher', '2025-09-16 06:01:03'),
(66352, 24, 1, 5, 'absent', '2025-09-16', '1st', 'Marked absent by teacher', '2025-09-16 06:15:55'),
(66353, 45, 1, 5, 'absent', '2025-09-16', '1st', 'Marked absent by teacher', '2025-09-16 06:15:55'),
(66354, 45, 1, 5, 'absent', '2025-09-16', '1st', 'Marked absent by teacher', '2025-09-16 06:25:08'),
(66355, 24, 1, 5, 'absent', '2025-09-16', '1st', 'Marked absent by teacher', '2025-09-16 06:33:31'),
(66356, 45, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66357, 51, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66358, 42, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66359, 85, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66360, 113, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66361, 99, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66362, 57, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66363, 25, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66364, 127, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66365, 24, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66366, 13, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66367, 48, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66368, 71, 1, 6, 'absent', '2025-09-26', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-26 20:27:27'),
(66369, 16, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66370, 29, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66371, 43, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66372, 46, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66373, 49, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66374, 52, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66375, 60, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66376, 74, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66377, 88, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66378, 102, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66379, 116, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66380, 130, 1, 32, 'absent', '2025-09-26', '3rd', 'Marked absent by teacher', '2025-09-26 20:33:06'),
(66381, 73, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66382, 45, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66383, 101, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66384, 51, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66385, 42, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66386, 87, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66387, 25, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66388, 24, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66389, 15, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66390, 115, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66391, 48, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66392, 129, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66393, 59, 1, 5, 'absent', '2025-09-29', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:04:13'),
(66394, 45, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66395, 51, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66396, 42, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66397, 85, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66398, 113, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66399, 99, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66400, 57, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66401, 25, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66402, 127, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66403, 24, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66404, 13, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66405, 48, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66406, 71, 1, 6, 'absent', '2025-09-29', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-29 21:08:50'),
(66407, 88, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66408, 102, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66409, 130, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66410, 74, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66411, 49, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66412, 52, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66413, 16, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66414, 116, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66415, 43, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66416, 60, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66417, 46, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66418, 29, 1, 32, 'absent', '2025-09-30', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 19:40:36'),
(66419, 75, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66420, 131, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66421, 49, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66422, 52, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66423, 17, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66424, 117, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66425, 89, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66426, 43, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66427, 61, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66428, 46, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66429, 29, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66430, 103, 1, 33, 'absent', '2025-09-30', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-09-30 20:22:30'),
(66431, 19, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66432, 29, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66433, 43, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66434, 46, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66435, 49, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66436, 52, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66437, 63, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66438, 77, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66439, 91, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66440, 105, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66441, 119, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66442, 133, 1, 35, 'absent', '2025-09-30', '1st', 'Marked absent by teacher', '2025-09-30 22:50:15'),
(66443, 78, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66444, 106, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66445, 53, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66446, 134, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66447, 44, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66448, 92, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66449, 120, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66450, 31, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66451, 50, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66452, 20, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66453, 64, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66454, 141, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66455, 47, 1, 36, 'absent', '2025-10-01', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 19:38:23'),
(66456, 79, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66457, 53, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66458, 135, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66459, 44, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66460, 93, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66461, 31, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66462, 65, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66463, 50, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66464, 107, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66465, 21, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66466, 121, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66467, 141, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66468, 47, 1, 37, 'absent', '2025-10-01', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-01 20:14:17'),
(66469, 73, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66470, 45, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66471, 101, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66472, 51, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66473, 42, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66474, 87, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66475, 25, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66476, 24, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66477, 15, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66478, 115, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66479, 48, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66480, 129, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66481, 59, 1, 5, 'absent', '2025-10-06', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 20:55:51'),
(66482, 45, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66483, 51, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66484, 42, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66485, 85, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66486, 113, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66487, 99, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66488, 57, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66489, 25, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66490, 127, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66491, 24, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66492, 13, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66493, 48, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66494, 71, 1, 6, 'absent', '2025-10-06', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 21:44:20'),
(66495, 84, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66496, 45, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66497, 112, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66498, 51, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66499, 42, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66500, 56, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66501, 98, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66502, 25, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66503, 24, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66504, 12, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66505, 70, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66506, 140, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66507, 48, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66508, 126, 1, 10, 'absent', '2025-10-06', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-06 22:25:09'),
(66509, 88, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66510, 102, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66511, 130, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66512, 74, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66513, 49, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66514, 52, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66515, 16, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66516, 116, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66517, 43, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66518, 60, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66519, 46, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66520, 29, 1, 32, 'absent', '2025-10-07', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 19:09:11'),
(66521, 75, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66522, 131, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66523, 49, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66524, 52, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66525, 17, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66526, 117, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66527, 89, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66528, 43, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66529, 61, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66530, 46, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66531, 29, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66532, 103, 1, 33, 'absent', '2025-10-07', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-07 20:01:35'),
(66533, 19, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66534, 29, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66535, 43, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66536, 46, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66537, 49, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66538, 52, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66539, 63, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66540, 77, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66541, 91, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66542, 105, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66543, 119, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66544, 133, 1, 35, 'absent', '2025-10-07', '1st', 'Marked absent by teacher', '2025-10-07 22:50:43'),
(66545, 78, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66546, 106, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66547, 53, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66548, 134, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66549, 44, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66550, 92, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66551, 120, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66552, 31, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66553, 50, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66554, 20, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66555, 64, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66556, 141, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66557, 47, 1, 36, 'absent', '2025-10-08', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 19:40:18'),
(66558, 79, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66559, 53, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66560, 135, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66561, 44, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66562, 93, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66563, 31, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66564, 65, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66565, 50, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66566, 107, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66567, 21, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66568, 121, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66569, 141, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66570, 47, 1, 37, 'absent', '2025-10-08', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 20:10:31'),
(66571, 66, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66572, 53, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66573, 136, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66574, 44, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66575, 122, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66576, 22, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66577, 31, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66578, 108, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66579, 50, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66580, 94, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66581, 141, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66582, 80, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66583, 47, 1, 38, 'absent', '2025-10-08', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 21:52:00'),
(66584, 53, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66585, 95, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66586, 44, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66587, 109, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66588, 31, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66589, 23, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66590, 50, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66591, 123, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66592, 137, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66593, 67, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66594, 141, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66595, 47, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66596, 81, 1, 39, 'absent', '2025-10-08', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-08 22:35:07'),
(66597, 124, 1, 40, 'absent', '2025-10-09', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 19:18:18'),
(66598, 110, 1, 40, 'absent', '2025-10-09', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 19:18:18'),
(66599, 68, 1, 40, 'absent', '2025-10-09', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 19:18:18'),
(66600, 138, 1, 40, 'absent', '2025-10-09', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 19:18:18'),
(66601, 54, 1, 40, 'absent', '2025-10-09', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 19:18:18'),
(66602, 82, 1, 40, 'absent', '2025-10-09', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 19:18:18'),
(66603, 96, 1, 40, 'absent', '2025-10-09', '1st', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 19:18:18'),
(66604, 83, 1, 41, 'absent', '2025-10-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 20:08:57'),
(66605, 139, 1, 41, 'absent', '2025-10-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 20:08:57'),
(66606, 125, 1, 41, 'absent', '2025-10-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 20:08:57'),
(66607, 111, 1, 41, 'absent', '2025-10-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 20:08:57'),
(66608, 69, 1, 41, 'absent', '2025-10-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 20:08:57'),
(66609, 55, 1, 41, 'absent', '2025-10-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 20:08:57'),
(66610, 97, 1, 41, 'absent', '2025-10-09', '2nd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 20:08:57'),
(66611, 128, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66612, 45, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66613, 51, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66614, 42, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66615, 100, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66616, 72, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66617, 25, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66618, 24, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66619, 14, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66620, 114, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66621, 58, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66622, 86, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66623, 48, 1, 4, 'absent', '2025-10-09', '3rd', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 21:43:59'),
(66624, 73, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66625, 45, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66626, 101, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66627, 51, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66628, 42, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66629, 87, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66630, 25, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66631, 24, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66632, 15, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66633, 115, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66634, 48, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66635, 129, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48'),
(66636, 59, 1, 5, 'absent', '2025-10-09', '4th', 'Auto-marked absent - not present 10 minutes after class start', '2025-10-09 22:12:48');

-- --------------------------------------------------------

--
-- Table structure for table `categorytable`
--

CREATE TABLE `categorytable` (
  `categoryID` int(11) NOT NULL,
  `category` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categorytable`
--

INSERT INTO `categorytable` (`categoryID`, `category`) VALUES
(1, 'Administrator'),
(2, 'Principal'),
(3, 'Teacher'),
(4, 'Parent'),
(5, 'Student');

-- --------------------------------------------------------

--
-- Table structure for table `classtable`
--

CREATE TABLE `classtable` (
  `classID` int(11) NOT NULL,
  `className` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classtable`
--

INSERT INTO `classtable` (`classID`, `className`) VALUES
(1, 'Grade 1'),
(2, 'Grade 2'),
(3, 'Grade 3'),
(5, 'Grade 6'),
(6, 'Grade 7'),
(7, 'Grade 8'),
(8, 'Grade 9'),
(9, 'Grade 10'),
(10, 'Grade 11'),
(11, 'Grade 12');

-- --------------------------------------------------------

--
-- Table structure for table `coursetable`
--

CREATE TABLE `coursetable` (
  `courseID` int(11) NOT NULL,
  `courseCode` varchar(5) NOT NULL,
  `courseName` varchar(50) NOT NULL,
  `courseUnit` int(2) NOT NULL,
  `gradeID` int(10) NOT NULL,
  `classID` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coursetable`
--

INSERT INTO `coursetable` (`courseID`, `courseCode`, `courseName`, `courseUnit`, `gradeID`, `classID`) VALUES
(1, '0', 'ENGLISH 11', 3, 1, 1),
(2, 'APLAN', 'AP ENGLISH LANGUAGE', 3, 1, 2),
(3, 'OTM', 'OPTIMIZATION TECHNIQUES', 3, 1, 2);

-- --------------------------------------------------------

--
-- Table structure for table `gendertable`
--

CREATE TABLE `gendertable` (
  `genderID` int(11) NOT NULL,
  `gender` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gendertable`
--

INSERT INTO `gendertable` (`genderID`, `gender`) VALUES
(1, 'Male'),
(2, 'Female'),
(3, 'Others');

-- --------------------------------------------------------

--
-- Table structure for table `gradetable`
--

CREATE TABLE `gradetable` (
  `gradeID` int(11) NOT NULL,
  `gradeName` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gradetable`
--

INSERT INTO `gradetable` (`gradeID`, `gradeName`) VALUES
(1, 'GRADE 10'),
(3, 'Grade 6'),
(4, 'Grade 7'),
(5, 'Grade 8'),
(6, 'Grade 9'),
(7, 'Grade 11'),
(8, 'Grade 12');

-- --------------------------------------------------------

--
-- Table structure for table `parent`
--

CREATE TABLE `parent` (
  `parentID` int(11) NOT NULL,
  `apartment` varchar(5) NOT NULL,
  `street` int(11) NOT NULL,
  `city` int(11) NOT NULL,
  `zip` int(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parent`
--

INSERT INTO `parent` (`parentID`, `apartment`, `street`, `city`, `zip`) VALUES
(3, '12', 1234, 0, 11223),
(9, '7', 4567, 1, 22045),
(26, '20', 1357, 0, 33014),
(27, '15', 7890, 2, 54001),
(28, '22', 4404, 0, 21206),
(30, '33', 1278, 0, 98001),
(144, '5', 1234, 1009, 36201);

-- --------------------------------------------------------

--
-- Table structure for table `registrationtable`
--

CREATE TABLE `registrationtable` (
  `registrationID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `subjectID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schooltable`
--

CREATE TABLE `schooltable` (
  `schoolID` int(11) NOT NULL,
  `schoolName` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `principal` int(11) NOT NULL,
  `phone` int(11) NOT NULL,
  `fax` int(11) NOT NULL,
  `website` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schooltable`
--

INSERT INTO `schooltable` (`schoolID`, `schoolName`, `location`, `principal`, `phone`, `fax`, `website`) VALUES
(1, 'ST THOMAS', 'BALTIMORE', 2, 9000, 9000, 'www.stthomas.edu'),
(2, 'ST CLARES', 'TANEYTOWN', 7, 8000, 8000, 'www.stclares.edu'),
(3, 'ST GREGORY', 'BALTIMORE', 7, 7000, 7000, 'www.stgregory.edu');

-- --------------------------------------------------------

--
-- Table structure for table `schoolyeartable`
--

CREATE TABLE `schoolyeartable` (
  `yearID` int(11) NOT NULL,
  `yearName` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schoolyeartable`
--

INSERT INTO `schoolyeartable` (`yearID`, `yearName`) VALUES
(1, '2025'),
(2, '2026-R'),
(3, '2024');

-- --------------------------------------------------------

--
-- Table structure for table `sectiontable`
--

CREATE TABLE `sectiontable` (
  `sectionID` int(11) NOT NULL,
  `sectionName` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sectiontable`
--

INSERT INTO `sectiontable` (`sectionID`, `sectionName`) VALUES
(1, '10001'),
(2, '10002'),
(3, '10006');

-- --------------------------------------------------------

--
-- Table structure for table `sms_replies`
--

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

--
-- Dumping data for table `sms_replies`
--

INSERT INTO `sms_replies` (`id`, `studentID`, `parentID`, `phone_number`, `message_body`, `message_type`, `status`, `teacher_notified`, `twilio_message_sid`, `received_at`, `read_at`, `teacher_response`, `response_sent_at`) VALUES
(1, NULL, NULL, '+14155551234', 'Thank you for the message', 'unknown_sender', 'unread', 0, 'SM1234567890abcdef', '2025-09-16 00:54:54', NULL, NULL, NULL),
(2, 24, 3, '+12405935728', 'Thank you for letting me know about Kolawole absence', 'general', 'unread', 0, 'SM1234567890abcdef', '2025-09-16 00:55:40', NULL, NULL, NULL),
(3, 24, 3, '+12405935728', 'Thank you for letting me know about Kolawole absence', 'general', 'unread', 0, 'SM1234567890abcdef', '2025-09-16 00:56:05', NULL, NULL, NULL),
(4, 24, 3, '+12405935728', 'My child Kolawole was sick today, that\'s why he was absent', 'excuse', '', 0, 'SM1757984480', '2025-09-16 01:01:21', NULL, 'Thank you, I will', '2025-09-16 01:06:10');

-- --------------------------------------------------------

--
-- Table structure for table `stafftable`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `studentID` int(11) NOT NULL,
  `address` varchar(255) NOT NULL,
  `classID` int(11) NOT NULL,
  `gradeID` int(11) NOT NULL,
  `schoolyear` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`studentID`, `address`, `classID`, `gradeID`, `schoolyear`) VALUES
(24, '', 1, 1, 1),
(25, '123 Student Lane', 1, 1, 1),
(29, '', 1, 3, 2),
(31, '', 1, 2, 1),
(42, '42 Unity Road', 1, 3, 2025),
(43, '43 Peace Ave', 1, 3, 2025),
(44, '44 Hope St', 1, 3, 2025),
(45, '45 Grand Blvd', 1, 3, 2025),
(46, '46 Lake Dr', 1, 3, 2025),
(47, '47 Forest Rd', 1, 3, 2025),
(48, '48 Greenway', 1, 3, 2025),
(49, '49 Maple Ln', 1, 3, 2025),
(50, '50 Crescent Ave', 1, 3, 2025),
(51, '51 Unity Road', 2, 4, 2025),
(52, '52 Peace Ave', 2, 4, 2025),
(53, '53 Hope St', 2, 4, 2025),
(54, '54 Grand Blvd', 2, 4, 2025),
(55, '55 Lake Dr', 2, 4, 2025),
(56, '56 Forest Rd', 2, 4, 2025),
(57, '57 Greenway', 2, 4, 2025),
(58, '58 Maple Ln', 2, 4, 2025),
(59, '59 Crescent Ave', 2, 4, 2025),
(60, '60 Unity Road', 3, 5, 2025),
(61, '61 Peace Ave', 3, 5, 2025),
(62, '62 Hope St', 3, 5, 2025),
(63, '63 Grand Blvd', 3, 5, 2025),
(64, '64 Lake Dr', 3, 5, 2025),
(65, '65 Forest Rd', 3, 5, 2025),
(66, '66 Greenway', 3, 5, 2025),
(67, '67 Maple Ln', 3, 5, 2025),
(68, '68 Crescent Ave', 3, 5, 2025),
(69, '69 Unity Road', 4, 6, 2025),
(70, '70 Peace Ave', 4, 6, 2025),
(71, '71 Hope St', 4, 6, 2025),
(72, '72 Grand Blvd', 4, 6, 2025),
(73, '73 Lake Dr', 4, 6, 2025),
(74, '74 Forest Rd', 4, 6, 2025),
(75, '75 Greenway', 4, 6, 2025),
(76, '76 Maple Ln', 4, 6, 2025),
(77, '77 Crescent Ave', 4, 6, 2025),
(78, '78 Unity Road', 5, 7, 2025),
(79, '79 Peace Ave', 5, 7, 2025),
(80, '80 Hope St', 5, 7, 2025),
(81, '81 Grand Blvd', 5, 7, 2025),
(82, '82 Lake Dr', 5, 7, 2025),
(83, '83 Forest Rd', 5, 7, 2025),
(84, '84 Greenway', 5, 7, 2025),
(85, '85 Maple Ln', 5, 7, 2025),
(86, '86 Crescent Ave', 5, 7, 2025),
(87, '87 Unity Road', 6, 8, 2025),
(88, '88 Peace Ave', 6, 8, 2025),
(89, '89 Hope St', 6, 8, 2025),
(90, '90 Grand Blvd', 6, 8, 2025),
(91, '91 Lake Dr', 6, 8, 2025),
(92, '92 Forest Rd', 6, 8, 2025),
(93, '93 Greenway', 6, 8, 2025),
(94, '94 Maple Ln', 6, 8, 2025),
(95, '95 Crescent Ave', 6, 8, 2025),
(96, '96 Unity Road', 7, 5, 2025),
(97, '97 Peace Ave', 7, 5, 2025),
(98, '98 Hope St', 7, 5, 2025),
(99, '99 Grand Blvd', 7, 5, 2025),
(100, '100 Lake Dr', 7, 5, 2025),
(101, '101 Forest Rd', 7, 5, 2025),
(102, '102 Greenway', 7, 5, 2025),
(103, '103 Maple Ln', 7, 5, 2025),
(104, '104 Crescent Ave', 7, 5, 2025),
(105, '105 Unity Road', 8, 6, 2025),
(106, '106 Peace Ave', 8, 6, 2025),
(107, '107 Hope St', 8, 6, 2025),
(108, '108 Grand Blvd', 8, 6, 2025),
(109, '109 Lake Dr', 8, 6, 2025),
(110, '110 Forest Rd', 8, 6, 2025),
(111, '111 Greenway', 8, 6, 2025),
(112, '112 Maple Ln', 8, 6, 2025),
(113, '113 Crescent Ave', 8, 6, 2025),
(114, '114 Unity Road', 9, 7, 2025),
(115, '115 Peace Ave', 9, 7, 2025),
(116, '116 Hope St', 9, 7, 2025),
(117, '117 Grand Blvd', 9, 7, 2025),
(118, '118 Lake Dr', 9, 7, 2025),
(119, '119 Forest Rd', 9, 7, 2025),
(120, '120 Greenway', 9, 7, 2025),
(121, '121 Maple Ln', 9, 7, 2025),
(122, '122 Crescent Ave', 9, 7, 2025),
(123, '123 Unity Road', 10, 8, 2025),
(124, '124 Peace Ave', 10, 8, 2025),
(125, '125 Hope St', 10, 8, 2025),
(126, '126 Grand Blvd', 10, 8, 2025),
(127, '127 Lake Dr', 10, 8, 2025),
(128, '128 Forest Rd', 10, 8, 2025),
(129, '129 Greenway', 10, 8, 2025),
(130, '130 Maple Ln', 10, 8, 2025),
(131, '131 Crescent Ave', 10, 8, 2025),
(132, '132 Oak St', 11, 8, 2025),
(133, '133 Pine St', 11, 8, 2025),
(134, '134 Pearl St', 11, 8, 2025),
(135, '135 Willow Ave', 11, 8, 2025),
(136, '136 Ivy Lane', 11, 8, 2025),
(137, '137 Birch Rd', 11, 8, 2025),
(138, '138 Ash Ave', 11, 8, 2025),
(139, '139 Cedar Blvd', 11, 8, 2025),
(140, '140 River Rd', 11, 8, 2025),
(141, '141 Garden Ave', 11, 8, 2025);

-- --------------------------------------------------------

--
-- Table structure for table `studentparenttable`
--

CREATE TABLE `studentparenttable` (
  `recordID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `parentid` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `studentparenttable`
--

INSERT INTO `studentparenttable` (`recordID`, `studentID`, `parentid`) VALUES
(7, 24, 3),
(8, 29, 3),
(9, 31, 9),
(10, 25, 9),
(11, 42, 26),
(12, 43, 26),
(13, 52, 144),
(14, 53, 144),
(15, 45, 3),
(16, 44, 3),
(17, 48, 144),
(18, 96, 145),
(19, 51, 27),
(20, 100, 28),
(21, 72, 30),
(22, 54, 146),
(23, 68, 146),
(24, 124, 147),
(25, 110, 147),
(26, 82, 148),
(27, 138, 148),
(28, 128, 149),
(29, 14, 150),
(30, 114, 151),
(31, 46, 152),
(32, 13, 153),
(33, 16, 154),
(34, 57, 155);

-- --------------------------------------------------------

--
-- Table structure for table `studentschedule`
--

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

--
-- Dumping data for table `studentschedule`
--

INSERT INTO `studentschedule` (`scheduleID`, `studentID`, `classID`, `subjectID`, `dayOfWeek`, `period`, `startTime`, `endTime`) VALUES
(1, 24, 1, 1, 'Monday', '1st', '08:00:00', '08:45:00'),
(2, 24, 1, 2, 'Monday', '2nd', '09:00:00', '09:45:00'),
(3, 24, 2, 3, 'Tuesday', '1st', '08:00:00', '08:45:00'),
(4, 24, 2, 4, 'Tuesday', '2nd', '09:00:00', '09:45:00'),
(5, 24, 3, 5, 'Wednesday', '1st', '08:00:00', '08:45:00'),
(6, 24, 3, 6, 'Wednesday', '2nd', '09:00:00', '09:45:00'),
(7, 24, 1, 7, 'Thursday', '1st', '08:00:00', '08:45:00'),
(8, 24, 2, 8, 'Thursday', '2nd', '09:00:00', '09:45:00'),
(9, 24, 3, 9, 'Friday', '1st', '08:00:00', '08:45:00'),
(10, 24, 1, 10, 'Friday', '2nd', '09:00:00', '09:45:00'),
(11, 29, 1, 2, 'Monday', '1st', '08:00:00', '08:45:00'),
(12, 29, 1, 3, 'Monday', '2nd', '09:00:00', '09:45:00'),
(13, 29, 2, 4, 'Tuesday', '1st', '08:00:00', '08:45:00'),
(14, 29, 2, 5, 'Tuesday', '2nd', '09:00:00', '09:45:00'),
(15, 29, 3, 6, 'Wednesday', '1st', '08:00:00', '08:45:00'),
(16, 29, 3, 7, 'Wednesday', '2nd', '09:00:00', '09:45:00'),
(17, 29, 1, 8, 'Thursday', '1st', '08:00:00', '08:45:00'),
(18, 29, 2, 9, 'Thursday', '2nd', '09:00:00', '09:45:00'),
(19, 29, 3, 10, 'Friday', '1st', '08:00:00', '08:45:00'),
(20, 29, 1, 1, 'Friday', '2nd', '09:00:00', '09:45:00'),
(21, 31, 1, 3, 'Monday', '1st', '08:00:00', '08:45:00'),
(22, 31, 1, 4, 'Monday', '2nd', '09:00:00', '09:45:00'),
(23, 31, 2, 5, 'Tuesday', '1st', '08:00:00', '08:45:00'),
(24, 31, 2, 6, 'Tuesday', '2nd', '09:00:00', '09:45:00'),
(25, 31, 3, 7, 'Wednesday', '1st', '08:00:00', '08:45:00'),
(26, 31, 3, 8, 'Wednesday', '2nd', '09:00:00', '09:45:00'),
(27, 31, 1, 9, 'Thursday', '1st', '08:00:00', '08:45:00'),
(28, 31, 2, 10, 'Thursday', '2nd', '09:00:00', '09:45:00'),
(29, 31, 3, 1, 'Friday', '1st', '08:00:00', '08:45:00'),
(30, 31, 1, 2, 'Friday', '2nd', '09:00:00', '09:45:00'),
(31, 25, 1, 4, 'Monday', '1st', '08:00:00', '08:45:00'),
(32, 25, 1, 5, 'Monday', '2nd', '09:00:00', '09:45:00'),
(33, 25, 2, 6, 'Tuesday', '1st', '08:00:00', '08:45:00'),
(34, 25, 2, 7, 'Tuesday', '2nd', '09:00:00', '09:45:00'),
(35, 25, 3, 8, 'Wednesday', '1st', '08:00:00', '08:45:00'),
(36, 25, 3, 9, 'Wednesday', '2nd', '09:00:00', '09:45:00'),
(37, 25, 1, 10, 'Thursday', '1st', '08:00:00', '08:45:00'),
(38, 25, 2, 1, 'Thursday', '2nd', '09:00:00', '09:45:00'),
(39, 25, 3, 2, 'Friday', '1st', '08:00:00', '08:45:00'),
(40, 25, 1, 3, 'Friday', '2nd', '09:00:00', '09:45:00'),
(41, 42, 2, 5, 'Monday', '1st', '08:00:00', '08:45:00'),
(42, 42, 2, 6, 'Monday', '2nd', '09:00:00', '09:45:00'),
(43, 42, 2, 7, 'Tuesday', '1st', '08:00:00', '08:45:00'),
(44, 42, 3, 8, 'Tuesday', '2nd', '09:00:00', '09:45:00'),
(45, 42, 3, 9, 'Wednesday', '1st', '08:00:00', '08:45:00'),
(46, 42, 3, 10, 'Wednesday', '2nd', '09:00:00', '09:45:00'),
(47, 42, 2, 1, 'Thursday', '1st', '08:00:00', '08:45:00'),
(48, 42, 3, 2, 'Thursday', '2nd', '09:00:00', '09:45:00'),
(49, 42, 2, 3, 'Friday', '1st', '08:00:00', '08:45:00'),
(50, 42, 3, 4, 'Friday', '2nd', '09:00:00', '09:45:00'),
(51, 43, 2, 6, 'Monday', '1st', '08:00:00', '08:45:00'),
(52, 43, 2, 7, 'Monday', '2nd', '09:00:00', '09:45:00'),
(53, 43, 2, 8, 'Tuesday', '1st', '08:00:00', '08:45:00'),
(54, 43, 3, 9, 'Tuesday', '2nd', '09:00:00', '09:45:00'),
(55, 43, 3, 10, 'Wednesday', '1st', '08:00:00', '08:45:00'),
(56, 43, 3, 1, 'Wednesday', '2nd', '09:00:00', '09:45:00'),
(57, 43, 2, 2, 'Thursday', '1st', '08:00:00', '08:45:00'),
(58, 43, 3, 3, 'Thursday', '2nd', '09:00:00', '09:45:00'),
(59, 43, 2, 4, 'Friday', '1st', '08:00:00', '08:45:00'),
(60, 43, 3, 5, 'Friday', '2nd', '09:00:00', '09:45:00');

-- --------------------------------------------------------

--
-- Table structure for table `student_grades`
--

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

--
-- Dumping data for table `student_grades`
--

INSERT INTO `student_grades` (`gradeID`, `studentID`, `assignmentID`, `pointsEarned`, `letterGrade`, `percentage`, `submittedDate`, `gradedDate`, `comments`, `created_at`, `updated_at`) VALUES
(1, 25, 1, 90.00, 'A-', 90.00, '2025-08-10', '2025-08-11', 'Excellent', '2025-08-15 17:48:01', '2025-08-15 17:48:01'),
(2, 25, 2, 47.50, 'A', 95.00, '2025-08-13', '2025-08-13', 'Exellent ', '2025-08-15 17:48:01', '2025-08-15 17:48:01'),
(3, 25, 3, 188.00, 'A', 94.00, '2025-08-06', '2025-08-07', 'Pass', '2025-08-15 17:49:35', '2025-08-15 17:49:35'),
(4, 25, 4, 88.00, 'B+', 88.00, '2025-08-13', '2025-08-15', 'Pass', '2025-08-15 17:49:35', '2025-08-15 17:49:35'),
(5, 25, 6, 87.00, 'B+', 87.00, '2025-08-05', '2025-08-06', 'Passed', '2025-08-15 17:56:48', '2025-08-15 17:56:48'),
(6, 25, 7, 45.00, 'A-', 90.00, '2025-08-06', '2025-08-06', 'Passed', '2025-08-15 17:56:48', '2025-08-15 17:56:48'),
(7, 25, 8, 63.75, 'B', 85.00, '2025-08-13', '2025-08-13', 'Passed', '2025-08-15 17:58:35', '2025-08-15 17:58:35'),
(8, 25, 9, 92.00, 'A', 92.00, '2025-08-11', '2025-08-12', 'Passed', '2025-08-15 17:58:35', '2025-08-15 17:58:35'),
(9, 25, 11, 90.00, 'A-', 90.00, '2025-08-13', '2025-08-13', 'Passed', '2025-08-15 18:01:09', '2025-08-15 18:01:09'),
(10, 25, 12, 76.00, 'A', 95.00, '2025-08-05', '2025-08-05', 'Passed', '2025-08-15 18:01:09', '2025-08-15 18:01:09'),
(11, 25, 13, 132.00, 'B+', 88.00, '2025-08-07', '2025-08-08', 'Passed', '2025-08-15 18:02:57', '2025-08-15 18:02:57'),
(12, 25, 14, 109.20, 'A-', 91.00, '2025-08-05', '2025-08-11', 'Excellent', '2025-08-15 18:02:57', '2025-08-15 18:02:57'),
(13, 25, 16, 83.00, 'B', 83.00, '2025-08-14', '2025-08-15', 'Excellent', '2025-08-15 18:04:53', '2025-08-15 18:04:53'),
(14, 25, 17, 69.60, 'B+', 87.00, '2025-08-11', '2025-08-15', 'Passed', '2025-08-15 18:04:53', '2025-08-15 18:04:53'),
(15, 25, 18, 82.00, 'B-', 82.00, '2025-08-11', '2025-08-12', 'Passed', '2025-08-15 18:06:35', '2025-08-15 18:06:35'),
(16, 25, 19, 108.00, 'A-', 90.00, '2025-08-15', '2025-08-15', 'Passed', '2025-08-15 18:06:35', '2025-08-15 18:06:35'),
(17, 29, 1, 91.00, 'A-', 91.00, '2025-08-10', '2025-08-12', 'Great try', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(18, 29, 2, 74.00, 'C', 74.00, '2025-08-12', '2025-08-13', 'Can improve', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(19, 29, 3, 89.00, 'B+', 89.00, '2025-08-14', '2025-08-15', 'Nice work', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(20, 29, 4, 85.00, 'B', 85.00, '2025-08-15', '2025-08-16', 'Well done', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(21, 29, 5, 94.00, 'A', 94.00, '2025-08-17', '2025-08-18', 'Excellent', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(22, 29, 6, 68.00, 'D+', 68.00, '2025-08-19', '2025-08-20', 'Needs attention', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(23, 29, 7, 82.00, 'B', 82.00, '2025-08-20', '2025-08-21', 'Consistent effort', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(24, 29, 8, 79.00, 'C+', 79.00, '2025-08-22', '2025-08-23', 'Steady', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(25, 29, 9, 70.00, 'C', 70.00, '2025-08-23', '2025-08-24', 'Just enough', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(26, 29, 10, 88.00, 'B+', 88.00, '2025-08-25', '2025-08-26', 'Good result', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(27, 29, 11, 84.00, 'B', 84.00, '2025-08-27', '2025-08-28', 'Solid', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(28, 29, 12, 73.00, 'C', 73.00, '2025-08-29', '2025-08-30', 'Keep trying', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(29, 29, 13, 96.00, 'A', 96.00, '2025-08-31', '2025-09-01', 'Superior', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(30, 29, 14, 61.00, 'D', 61.00, '2025-09-02', '2025-09-03', 'Work needed', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(31, 29, 15, 77.00, 'C+', 77.00, '2025-09-04', '2025-09-05', 'Decent comeback', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(32, 29, 16, 88.00, 'B+', 88.00, '2025-09-06', '2025-09-07', 'Fantastic progress', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(33, 31, 1, 72.00, 'C', 72.00, '2025-08-10', '2025-08-12', 'Solid attempt', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(34, 31, 2, 80.00, 'B-', 80.00, '2025-08-12', '2025-08-13', 'Well done', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(35, 31, 3, 65.00, 'D', 65.00, '2025-08-14', '2025-08-15', 'Study harder', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(36, 31, 4, 87.00, 'B+', 87.00, '2025-08-15', '2025-08-16', 'Great improvement', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(37, 31, 5, 79.00, 'C+', 79.00, '2025-08-17', '2025-08-18', 'More effort', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(38, 31, 6, 88.00, 'B+', 88.00, '2025-08-19', '2025-08-20', 'Nearly perfect', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(39, 31, 7, 73.00, 'C', 73.00, '2025-08-20', '2025-08-21', 'You can do more', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(40, 31, 8, 95.00, 'A', 95.00, '2025-08-22', '2025-08-23', 'Excellent', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(41, 31, 9, 80.00, 'B-', 80.00, '2025-08-23', '2025-08-24', 'Solid', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(42, 31, 10, 85.00, 'B', 85.00, '2025-08-25', '2025-08-26', 'Reaching high', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(43, 31, 11, 91.00, 'A-', 91.00, '2025-08-27', '2025-08-28', 'Well above average', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(44, 31, 12, 72.00, 'C', 72.00, '2025-08-29', '2025-08-30', 'Meet with teacher', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(45, 31, 13, 82.00, 'B', 82.00, '2025-08-31', '2025-09-01', 'Solid understanding', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(46, 31, 14, 66.00, 'D+', 66.00, '2025-09-02', '2025-09-03', 'Basic grasp', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(47, 31, 15, 74.00, 'C', 74.00, '2025-09-04', '2025-09-05', 'Keep pushing', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(48, 31, 16, 89.00, 'B+', 89.00, '2025-09-06', '2025-09-07', 'Great focus', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(49, 42, 1, 95.00, 'A', 95.00, '2025-08-10', '2025-08-12', 'Outstanding', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(50, 42, 2, 84.00, 'B', 84.00, '2025-08-12', '2025-08-13', 'Consistent', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(51, 42, 3, 91.00, 'A-', 91.00, '2025-08-14', '2025-08-15', 'Impressive', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(52, 42, 4, 72.00, 'C', 72.00, '2025-08-15', '2025-08-16', 'Good try', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(53, 42, 5, 88.00, 'B+', 88.00, '2025-08-17', '2025-08-18', 'Good recovery', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(54, 42, 6, 90.00, 'A-', 90.00, '2025-08-19', '2025-08-20', 'Excellent', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(55, 42, 7, 77.00, 'C+', 77.00, '2025-08-20', '2025-08-21', 'Nice comeback', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(56, 42, 8, 89.00, 'B+', 89.00, '2025-08-22', '2025-08-23', 'Strong work', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(57, 42, 9, 83.00, 'B', 83.00, '2025-08-23', '2025-08-24', 'Steady result', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(58, 42, 10, 75.00, 'C+', 75.00, '2025-08-25', '2025-08-26', 'Work a bit more', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(59, 42, 11, 87.00, 'B+', 87.00, '2025-08-27', '2025-08-28', 'Well done', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(60, 42, 12, 80.00, 'B-', 80.00, '2025-08-29', '2025-08-30', 'Keep the pace', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(61, 42, 13, 69.00, 'D+', 69.00, '2025-08-31', '2025-09-01', 'More revision', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(62, 42, 14, 78.00, 'C+', 78.00, '2025-09-02', '2025-09-03', 'Nice bump up', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(63, 42, 15, 92.00, 'A', 92.00, '2025-09-04', '2025-09-05', 'Bravo!', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(64, 42, 16, 88.00, 'B+', 88.00, '2025-09-06', '2025-09-07', 'Keep excelling', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(65, 43, 1, 83.00, 'B', 83.00, '2025-08-10', '2025-08-12', 'Solid effort', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(66, 43, 2, 79.00, 'C+', 79.00, '2025-08-12', '2025-08-13', 'On the right track', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(67, 43, 3, 90.00, 'A-', 90.00, '2025-08-14', '2025-08-15', 'Excellent!', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(68, 43, 4, 70.00, 'C', 70.00, '2025-08-15', '2025-08-16', 'Needs more practice', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(69, 43, 5, 81.00, 'B-', 81.00, '2025-08-17', '2025-08-18', 'Good result', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(70, 43, 6, 73.00, 'C', 73.00, '2025-08-19', '2025-08-20', 'Okay', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(71, 43, 7, 84.00, 'B', 84.00, '2025-08-20', '2025-08-21', 'Very consistent', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(72, 43, 8, 91.00, 'A-', 91.00, '2025-08-22', '2025-08-23', 'Great progress', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(73, 43, 9, 65.00, 'D', 65.00, '2025-08-23', '2025-08-24', 'Can improve', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(74, 43, 10, 69.00, 'D+', 69.00, '2025-08-25', '2025-08-26', 'Try harder', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(75, 43, 11, 90.00, 'A-', 90.00, '2025-08-27', '2025-08-28', 'Happy with this', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(76, 43, 12, 88.00, 'B+', 88.00, '2025-08-29', '2025-08-30', 'Very resilient', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(77, 43, 13, 72.00, 'C', 72.00, '2025-08-31', '2025-09-01', 'Keep it up', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(78, 43, 14, 87.00, 'B+', 87.00, '2025-09-02', '2025-09-03', 'Splendid', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(79, 43, 15, 66.00, 'D+', 66.00, '2025-09-04', '2025-09-05', 'Could be better', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(80, 43, 16, 92.00, 'A', 92.00, '2025-09-06', '2025-09-07', 'Fantastic', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(81, 44, 1, 76.00, 'C+', 76.00, '2025-08-10', '2025-08-12', 'Satisfactory', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(82, 44, 2, 71.00, 'C', 71.00, '2025-08-12', '2025-08-13', 'Could improve', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(83, 44, 3, 80.00, 'B-', 80.00, '2025-08-14', '2025-08-15', 'Well started', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(84, 44, 4, 82.00, 'B', 82.00, '2025-08-15', '2025-08-16', 'Getting there', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(85, 44, 5, 79.00, 'C+', 79.00, '2025-08-17', '2025-08-18', 'Needs effort', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(86, 44, 6, 75.00, 'C+', 75.00, '2025-08-19', '2025-08-20', 'Can progress', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(87, 44, 7, 89.00, 'B+', 89.00, '2025-08-20', '2025-08-21', 'Well done', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(88, 44, 8, 73.00, 'C', 73.00, '2025-08-22', '2025-08-23', 'Just ok', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(89, 44, 9, 86.00, 'B', 86.00, '2025-08-23', '2025-08-24', 'Improving', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(90, 44, 10, 82.00, 'B', 82.00, '2025-08-25', '2025-08-26', 'Nice one', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(91, 44, 11, 93.00, 'A', 93.00, '2025-08-27', '2025-08-28', 'Near perfect', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(92, 44, 12, 90.00, 'A-', 90.00, '2025-08-29', '2025-08-30', 'Very good', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(93, 44, 13, 70.00, 'C', 70.00, '2025-08-31', '2025-09-01', 'Could revise', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(94, 44, 14, 80.00, 'B-', 80.00, '2025-09-02', '2025-09-03', 'Almost there', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(95, 44, 15, 67.00, 'D+', 67.00, '2025-09-04', '2025-09-05', 'Must concentrate', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(96, 44, 16, 88.00, 'B+', 88.00, '2025-09-06', '2025-09-07', 'Keep it up', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(97, 45, 1, 92.00, 'A', 92.00, '2025-08-10', '2025-08-12', 'Perfect score', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(98, 45, 2, 79.00, 'C+', 79.00, '2025-08-12', '2025-08-13', 'Average', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(99, 45, 3, 84.00, 'B', 84.00, '2025-08-14', '2025-08-15', 'Truly good', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(100, 45, 4, 95.00, 'A', 95.00, '2025-08-15', '2025-08-16', 'Awesome', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(101, 45, 5, 80.00, 'B-', 80.00, '2025-08-17', '2025-08-18', 'Fair', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(102, 45, 6, 74.00, 'C', 74.00, '2025-08-19', '2025-08-20', 'Just enough', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(103, 45, 7, 81.00, 'B-', 81.00, '2025-08-20', '2025-08-21', 'Passed', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(104, 45, 8, 90.00, 'A-', 90.00, '2025-08-22', '2025-08-23', 'Amazing', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(105, 45, 9, 84.00, 'B', 84.00, '2025-08-23', '2025-08-24', 'Full marks', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(106, 45, 10, 69.00, 'D+', 69.00, '2025-08-25', '2025-08-26', 'Tighten up', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(107, 45, 11, 85.00, 'B', 85.00, '2025-08-27', '2025-08-28', 'Bravo', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(108, 45, 12, 89.00, 'B+', 89.00, '2025-08-29', '2025-08-30', 'Super work', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(109, 45, 13, 90.00, 'A-', 90.00, '2025-08-31', '2025-09-01', 'Fantastic', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(110, 45, 14, 82.00, 'B', 82.00, '2025-09-02', '2025-09-03', 'Well deserved', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(111, 45, 15, 76.00, 'C+', 76.00, '2025-09-04', '2025-09-05', 'Can push more', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(112, 45, 16, 91.00, 'A-', 91.00, '2025-09-06', '2025-09-07', 'Great finisher', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(113, 46, 1, 66.00, 'D+', 66.00, '2025-08-10', '2025-08-12', 'Try harder', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(114, 46, 2, 83.00, 'B', 83.00, '2025-08-12', '2025-08-13', 'Much improved', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(115, 46, 3, 71.00, 'C', 71.00, '2025-08-14', '2025-08-15', 'Satisfactory', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(116, 46, 4, 73.00, 'C', 73.00, '2025-08-15', '2025-08-16', 'Basic grasp', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(117, 46, 5, 87.00, 'B+', 87.00, '2025-08-17', '2025-08-18', 'Good effort', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(118, 46, 6, 70.00, 'C', 70.00, '2025-08-19', '2025-08-20', 'Enough to pass', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(119, 46, 7, 90.00, 'A-', 90.00, '2025-08-20', '2025-08-21', 'Excellent understanding', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(120, 46, 8, 79.00, 'C+', 79.00, '2025-08-22', '2025-08-23', 'Worked hard', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(121, 46, 9, 82.00, 'B', 82.00, '2025-08-23', '2025-08-24', 'Solid submitted', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(122, 46, 10, 93.00, 'A', 93.00, '2025-08-25', '2025-08-26', 'Top effort', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(123, 46, 11, 76.00, 'C+', 76.00, '2025-08-27', '2025-08-28', 'Steady but keep pushing', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(124, 46, 12, 81.00, 'B-', 81.00, '2025-08-29', '2025-08-30', 'Good progress', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(125, 46, 13, 67.00, 'D+', 67.00, '2025-08-31', '2025-09-01', 'More attention to details', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(126, 46, 14, 80.00, 'B-', 80.00, '2025-09-02', '2025-09-03', 'Average', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(127, 46, 15, 74.00, 'C', 74.00, '2025-09-04', '2025-09-05', 'Meets standard', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(128, 46, 16, 89.00, 'B+', 89.00, '2025-09-06', '2025-09-07', 'Nice finish', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(129, 47, 1, 88.00, 'B+', 88.00, '2025-08-10', '2025-08-12', 'Steady improvement', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(130, 47, 2, 92.00, 'A', 92.00, '2025-08-12', '2025-08-13', 'Great execution', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(131, 47, 3, 75.00, 'C+', 75.00, '2025-08-14', '2025-08-15', 'Fair result', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(132, 47, 4, 85.00, 'B', 85.00, '2025-08-15', '2025-08-16', 'Solid score', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(133, 47, 5, 91.00, 'A-', 91.00, '2025-08-17', '2025-08-18', 'Bright student', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(134, 47, 6, 68.00, 'D+', 68.00, '2025-08-19', '2025-08-20', 'Try to focus more', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(135, 47, 7, 83.00, 'B', 83.00, '2025-08-20', '2025-08-21', 'Well done!', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(136, 47, 8, 80.00, 'B-', 80.00, '2025-08-22', '2025-08-23', 'Good understanding', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(137, 47, 9, 94.00, 'A', 94.00, '2025-08-23', '2025-08-24', 'Superb', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(138, 47, 10, 79.00, 'C+', 79.00, '2025-08-25', '2025-08-26', 'Keep trying', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(139, 47, 11, 74.00, 'C', 74.00, '2025-08-27', '2025-08-28', 'Needs revision', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(140, 47, 12, 87.00, 'B+', 87.00, '2025-08-29', '2025-08-30', 'Solid working', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(141, 47, 13, 77.00, 'C+', 77.00, '2025-08-31', '2025-09-01', 'Well improved', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(142, 47, 14, 84.00, 'B', 84.00, '2025-09-02', '2025-09-03', 'Nice focus', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(143, 47, 15, 80.00, 'B-', 80.00, '2025-09-04', '2025-09-05', 'Good attitude', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(144, 47, 16, 72.00, 'C', 72.00, '2025-09-06', '2025-09-07', 'Keep working on it', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(145, 48, 1, 90.00, 'A-', 90.00, '2025-08-10', '2025-08-12', 'Very strong', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(146, 48, 2, 87.00, 'B+', 87.00, '2025-08-12', '2025-08-13', 'Good learner', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(147, 48, 3, 80.00, 'B-', 80.00, '2025-08-14', '2025-08-15', 'Clear result', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(148, 48, 4, 86.00, 'B+', 86.00, '2025-08-15', '2025-08-16', 'Strong', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(149, 48, 5, 76.00, 'C+', 76.00, '2025-08-17', '2025-08-18', 'Consistent', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(150, 48, 6, 95.00, 'A', 95.00, '2025-08-19', '2025-08-20', 'Excellent memory', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(151, 48, 7, 84.00, 'B', 84.00, '2025-08-20', '2025-08-21', 'Enjoying class', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(152, 48, 8, 92.00, 'A-', 92.00, '2025-08-22', '2025-08-23', 'Amazing', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(153, 48, 9, 93.00, 'A', 93.00, '2025-08-23', '2025-08-24', 'Mastery', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(154, 48, 10, 77.00, 'C+', 77.00, '2025-08-25', '2025-08-26', 'Still strong', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(155, 48, 11, 88.00, 'B+', 88.00, '2025-08-27', '2025-08-28', 'Continues effort', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(156, 48, 12, 83.00, 'B', 83.00, '2025-08-29', '2025-08-30', 'Very steady', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(157, 48, 13, 74.00, 'C', 74.00, '2025-08-31', '2025-09-01', 'Minimum goal met', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(158, 48, 14, 85.00, 'B', 85.00, '2025-09-02', '2025-09-03', 'Pleased overall', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(159, 48, 15, 69.00, 'D+', 69.00, '2025-09-04', '2025-09-05', 'Can do more', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(160, 48, 16, 90.00, 'A-', 90.00, '2025-09-06', '2025-09-07', 'Outstanding finish', '2025-08-19 16:52:28', '2025-08-19 16:52:28'),
(161, 24, 1, 85.00, 'B', 85.00, '2025-08-10', '2025-08-12', 'Good job', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(162, 24, 2, 90.00, 'A-', 90.00, '2025-08-12', '2025-08-13', 'Well done', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(163, 24, 3, 70.00, 'C', 70.00, '2025-08-14', '2025-08-15', 'Needs improvement', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(164, 24, 4, 95.00, 'A', 95.00, '2025-08-15', '2025-08-16', 'Excellent', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(165, 24, 5, 88.00, 'B+', 88.00, '2025-08-17', '2025-08-18', 'Nice effort', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(166, 24, 6, 75.00, 'C+', 75.00, '2025-08-19', '2025-08-20', 'Try harder', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(167, 24, 7, 82.00, 'B', 82.00, '2025-08-20', '2025-08-21', 'Good progress', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(168, 24, 8, 90.00, 'A-', 90.00, '2025-08-22', '2025-08-23', 'Very good', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(169, 24, 9, 65.00, 'D', 65.00, '2025-08-23', '2025-08-24', 'Below average', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(170, 24, 10, 78.00, 'C+', 78.00, '2025-08-25', '2025-08-26', 'Can do better', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(171, 24, 11, 80.00, 'B-', 80.00, '2025-08-27', '2025-08-28', 'Solid work', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(172, 24, 12, 73.00, 'C', 73.00, '2025-08-29', '2025-08-30', 'Satisfactory', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(173, 24, 13, 92.00, 'A', 92.00, '2025-08-31', '2025-09-01', 'Top of class', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(174, 24, 14, 68.00, 'D+', 68.00, '2025-09-02', '2025-09-03', 'Needs more practice', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(175, 24, 15, 77.00, 'C+', 77.00, '2025-09-04', '2025-09-05', 'Steady work', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(176, 24, 16, 88.00, 'B+', 88.00, '2025-09-06', '2025-09-07', 'Great improvement', '2025-08-19 16:54:16', '2025-08-19 16:54:16'),
(177, 49, 1, 83.00, 'B', 83.00, '2025-08-10', '2025-08-12', 'Solid effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(178, 49, 2, 75.00, 'C+', 75.00, '2025-08-12', '2025-08-13', 'Keep practicing', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(179, 49, 3, 80.00, 'B-', 80.00, '2025-08-14', '2025-08-15', 'Nice comeback', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(180, 49, 4, 89.00, 'B+', 89.00, '2025-08-15', '2025-08-16', 'Strong work', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(181, 49, 5, 85.00, 'B', 85.00, '2025-08-17', '2025-08-18', 'Great job!', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(182, 49, 6, 73.00, 'C', 73.00, '2025-08-19', '2025-08-20', 'Study more', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(183, 49, 7, 84.00, 'B', 84.00, '2025-08-20', '2025-08-21', 'Good', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(184, 49, 8, 91.00, 'A-', 91.00, '2025-08-22', '2025-08-23', 'Impressive', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(185, 49, 9, 82.00, 'B', 82.00, '2025-08-23', '2025-08-24', 'Steady improvement', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(186, 49, 10, 87.00, 'B+', 87.00, '2025-08-25', '2025-08-26', 'Exceptional', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(187, 49, 11, 90.00, 'A-', 90.00, '2025-08-27', '2025-08-28', 'Excellent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(188, 49, 12, 72.00, 'C', 72.00, '2025-08-29', '2025-08-30', 'Could be better', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(189, 49, 13, 78.00, 'C+', 78.00, '2025-08-31', '2025-09-01', 'Solid improvement', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(190, 49, 14, 87.00, 'B+', 87.00, '2025-09-02', '2025-09-03', 'Splendid finish', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(191, 49, 15, 66.00, 'D+', 66.00, '2025-09-04', '2025-09-05', 'Needs more focus', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(192, 49, 16, 92.00, 'A', 92.00, '2025-09-06', '2025-09-07', 'Best result!', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(193, 50, 1, 76.00, 'C+', 76.00, '2025-08-10', '2025-08-12', 'Satisfactory', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(194, 50, 2, 88.00, 'B+', 88.00, '2025-08-12', '2025-08-13', 'Good application', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(195, 50, 3, 82.00, 'B', 82.00, '2025-08-14', '2025-08-15', 'Well tried', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(196, 50, 4, 90.00, 'A-', 90.00, '2025-08-15', '2025-08-16', 'Great improvement', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(197, 50, 5, 79.00, 'C+', 79.00, '2025-08-17', '2025-08-18', 'Keep practicing', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(198, 50, 6, 75.00, 'C+', 75.00, '2025-08-19', '2025-08-20', 'Needs effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(199, 50, 7, 89.00, 'B+', 89.00, '2025-08-20', '2025-08-21', 'Good growth', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(200, 50, 8, 90.00, 'A-', 90.00, '2025-08-22', '2025-08-23', 'Shows mastery', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(201, 50, 9, 86.00, 'B', 86.00, '2025-08-23', '2025-08-24', 'Getting better', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(202, 50, 10, 82.00, 'B', 82.00, '2025-08-25', '2025-08-26', 'Solid exam', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(203, 50, 11, 93.00, 'A', 93.00, '2025-08-27', '2025-08-28', 'Top marks', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(204, 50, 12, 90.00, 'A-', 90.00, '2025-08-29', '2025-08-30', 'Excellent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(205, 50, 13, 70.00, 'C', 70.00, '2025-08-31', '2025-09-01', 'Try harder', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(206, 50, 14, 80.00, 'B-', 80.00, '2025-09-02', '2025-09-03', 'Fair effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(207, 50, 15, 67.00, 'D+', 67.00, '2025-09-04', '2025-09-05', 'More study needed', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(208, 50, 16, 88.00, 'B+', 88.00, '2025-09-06', '2025-09-07', 'Super effort!', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(209, 51, 1, 92.00, 'A', 92.00, '2025-08-10', '2025-08-12', 'Sharp mind', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(210, 51, 2, 77.00, 'C+', 77.00, '2025-08-12', '2025-08-13', 'Keep working', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(211, 51, 3, 84.00, 'B', 84.00, '2025-08-14', '2025-08-15', 'Positive trend', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(212, 51, 4, 95.00, 'A', 95.00, '2025-08-15', '2025-08-16', 'Excellent result', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(213, 51, 5, 80.00, 'B-', 80.00, '2025-08-17', '2025-08-18', 'Nice work', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(214, 51, 6, 74.00, 'C', 74.00, '2025-08-19', '2025-08-20', 'Put in more effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(215, 51, 7, 81.00, 'B-', 81.00, '2025-08-20', '2025-08-21', 'Passed', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(216, 51, 8, 90.00, 'A-', 90.00, '2025-08-22', '2025-08-23', 'Excellent job', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(217, 51, 9, 84.00, 'B', 84.00, '2025-08-23', '2025-08-24', 'Consistent performance', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(218, 51, 10, 69.00, 'D+', 69.00, '2025-08-25', '2025-08-26', 'Needs attention', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(219, 51, 11, 85.00, 'B', 85.00, '2025-08-27', '2025-08-28', 'Shows growth', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(220, 51, 12, 89.00, 'B+', 89.00, '2025-08-29', '2025-08-30', 'Great work', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(221, 51, 13, 90.00, 'A-', 90.00, '2025-08-31', '2025-09-01', 'Consistent high scores', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(222, 51, 14, 82.00, 'B', 82.00, '2025-09-02', '2025-09-03', 'Improving', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(223, 51, 15, 76.00, 'C+', 76.00, '2025-09-04', '2025-09-05', 'Average', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(224, 51, 16, 91.00, 'A-', 91.00, '2025-09-06', '2025-09-07', 'Major progress', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(225, 52, 1, 90.00, 'A-', 90.00, '2025-08-10', '2025-08-12', 'Very strong', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(226, 52, 2, 87.00, 'B+', 87.00, '2025-08-12', '2025-08-13', 'Good learner', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(227, 52, 3, 80.00, 'B-', 80.00, '2025-08-14', '2025-08-15', 'Clear result', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(228, 52, 4, 86.00, 'B+', 86.00, '2025-08-15', '2025-08-16', 'Strong', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(229, 52, 5, 76.00, 'C+', 76.00, '2025-08-17', '2025-08-18', 'Consistent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(230, 52, 6, 95.00, 'A', 95.00, '2025-08-19', '2025-08-20', 'Excellent memory', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(231, 52, 7, 84.00, 'B', 84.00, '2025-08-20', '2025-08-21', 'Enjoying class', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(232, 52, 8, 92.00, 'A-', 92.00, '2025-08-22', '2025-08-23', 'Amazing', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(233, 52, 9, 93.00, 'A', 93.00, '2025-08-23', '2025-08-24', 'Mastery', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(234, 52, 10, 77.00, 'C+', 77.00, '2025-08-25', '2025-08-26', 'Still strong', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(235, 52, 11, 88.00, 'B+', 88.00, '2025-08-27', '2025-08-28', 'Continues effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(236, 52, 12, 83.00, 'B', 83.00, '2025-08-29', '2025-08-30', 'Very steady', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(237, 52, 13, 74.00, 'C', 74.00, '2025-08-31', '2025-09-01', 'Minimum goal met', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(238, 52, 14, 85.00, 'B', 85.00, '2025-09-02', '2025-09-03', 'Pleased overall', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(239, 52, 15, 69.00, 'D+', 69.00, '2025-09-04', '2025-09-05', 'Can do more', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(240, 52, 16, 90.00, 'A-', 90.00, '2025-09-06', '2025-09-07', 'Outstanding finish', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(241, 53, 1, 82.00, 'B', 82.00, '2025-08-10', '2025-08-12', 'Solid effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(242, 53, 2, 70.00, 'C', 70.00, '2025-08-12', '2025-08-13', 'Fair', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(243, 53, 3, 81.00, 'B-', 81.00, '2025-08-14', '2025-08-15', 'Decent job', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(244, 53, 4, 84.00, 'B', 84.00, '2025-08-15', '2025-08-16', 'Much improved', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(245, 53, 5, 78.00, 'C+', 78.00, '2025-08-17', '2025-08-18', 'Needs effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(246, 53, 6, 67.00, 'D+', 67.00, '2025-08-19', '2025-08-20', 'Practice more', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(247, 53, 7, 95.00, 'A', 95.00, '2025-08-20', '2025-08-21', 'Bright', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(248, 53, 8, 81.00, 'B-', 81.00, '2025-08-22', '2025-08-23', 'Solid work', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(249, 53, 9, 84.00, 'B', 84.00, '2025-08-23', '2025-08-24', 'Good progress', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(250, 53, 10, 90.00, 'A-', 90.00, '2025-08-25', '2025-08-26', 'Strong score', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(251, 53, 11, 93.00, 'A', 93.00, '2025-08-27', '2025-08-28', 'Top marks', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(252, 53, 12, 89.00, 'B+', 89.00, '2025-08-29', '2025-08-30', 'Very high', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(253, 53, 13, 79.00, 'C+', 79.00, '2025-08-31', '2025-09-01', 'Regular result', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(254, 53, 14, 82.00, 'B', 82.00, '2025-09-02', '2025-09-03', 'Did well', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(255, 53, 15, 70.00, 'C', 70.00, '2025-09-04', '2025-09-05', 'Focus next time', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(256, 53, 16, 77.00, 'C+', 77.00, '2025-09-06', '2025-09-07', 'Nice completion', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(257, 54, 1, 90.00, 'A-', 90.00, '2025-08-10', '2025-08-12', 'Strong start', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(258, 54, 2, 93.00, 'A', 93.00, '2025-08-12', '2025-08-13', 'Excellent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(259, 54, 3, 71.00, 'C', 71.00, '2025-08-14', '2025-08-15', 'Almost there', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(260, 54, 4, 76.00, 'C+', 76.00, '2025-08-15', '2025-08-16', 'Try harder', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(261, 54, 5, 81.00, 'B-', 81.00, '2025-08-17', '2025-08-18', 'Not bad', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(262, 54, 6, 96.00, 'A', 96.00, '2025-08-19', '2025-08-20', 'Outstanding', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(263, 54, 7, 80.00, 'B-', 80.00, '2025-08-20', '2025-08-21', 'Solid work', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(264, 54, 8, 79.00, 'C+', 79.00, '2025-08-22', '2025-08-23', 'Good attendance', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(265, 54, 9, 87.00, 'B+', 87.00, '2025-08-23', '2025-08-24', 'Consistent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(266, 54, 10, 73.00, 'C', 73.00, '2025-08-25', '2025-08-26', 'Work on concepts', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(267, 54, 11, 88.00, 'B+', 88.00, '2025-08-27', '2025-08-28', 'High marks', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(268, 54, 12, 79.00, 'C+', 79.00, '2025-08-29', '2025-08-30', 'Good attendance', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(269, 54, 13, 74.00, 'C', 74.00, '2025-08-31', '2025-09-01', 'Average', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(270, 54, 14, 85.00, 'B', 85.00, '2025-09-02', '2025-09-03', 'Pleased overall', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(271, 54, 15, 69.00, 'D+', 69.00, '2025-09-04', '2025-09-05', 'Study more', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(272, 54, 16, 90.00, 'A-', 90.00, '2025-09-06', '2025-09-07', 'Best effort!', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(273, 55, 1, 84.00, 'B', 84.00, '2025-08-10', '2025-08-12', 'Good result', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(274, 55, 2, 80.00, 'B-', 80.00, '2025-08-12', '2025-08-13', 'Solid practice', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(275, 55, 3, 88.00, 'B+', 88.00, '2025-08-14', '2025-08-15', 'Actually impressive', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(276, 55, 4, 81.00, 'B-', 81.00, '2025-08-15', '2025-08-16', 'Fair effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(277, 55, 5, 90.00, 'A-', 90.00, '2025-08-17', '2025-08-18', 'Well deserved', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(278, 55, 6, 73.00, 'C', 73.00, '2025-08-19', '2025-08-20', 'Needs more work', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(279, 55, 7, 84.00, 'B', 84.00, '2025-08-20', '2025-08-21', 'Very consistent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(280, 55, 8, 91.00, 'A-', 91.00, '2025-08-22', '2025-08-23', 'Nice', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(281, 55, 9, 65.00, 'D', 65.00, '2025-08-23', '2025-08-24', 'Time to revise', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(282, 55, 10, 69.00, 'D+', 69.00, '2025-08-25', '2025-08-26', 'Must work harder', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(283, 55, 11, 90.00, 'A-', 90.00, '2025-08-27', '2025-08-28', 'Happy with this result', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(284, 55, 12, 88.00, 'B+', 88.00, '2025-08-29', '2025-08-30', 'Keep this up', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(285, 55, 13, 72.00, 'C', 72.00, '2025-08-31', '2025-09-01', 'Could be better', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(286, 55, 14, 87.00, 'B+', 87.00, '2025-09-02', '2025-09-03', 'Splendid performance', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(287, 55, 15, 66.00, 'D+', 66.00, '2025-09-04', '2025-09-05', 'Needs extra attention', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(288, 55, 16, 92.00, 'A', 92.00, '2025-09-06', '2025-09-07', 'Excellent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(289, 56, 1, 76.00, 'C+', 76.00, '2025-08-10', '2025-08-12', 'Satisfactory', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(290, 56, 2, 79.00, 'C+', 79.00, '2025-08-12', '2025-08-13', 'On the right track', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(291, 56, 3, 90.00, 'A-', 90.00, '2025-08-14', '2025-08-15', 'Excellent!', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(292, 56, 4, 70.00, 'C', 70.00, '2025-08-15', '2025-08-16', 'Needs more practice', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(293, 56, 5, 81.00, 'B-', 81.00, '2025-08-17', '2025-08-18', 'Good result', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(294, 56, 6, 73.00, 'C', 73.00, '2025-08-19', '2025-08-20', 'Okay', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(295, 56, 7, 84.00, 'B', 84.00, '2025-08-20', '2025-08-21', 'Very consistent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(296, 56, 8, 91.00, 'A-', 91.00, '2025-08-22', '2025-08-23', 'Great progress', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(297, 56, 9, 65.00, 'D', 65.00, '2025-08-23', '2025-08-24', 'Can improve', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(298, 56, 10, 69.00, 'D+', 69.00, '2025-08-25', '2025-08-26', 'Try harder', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(299, 56, 11, 90.00, 'A-', 90.00, '2025-08-27', '2025-08-28', 'Happy with this', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(300, 56, 12, 88.00, 'B+', 88.00, '2025-08-29', '2025-08-30', 'Very resilient', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(301, 56, 13, 72.00, 'C', 72.00, '2025-08-31', '2025-09-01', 'Keep it up', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(302, 56, 14, 87.00, 'B+', 87.00, '2025-09-02', '2025-09-03', 'Splendid', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(303, 56, 15, 66.00, 'D+', 66.00, '2025-09-04', '2025-09-05', 'Could be better', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(304, 56, 16, 92.00, 'A', 92.00, '2025-09-06', '2025-09-07', 'Fantastic', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(305, 57, 1, 90.00, 'A-', 90.00, '2025-08-10', '2025-08-12', 'Nice work', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(306, 57, 2, 87.00, 'B+', 87.00, '2025-08-12', '2025-08-13', 'Good learner', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(307, 57, 3, 80.00, 'B-', 80.00, '2025-08-14', '2025-08-15', 'Clear result', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(308, 57, 4, 86.00, 'B+', 86.00, '2025-08-15', '2025-08-16', 'Strong', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(309, 57, 5, 76.00, 'C+', 76.00, '2025-08-17', '2025-08-18', 'Consistent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(310, 57, 6, 95.00, 'A', 95.00, '2025-08-19', '2025-08-20', 'Excellent memory', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(311, 57, 7, 84.00, 'B', 84.00, '2025-08-20', '2025-08-21', 'Enjoying class', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(312, 57, 8, 92.00, 'A-', 92.00, '2025-08-22', '2025-08-23', 'Amazing', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(313, 57, 9, 93.00, 'A', 93.00, '2025-08-23', '2025-08-24', 'Mastery', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(314, 57, 10, 77.00, 'C+', 77.00, '2025-08-25', '2025-08-26', 'Still strong', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(315, 57, 11, 88.00, 'B+', 88.00, '2025-08-27', '2025-08-28', 'Continues effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(316, 57, 12, 83.00, 'B', 83.00, '2025-08-29', '2025-08-30', 'Very steady', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(317, 57, 13, 74.00, 'C', 74.00, '2025-08-31', '2025-09-01', 'Minimum goal met', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(318, 57, 14, 85.00, 'B', 85.00, '2025-09-02', '2025-09-03', 'Pleased overall', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(319, 57, 15, 69.00, 'D+', 69.00, '2025-09-04', '2025-09-05', 'Can do more', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(320, 57, 16, 90.00, 'A-', 90.00, '2025-09-06', '2025-09-07', 'Outstanding finish', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(321, 58, 1, 78.00, 'C+', 78.00, '2025-08-10', '2025-08-12', 'Work to improve', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(322, 58, 2, 84.00, 'B', 84.00, '2025-08-12', '2025-08-13', 'Positive', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(323, 58, 3, 73.00, 'C', 73.00, '2025-08-14', '2025-08-15', 'Study more', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(324, 58, 4, 91.00, 'A-', 91.00, '2025-08-15', '2025-08-16', 'Great job', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(325, 58, 5, 88.00, 'B+', 88.00, '2025-08-17', '2025-08-18', 'Test understanding', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(326, 58, 6, 70.00, 'C', 70.00, '2025-08-19', '2025-08-20', 'Needs effort', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(327, 58, 7, 81.00, 'B-', 81.00, '2025-08-20', '2025-08-21', 'Passed', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(328, 58, 8, 90.00, 'A-', 90.00, '2025-08-22', '2025-08-23', 'Awesome', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(329, 58, 9, 84.00, 'B', 84.00, '2025-08-23', '2025-08-24', 'Nice finish', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(330, 58, 10, 69.00, 'D+', 69.00, '2025-08-25', '2025-08-26', 'Review needed', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(331, 58, 11, 85.00, 'B', 85.00, '2025-08-27', '2025-08-28', 'Great trajectory', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(332, 58, 12, 89.00, 'B+', 89.00, '2025-08-29', '2025-08-30', 'Well done', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(333, 58, 13, 90.00, 'A-', 90.00, '2025-08-31', '2025-09-01', 'Consistent', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(334, 58, 14, 82.00, 'B', 82.00, '2025-09-02', '2025-09-03', 'Improving always', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(335, 58, 15, 76.00, 'C+', 76.00, '2025-09-04', '2025-09-05', 'Average but steady', '2025-08-19 17:00:08', '2025-08-19 17:00:08'),
(336, 58, 16, 91.00, 'A-', 91.00, '2025-09-06', '2025-09-07', 'Great wrap-up', '2025-08-19 17:00:08', '2025-08-19 17:00:08');

-- --------------------------------------------------------

--
-- Table structure for table `student_subjects`
--

CREATE TABLE `student_subjects` (
  `enrollmentID` int(11) NOT NULL,
  `studentID` int(11) NOT NULL,
  `subjectID` int(11) NOT NULL,
  `academicYear` varchar(9) DEFAULT '2024-2025',
  `semester` enum('Fall','Spring','Summer') DEFAULT 'Spring',
  `enrollmentDate` date DEFAULT curdate(),
  `status` enum('active','dropped','completed') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_subjects`
--

INSERT INTO `student_subjects` (`enrollmentID`, `studentID`, `subjectID`, `academicYear`, `semester`, `enrollmentDate`, `status`) VALUES
(1, 25, 1, '2024-2025', 'Spring', '2025-08-01', 'active'),
(2, 25, 2, '2024-2025', 'Spring', '2025-08-01', 'active'),
(3, 25, 3, '2024-2025', 'Spring', '2025-08-04', 'active'),
(4, 25, 4, '2024-2025', 'Spring', '2025-08-04', 'active'),
(5, 24, 1, '2025', 'Spring', '2025-08-19', 'active'),
(6, 24, 2, '2025', 'Spring', '2025-08-19', 'active'),
(7, 24, 3, '2025', 'Spring', '2025-08-19', 'active'),
(8, 24, 4, '2025', 'Spring', '2025-08-19', 'active'),
(9, 29, 5, '2025', 'Spring', '2025-08-19', 'active'),
(10, 29, 6, '2025', 'Spring', '2025-08-19', 'active'),
(11, 29, 7, '2025', 'Spring', '2025-08-19', 'active'),
(12, 29, 8, '2025', 'Spring', '2025-08-19', 'active'),
(13, 31, 9, '2025', 'Spring', '2025-08-19', 'active'),
(14, 31, 10, '2025', 'Spring', '2025-08-19', 'active'),
(15, 31, 11, '2025', 'Spring', '2025-08-19', 'active'),
(16, 31, 12, '2025', 'Spring', '2025-08-19', 'active'),
(17, 42, 1, '2025', 'Spring', '2025-08-19', 'active'),
(18, 42, 2, '2025', 'Spring', '2025-08-19', 'active'),
(19, 42, 3, '2025', 'Spring', '2025-08-19', 'active'),
(20, 42, 4, '2025', 'Spring', '2025-08-19', 'active'),
(21, 43, 5, '2025', 'Spring', '2025-08-19', 'active'),
(22, 43, 6, '2025', 'Spring', '2025-08-19', 'active'),
(23, 43, 7, '2025', 'Spring', '2025-08-19', 'active'),
(24, 43, 8, '2025', 'Spring', '2025-08-19', 'active'),
(25, 44, 9, '2025', 'Spring', '2025-08-19', 'active'),
(26, 44, 10, '2025', 'Spring', '2025-08-19', 'active'),
(27, 44, 11, '2025', 'Spring', '2025-08-19', 'active'),
(28, 44, 12, '2025', 'Spring', '2025-08-19', 'active'),
(29, 45, 1, '2025', 'Spring', '2025-08-19', 'active'),
(30, 45, 2, '2025', 'Spring', '2025-08-19', 'active'),
(31, 45, 3, '2025', 'Spring', '2025-08-19', 'active'),
(32, 45, 4, '2025', 'Spring', '2025-08-19', 'active'),
(33, 46, 5, '2025', 'Spring', '2025-08-19', 'active'),
(34, 46, 6, '2025', 'Spring', '2025-08-19', 'active'),
(35, 46, 7, '2025', 'Spring', '2025-08-19', 'active'),
(36, 46, 8, '2025', 'Spring', '2025-08-19', 'active'),
(37, 47, 9, '2025', 'Spring', '2025-08-19', 'active'),
(38, 47, 10, '2025', 'Spring', '2025-08-19', 'active'),
(39, 47, 11, '2025', 'Spring', '2025-08-19', 'active'),
(40, 47, 12, '2025', 'Spring', '2025-08-19', 'active'),
(41, 48, 1, '2025', 'Spring', '2025-08-19', 'active'),
(42, 48, 2, '2025', 'Spring', '2025-08-19', 'active'),
(43, 48, 3, '2025', 'Spring', '2025-08-19', 'active'),
(44, 48, 4, '2025', 'Spring', '2025-08-19', 'active'),
(45, 49, 5, '2025', 'Spring', '2025-08-19', 'active'),
(46, 49, 6, '2025', 'Spring', '2025-08-19', 'active'),
(47, 49, 7, '2025', 'Spring', '2025-08-19', 'active'),
(48, 49, 8, '2025', 'Spring', '2025-08-19', 'active'),
(49, 50, 9, '2025', 'Spring', '2025-08-19', 'active'),
(50, 50, 10, '2025', 'Spring', '2025-08-19', 'active'),
(51, 50, 11, '2025', 'Spring', '2025-08-19', 'active'),
(52, 50, 12, '2025', 'Spring', '2025-08-19', 'active'),
(53, 51, 1, '2025', 'Spring', '2025-08-19', 'active'),
(54, 51, 2, '2025', 'Spring', '2025-08-19', 'active'),
(55, 51, 3, '2025', 'Spring', '2025-08-19', 'active'),
(56, 51, 4, '2025', 'Spring', '2025-08-19', 'active'),
(57, 52, 5, '2025', 'Spring', '2025-08-19', 'active'),
(58, 52, 6, '2025', 'Spring', '2025-08-19', 'active'),
(59, 52, 7, '2025', 'Spring', '2025-08-19', 'active'),
(60, 52, 8, '2025', 'Spring', '2025-08-19', 'active'),
(61, 53, 9, '2025', 'Spring', '2025-08-19', 'active'),
(62, 53, 10, '2025', 'Spring', '2025-08-19', 'active'),
(63, 53, 11, '2025', 'Spring', '2025-08-19', 'active'),
(64, 53, 12, '2025', 'Spring', '2025-08-19', 'active'),
(65, 141, 9, '2025', 'Spring', '2025-08-19', 'active'),
(66, 141, 10, '2025', 'Spring', '2025-08-19', 'active'),
(67, 141, 11, '2025', 'Spring', '2025-08-19', 'active'),
(68, 141, 12, '2025', 'Spring', '2025-08-19', 'active'),
(69, 12, 1, '2025', 'Spring', '2025-09-09', 'active'),
(70, 13, 2, '2025', 'Spring', '2025-09-09', 'active'),
(71, 14, 3, '2025', 'Spring', '2025-09-09', 'active'),
(72, 15, 4, '2025', 'Spring', '2025-09-09', 'active'),
(73, 16, 5, '2025', 'Spring', '2025-09-09', 'active'),
(74, 17, 6, '2025', 'Spring', '2025-09-09', 'active'),
(75, 18, 7, '2025', 'Spring', '2025-09-09', 'active'),
(76, 19, 8, '2025', 'Spring', '2025-09-09', 'active'),
(77, 20, 9, '2025', 'Spring', '2025-09-09', 'active'),
(78, 21, 10, '2025', 'Spring', '2025-09-09', 'active'),
(79, 22, 11, '2025', 'Spring', '2025-09-09', 'active'),
(80, 23, 12, '2025', 'Spring', '2025-09-09', 'active'),
(81, 54, 13, '2025', 'Spring', '2025-09-09', 'active'),
(82, 55, 14, '2025', 'Spring', '2025-09-09', 'active'),
(83, 56, 1, '2025', 'Spring', '2025-09-09', 'active'),
(84, 57, 2, '2025', 'Spring', '2025-09-09', 'active'),
(85, 58, 3, '2025', 'Spring', '2025-09-09', 'active'),
(86, 59, 4, '2025', 'Spring', '2025-09-09', 'active'),
(87, 60, 5, '2025', 'Spring', '2025-09-09', 'active'),
(88, 61, 6, '2025', 'Spring', '2025-09-09', 'active'),
(89, 62, 7, '2025', 'Spring', '2025-09-09', 'active'),
(90, 63, 8, '2025', 'Spring', '2025-09-09', 'active'),
(91, 64, 9, '2025', 'Spring', '2025-09-09', 'active'),
(92, 65, 10, '2025', 'Spring', '2025-09-09', 'active'),
(93, 66, 11, '2025', 'Spring', '2025-09-09', 'active'),
(94, 67, 12, '2025', 'Spring', '2025-09-09', 'active'),
(95, 68, 13, '2025', 'Spring', '2025-09-09', 'active'),
(96, 69, 14, '2025', 'Spring', '2025-09-09', 'active'),
(97, 70, 1, '2025', 'Spring', '2025-09-09', 'active'),
(98, 71, 2, '2025', 'Spring', '2025-09-09', 'active'),
(99, 72, 3, '2025', 'Spring', '2025-09-09', 'active'),
(100, 73, 4, '2025', 'Spring', '2025-09-09', 'active'),
(101, 74, 5, '2025', 'Spring', '2025-09-09', 'active'),
(102, 75, 6, '2025', 'Spring', '2025-09-09', 'active'),
(103, 76, 7, '2025', 'Spring', '2025-09-09', 'active'),
(104, 77, 8, '2025', 'Spring', '2025-09-09', 'active'),
(105, 78, 9, '2025', 'Spring', '2025-09-09', 'active'),
(106, 79, 10, '2025', 'Spring', '2025-09-09', 'active'),
(107, 80, 11, '2025', 'Spring', '2025-09-09', 'active'),
(108, 81, 12, '2025', 'Spring', '2025-09-09', 'active'),
(109, 82, 13, '2025', 'Spring', '2025-09-09', 'active'),
(110, 83, 14, '2025', 'Spring', '2025-09-09', 'active'),
(111, 84, 1, '2025', 'Spring', '2025-09-09', 'active'),
(112, 85, 2, '2025', 'Spring', '2025-09-09', 'active'),
(113, 86, 3, '2025', 'Spring', '2025-09-09', 'active'),
(114, 87, 4, '2025', 'Spring', '2025-09-09', 'active'),
(115, 88, 5, '2025', 'Spring', '2025-09-09', 'active'),
(116, 89, 6, '2025', 'Spring', '2025-09-09', 'active'),
(117, 90, 7, '2025', 'Spring', '2025-09-09', 'active'),
(118, 91, 8, '2025', 'Spring', '2025-09-09', 'active'),
(119, 92, 9, '2025', 'Spring', '2025-09-09', 'active'),
(120, 93, 10, '2025', 'Spring', '2025-09-09', 'active'),
(121, 94, 11, '2025', 'Spring', '2025-09-09', 'active'),
(122, 95, 12, '2025', 'Spring', '2025-09-09', 'active'),
(123, 96, 13, '2025', 'Spring', '2025-09-09', 'active'),
(124, 97, 14, '2025', 'Spring', '2025-09-09', 'active'),
(125, 98, 1, '2025', 'Spring', '2025-09-09', 'active'),
(126, 99, 2, '2025', 'Spring', '2025-09-09', 'active'),
(127, 100, 3, '2025', 'Spring', '2025-09-09', 'active'),
(128, 101, 4, '2025', 'Spring', '2025-09-09', 'active'),
(129, 102, 5, '2025', 'Spring', '2025-09-09', 'active'),
(130, 103, 6, '2025', 'Spring', '2025-09-09', 'active'),
(131, 104, 7, '2025', 'Spring', '2025-09-09', 'active'),
(132, 105, 8, '2025', 'Spring', '2025-09-09', 'active'),
(133, 106, 9, '2025', 'Spring', '2025-09-09', 'active'),
(134, 107, 10, '2025', 'Spring', '2025-09-09', 'active'),
(135, 108, 11, '2025', 'Spring', '2025-09-09', 'active'),
(136, 109, 12, '2025', 'Spring', '2025-09-09', 'active'),
(137, 110, 13, '2025', 'Spring', '2025-09-09', 'active'),
(138, 111, 14, '2025', 'Spring', '2025-09-09', 'active'),
(139, 112, 1, '2025', 'Spring', '2025-09-09', 'active'),
(140, 113, 2, '2025', 'Spring', '2025-09-09', 'active'),
(141, 114, 3, '2025', 'Spring', '2025-09-09', 'active'),
(142, 115, 4, '2025', 'Spring', '2025-09-09', 'active'),
(143, 116, 5, '2025', 'Spring', '2025-09-09', 'active'),
(144, 117, 6, '2025', 'Spring', '2025-09-09', 'active'),
(145, 118, 7, '2025', 'Spring', '2025-09-09', 'active'),
(146, 119, 8, '2025', 'Spring', '2025-09-09', 'active'),
(147, 120, 9, '2025', 'Spring', '2025-09-09', 'active'),
(148, 121, 10, '2025', 'Spring', '2025-09-09', 'active'),
(149, 122, 11, '2025', 'Spring', '2025-09-09', 'active'),
(150, 123, 12, '2025', 'Spring', '2025-09-09', 'active'),
(151, 124, 13, '2025', 'Spring', '2025-09-09', 'active'),
(152, 125, 14, '2025', 'Spring', '2025-09-09', 'active'),
(153, 126, 1, '2025', 'Spring', '2025-09-09', 'active'),
(154, 127, 2, '2025', 'Spring', '2025-09-09', 'active'),
(155, 128, 3, '2025', 'Spring', '2025-09-09', 'active'),
(156, 129, 4, '2025', 'Spring', '2025-09-09', 'active'),
(157, 130, 5, '2025', 'Spring', '2025-09-09', 'active'),
(158, 131, 6, '2025', 'Spring', '2025-09-09', 'active'),
(159, 132, 7, '2025', 'Spring', '2025-09-09', 'active'),
(160, 133, 8, '2025', 'Spring', '2025-09-09', 'active'),
(161, 134, 9, '2025', 'Spring', '2025-09-09', 'active'),
(162, 135, 10, '2025', 'Spring', '2025-09-09', 'active'),
(163, 136, 11, '2025', 'Spring', '2025-09-09', 'active'),
(164, 137, 12, '2025', 'Spring', '2025-09-09', 'active'),
(165, 138, 13, '2025', 'Spring', '2025-09-09', 'active'),
(166, 139, 14, '2025', 'Spring', '2025-09-09', 'active'),
(167, 140, 1, '2025', 'Spring', '2025-09-09', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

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

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`subjectID`, `subjectName`, `subjectCode`, `credits`, `gradeID`, `teacherID`, `created_at`, `updated_at`) VALUES
(1, 'Mathematics', 'MATH101', 1, 1, 10, '2025-08-15 17:00:37', '2025-08-19 18:56:14'),
(2, 'English Language Arts', 'ENG101', 1, 1, 6, '2025-08-15 17:02:06', '2025-08-19 18:55:05'),
(3, 'Science', 'SCI101', 1, 1, 4, '2025-08-15 17:02:54', '2025-08-15 17:02:54'),
(4, 'History', 'HIST101', 1, 1, 5, '2025-08-15 17:03:37', '2025-08-15 17:03:37'),
(5, 'Biology', 'BIO101', 1, 1, 32, '2025-08-19 15:55:40', '2025-08-19 15:55:40'),
(6, 'Chemistry', 'CHEM101', 1, 1, 33, '2025-08-19 15:55:40', '2025-08-19 15:55:40'),
(7, 'Physics', 'PHY101', 1, 1, 34, '2025-08-19 15:55:40', '2025-08-19 15:55:40'),
(8, 'World History', 'WHIST101', 1, 1, 35, '2025-08-19 15:55:40', '2025-08-19 15:55:40'),
(9, 'US Government', 'USGOV101', 1, 1, 36, '2025-08-19 15:55:40', '2025-08-19 15:55:40'),
(10, 'Physical Education', 'PE101', 1, 1, 37, '2025-08-19 15:55:40', '2025-08-19 15:55:40'),
(11, 'Computer Science', 'CS101', 1, 1, 38, '2025-08-19 15:55:40', '2025-08-19 15:55:40'),
(12, 'Spanish Language', 'SPAN101', 1, 1, 39, '2025-08-19 15:55:40', '2025-08-19 15:55:40'),
(13, 'Art', 'ART101', 1, 1, 40, '2025-09-09 10:01:49', '2025-09-09 10:01:49'),
(14, 'Music', 'MUS101', 1, 1, 41, '2025-09-09 10:01:49', '2025-09-09 10:01:49');

-- --------------------------------------------------------

--
-- Table structure for table `teacherschedule`
--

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

--
-- Dumping data for table `teacherschedule`
--

INSERT INTO `teacherschedule` (`scheduleID`, `teacherID`, `classID`, `subjectID`, `dayOfWeek`, `period`, `startTime`, `endTime`) VALUES
(51, 4, 1, 3, 'Monday', '1st', '09:00:00', '09:45:00'),
(52, 5, 1, 4, 'Monday', '2nd', '10:00:00', '10:45:00'),
(53, 6, 2, 2, 'Monday', '3rd', '11:00:00', '11:45:00'),
(54, 10, 2, 1, 'Monday', '4th', '12:00:00', '12:45:00'),
(55, 32, 3, 5, 'Tuesday', '1st', '09:00:00', '09:45:00'),
(56, 33, 3, 6, 'Tuesday', '2nd', '10:00:00', '10:45:00'),
(57, 34, 4, 7, 'Tuesday', '3rd', '11:00:00', '11:45:00'),
(58, 35, 4, 8, 'Tuesday', '4th', '12:00:00', '12:45:00'),
(59, 36, 5, 9, 'Wednesday', '1st', '09:00:00', '09:45:00'),
(60, 37, 5, 10, 'Wednesday', '2nd', '10:00:00', '10:45:00'),
(61, 38, 6, 11, 'Wednesday', '3rd', '11:00:00', '11:45:00'),
(62, 39, 6, 12, 'Wednesday', '4th', '12:00:00', '12:45:00'),
(63, 40, 7, 13, 'Thursday', '1st', '09:00:00', '09:45:00'),
(64, 41, 7, 14, 'Thursday', '2nd', '10:00:00', '10:45:00'),
(65, 4, 8, 3, 'Thursday', '3rd', '11:00:00', '11:45:00'),
(66, 5, 8, 4, 'Thursday', '4th', '12:00:00', '12:45:00'),
(67, 6, 9, 2, 'Friday', '1st', '09:00:00', '09:45:00'),
(68, 10, 9, 1, 'Friday', '2nd', '10:00:00', '10:45:00'),
(69, 32, 10, 5, 'Friday', '3rd', '11:00:00', '11:45:00'),
(70, 33, 10, 6, 'Friday', '4th', '12:00:00', '12:45:00');

-- --------------------------------------------------------

--
-- Table structure for table `teacherstudenttable`
--

CREATE TABLE `teacherstudenttable` (
  `recordID` int(11) NOT NULL,
  `studentID` int(11) DEFAULT NULL,
  `teacherID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teacherstudenttable`
--

INSERT INTO `teacherstudenttable` (`recordID`, `studentID`, `teacherID`) VALUES
(1, 24, 10),
(2, 24, 6),
(3, 24, 4),
(4, 24, 5),
(5, 25, 10),
(6, 25, 6),
(7, 25, 4),
(8, 25, 5),
(9, 29, 32),
(10, 29, 33),
(11, 29, 34),
(12, 29, 35),
(13, 31, 36),
(14, 31, 37),
(15, 31, 38),
(16, 31, 39),
(17, 42, 10),
(18, 42, 6),
(19, 42, 4),
(20, 42, 5),
(21, 43, 32),
(22, 43, 33),
(23, 43, 34),
(24, 43, 35),
(25, 44, 36),
(26, 44, 37),
(27, 44, 38),
(28, 44, 39),
(29, 45, 10),
(30, 45, 6),
(31, 45, 4),
(32, 45, 5),
(33, 46, 32),
(34, 46, 33),
(35, 46, 34),
(36, 46, 35),
(37, 47, 36),
(38, 47, 37),
(39, 47, 38),
(40, 47, 39),
(41, 48, 10),
(42, 48, 6),
(43, 48, 4),
(44, 48, 5),
(45, 49, 32),
(46, 49, 33),
(47, 49, 34),
(48, 49, 35),
(49, 50, 36),
(50, 50, 37),
(51, 50, 38),
(52, 50, 39),
(53, 51, 10),
(54, 51, 6),
(55, 51, 4),
(56, 51, 5),
(57, 52, 32),
(58, 52, 33),
(59, 52, 34),
(60, 52, 35),
(61, 53, 36),
(62, 53, 37),
(63, 53, 38),
(64, 53, 39),
(65, 141, 36),
(66, 141, 37),
(67, 141, 38),
(68, 141, 39),
(128, 12, 10),
(129, 13, 6),
(130, 14, 4),
(131, 15, 5),
(132, 16, 32),
(133, 17, 33),
(134, 18, 34),
(135, 19, 35),
(136, 20, 36),
(137, 21, 37),
(138, 22, 38),
(139, 23, 39),
(140, 54, 40),
(141, 55, 41),
(142, 56, 10),
(143, 57, 6),
(144, 58, 4),
(145, 59, 5),
(146, 60, 32),
(147, 61, 33),
(148, 62, 34),
(149, 63, 35),
(150, 64, 36),
(151, 65, 37),
(152, 66, 38),
(153, 67, 39),
(154, 68, 40),
(155, 69, 41),
(156, 70, 10),
(157, 71, 6),
(158, 72, 4),
(159, 73, 5),
(160, 74, 32),
(161, 75, 33),
(162, 76, 34),
(163, 77, 35),
(164, 78, 36),
(165, 79, 37),
(166, 80, 38),
(167, 81, 39),
(168, 82, 40),
(169, 83, 41),
(170, 84, 10),
(171, 85, 6),
(172, 86, 4),
(173, 87, 5),
(174, 88, 32),
(175, 89, 33),
(176, 90, 34),
(177, 91, 35),
(178, 92, 36),
(179, 93, 37),
(180, 94, 38),
(181, 95, 39),
(182, 96, 40),
(183, 97, 41),
(184, 98, 10),
(185, 99, 6),
(186, 100, 4),
(187, 101, 5),
(188, 102, 32),
(189, 103, 33),
(190, 104, 34),
(191, 105, 35),
(192, 106, 36),
(193, 107, 37),
(194, 108, 38),
(195, 109, 39),
(196, 110, 40),
(197, 111, 41),
(198, 112, 10),
(199, 113, 6),
(200, 114, 4),
(201, 115, 5),
(202, 116, 32),
(203, 117, 33),
(204, 118, 34),
(205, 119, 35),
(206, 120, 36),
(207, 121, 37),
(208, 122, 38),
(209, 123, 39),
(210, 124, 40),
(211, 125, 41),
(212, 126, 10),
(213, 127, 6),
(214, 128, 4),
(215, 129, 5),
(216, 130, 32),
(217, 131, 33),
(218, 132, 34),
(219, 133, 35),
(220, 134, 36),
(221, 135, 37),
(222, 136, 38),
(223, 137, 39),
(224, 138, 40),
(225, 139, 41),
(226, 140, 10);

-- --------------------------------------------------------

--
-- Table structure for table `termtable`
--

CREATE TABLE `termtable` (
  `termID` int(11) NOT NULL,
  `term` varchar(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `termtable`
--

INSERT INTO `termtable` (`termID`, `term`) VALUES
(1, 'Quarter 1'),
(2, 'QUARTER 2'),
(3, 'QUARTER 3'),
(4, 'QUARTER 4');

-- --------------------------------------------------------

--
-- Table structure for table `userrole`
--

CREATE TABLE `userrole` (
  `roleid` int(11) NOT NULL,
  `rolename` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `userrole`
--

INSERT INTO `userrole` (`roleid`, `rolename`) VALUES
(1, 'Administrator'),
(2, 'Principal'),
(3, 'Teacher'),
(4, 'Parent'),
(5, 'Student');

-- --------------------------------------------------------

--
-- Table structure for table `usertable`
--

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

--
-- Dumping data for table `usertable`
--

INSERT INTO `usertable` (`userID`, `email`, `surName`, `firstName`, `middleName`, `phone`, `categoryID`, `gender`, `title`, `password`, `logincount`, `schoolID`) VALUES
(1, 'oyalaw@yahoo.com', 'OYANIYI', 'LAWRENCE', 'OLANREWAJU', 'OYANIYI', 1, 'MALE', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(2, 'oyalaw@gmail.com', 'BROWN', 'JOSEPH', 'THADEUS', '4433330198', 2, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(3, 'JJ@yahoo.com', 'JOSEPH', 'JOHN', 'JOHNSON', '+12405935728', 4, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(4, 'olajide@gmail.com', 'OLAJIDE', 'MICHALE', 'OLAMILEKAN', '4334120977', 3, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(5, 'oyalaw@hotmail.com', 'KAMAL', 'IBRAHIM', '', 'OYANIYI', 3, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(6, 'oyalaw@yahool.com', 'PHILIP', 'MERCY', 'KATE', 'OYANIYI', 3, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(7, 'bayo@gmail.com', 'ADEROGBA', 'ANTHONY', 'BAYO', 'ADEROGBA', 2, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(8, 'lawrence@yahoo.com', 'OLANREWAJU', 'LAWRENCE', 'OYANIYI', 'OLANREWAJU', 1, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(9, 'johnson@gmail.com', 'Udemba', 'Chiko', '', '+12407013263', 4, '1', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(10, 'joy@yahoo.com', 'BENSON', 'JOY', '', '9812307864', 3, '2', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(11, 'raph@gmail.com', 'OLANREWAJU', 'RAPHAE', '', '900000', 1, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(12, 'oyalaw@yahoo.com', 'oyaniyi', 'Lawrence', 'o', '09000', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(13, 'oyalaw@yahoo.com', 'oyaniyi', 'Lawrence', 'o', '09000', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(14, 'oyalaw@yahoo.com', 'oyaniyi', 'Lawrence', 'o', '09000', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(15, 'ola@yahoo.com', 'oyaniyi', 'Lawrence', 'ola', '078901', 5, '2', 'Ms', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(16, 'll@gmail.com', 'oyaniyi', 'John', 'ola', '712', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(17, 'Julius@gmail.com', 'Babajide', 'Julius', 'O', '8712', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(18, 'Mary@gmail.com', 'Adebisi', 'Mary', 'A', '81237', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(19, 'ola@gmail.com', 'Olanrewaju', 'Lawrence', '', '93210', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(20, 'waju@gmail.com', 'Olanrewaju', 'Lawrence', '', '02319', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(21, 'waju@yaho.com', 'Olanrewaju', 'Lawrence', '', '093184', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(22, 'adekunle@gmail.com', 'Adekunle', 'Johnson', '', '0838491', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(23, 'jolaade@gmail.com', 'Jolaade', 'Kehinde', '', '08412', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(24, 'kola@gmail.com', 'Ogunniyi', 'Kolawole', '', '0975129', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(25, 'loyaniy1@students.towson.edu', 'Aderonmu', 'Julius', 'Adejare', '9035891', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(26, 'oyalaw@towson.edu', 'Ti', 'Clement', '', '+12403884449', 4, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(27, 'law@towson.edu', 'Nuh', 'Jasper', '', '+12304780433', 4, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(28, 'lawrence@towson.edu.ng', 'Yemtche', 'Nadege', '', '+13018097230', 4, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(29, 'william@towson.edu', 'Jackson', 'William', '', '21146789765', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(30, 'james@yahoo.com', 'Sama', 'Eric', '', '+12407131943', 4, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(31, 'ksi_4@yahoo.com', 'Hernandez', 'Jose', 'F', '2345900129', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(32, 'emeka.okafor@gmail.com', 'Okafor', 'Emeka', '', '070000001', 3, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(33, 'chinwe.adebayo@gmail.com', 'Adebayo', 'Chinwe', '', '070000002', 3, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(34, 'tunde.balogun@gmail.com', 'Balogun', 'Tunde', '', '070000003', 3, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(35, 'ngozi.ibrahim@gmail.com', 'Ibrahim', 'Ngozi', '', '070000004', 3, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(36, 'osagie.williams@gmail.com', 'Williams', 'Osagie', '', '070000005', 3, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(37, 'yetunde.ojo@gmail.com', 'Ojo', 'Yetunde', '', '070000006', 3, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(38, 'chuka.adetokunbo@gmail.com', 'Adetokunbo', 'Chuka', '', '070000007', 3, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(39, 'halima.umar@gmail.com', 'Umar', 'Halima', '', '070000008', 3, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(40, 'adebayo.lawal@gmail.com', 'Lawal', 'Adebayo', '', '070000009', 3, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(41, 'peace.chukwu@gmail.com', 'Chukwu', 'Peace', '', '070000010', 3, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(42, 'chinedu.okeke@gmail.com', 'Okeke', 'Chinedu', '', '081000001', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(43, 'ngozi.eze@gmail.com', 'Eze', 'Ngozi', '', '081000002', 5, '2', 'Miss', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(44, 'ifeanyi.adewale@gmail.com', 'Adewale', 'Ifeanyi', '', '081000003', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(45, 'amaka.balogun@gmail.com', 'Balogun', 'Amaka', '', '081000004', 5, '2', 'Miss', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(46, 'tunde.ogunleye@gmail.com', 'Ogunleye', 'Tunde', '', '081000005', 5, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(47, 'yetunde.obi@gmail.com', 'Obi', 'Yetunde', '', '081000006', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(48, 'segun.adamu@gmail.com', 'Adamu', 'Segun', '', '081000007', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(49, 'halima.lawal@gmail.com', 'Lawal', 'Halima', '', '081000008', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(50, 'kunle.ojo@gmail.com', 'Ojo', 'Kunle', '', '081000009', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(51, 'chiamaka.ibrahim@gmail.com', 'Ibrahim', 'Chiamaka', '', '081000010', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(52, 'james.smith@gmail.com', 'Smith', 'James', '', '081000011', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(53, 'emily.johnson@gmail.com', 'Johnson', 'Emily', '', '081000012', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(54, 'michael.williams@gmail.com', 'Williams', 'Michael', '', '081000013', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(55, 'jessica.brown@gmail.com', 'Brown', 'Jessica', '', '081000014', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(56, 'daniel.jones@gmail.com', 'Jones', 'Daniel', '', '081000015', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(57, 'hannah.garcia@gmail.com', 'Garcia', 'Hannah', '', '081000016', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(58, 'matthew.miller@gmail.com', 'Miller', 'Matthew', '', '081000017', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(59, 'sophie.davis@gmail.com', 'Davis', 'Sophie', '', '081000018', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(60, 'ryan.martinez@gmail.com', 'Martinez', 'Ryan', '', '081000019', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(61, 'olivia.taylor@gmail.com', 'Taylor', 'Olivia', '', '081000020', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(62, 'bola.ogunyemi@gmail.com', 'Ogunyemi', 'Bola', '', '081000021', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(63, 'adeola.oladipo@gmail.com', 'Oladipo', 'Adeola', '', '081000022', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(64, 'samuel.ajayi@gmail.com', 'Ajayi', 'Samuel', '', '081000023', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(65, 'kelechi.uzo@gmail.com', 'Uzo', 'Kelechi', '', '081000024', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(66, 'babatunde.salami@gmail.com', 'Salami', 'Babatunde', '', '081000025', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(67, 'olamide.oyebanji@gmail.com', 'Oyebanji', 'Olamide', '', '081000026', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(68, 'isaac.fashola@gmail.com', 'Fashola', 'Isaac', '', '081000027', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(69, 'funke.akinbiyi@gmail.com', 'Akinbiyi', 'Funke', '', '081000028', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(70, 'obinna.okoro@gmail.com', 'Okoro', 'Obinna', '', '081000029', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(71, 'titilayo.ogundele@gmail.com', 'Ogundele', 'Titilayo', '', '081000030', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(72, 'gbenga.akinwale@gmail.com', 'Akinwale', 'Gbenga', '', '081000031', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(73, 'aisha.muhammad@gmail.com', 'Muhammad', 'Aisha', '', '081000032', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(74, 'femi.akanbi@gmail.com', 'Akanbi', 'Femi', '', '081000033', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(75, 'bisi.onwuka@gmail.com', 'Onwuka', 'Bisi', '', '081000034', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(76, 'olumide.olatunji@gmail.com', 'Olatunji', 'Olumide', '', '081000035', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(77, 'oluwakemi.okon@gmail.com', 'Okon', 'Oluwakemi', '', '081000036', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(78, 'ayodele.ishola@gmail.com', 'Ishola', 'Ayodele', '', '081000037', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(79, 'blessing.ike@gmail.com', 'Ike', 'Blessing', '', '081000038', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(80, 'tope.chijioke@gmail.com', 'Chijioke', 'Tope', '', '081000039', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(81, 'zainab.usman@gmail.com', 'Usman', 'Zainab', '', '081000040', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(82, 'olusegun.bello@gmail.com', 'Bello', 'Olusegun', '', '081000041', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(83, 'bukola.lawson@gmail.com', 'Lawson', 'Bukola', '', '081000042', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(84, 'adeyemi.anyanwu@gmail.com', 'Anyanwu', 'Adeyemi', '', '081000043', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(85, 'chisom.nwachukwu@gmail.com', 'Nwachukwu', 'Chisom', '', '081000044', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(86, 'olalekan.suleiman@gmail.com', 'Suleiman', 'Olalekan', '', '081000045', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(87, 'grace.osei@gmail.com', 'Osei', 'Grace', '', '081000046', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(88, 'ayoola.dauda@gmail.com', 'Dauda', 'Ayoola', '', '081000047', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(89, 'maryam.fagbemi@gmail.com', 'Fagbemi', 'Maryam', '', '081000048', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(90, 'raphael.agbaje@gmail.com', 'Agbaje', 'Raphael', '', '081000049', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(91, 'aminat.etim@gmail.com', 'Etim', 'Aminat', '', '081000050', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(92, 'ikenna.nwosu@gmail.com', 'Nwosu', 'Ikenna', '', '081000051', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(93, 'ireti.obasanjo@gmail.com', 'Obasanjo', 'Ireti', '', '081000052', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(94, 'olawale.gabriel@gmail.com', 'Gabriel', 'Olawale', '', '081000053', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(95, 'fatima.ayodele@gmail.com', 'Ayodele', 'Fatima', '', '081000054', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(96, 'samson.danjuma@gmail.com', 'Danjuma', 'Samson', '', '081000055', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(97, 'vivian.onyema@gmail.com', 'Onyema', 'Vivian', '', '081000056', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(98, 'ebuka.olawuyi@gmail.com', 'Olawuyi', 'Ebuka', '', '081000057', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(99, 'eniola.aderibigbe@gmail.com', 'Aderibigbe', 'Eniola', '', '081000058', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(100, 'damola.olaniyan@gmail.com', 'Olaniyan', 'Damola', '', '081000059', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(101, 'ayo.ife@gmail.com', 'Ife', 'Ayo', '', '081000060', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(102, 'benjamin.moore@gmail.com', 'Moore', 'Benjamin', '', '081000061', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(103, 'zoe.harris@gmail.com', 'Harris', 'Zoe', '', '081000062', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(104, 'samuel.clark@gmail.com', 'Clark', 'Samuel', '', '081000063', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(105, 'grace.lewis@gmail.com', 'Lewis', 'Grace', '', '081000064', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(106, 'christopher.walker@gmail.com', 'Walker', 'Christopher', '', '081000065', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(107, 'lauren.hall@gmail.com', 'Hall', 'Lauren', '', '081000066', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(108, 'joshua.allen@gmail.com', 'Allen', 'Joshua', '', '081000067', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(109, 'isabella.young@gmail.com', 'Young', 'Isabella', '', '081000068', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(110, 'david.king@gmail.com', 'King', 'David', '', '081000069', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(111, 'ella.wright@gmail.com', 'Wright', 'Ella', '', '081000070', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(112, 'andrew.lopez@gmail.com', 'Lopez', 'Andrew', '', '081000071', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(113, 'chloe.hill@gmail.com', 'Hill', 'Chloe', '', '081000072', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(114, 'luke.scott@gmail.com', 'Scott', 'Luke', '', '081000073', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(115, 'samantha.green@gmail.com', 'Green', 'Samantha', '', '081000074', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(116, 'nathan.baker@gmail.com', 'Baker', 'Nathan', '', '081000075', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(117, 'madison.adams@gmail.com', 'Adams', 'Madison', '', '081000076', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(118, 'ethan.nelson@gmail.com', 'Nelson', 'Ethan', '', '081000077', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(119, 'lucy.parker@gmail.com', 'Parker', 'Lucy', '', '081000078', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(120, 'jack.evans@gmail.com', 'Evans', 'Jack', '', '081000079', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(121, 'lily.edwards@gmail.com', 'Edwards', 'Lily', '', '081000080', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(122, 'jacob.collins@gmail.com', 'Collins', 'Jacob', '', '081000081', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(123, 'megan.stewart@gmail.com', 'Stewart', 'Megan', '', '081000082', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(124, 'aaron.morris@gmail.com', 'Morris', 'Aaron', '', '081000083', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(125, 'ella.rogers@gmail.com', 'Rogers', 'Ella', '', '081000084', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(126, 'thomas.reed@gmail.com', 'Reed', 'Thomas', '', '081000085', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(127, 'katie.cook@gmail.com', 'Cook', 'Katie', '', '081000086', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(128, 'adam.morgan@gmail.com', 'Morgan', 'Adam', '', '081000087', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(129, 'sophie.bell@gmail.com', 'Bell', 'Sophie', '', '081000088', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(130, 'charles.ward@gmail.com', 'Ward', 'Charles', '', '081000089', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(131, 'emma.carter@gmail.com', 'Carter', 'Emma', '', '081000090', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(132, 'dylan.mitchell@gmail.com', 'Mitchell', 'Dylan', '', '081000091', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(133, 'leah.perez@gmail.com', 'Perez', 'Leah', '', '081000092', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(134, 'george.roberts@gmail.com', 'Roberts', 'George', '', '081000093', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(135, 'freya.turner@gmail.com', 'Turner', 'Freya', '', '081000094', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(136, 'harrison.phillips@gmail.com', 'Phillips', 'Harrison', '', '081000095', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(137, 'molly.campbell@gmail.com', 'Campbell', 'Molly', '', '081000096', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(138, 'louis.parker@gmail.com', 'Parker', 'Louis', '', '081000097', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(139, 'elizabeth.bennett@gmail.com', 'Bennett', 'Elizabeth', '', '081000098', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(140, 'owen.bailey@gmail.com', 'Bailey', 'Owen', '', '081000099', 5, '1', 'Mr', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(141, 'sienna.kelly@gmail.com', 'Kelly', 'Sienna', '', '081000100', 5, '2', 'Miss', '54fdcc3b5aa765d61d8327deb882cf99', 0, 1),
(144, 'tichris@gmail.com', 'Ti', 'Chris', '', '+12405939267', 4, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 0),
(145, 'Siboe@gmail.com', 'Dingkaa', 'Saibo', '', '+12403303261', 4, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 1, 2),
(146, 'anyamal@gmail.com', 'Anyam', 'Alice', '', '+12403742228', 4, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(147, 'iyunadetolu@ymail.com', 'Iyunade', 'Toloupe', '', '+12028137113', 4, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(148, 'tijona@gmail.com', 'Ti', 'Jonas', '', '+12028929125', 4, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 1, 1),
(149, 'tianna@ymail.com', 'Ti', 'Annarose', '', '+12027053001', 4, '2', 'Ms', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(150, 'idahosa@gmail.com', 'Id', 'Idahosa', '', '+12406046517', 4, '1', 'Mr', '5f4dcc3b5aa765d61d8327deb882cf99', 1, 1),
(151, 'clenad@gmail.com', 'Ntchamukon', 'Nadia', '', '+12403532994', 4, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(152, 'embuma@gmail.com', 'Buma', 'Emelda', '', '+12406187413', 4, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(153, 'fsacitte@gmail.com', 'Sacitte', 'F', '', '+12403514013', 4, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1),
(154, 'lifoseh@gmail.com', 'Foseh', 'Linda', '', '+12402781337', 4, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 1, 1),
(155, 'bethomas@gmail.com', 'Thomas', 'Bernadette', '', '+12404447442', 4, '2', 'Mrs', '5f4dcc3b5aa765d61d8327deb882cf99', 0, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`assignmentID`),
  ADD KEY `subjectID` (`subjectID`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendanceID`);

--
-- Indexes for table `categorytable`
--
ALTER TABLE `categorytable`
  ADD PRIMARY KEY (`categoryID`);

--
-- Indexes for table `classtable`
--
ALTER TABLE `classtable`
  ADD PRIMARY KEY (`classID`);

--
-- Indexes for table `coursetable`
--
ALTER TABLE `coursetable`
  ADD PRIMARY KEY (`courseID`);

--
-- Indexes for table `gendertable`
--
ALTER TABLE `gendertable`
  ADD PRIMARY KEY (`genderID`);

--
-- Indexes for table `gradetable`
--
ALTER TABLE `gradetable`
  ADD PRIMARY KEY (`gradeID`);

--
-- Indexes for table `parent`
--
ALTER TABLE `parent`
  ADD PRIMARY KEY (`parentID`);

--
-- Indexes for table `registrationtable`
--
ALTER TABLE `registrationtable`
  ADD PRIMARY KEY (`registrationID`);

--
-- Indexes for table `schooltable`
--
ALTER TABLE `schooltable`
  ADD PRIMARY KEY (`schoolID`);

--
-- Indexes for table `schoolyeartable`
--
ALTER TABLE `schoolyeartable`
  ADD PRIMARY KEY (`yearID`);

--
-- Indexes for table `sectiontable`
--
ALTER TABLE `sectiontable`
  ADD PRIMARY KEY (`sectionID`);

--
-- Indexes for table `sms_replies`
--
ALTER TABLE `sms_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_studentID` (`studentID`),
  ADD KEY `idx_parentID` (`parentID`),
  ADD KEY `idx_phone_number` (`phone_number`),
  ADD KEY `idx_received_at` (`received_at`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `stafftable`
--
ALTER TABLE `stafftable`
  ADD PRIMARY KEY (`staffID`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`studentID`);

--
-- Indexes for table `studentparenttable`
--
ALTER TABLE `studentparenttable`
  ADD PRIMARY KEY (`recordID`);

--
-- Indexes for table `studentschedule`
--
ALTER TABLE `studentschedule`
  ADD PRIMARY KEY (`scheduleID`);

--
-- Indexes for table `student_grades`
--
ALTER TABLE `student_grades`
  ADD PRIMARY KEY (`gradeID`),
  ADD UNIQUE KEY `unique_student_assignment` (`studentID`,`assignmentID`);

--
-- Indexes for table `student_subjects`
--
ALTER TABLE `student_subjects`
  ADD PRIMARY KEY (`enrollmentID`),
  ADD UNIQUE KEY `unique_student_subject_year` (`studentID`,`subjectID`,`academicYear`,`semester`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subjectID`);

--
-- Indexes for table `teacherschedule`
--
ALTER TABLE `teacherschedule`
  ADD PRIMARY KEY (`scheduleID`);

--
-- Indexes for table `teacherstudenttable`
--
ALTER TABLE `teacherstudenttable`
  ADD PRIMARY KEY (`recordID`);

--
-- Indexes for table `termtable`
--
ALTER TABLE `termtable`
  ADD PRIMARY KEY (`termID`);

--
-- Indexes for table `userrole`
--
ALTER TABLE `userrole`
  ADD PRIMARY KEY (`roleid`);

--
-- Indexes for table `usertable`
--
ALTER TABLE `usertable`
  ADD PRIMARY KEY (`userID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `assignmentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attendanceID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66637;

--
-- AUTO_INCREMENT for table `categorytable`
--
ALTER TABLE `categorytable`
  MODIFY `categoryID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `classtable`
--
ALTER TABLE `classtable`
  MODIFY `classID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `coursetable`
--
ALTER TABLE `coursetable`
  MODIFY `courseID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `gendertable`
--
ALTER TABLE `gendertable`
  MODIFY `genderID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `gradetable`
--
ALTER TABLE `gradetable`
  MODIFY `gradeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `registrationtable`
--
ALTER TABLE `registrationtable`
  MODIFY `registrationID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `schooltable`
--
ALTER TABLE `schooltable`
  MODIFY `schoolID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `schoolyeartable`
--
ALTER TABLE `schoolyeartable`
  MODIFY `yearID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `sectiontable`
--
ALTER TABLE `sectiontable`
  MODIFY `sectionID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `sms_replies`
--
ALTER TABLE `sms_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `stafftable`
--
ALTER TABLE `stafftable`
  MODIFY `staffID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `studentparenttable`
--
ALTER TABLE `studentparenttable`
  MODIFY `recordID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `studentschedule`
--
ALTER TABLE `studentschedule`
  MODIFY `scheduleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `student_grades`
--
ALTER TABLE `student_grades`
  MODIFY `gradeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=337;

--
-- AUTO_INCREMENT for table `student_subjects`
--
ALTER TABLE `student_subjects`
  MODIFY `enrollmentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=168;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `subjectID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `teacherschedule`
--
ALTER TABLE `teacherschedule`
  MODIFY `scheduleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `teacherstudenttable`
--
ALTER TABLE `teacherstudenttable`
  MODIFY `recordID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=227;

--
-- AUTO_INCREMENT for table `termtable`
--
ALTER TABLE `termtable`
  MODIFY `termID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `userrole`
--
ALTER TABLE `userrole`
  MODIFY `roleid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `usertable`
--
ALTER TABLE `usertable`
  MODIFY `userID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=156;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`subjectID`) REFERENCES `subjects` (`subjectID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
