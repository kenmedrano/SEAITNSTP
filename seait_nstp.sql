-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 22, 2026 at 04:56 PM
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
-- Database: `seait_nstp`
--

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `id` int(11) NOT NULL,
  `block_id` int(11) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `max_score` int(11) NOT NULL DEFAULT 100,
  `due_date` datetime NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activities`
--

INSERT INTO `activities` (`id`, `block_id`, `title`, `description`, `max_score`, `due_date`, `created_by`, `created_at`) VALUES
(1, 1, 'Brgy. Poblacion Tree Planting & Ecological Reflection', 'Participate in the Saturday tree planting drive in Tupi and submit your 300-word reflection report on environmental stewardship.', 100, '2026-10-28 23:59:00', 2, '2026-10-21 23:53:36'),
(2, 1, 'Disaster Risk Reduction & First Aid Action Plan', 'Draft a household and barangay emergency preparedness checklist following RA 10121 guidelines.', 100, '2026-11-05 23:59:00', 2, '2026-10-21 23:53:36'),
(3, 2, 'Community Digital Literacy Outreach Log', 'Document your mentoring session assisting barangay youth with basic computer operations.', 100, '2026-10-30 23:59:00', 2, '2026-10-21 23:53:36'),
(4, 3, 'Military Courtesy, Discipline & RA 9163 Worksheet', 'Complete the tactical drill and civic defense inspection report.', 100, '2026-10-29 23:59:00', 3, '2026-10-21 23:53:36');

-- --------------------------------------------------------

--
-- Table structure for table `activity_documents`
--

CREATE TABLE `activity_documents` (
  `id` int(11) NOT NULL,
  `activity_id` int(11) NOT NULL,
  `doc_type` enum('attendance_sheet','accomplishment_report','photo','certificate','other') NOT NULL DEFAULT 'photo',
  `title` varchar(180) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `visible_to_students` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_documents`
--

INSERT INTO `activity_documents` (`id`, `activity_id`, `doc_type`, `title`, `file_path`, `file_name`, `uploaded_by`, `visible_to_students`, `created_at`) VALUES
(1, 1, 'accomplishment_report', 'Brgy. Poblacion Tree Planting Post-Activity Accomplishment Report', 'uploads/documents/sample_accomplishment_report.pdf', 'Poblacion_Tree_Planting_Accomplishment_Report.pdf', 2, 1, '2026-10-17 15:30:00'),
(2, 1, 'attendance_sheet', 'Signed Field Attendance Sheet - BSIT-01', 'uploads/documents/sample_attendance_sheet.pdf', 'BSIT01_Signed_Attendance_Oct17.pdf', 2, 1, '2026-10-17 16:00:00'),
(3, 1, 'photo', 'Field Action Photo - Seedling Distribution', 'assets/images/seait_logo.png', 'Watershed_Seedling_Photo.png', 2, 1, '2026-10-17 16:10:00'),
(4, 2, 'certificate', 'Certificate of Participation Template - DRRM Seminar', 'uploads/documents/sample_certificate_template.pdf', 'DRRM_Seminar_Certificate.pdf', 2, 1, '2026-10-20 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `activity_submissions`
--

CREATE TABLE `activity_submissions` (
  `id` int(11) NOT NULL,
  `activity_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `content` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `status` enum('submitted','graded') NOT NULL DEFAULT 'submitted',
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_submissions`
--

INSERT INTO `activity_submissions` (`id`, `activity_id`, `student_id`, `content`, `file_path`, `score`, `feedback`, `status`, `submitted_at`) VALUES
(1, 1, 4, 'We planted 25 mahogany seedlings along the barangay watershed area in Tupi. This activity highlighted how community cooperation protects our watershed and prevents soil erosion.', NULL, 96.00, 'Excellent reflection and active field participation!', 'graded', '2026-10-18 14:20:00'),
(2, 1, 5, 'Participated in Group 2 seedling distribution and mulching. Learned practical ecological restoration techniques.', NULL, 92.00, 'Well written report.', 'graded', '2026-10-18 16:05:00');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `block_id` int(11) NOT NULL,
  `session_date` date NOT NULL,
  `activity_id` int(11) DEFAULT NULL,
  `time_in` datetime DEFAULT NULL,
  `time_out` datetime DEFAULT NULL,
  `status` enum('Present','Absent','Late','Excused') NOT NULL DEFAULT 'Present',
  `scan_method` enum('qr','manual') NOT NULL DEFAULT 'manual',
  `remarks` varchar(255) DEFAULT NULL,
  `marked_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `block_id`, `session_date`, `activity_id`, `time_in`, `time_out`, `status`, `scan_method`, `remarks`, `marked_by`, `created_at`) VALUES
(1, 4, 1, '2026-10-03', NULL, '2026-10-03 07:55:00', '2026-10-03 12:02:00', 'Present', 'qr', 'On time', 2, '2026-10-21 23:53:36'),
(2, 5, 1, '2026-10-03', NULL, '2026-10-03 07:55:00', '2026-10-03 12:02:00', 'Present', 'qr', 'On time', 2, '2026-10-21 23:53:36'),
(3, 6, 1, '2026-10-03', NULL, '2026-10-03 08:22:00', '2026-10-03 12:00:00', 'Late', 'qr', 'Arrived 15 mins late', 2, '2026-10-21 23:53:36'),
(4, 7, 1, '2026-10-03', NULL, '2026-10-03 07:55:00', '2026-10-03 12:02:00', 'Present', 'qr', 'On time', 2, '2026-10-21 23:53:36'),
(5, 4, 1, '2026-10-10', NULL, '2026-10-10 07:55:00', '2026-10-10 12:02:00', 'Present', 'qr', 'Active in tree planting', 2, '2026-10-21 23:53:36'),
(6, 5, 1, '2026-10-10', NULL, '2026-10-10 07:55:00', '2026-10-10 12:02:00', 'Present', 'qr', 'Active in tree planting', 2, '2026-10-21 23:53:36'),
(7, 6, 1, '2026-10-10', NULL, '2026-10-10 07:55:00', '2026-10-10 12:02:00', 'Present', 'qr', 'On time', 2, '2026-10-21 23:53:36'),
(8, 7, 1, '2026-10-10', NULL, NULL, NULL, 'Excused', 'manual', 'Medical certificate', 2, '2026-10-21 23:53:36'),
(9, 4, 1, '2026-10-17', 1, '2026-10-17 07:28:00', '2026-10-17 11:35:00', 'Present', 'qr', 'Completed cleanup drive', 2, '2026-10-21 23:53:36'),
(10, 5, 1, '2026-10-17', NULL, NULL, NULL, 'Absent', 'manual', 'Unexcused', 2, '2026-10-21 23:53:36'),
(11, 6, 1, '2026-10-17', 1, '2026-10-17 07:28:00', '2026-10-17 11:35:00', 'Present', 'qr', 'On time', 2, '2026-10-21 23:53:36'),
(12, 7, 1, '2026-10-17', 1, '2026-10-17 07:28:00', '2026-10-17 11:35:00', 'Present', 'qr', 'On time', 2, '2026-10-21 23:53:36'),
(13, 8, 2, '2026-10-10', NULL, '2026-10-10 07:55:00', '2026-10-10 12:02:00', 'Present', 'qr', 'On time', 2, '2026-10-21 23:53:36'),
(14, 9, 2, '2026-10-10', NULL, '2026-10-10 07:55:00', '2026-10-10 12:02:00', 'Present', 'qr', 'On time', 2, '2026-10-21 23:53:36'),
(15, 10, 2, '2026-10-10', NULL, '2026-10-10 08:22:00', '2026-10-10 12:00:00', 'Late', 'qr', 'Traffic delay', 2, '2026-10-21 23:53:36'),
(16, 11, 3, '2026-10-11', NULL, '2026-10-11 07:55:00', '2026-10-11 12:02:00', 'Present', 'qr', 'Formation drill', 3, '2026-10-21 23:53:36'),
(17, 12, 3, '2026-10-11', NULL, '2026-10-11 07:55:00', '2026-10-11 12:02:00', 'Present', 'qr', 'Formation drill', 3, '2026-10-21 23:53:36'),
(18, 13, 3, '2026-10-11', NULL, '2026-10-11 07:55:00', '2026-10-11 12:02:00', 'Present', 'qr', 'Formation drill', 3, '2026-10-21 23:53:36'),
(19, 4, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', 'Verified via QR Scan', 2, '2026-10-22 10:10:45'),
(21, 511, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(22, 277, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(23, 43, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(24, 307, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(25, 73, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(26, 337, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(27, 103, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(28, 367, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(29, 133, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(30, 397, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(31, 163, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(32, 427, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(33, 193, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(34, 457, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(35, 223, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(36, 487, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(37, 253, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(38, 19, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(39, 283, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(40, 49, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(41, 313, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(42, 79, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(43, 343, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(44, 109, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(45, 373, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(46, 139, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(47, 403, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(48, 169, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(49, 433, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(50, 199, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(51, 463, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(52, 229, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(54, 493, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(55, 259, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(56, 25, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(57, 289, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(58, 55, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(59, 319, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(60, 85, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(61, 349, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(62, 115, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(63, 379, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(64, 145, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(65, 409, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(66, 175, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(67, 439, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(68, 205, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(69, 5, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(70, 469, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(71, 6, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(72, 235, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(73, 499, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(74, 265, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(75, 31, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(76, 295, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(77, 61, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(78, 325, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(79, 91, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(80, 355, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(81, 121, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(82, 385, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(83, 7, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(84, 151, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(85, 415, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(86, 181, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(87, 445, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(88, 211, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(89, 475, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(90, 241, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(91, 505, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(92, 271, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(93, 37, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(94, 301, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(95, 67, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(96, 331, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(97, 97, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(98, 361, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(99, 127, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(100, 391, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(101, 157, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(102, 421, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(103, 187, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(104, 451, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(105, 217, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(106, 481, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(107, 247, 1, '2026-10-22', NULL, '2026-10-22 07:55:00', '2026-10-22 12:02:00', 'Present', 'qr', NULL, 2, '2026-10-22 11:53:47'),
(108, 4, 1, '2026-10-22', 2, '2026-10-22 07:52:10', '2026-10-22 12:04:18', 'Present', 'qr', 'QR ID Check-In & Check-Out', 2, '2026-10-22 14:06:39'),
(109, 6, 1, '2026-10-22', 2, '2026-10-22 08:19:45', NULL, 'Late', 'qr', 'QR ID Check-In (Arrived after 15m grace)', 2, '2026-10-22 14:06:39'),
(110, 7, 1, '2026-10-22', 2, '2026-10-22 07:58:00', '2026-10-22 12:01:12', 'Present', 'qr', 'QR ID Check-In & Check-Out', 2, '2026-10-22 14:06:39'),
(111, 5, 1, '2026-09-19', NULL, NULL, NULL, 'Absent', 'manual', 'Unexcused absence', 2, '2026-10-22 14:06:39'),
(112, 5, 1, '2026-09-26', NULL, NULL, NULL, 'Absent', 'manual', 'Unexcused absence', 2, '2026-10-22 14:06:39'),
(113, 5, 1, '2026-10-22', 2, NULL, NULL, 'Absent', 'manual', 'Did not attend DRRM Seminar', 2, '2026-10-22 14:06:39'),
(114, 511, 13, '2026-10-22', NULL, NULL, NULL, 'Excused', 'manual', 'Fever', 2, '2026-10-22 21:08:42'),
(115, 512, 13, '2026-10-22', NULL, NULL, NULL, 'Present', 'manual', 'Don\'t have phone', 2, '2026-10-22 21:09:05');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(120) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(60) DEFAULT '127.0.0.1',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'System Initialized', 'SEAIT NSTP database schema and initial blocks/instructors seeded.', '127.0.0.1', '2026-10-15 08:00:00'),
(2, 1, 'Block Created', 'Created block BSIT-01 (BS Information Technology) assigned to Prof. Gina M. Reyes.', '127.0.0.1', '2026-10-15 08:10:00'),
(3, 1, 'Block Created', 'Created block BSIT-02 (BS Information Technology) assigned to Prof. Gina M. Reyes.', '127.0.0.1', '2026-10-15 08:12:00'),
(4, 1, 'Password Changed', 'Completed mandatory first-login password update', '::1', '2026-10-21 23:56:09'),
(5, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-21 23:59:06'),
(6, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 00:01:45'),
(7, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 00:25:20'),
(8, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 00:28:16'),
(9, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 00:28:41'),
(10, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 00:29:51'),
(11, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 00:29:57'),
(12, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 00:31:45'),
(13, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 00:32:53'),
(14, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 00:40:21'),
(15, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 00:40:39'),
(16, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 00:43:26'),
(17, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 00:44:37'),
(18, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 00:45:44'),
(19, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 00:48:29'),
(20, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 00:52:55'),
(21, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 00:53:21'),
(22, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 00:53:27'),
(23, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 00:53:47'),
(24, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 00:56:28'),
(25, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 00:56:45'),
(26, 2, 'Profile Updated', 'Updated profile details for prof.reyes', '::1', '2026-10-22 00:57:26'),
(27, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 00:58:52'),
(28, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 00:59:10'),
(29, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 01:09:17'),
(30, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 01:13:58'),
(31, 1, 'User Login', 'Signed in as admin (admin)', '192.168.254.153', '2026-10-22 01:14:09'),
(32, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 08:38:08'),
(33, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 08:38:42'),
(34, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 08:38:53'),
(35, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 08:41:11'),
(36, 4, 'User Login', 'Signed in as juan.delacruz (student)', '::1', '2026-10-22 08:41:25'),
(37, 4, 'Password Changed', 'Completed mandatory first-login password update', '::1', '2026-10-22 08:41:49'),
(38, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 08:44:31'),
(39, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 09:14:13'),
(40, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 09:14:42'),
(41, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 09:20:59'),
(42, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 09:21:18'),
(43, 4, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 09:21:22'),
(44, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 09:21:36'),
(45, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 09:22:44'),
(46, 4, 'User Login', 'Signed in as juan.delacruz (student)', '::1', '2026-10-22 09:22:58'),
(47, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 09:23:08'),
(48, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 09:23:16'),
(49, 4, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 09:24:27'),
(50, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 09:24:34'),
(51, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 09:29:03'),
(52, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 09:42:57'),
(53, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 09:43:03'),
(54, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 09:43:59'),
(55, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 09:44:42'),
(56, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 09:45:10'),
(57, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 09:45:35'),
(58, 4, 'User Login', 'Signed in as juan.delacruz (student)', '::1', '2026-10-22 09:45:45'),
(59, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 09:45:51'),
(60, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 09:46:04'),
(61, 2, 'Register Student', 'Registered student Mark Laurence Molina (2023-01641) to block BSIT-02', '192.168.254.153', '2026-10-22 09:47:34'),
(62, 4, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 09:47:55'),
(63, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 09:48:03'),
(64, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 09:48:29'),
(65, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 09:48:38'),
(66, 2, 'Edit Student', 'Updated student Mark Laurence Molina (@mark.molina)', '::1', '2026-10-22 09:49:00'),
(67, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 10:01:03'),
(68, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 10:04:58'),
(69, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 10:06:29'),
(70, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 10:07:08'),
(71, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 10:07:52'),
(72, 4, 'User Login', 'Signed in as juan.delacruz (student)', '::1', '2026-10-22 10:10:04'),
(73, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 10:16:10'),
(74, 514, 'User Login', 'Signed in as mark.molina (student)', '192.168.254.153', '2026-10-22 10:25:00'),
(75, 514, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 10:31:08'),
(76, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 10:47:11'),
(77, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 10:47:44'),
(78, 514, 'User Login', 'Signed in as mark.molina (student)', '192.168.254.153', '2026-10-22 10:48:04'),
(79, 514, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 11:16:02'),
(80, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 11:18:12'),
(81, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 11:45:57'),
(82, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 11:50:07'),
(83, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 11:51:02'),
(84, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 11:51:13'),
(85, 2, 'Mark Attendance', 'Saved 87 attendance records for block #1 on 2026-10-22', '192.168.254.153', '2026-10-22 11:53:47'),
(86, 4, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 12:01:46'),
(87, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 12:01:58'),
(88, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 14:09:30'),
(89, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 14:31:36'),
(90, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 14:32:34'),
(91, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 14:40:44'),
(92, 4, 'User Login', 'Signed in as juan.delacruz (student)', '::1', '2026-10-22 14:41:03'),
(93, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 14:45:43'),
(94, 4, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 14:46:34'),
(95, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 14:46:40'),
(96, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 14:54:57'),
(97, 5, 'User Login', 'Signed in as maria.santos (student)', '192.168.254.153', '2026-10-22 14:55:12'),
(98, 5, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 15:08:01'),
(99, 1, 'Add Instructor', 'Added instructor ikaw (@prof.ikaw) with 2 block(s)', '::1', '2026-10-22 15:21:00'),
(100, 1, 'Add Instructor', 'Added instructor ako (@prof.ako) with 0 block(s)', '::1', '2026-10-22 15:22:02'),
(101, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 15:22:56'),
(102, 524, 'User Login', 'Signed in as prof.ikaw (instructor)', '192.168.254.153', '2026-10-22 15:26:47'),
(103, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 15:33:12'),
(104, 524, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 15:45:56'),
(105, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 15:46:16'),
(106, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 16:10:28'),
(107, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 16:19:45'),
(108, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 16:19:57'),
(109, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 16:28:51'),
(110, 4, 'User Login', 'Signed in as juan.delacruz (student)', '::1', '2026-10-22 16:28:59'),
(111, 4, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 16:31:29'),
(112, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 16:31:38'),
(113, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 16:34:56'),
(114, 8, 'User Login', 'Signed in as christian.bautista (student)', '192.168.254.153', '2026-10-22 16:38:00'),
(115, 8, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 16:38:30'),
(116, 524, 'User Login', 'Signed in as prof.ikaw (instructor)', '192.168.254.153', '2026-10-22 16:38:47'),
(117, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 16:38:57'),
(118, 5, 'User Login', 'Signed in as maria.santos (student)', '::1', '2026-10-22 16:39:16'),
(119, 5, 'Password Changed', 'Completed mandatory first-login password update', '::1', '2026-10-22 16:39:25'),
(120, 524, 'QR Scan Rejected', 'Wrong block scan for Maria Angelica Santos (2023-01002): enrolled in BSIT-01, scanned in block #6', '192.168.254.153', '2026-10-22 16:47:30'),
(121, 5, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 16:49:17'),
(122, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 16:49:28'),
(123, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 16:50:20'),
(124, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 16:50:29'),
(125, 2, 'Remove Student From Block', 'Removed student #514 from block', '::1', '2026-10-22 16:51:04'),
(126, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 16:51:14'),
(127, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 16:52:04'),
(128, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 16:52:53'),
(129, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 16:53:03'),
(130, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 16:54:34'),
(131, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 16:54:41'),
(132, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 20:27:21'),
(133, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 20:35:00'),
(134, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 20:35:11'),
(135, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 20:48:33'),
(136, 514, 'User Login', 'Signed in as mark.molina (student)', '192.168.254.153', '2026-10-22 20:48:46'),
(137, 514, 'Password Changed', 'Completed mandatory first-login password update', '192.168.254.153', '2026-10-22 20:48:57'),
(138, 514, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 20:53:06'),
(139, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 20:53:38'),
(140, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 20:55:40'),
(141, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 20:55:57'),
(142, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 20:57:41'),
(143, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 21:02:18'),
(144, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 21:06:48'),
(145, 2, 'Manual Attendance Correction', 'Corrected student #511 in block #13 (2026-10-22) to Excused. Remark: Fever', '192.168.254.153', '2026-10-22 21:08:42'),
(146, 2, 'Manual Attendance Correction', 'Corrected student #512 in block #13 (2026-10-22) to Present. Remark: Don\'t have phone', '192.168.254.153', '2026-10-22 21:09:05'),
(147, 2, 'Create Quiz', 'Created quiz \'Aa\' with 10 questions', '192.168.254.153', '2026-10-22 21:13:41'),
(148, 2, 'Create Community Activity', 'Scheduled \'Samplr\' (outreach_program) on 2026-10-26', '192.168.254.153', '2026-10-22 21:16:49'),
(149, 2, 'Create Notification', 'Posted schedule \'Agaha\' (specific_block)', '192.168.254.153', '2026-10-22 21:17:33'),
(150, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 21:18:13'),
(151, 1, 'User Login', 'Signed in as admin (admin)', '192.168.254.153', '2026-10-22 21:18:28'),
(152, 1, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 21:19:05'),
(153, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 21:19:20'),
(154, 1, 'Edit Block', 'Updated block BSBA-01 (Instructor ID: 3, Schedule: Sat 07:00 AM - 012:00 PM)', '::1', '2026-10-22 21:21:27'),
(155, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 21:22:34'),
(156, 1, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 21:39:03'),
(157, 4, 'User Login', 'Signed in as juan.delacruz (student)', '::1', '2026-10-22 21:39:13'),
(158, 4, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 21:45:17'),
(159, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '::1', '2026-10-22 21:45:34'),
(160, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 21:45:59'),
(161, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 21:46:28'),
(162, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 22:01:47'),
(163, 2, 'User Logout', 'Signed out of portal', '::1', '2026-10-22 22:13:30'),
(164, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 22:13:39'),
(165, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 22:22:05'),
(166, 2, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 22:24:57'),
(167, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 22:25:17'),
(168, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 22:33:15'),
(169, 1, 'User Login', 'Signed in as admin (admin)', '::1', '2026-10-22 22:39:10'),
(170, 4, 'User Login', 'Signed in as juan.delacruz (student)', '192.168.254.153', '2026-10-22 22:43:25'),
(171, 4, 'User Logout', 'Signed out of portal', '192.168.254.153', '2026-10-22 22:45:45'),
(172, 2, 'User Login', 'Signed in as prof.reyes (instructor)', '192.168.254.153', '2026-10-22 22:46:01');

-- --------------------------------------------------------

--
-- Table structure for table `blocks`
--

CREATE TABLE `blocks` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `block_number` varchar(20) NOT NULL,
  `block_name` varchar(60) NOT NULL,
  `component` enum('CWTS','LTS','ROTC') NOT NULL DEFAULT 'CWTS',
  `instructor_id` int(11) DEFAULT NULL,
  `schedule` varchar(180) DEFAULT 'TBA',
  `room` varchar(120) DEFAULT 'TBA',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blocks`
--

INSERT INTO `blocks` (`id`, `course_id`, `block_number`, `block_name`, `component`, `instructor_id`, `schedule`, `room`, `status`, `created_at`) VALUES
(1, 1, '01', 'BSIT-01', 'CWTS', 2, 'Sat 07:30 AM - 10:30 AM', 'IT Lab 101', 'active', '2026-10-21 23:53:36'),
(2, 1, '02', 'BSIT-02', 'CWTS', 2, 'Sat 10:30 AM - 01:30 PM', 'IT Lab 102', 'active', '2026-10-21 23:53:36'),
(3, 2, '01', 'BSCRIM-01', 'ROTC', 3, 'Sun 07:00 AM - 10:00 AM', 'SEAIT Grandstand / Field', 'active', '2026-10-21 23:53:36'),
(4, 3, '01', 'BSED-01', 'LTS', 2, 'Sat 01:30 PM - 04:30 PM', 'Ed Bldg Rm 201', 'active', '2026-10-22 09:12:53'),
(5, 4, '01', 'BSBA-01', 'CWTS', 3, 'Sat 10:30 AM - 01:30 PM', 'BA Hall Rm 104', 'active', '2026-10-22 09:12:53'),
(6, 5, '01', 'BSA-01', 'CWTS', 3, 'Sun 10:00 AM - 01:00 PM', 'Agri Demo Farm', 'active', '2026-10-22 09:12:53'),
(7, 1, '03', 'BSIT-03', 'CWTS', 2, 'Sun 07:30 AM - 10:30 AM', 'IT Lab 103', 'active', '2026-10-22 15:14:41'),
(8, 1, '04', 'BSIT-04', 'CWTS', 2, 'Sun 01:30 PM - 04:30 PM', 'IT Lab 104', 'active', '2026-10-22 15:14:41'),
(9, 1, '05', 'BSIT-05', 'CWTS', 3, 'Sat 07:30 AM - 10:30 AM', 'IT Lab 105', 'active', '2026-10-22 15:14:41'),
(10, 2, '02', 'BSCRIM-02', 'ROTC', 3, 'Sun 01:00 PM - 04:00 PM', 'SEAIT Tactical Grounds', 'active', '2026-10-22 15:14:41'),
(11, 3, '02', 'BSED-02', 'LTS', 2, 'Sun 10:30 AM - 01:30 PM', 'Ed Bldg Rm 202', 'active', '2026-10-22 15:14:41'),
(12, 4, '02', 'BSBA-02', 'CWTS', 3, 'Sun 04:00 PM - 07:00 PM', 'BA Hall Rm 105', 'active', '2026-10-22 15:14:41'),
(13, 5, '02', 'BSA-02', 'CWTS', 2, 'Sat 04:30 PM - 07:30 PM', 'Agri Extension Hall', 'active', '2026-10-22 15:14:41');

-- --------------------------------------------------------

--
-- Table structure for table `community_activities`
--

CREATE TABLE `community_activities` (
  `id` int(11) NOT NULL,
  `block_id` int(11) DEFAULT NULL COMMENT 'NULL = all blocks of the instructor',
  `created_by` int(11) NOT NULL,
  `activity_type` enum('outreach_program','literacy_activity','drill','seminar','community_engagement','other') NOT NULL DEFAULT 'outreach_program',
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `venue` varchar(180) NOT NULL DEFAULT 'SEAIT Campus, Tupi',
  `activity_date` date NOT NULL,
  `time_start` time NOT NULL DEFAULT '08:00:00',
  `time_end` time NOT NULL DEFAULT '12:00:00',
  `grace_minutes` int(11) NOT NULL DEFAULT 15,
  `service_hours` decimal(5,2) NOT NULL DEFAULT 4.00,
  `status` enum('scheduled','ongoing','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `community_activities`
--

INSERT INTO `community_activities` (`id`, `block_id`, `created_by`, `activity_type`, `title`, `description`, `venue`, `activity_date`, `time_start`, `time_end`, `grace_minutes`, `service_hours`, `status`, `is_archived`, `created_at`) VALUES
(1, 1, 2, 'outreach_program', 'Brgy. Poblacion Watershed Tree Planting & Clean-Up Drive', 'Planted 250 mahogany and narra seedlings along the Tupi watershed buffer zone in partnership with the MENRO and Barangay Council.', 'Brgy. Poblacion Watershed Area, Tupi', '2026-10-17', '07:30:00', '11:30:00', 15, 8.00, 'completed', 0, '2026-10-10 09:00:00'),
(2, 1, 2, 'seminar', 'SEAIT NSTP Disaster Risk Reduction & Basic Life Support Seminar', 'Hands-on DRRM training, earthquake drill simulation, and first-aid bandaging workshop with Tupi MDRRMO responders.', 'SEAIT Municipal Covered Court, Tupi', '2026-10-22', '08:00:00', '12:00:00', 15, 6.00, 'ongoing', 0, '2026-10-18 10:00:00'),
(3, 2, 2, 'literacy_activity', 'Barangay Crossing Rubber Youth Digital & Reading Literacy Camp', 'Peer tutoring and computer literacy session for barangay out-of-school youth and elementary learners.', 'Brgy. Crossing Rubber Multi-Purpose Hall, Tupi', '2026-10-23', '08:00:00', '12:00:00', 15, 6.00, 'scheduled', 0, '2026-10-19 11:00:00'),
(4, 3, 3, 'drill', 'ROTC Tactical Field Formation & Civic Defense Readiness Drill', 'Platoon close-order drill, rescue knot-tying, and emergency command post setup.', 'SEAIT Grandstand & Athletic Oval', '2026-10-27', '07:00:00', '12:00:00', 15, 8.00, 'scheduled', 0, '2026-10-19 15:00:00'),
(5, 4, 2, 'outreach_program', 'Samplr', 'Sample', 'Sampl', '2026-10-26', '08:00:00', '12:00:00', 15, 4.00, 'scheduled', 0, '2026-10-22 21:16:49');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `component_default` enum('CWTS','LTS','ROTC') NOT NULL DEFAULT 'CWTS',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `code`, `name`, `component_default`, `created_at`) VALUES
(1, 'BSIT', 'BS Information Technology', 'CWTS', '2026-10-21 23:53:36'),
(2, 'BSCRIM', 'BS Criminology', 'ROTC', '2026-10-21 23:53:36'),
(3, 'BSED', 'Bachelor of Secondary Education', 'LTS', '2026-10-21 23:53:36'),
(4, 'BSBA', 'BS Business Administration', 'CWTS', '2026-10-21 23:53:36'),
(5, 'BSA', 'BS Agriculture', 'CWTS', '2026-10-21 23:53:36');

-- --------------------------------------------------------

--
-- Table structure for table `instructor_blocks`
--

CREATE TABLE `instructor_blocks` (
  `instructor_id` int(11) NOT NULL,
  `block_id` int(11) NOT NULL,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `instructor_blocks`
--

INSERT INTO `instructor_blocks` (`instructor_id`, `block_id`, `assigned_at`) VALUES
(2, 1, '2026-10-21 23:53:36'),
(2, 2, '2026-10-21 23:53:36'),
(2, 4, '2026-10-22 09:12:53'),
(2, 7, '2026-10-22 15:14:41'),
(2, 8, '2026-10-22 22:14:28'),
(2, 11, '2026-10-22 15:14:41'),
(2, 13, '2026-10-22 15:14:41'),
(3, 3, '2026-10-21 23:53:36'),
(3, 5, '2026-10-22 21:21:27'),
(3, 6, '2026-10-22 22:14:28'),
(3, 9, '2026-10-22 15:14:41'),
(3, 10, '2026-10-22 15:14:41'),
(3, 12, '2026-10-22 15:14:41'),
(524, 6, '2026-10-22 15:21:00'),
(524, 8, '2026-10-22 15:21:00');

-- --------------------------------------------------------

--
-- Table structure for table `learning_resources`
--

CREATE TABLE `learning_resources` (
  `id` int(11) NOT NULL,
  `block_id` int(11) DEFAULT NULL COMMENT 'NULL = all blocks of the instructor',
  `uploaded_by` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `resource_type` enum('module','instructional_material','assignment_guide','activity_guideline','other') NOT NULL DEFAULT 'module',
  `file_path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL DEFAULT 0,
  `file_ext` varchar(20) NOT NULL DEFAULT 'pdf',
  `download_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('published','draft') NOT NULL DEFAULT 'published',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `learning_resources`
--

INSERT INTO `learning_resources` (`id`, `block_id`, `uploaded_by`, `category_id`, `title`, `description`, `resource_type`, `file_path`, `file_name`, `file_size`, `file_ext`, `download_count`, `status`, `created_at`) VALUES
(1, NULL, 2, 1, 'NSTP Common Module 1: RA 9163 & Good Citizenship Values', 'Official SEAIT NSTP Common Module covering the National Service Training Program Act of 2001, Philippine Constitution Preamble, and core citizenship values.', 'module', 'uploads/resources/sample_nstp_module_1.pdf', 'SEAIT_NSTP_Module_1_RA9163.pdf', 145200, 'pdf', 28, 'published', '2026-10-15 09:00:00'),
(2, 1, 2, 3, 'CWTS Field Immersion & Community Outreach Safety Guidelines', 'Mandatory field protocol, dress code, emergency contacts, and accomplishment report rubric for Barangay Crossing Rubber & Poblacion outreach.', 'activity_guideline', 'uploads/resources/sample_field_safety_guide.pdf', 'CWTS_Field_Immersion_Guidelines.pdf', 98400, 'pdf', 19, 'published', '2026-10-16 10:30:00'),
(3, 3, 3, 2, 'ROTC Military Courtesy, Discipline & Formation Drill Manual', 'Standard cadet handbook on ranks, salute protocol, platoon drill commands, and civic defense readiness.', 'instructional_material', 'uploads/resources/sample_rotc_drill_manual.pdf', 'ROTC_Cadet_Drill_Manual.pdf', 210500, 'pdf', 15, 'published', '2026-10-16 14:00:00'),
(4, NULL, 2, 4, 'NSTP Parent Waiver & Medical Clearance Form', 'Printable parental consent and medical fitness form required prior to off-campus community service deployment.', 'other', 'uploads/resources/sample_parent_waiver_form.pdf', 'SEAIT_NSTP_Waiver_Template.pdf', 64100, 'pdf', 34, 'published', '2026-10-17 08:15:00');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `subject` varchar(200) DEFAULT 'NSTP Message',
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `parent_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `subject`, `body`, `is_read`, `parent_id`, `created_at`) VALUES
(1, 1, 2, 'BSIT-01 & BSIT-02 Field Deployment Clearance', 'Good day Prof. Reyes, the community immersion permit for BSIT-01 and BSIT-02 in Tupi has been approved by the NSTP Office.', 1, NULL, '2026-10-17 09:00:00'),
(2, 2, 1, 'Re: BSIT-01 & BSIT-02 Field Deployment Clearance', 'Thank you Engr. Villanueva! I have already briefed the students and posted the assembly schedule.', 0, 1, '2026-10-17 09:45:00'),
(3, 4, 2, 'Question on Tree Planting Reflection Format', 'Good day Maam Reyes, should we attach field photos along with our 300-word reflection for Activity 1?', 1, NULL, '2026-10-19 11:20:00'),
(4, 2, 4, 'Ssss', 'Ok?', 1, NULL, '2026-10-22 00:39:25'),
(5, 2, 4, 'Re: Ssss', 'Yes samples ok', 1, 4, '2026-10-22 00:39:49'),
(6, 4, 2, 'Re: Ssss', 'Hi', 0, 4, '2026-10-22 21:23:06');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `title` varchar(180) NOT NULL,
  `message` text NOT NULL,
  `type` enum('announcement','schedule','reminder') NOT NULL DEFAULT 'announcement',
  `target_role` varchar(30) NOT NULL DEFAULT 'all' COMMENT 'all, instructor, student, specific_block',
  `target_block_id` int(11) DEFAULT NULL,
  `sender_name` varchar(150) NOT NULL DEFAULT 'NSTP Office',
  `sender_role` varchar(30) NOT NULL DEFAULT 'admin',
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `allow_comments` tinyint(1) NOT NULL DEFAULT 1,
  `community_activity_id` int(11) DEFAULT NULL,
  `reminder_window` varchar(20) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `target_role`, `target_block_id`, `sender_name`, `sender_role`, `is_pinned`, `allow_comments`, `community_activity_id`, `reminder_window`, `created_at`) VALUES
(1, 'Welcome to SEAIT NSTP Academic Year 2026-2027', 'All NSTP instructors and students are reminded to verify block assignments and bring official SEAIT Student ID cards for QR registration and attendance.', 'announcement', 'all', NULL, 'NSTP Office', 'admin', 1, 1, NULL, NULL, '2026-10-15 08:30:00'),
(2, 'Saturday Community Outreach Assembly - Brgy. Poblacion, Tupi', 'BSIT-01 students must assemble at the SEAIT Covered Court by 7:30 AM this Saturday wearing the official NSTP shirt and ID.', 'schedule', 'specific_block', 1, 'Prof. Gina M. Reyes', 'instructor', 1, 1, NULL, NULL, '2026-10-18 09:00:00'),
(3, 'Submission of Mid-Term Attendance & Activity Rosters', 'Instructors are requested to review and update block attendance logs and activity scores before Friday 5:00 PM.', 'reminder', 'instructor', NULL, 'NSTP Office', 'admin', 0, 0, NULL, NULL, '2026-10-19 14:00:00'),
(4, 'Upcoming Activity Reminder (Scheduled Within 24 Hours): Barangay Crossing Rubber Youth Digital & Reading Literacy Camp', '[BSIT-02] Your NSTP community activity \"Barangay Crossing Rubber Youth Digital & Reading Literacy Camp\" is scheduled on Oct 23, 2026 (08:00 AM - 12:00 PM) at Brgy. Crossing Rubber Multi-Purpose Hall, Tupi. Please bring your official SEAIT Student QR ID for attendance check-in and check-out.', 'reminder', 'specific_block', 2, 'Prof. Gina M. Reyes', 'instructor', 0, 1, 3, '24h', '2026-10-22 14:31:36'),
(5, 'Agaha', 'Ahhakd', 'schedule', 'specific_block', 13, 'Prof. Gina M. Reyes', 'instructor', 1, 1, NULL, NULL, '2026-10-22 21:17:33');

-- --------------------------------------------------------

--
-- Table structure for table `notification_comments`
--

CREATE TABLE `notification_comments` (
  `id` int(11) NOT NULL,
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_comments`
--

INSERT INTO `notification_comments` (`id`, `notification_id`, `user_id`, `comment`, `created_at`) VALUES
(1, 2, 4, 'Noted po Maam Reyes! Our group will bring extra trash bags and gardening gloves for the watershed tree planting.', '2026-10-18 09:25:00'),
(2, 2, 2, 'Great initiative, Juan Miguel! See everyone at 7:30 AM sharp.', '2026-10-18 09:40:00');

-- --------------------------------------------------------

--
-- Table structure for table `notification_reads`
--

CREATE TABLE `notification_reads` (
  `user_id` int(11) NOT NULL,
  `notification_id` int(11) NOT NULL,
  `read_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_reads`
--

INSERT INTO `notification_reads` (`user_id`, `notification_id`, `read_at`) VALUES
(1, 1, '2026-10-22 22:41:46'),
(1, 2, '2026-10-22 22:41:46'),
(1, 3, '2026-10-22 22:41:31'),
(1, 4, '2026-10-22 22:41:46'),
(1, 5, '2026-10-22 22:41:46'),
(2, 5, '2026-10-22 21:17:33'),
(4, 1, '2026-10-22 01:12:37');

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL,
  `block_id` int(11) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `time_limit` int(11) NOT NULL DEFAULT 15 COMMENT 'Time limit in minutes',
  `due_date` datetime NOT NULL,
  `allow_retake` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','closed') NOT NULL DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quizzes`
--

INSERT INTO `quizzes` (`id`, `block_id`, `title`, `description`, `time_limit`, `due_date`, `allow_retake`, `status`, `created_by`, `created_at`) VALUES
(1, 1, 'NSTP Common Module Quiz 1: RA 9163 & Citizenship', 'Covers the National Service Training Program Act of 2001, Philippine Constitution preamble, and good citizenship values.', 15, '2026-11-10 23:59:00', 0, 'active', 2, '2026-10-21 23:53:36'),
(2, 1, 'DRRM & Environmental Awareness Assessment', 'Timed assessment on Disaster Risk Reduction and Management concepts and solid waste management.', 10, '2026-11-15 23:59:00', 0, 'active', 2, '2026-10-21 23:53:36'),
(3, 2, 'NSTP Common Module Quiz 1: RA 9163 & Citizenship', 'Covers RA 9163 fundamentals and civic welfare foundations.', 15, '2026-11-10 23:59:00', 0, 'active', 2, '2026-10-21 23:53:36'),
(4, 3, 'ROTC Basic Military & Civic Defense Quiz', 'Assessment on RA 9163 ROTC component, courtesy, and disaster response.', 15, '2026-11-10 23:59:00', 1, 'active', 3, '2026-10-21 23:53:36'),
(5, 1, 'Aa', NULL, 15, '2026-10-29 23:59:00', 0, 'active', 2, '2026-10-22 21:13:41');

-- --------------------------------------------------------

--
-- Table structure for table `quiz_attempts`
--

CREATE TABLE `quiz_attempts` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `answers_json` text DEFAULT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `total_points` int(11) NOT NULL DEFAULT 0,
  `taken_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quiz_attempts`
--

INSERT INTO `quiz_attempts` (`id`, `quiz_id`, `student_id`, `answers_json`, `score`, `total_points`, `taken_at`) VALUES
(1, 1, 4, '{\"1\":\"RA 9163\",\"2\":\"CWTS\",\"3\":\"True\",\"4\":\"3\"}', 8, 8, '2026-10-19 10:15:00'),
(2, 1, 4, '{\"1\":\"RA 9163\",\"2\":\"LTS\",\"3\":\"True\",\"4\":\"3\"}', 6, 8, '2026-10-22 01:12:59'),
(3, 2, 4, '{\"5\":\"RA 9163\",\"6\":\"True\"}', 2, 4, '2026-10-22 08:43:07');

-- --------------------------------------------------------

--
-- Table structure for table `quiz_questions`
--

CREATE TABLE `quiz_questions` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `question_type` enum('multiple_choice','true_false','identification') NOT NULL DEFAULT 'multiple_choice',
  `question_text` text NOT NULL,
  `options_json` text DEFAULT NULL,
  `correct_answer` varchar(255) NOT NULL,
  `points` int(11) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quiz_questions`
--

INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_type`, `question_text`, `options_json`, `correct_answer`, `points`, `sort_order`) VALUES
(1, 1, 'multiple_choice', 'What Republic Act established the National Service Training Program (NSTP) of 2001?', '[\"RA 9163\",\"RA 7077\",\"RA 8491\",\"RA 10121\"]', 'RA 9163', 2, 1),
(2, 1, 'multiple_choice', 'Which NSTP component refers to activities contributory to the general welfare and betterment of life for members of the community?', '[\"CWTS\",\"LTS\",\"ROTC\",\"CAT\"]', 'CWTS', 2, 2),
(3, 1, 'true_false', 'All incoming freshmen students, male and female, enrolled in any baccalaureate or at least two-year technical-vocational course are required to complete one NSTP component.', '[\"True\",\"False\"]', 'True', 2, 3),
(4, 1, 'identification', 'How many NSTP program components are there under RA 9163? (Type the number, e.g. 3)', NULL, '3', 2, 4),
(5, 2, 'multiple_choice', 'Which law is known as the Philippine Disaster Risk Reduction and Management Act of 2010?', '[\"RA 10121\",\"RA 9003\",\"RA 9163\",\"RA 8749\"]', 'RA 10121', 2, 1),
(6, 2, 'true_false', 'Preparedness and early warning systems help reduce casualties during typhoons and earthquakes.', '[\"True\",\"False\"]', 'True', 2, 2),
(7, 3, 'multiple_choice', 'What Republic Act established the National Service Training Program (NSTP) of 2001?', '[\"RA 9163\",\"RA 7077\",\"RA 8491\",\"RA 10121\"]', 'RA 9163', 2, 1),
(8, 4, 'multiple_choice', 'Which NSTP component provides military training to tertiary level students to motivate, train, organize, and mobilize them for national defense preparedness?', '[\"ROTC\",\"CWTS\",\"LTS\",\"NDRRMC\"]', 'ROTC', 2, 1),
(9, 5, 'multiple_choice', 'Aa', '[\"Option A\",\"Option B\",\"Option C\",\"Option D\"]', 'A', 2, 1),
(10, 5, 'multiple_choice', 'A', '[\"Option A\",\"Option B\",\"Option C\",\"Option D\"]', 'A', 2, 2),
(11, 5, 'multiple_choice', 'A', '[\"Option A\",\"Option B\",\"Option C\",\"Option D\"]', 'A', 2, 3),
(12, 5, 'multiple_choice', 'A', '[\"Option A\",\"Option B\",\"Option C\",\"Option D\"]', 'A', 2, 4),
(13, 5, 'multiple_choice', 'A', '[\"Option A\",\"Option B\",\"Option C\",\"Option D\"]', 'B', 2, 5),
(14, 5, 'multiple_choice', 'A', '[\"Option A\",\"Option B\",\"Option C\",\"Option D\"]', 'B', 2, 6),
(15, 5, 'true_false', 'Yes', '[\"True\",\"False\"]', 'True', 2, 7),
(16, 5, 'identification', 'Why', NULL, 'Yes', 2, 8),
(17, 5, 'identification', 'Dinalab', NULL, 'Arayko', 2, 9),
(18, 5, 'identification', 'Suri', NULL, 'Uki', 2, 10);

-- --------------------------------------------------------

--
-- Table structure for table `requirements`
--

CREATE TABLE `requirements` (
  `id` int(11) NOT NULL,
  `block_id` int(11) DEFAULT NULL COMMENT 'NULL = all blocks',
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `requirement_type` enum('activity','quiz','document','community_activity','other') NOT NULL DEFAULT 'other',
  `linked_id` int(11) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `requirements`
--

INSERT INTO `requirements` (`id`, `block_id`, `title`, `description`, `requirement_type`, `linked_id`, `due_date`, `created_by`, `created_at`) VALUES
(1, 1, 'Submit Parental Consent & Medical Clearance', 'Signed NSTP waiver and medical clearance uploaded or submitted to instructor.', 'document', NULL, '2026-10-25', 2, '2026-10-22 14:06:39'),
(2, 1, 'Complete Activity 1: Tree Planting Reflection', 'Graded reflection report for Barangay Poblacion tree planting.', 'activity', 1, '2026-10-28', 2, '2026-10-22 14:06:39'),
(3, 1, 'Pass Quiz 1: RA 9163 & Citizenship', 'Complete the NSTP Common Module Quiz 1.', 'quiz', 1, '2026-11-10', 2, '2026-10-22 14:06:39'),
(4, 2, 'Submit Parental Consent & Medical Clearance', 'Signed NSTP waiver and medical clearance.', 'document', NULL, '2026-10-25', 2, '2026-10-22 14:06:39'),
(5, 2, 'Complete Digital Literacy Outreach Log', 'Submit mentoring session documentation.', 'activity', 3, '2026-10-30', 2, '2026-10-22 14:06:39'),
(6, 2, 'Pass Quiz 1: RA 9163 & Citizenship', 'Complete the NSTP Common Module Quiz 1.', 'quiz', 3, '2026-11-10', 2, '2026-10-22 14:06:39'),
(7, 3, 'ROTC Physical Fitness & Medical Waiver', 'Submit medical fitness clearance for tactical drills.', 'document', NULL, '2026-10-25', 3, '2026-10-22 14:06:39'),
(8, 3, 'Complete Military Courtesy & RA 9163 Worksheet', 'Submit tactical drill inspection report.', 'activity', 4, '2026-10-29', 3, '2026-10-22 14:06:39'),
(9, 3, 'Pass ROTC Basic Military & Civic Defense Quiz', 'Complete the ROTC module assessment.', 'quiz', 4, '2026-11-10', 3, '2026-10-22 14:06:39'),
(10, 4, 'LTS Literacy Teaching Lesson Plan', 'Submit reading literacy lesson plan for barangay children.', 'document', NULL, '2026-11-05', 2, '2026-10-22 14:06:39'),
(11, 5, 'CWTS Livelihood & Entrepreneurship Proposal', 'Submit barangay micro-enterprise action plan.', 'document', NULL, '2026-11-05', 3, '2026-10-22 14:06:39'),
(12, 6, 'CWTS Sustainable Agriculture Field Log', 'Submit organic nursery propagation logbook.', 'document', NULL, '2026-11-05', 3, '2026-10-22 14:06:39');

-- --------------------------------------------------------

--
-- Table structure for table `resource_categories`
--

CREATE TABLE `resource_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resource_categories`
--

INSERT INTO `resource_categories` (`id`, `name`, `created_by`, `created_at`) VALUES
(1, 'Modules', 1, '2026-10-22 14:06:39'),
(2, 'Instructional Materials', 1, '2026-10-22 14:06:39'),
(3, 'Activity Guidelines', 1, '2026-10-22 14:06:39'),
(4, 'Forms and Templates', 1, '2026-10-22 14:06:39');

-- --------------------------------------------------------

--
-- Table structure for table `service_hours`
--

CREATE TABLE `service_hours` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `source` enum('attendance','manual') NOT NULL DEFAULT 'attendance',
  `community_activity_id` int(11) DEFAULT NULL,
  `hours` decimal(5,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(255) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_hours`
--

INSERT INTO `service_hours` (`id`, `student_id`, `source`, `community_activity_id`, `hours`, `reason`, `recorded_by`, `created_at`) VALUES
(1, 4, 'attendance', 1, 8.00, 'Completed Brgy. Poblacion Tree Planting & Clean-Up Drive', 2, '2026-10-17 11:40:00'),
(2, 4, 'attendance', 2, 6.00, 'Completed DRRM & Basic Life Support Seminar', 2, '2026-10-22 14:06:39'),
(3, 4, 'manual', NULL, 40.00, 'Credited CWTS Phase 1 Civic Welfare Immersion & Campus Brigada Eskwela Hours', 2, '2026-10-18 15:00:00'),
(4, 6, 'attendance', 1, 8.00, 'Completed Brgy. Poblacion Tree Planting & Clean-Up Drive', 2, '2026-10-17 11:40:00'),
(5, 6, 'manual', NULL, 16.00, 'Campus Clean-Up & Sorting Drive Credit', 2, '2026-10-18 15:10:00'),
(6, 7, 'attendance', 1, 8.00, 'Completed Brgy. Poblacion Tree Planting & Clean-Up Drive', 2, '2026-10-17 11:40:00'),
(7, 7, 'attendance', 2, 6.00, 'Completed DRRM & Basic Life Support Seminar', 2, '2026-10-22 14:06:39'),
(8, 8, 'manual', NULL, 12.00, 'Barangay Digital Literacy Prep Workshop', 2, '2026-10-18 16:00:00'),
(9, 11, 'manual', NULL, 18.00, 'ROTC Weekend Parade & Grandstand Formation', 3, '2026-10-18 16:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `student_profiles`
--

CREATE TABLE `student_profiles` (
  `user_id` int(11) NOT NULL,
  `student_id_number` varchar(25) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `block_id` int(11) DEFAULT NULL,
  `component` enum('CWTS','LTS','ROTC') NOT NULL DEFAULT 'CWTS',
  `year_level` varchar(30) DEFAULT '1st Year',
  `registered_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_profiles`
--

INSERT INTO `student_profiles` (`user_id`, `student_id_number`, `course_id`, `block_id`, `component`, `year_level`, `registered_by`, `created_at`) VALUES
(4, '2023-01001', 1, 1, 'CWTS', '1st Year', 2, '2026-10-21 23:53:36'),
(5, '2023-01002', 1, 1, 'CWTS', '1st Year', 2, '2026-10-21 23:53:36'),
(6, '2023-01003', 1, 1, 'CWTS', '1st Year', 2, '2026-10-21 23:53:36'),
(7, '2023-01004', 1, 1, 'CWTS', '1st Year', 2, '2026-10-21 23:53:36'),
(8, '2023-01005', 1, 2, 'CWTS', '1st Year', 2, '2026-10-21 23:53:36'),
(9, '2023-01006', 1, 2, 'CWTS', '1st Year', 2, '2026-10-21 23:53:36'),
(10, '2023-01007', 1, 2, 'CWTS', '1st Year', 2, '2026-10-21 23:53:36'),
(11, '2023-01008', 2, 3, 'ROTC', '1st Year', 3, '2026-10-21 23:53:36'),
(12, '2023-01009', 2, 3, 'ROTC', '1st Year', 3, '2026-10-21 23:53:36'),
(13, '2023-01010', 2, 3, 'ROTC', '1st Year', 3, '2026-10-21 23:53:36'),
(14, '2023-01011', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(15, '2023-01012', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(16, '2023-01013', 1, 1, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(17, '2023-01014', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(18, '2023-01015', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(19, '2023-01016', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(20, '2023-01017', 1, 1, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(21, '2023-01018', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(22, '2023-01019', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(23, '2023-01020', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(24, '2023-01021', 1, 1, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(25, '2023-01022', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(26, '2023-01023', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(27, '2023-01024', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(28, '2023-01025', 1, 1, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(29, '2023-01026', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(30, '2023-01027', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(31, '2023-01028', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(32, '2023-01029', 1, 1, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(33, '2023-01030', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(34, '2023-01031', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(35, '2023-01032', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(36, '2023-01033', 1, 1, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(37, '2023-01034', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(38, '2023-01035', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(39, '2023-01036', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(40, '2023-01037', 1, 1, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(41, '2023-01038', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(42, '2023-01039', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(43, '2023-01040', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(44, '2023-01041', 1, 1, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(45, '2023-01042', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(46, '2023-01043', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(47, '2023-01044', 1, 1, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(48, '2023-01045', 1, 1, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(49, '2023-01046', 1, 1, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(50, '2023-01047', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(51, '2023-01048', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(52, '2023-01049', 1, 2, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(53, '2023-01050', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(54, '2023-01051', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(55, '2023-01052', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(56, '2023-01053', 1, 2, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(57, '2023-01054', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(58, '2023-01055', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(59, '2023-01056', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(60, '2023-01057', 1, 2, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(61, '2023-01058', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(62, '2023-01059', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(63, '2023-01060', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(64, '2023-01061', 1, 2, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(65, '2023-01062', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(66, '2023-01063', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(67, '2023-01064', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(68, '2023-01065', 1, 2, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(69, '2023-01066', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(70, '2023-01067', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(71, '2023-01068', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(72, '2023-01069', 1, 2, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(73, '2023-01070', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(74, '2023-01071', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(75, '2023-01072', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(76, '2023-01073', 1, 2, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(77, '2023-01074', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(78, '2023-01075', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(79, '2023-01076', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(80, '2023-01077', 1, 2, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(81, '2023-01078', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(82, '2023-01079', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(83, '2023-01080', 1, 2, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(84, '2023-01081', 1, 2, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(85, '2023-01082', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(86, '2023-01083', 1, 2, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(87, '2023-01084', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(88, '2023-01085', 2, 3, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(89, '2023-01086', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(90, '2023-01087', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(91, '2023-01088', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(92, '2023-01089', 2, 3, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(93, '2023-01090', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(94, '2023-01091', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(95, '2023-01092', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(96, '2023-01093', 2, 3, 'ROTC', '2nd Year', 3, '2026-10-22 09:12:53'),
(97, '2023-01094', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(98, '2023-01095', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(99, '2023-01096', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(100, '2023-01097', 2, 3, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(101, '2023-01098', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(102, '2023-01099', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(103, '2023-01100', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(104, '2023-01101', 2, 3, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(105, '2023-01102', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(106, '2023-01103', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(107, '2023-01104', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(108, '2023-01105', 2, 3, 'ROTC', '2nd Year', 3, '2026-10-22 09:12:53'),
(109, '2023-01106', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(110, '2023-01107', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(111, '2023-01108', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(112, '2023-01109', 2, 3, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(113, '2023-01110', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(114, '2023-01111', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(115, '2023-01112', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(116, '2023-01113', 2, 3, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(117, '2023-01114', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(118, '2023-01115', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(119, '2023-01116', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(120, '2023-01117', 2, 3, 'ROTC', '2nd Year', 3, '2026-10-22 09:12:53'),
(121, '2023-01118', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(122, '2023-01119', 2, 3, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(123, '2023-01120', 2, 3, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(124, '2023-01121', 3, 4, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(125, '2023-01122', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(126, '2023-01123', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(127, '2023-01124', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(128, '2023-01125', 3, 4, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(129, '2023-01126', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(130, '2023-01127', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(131, '2023-01128', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(132, '2023-01129', 3, 4, 'LTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(133, '2023-01130', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(134, '2023-01131', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(135, '2023-01132', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(136, '2023-01133', 3, 4, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(137, '2023-01134', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(138, '2023-01135', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(139, '2023-01136', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(140, '2023-01137', 3, 4, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(141, '2023-01138', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(142, '2023-01139', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(143, '2023-01140', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(144, '2023-01141', 3, 4, 'LTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(145, '2023-01142', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(146, '2023-01143', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(147, '2023-01144', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(148, '2023-01145', 3, 4, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(149, '2023-01146', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(150, '2023-01147', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(151, '2023-01148', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(152, '2023-01149', 3, 4, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(153, '2023-01150', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(154, '2023-01151', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(155, '2023-01152', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(156, '2023-01153', 3, 4, 'LTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(157, '2023-01154', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(158, '2023-01155', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(159, '2023-01156', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(160, '2023-01157', 3, 4, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(161, '2023-01158', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(162, '2023-01159', 3, 4, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(163, '2023-01160', 3, 4, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(164, '2023-01161', 4, 5, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(165, '2023-01162', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(166, '2023-01163', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(167, '2023-01164', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(168, '2023-01165', 4, 5, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(169, '2023-01166', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(170, '2023-01167', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(171, '2023-01168', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(172, '2023-01169', 4, 5, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(173, '2023-01170', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(174, '2023-01171', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(175, '2023-01172', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(176, '2023-01173', 4, 5, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(177, '2023-01174', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(178, '2023-01175', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(179, '2023-01176', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(180, '2023-01177', 4, 5, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(181, '2023-01178', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(182, '2023-01179', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(183, '2023-01180', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(184, '2023-01181', 4, 5, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(185, '2023-01182', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(186, '2023-01183', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(187, '2023-01184', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(188, '2023-01185', 4, 5, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(189, '2023-01186', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(190, '2023-01187', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(191, '2023-01188', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(192, '2023-01189', 4, 5, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(193, '2023-01190', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(194, '2023-01191', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(195, '2023-01192', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(196, '2023-01193', 4, 5, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(197, '2023-01194', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(198, '2023-01195', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(199, '2023-01196', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(200, '2023-01197', 4, 5, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(201, '2023-01198', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(202, '2023-01199', 4, 5, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(203, '2023-01200', 4, 5, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(204, '2023-01201', 5, 6, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(205, '2023-01202', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(206, '2023-01203', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(207, '2023-01204', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(208, '2023-01205', 5, 6, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(209, '2023-01206', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(210, '2023-01207', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(211, '2023-01208', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(212, '2023-01209', 5, 6, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(213, '2023-01210', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(214, '2023-01211', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(215, '2023-01212', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(216, '2023-01213', 5, 6, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(217, '2023-01214', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(218, '2023-01215', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(219, '2023-01216', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(220, '2023-01217', 5, 6, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(221, '2023-01218', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(222, '2023-01219', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(223, '2023-01220', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(224, '2023-01221', 5, 6, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(225, '2023-01222', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(226, '2023-01223', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(227, '2023-01224', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(228, '2023-01225', 5, 6, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(229, '2023-01226', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(230, '2023-01227', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(231, '2023-01228', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(232, '2023-01229', 5, 6, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(233, '2023-01230', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(234, '2023-01231', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(235, '2023-01232', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(236, '2023-01233', 5, 6, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(237, '2023-01234', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(238, '2023-01235', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(239, '2023-01236', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(240, '2023-01237', 5, 6, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(241, '2023-01238', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(242, '2023-01239', 5, 6, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(243, '2023-01240', 5, 6, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(244, '2023-01241', 1, 7, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(245, '2023-01242', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(246, '2023-01243', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(247, '2023-01244', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(248, '2023-01245', 1, 7, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(249, '2023-01246', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(250, '2023-01247', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(251, '2023-01248', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(252, '2023-01249', 1, 7, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(253, '2023-01250', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(254, '2023-01251', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(255, '2023-01252', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(256, '2023-01253', 1, 7, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(257, '2023-01254', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(258, '2023-01255', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(259, '2023-01256', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(260, '2023-01257', 1, 7, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(261, '2023-01258', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(262, '2023-01259', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(263, '2023-01260', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(264, '2023-01261', 1, 7, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(265, '2023-01262', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(266, '2023-01263', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(267, '2023-01264', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(268, '2023-01265', 1, 7, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(269, '2023-01266', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(270, '2023-01267', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(271, '2023-01268', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(272, '2023-01269', 1, 7, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(273, '2023-01270', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(274, '2023-01271', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(275, '2023-01272', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(276, '2023-01273', 1, 7, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(277, '2023-01274', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(278, '2023-01275', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(279, '2023-01276', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(280, '2023-01277', 1, 7, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(281, '2023-01278', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(282, '2023-01279', 1, 7, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(283, '2023-01280', 1, 7, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(284, '2023-01281', 1, 8, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(285, '2023-01282', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(286, '2023-01283', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(287, '2023-01284', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(288, '2023-01285', 1, 8, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(289, '2023-01286', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(290, '2023-01287', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(291, '2023-01288', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(292, '2023-01289', 1, 8, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(293, '2023-01290', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(294, '2023-01291', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(295, '2023-01292', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(296, '2023-01293', 1, 8, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(297, '2023-01294', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(298, '2023-01295', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(299, '2023-01296', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(300, '2023-01297', 1, 8, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(301, '2023-01298', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(302, '2023-01299', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(303, '2023-01300', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(304, '2023-01301', 1, 8, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(305, '2023-01302', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(306, '2023-01303', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(307, '2023-01304', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(308, '2023-01305', 1, 8, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(309, '2023-01306', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(310, '2023-01307', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(311, '2023-01308', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(312, '2023-01309', 1, 8, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(313, '2023-01310', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(314, '2023-01311', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(315, '2023-01312', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(316, '2023-01313', 1, 8, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(317, '2023-01314', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(318, '2023-01315', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(319, '2023-01316', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(320, '2023-01317', 1, 8, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(321, '2023-01318', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(322, '2023-01319', 1, 8, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(323, '2023-01320', 1, 8, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(324, '2023-01321', 1, 9, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(325, '2023-01322', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(326, '2023-01323', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(327, '2023-01324', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(328, '2023-01325', 1, 9, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(329, '2023-01326', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(330, '2023-01327', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(331, '2023-01328', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(332, '2023-01329', 1, 9, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(333, '2023-01330', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(334, '2023-01331', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(335, '2023-01332', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(336, '2023-01333', 1, 9, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(337, '2023-01334', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(338, '2023-01335', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(339, '2023-01336', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(340, '2023-01337', 1, 9, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(341, '2023-01338', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(342, '2023-01339', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(343, '2023-01340', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(344, '2023-01341', 1, 9, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(345, '2023-01342', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(346, '2023-01343', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(347, '2023-01344', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(348, '2023-01345', 1, 9, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(349, '2023-01346', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(350, '2023-01347', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(351, '2023-01348', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(352, '2023-01349', 1, 9, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(353, '2023-01350', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(354, '2023-01351', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(355, '2023-01352', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(356, '2023-01353', 1, 9, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(357, '2023-01354', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(358, '2023-01355', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(359, '2023-01356', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(360, '2023-01357', 1, 9, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(361, '2023-01358', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(362, '2023-01359', 1, 9, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(363, '2023-01360', 1, 9, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(364, '2023-01361', 2, 10, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(365, '2023-01362', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(366, '2023-01363', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(367, '2023-01364', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(368, '2023-01365', 2, 10, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(369, '2023-01366', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(370, '2023-01367', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(371, '2023-01368', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(372, '2023-01369', 2, 10, 'ROTC', '2nd Year', 3, '2026-10-22 09:12:53'),
(373, '2023-01370', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(374, '2023-01371', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(375, '2023-01372', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(376, '2023-01373', 2, 10, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(377, '2023-01374', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(378, '2023-01375', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(379, '2023-01376', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(380, '2023-01377', 2, 10, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(381, '2023-01378', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(382, '2023-01379', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(383, '2023-01380', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(384, '2023-01381', 2, 10, 'ROTC', '2nd Year', 3, '2026-10-22 09:12:53'),
(385, '2023-01382', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(386, '2023-01383', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(387, '2023-01384', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(388, '2023-01385', 2, 10, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(389, '2023-01386', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(390, '2023-01387', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(391, '2023-01388', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(392, '2023-01389', 2, 10, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(393, '2023-01390', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(394, '2023-01391', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(395, '2023-01392', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(396, '2023-01393', 2, 10, 'ROTC', '2nd Year', 3, '2026-10-22 09:12:53'),
(397, '2023-01394', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(398, '2023-01395', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(399, '2023-01396', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(400, '2023-01397', 2, 10, 'ROTC', '2nd Year', 2, '2026-10-22 09:12:53'),
(401, '2023-01398', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(402, '2023-01399', 2, 10, 'ROTC', '1st Year', 3, '2026-10-22 09:12:53'),
(403, '2023-01400', 2, 10, 'ROTC', '1st Year', 2, '2026-10-22 09:12:53'),
(404, '2023-01401', 3, 11, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(405, '2023-01402', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(406, '2023-01403', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(407, '2023-01404', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(408, '2023-01405', 3, 11, 'LTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(409, '2023-01406', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(410, '2023-01407', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(411, '2023-01408', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(412, '2023-01409', 3, 11, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(413, '2023-01410', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(414, '2023-01411', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(415, '2023-01412', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(416, '2023-01413', 3, 11, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(417, '2023-01414', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(418, '2023-01415', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(419, '2023-01416', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(420, '2023-01417', 3, 11, 'LTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(421, '2023-01418', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(422, '2023-01419', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(423, '2023-01420', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(424, '2023-01421', 3, 11, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(425, '2023-01422', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(426, '2023-01423', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(427, '2023-01424', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(428, '2023-01425', 3, 11, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(429, '2023-01426', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(430, '2023-01427', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(431, '2023-01428', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(432, '2023-01429', 3, 11, 'LTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(433, '2023-01430', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(434, '2023-01431', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(435, '2023-01432', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(436, '2023-01433', 3, 11, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(437, '2023-01434', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(438, '2023-01435', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(439, '2023-01436', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(440, '2023-01437', 3, 11, 'LTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(441, '2023-01438', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(442, '2023-01439', 3, 11, 'LTS', '1st Year', 2, '2026-10-22 09:12:53'),
(443, '2023-01440', 3, 11, 'LTS', '1st Year', 3, '2026-10-22 09:12:53'),
(444, '2023-01441', 4, 12, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(445, '2023-01442', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(446, '2023-01443', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(447, '2023-01444', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(448, '2023-01445', 4, 12, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(449, '2023-01446', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(450, '2023-01447', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(451, '2023-01448', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(452, '2023-01449', 4, 12, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(453, '2023-01450', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(454, '2023-01451', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(455, '2023-01452', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(456, '2023-01453', 4, 12, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(457, '2023-01454', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(458, '2023-01455', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(459, '2023-01456', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(460, '2023-01457', 4, 12, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(461, '2023-01458', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(462, '2023-01459', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(463, '2023-01460', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(464, '2023-01461', 4, 12, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(465, '2023-01462', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(466, '2023-01463', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(467, '2023-01464', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(468, '2023-01465', 4, 12, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(469, '2023-01466', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(470, '2023-01467', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(471, '2023-01468', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(472, '2023-01469', 4, 12, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(473, '2023-01470', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(474, '2023-01471', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(475, '2023-01472', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(476, '2023-01473', 4, 12, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(477, '2023-01474', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(478, '2023-01475', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(479, '2023-01476', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(480, '2023-01477', 4, 12, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(481, '2023-01478', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(482, '2023-01479', 4, 12, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(483, '2023-01480', 4, 12, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(484, '2023-01481', 5, 13, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(485, '2023-01482', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(486, '2023-01483', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(487, '2023-01484', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(488, '2023-01485', 5, 13, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(489, '2023-01486', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(490, '2023-01487', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(491, '2023-01488', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(492, '2023-01489', 5, 13, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(493, '2023-01490', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(494, '2023-01491', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(495, '2023-01492', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(496, '2023-01493', 5, 13, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(497, '2023-01494', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(498, '2023-01495', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(499, '2023-01496', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(500, '2023-01497', 5, 13, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(501, '2023-01498', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(502, '2023-01499', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(503, '2023-01500', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(504, '2023-01501', 5, 13, 'CWTS', '2nd Year', 3, '2026-10-22 09:12:53'),
(505, '2023-01502', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(506, '2023-01503', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(507, '2023-01504', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(508, '2023-01505', 5, 13, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(509, '2023-01506', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(510, '2023-01507', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(511, '2023-01508', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:12:53'),
(512, '2023-01509', 5, 13, 'CWTS', '2nd Year', 2, '2026-10-22 09:12:53'),
(513, '2023-01510', 5, 13, 'CWTS', '1st Year', 3, '2026-10-22 09:12:53'),
(514, '2023-01641', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 09:47:34'),
(515, '2023-01642', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 15:14:41'),
(516, '2023-01643', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 15:14:41'),
(517, '2023-01644', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 15:14:41'),
(518, '2023-01645', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 15:14:41'),
(519, '2023-01646', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 15:14:41'),
(520, '2023-01647', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 15:14:41'),
(521, '2023-01648', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 15:14:41'),
(522, '2023-01649', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 15:14:41'),
(523, '2023-01650', 5, 13, 'CWTS', '1st Year', 2, '2026-10-22 15:14:41');

-- --------------------------------------------------------

--
-- Table structure for table `student_requirements`
--

CREATE TABLE `student_requirements` (
  `requirement_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `status` enum('pending','completed') NOT NULL DEFAULT 'pending',
  `completed_at` datetime DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_requirements`
--

INSERT INTO `student_requirements` (`requirement_id`, `student_id`, `status`, `completed_at`, `verified_by`) VALUES
(1, 4, 'completed', '2026-10-16 09:00:00', 2),
(1, 6, 'completed', '2026-10-17 11:00:00', 2),
(1, 7, 'completed', '2026-10-17 11:05:00', 2),
(2, 4, 'completed', '2026-10-18 14:20:00', 2),
(2, 5, 'completed', '2026-10-18 16:05:00', 2),
(3, 4, 'completed', '2026-10-19 10:15:00', 2);

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('absence_alert_threshold', '3', '2026-10-22 14:06:39'),
('required_service_hours', '54', '2026-10-22 14:06:39');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `role` enum('admin','instructor','student') NOT NULL DEFAULT 'student',
  `full_name` varchar(150) NOT NULL,
  `username` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `student_id_number` varchar(25) DEFAULT NULL COMMENT 'Format YYYY-NNNNN, e.g. 2023-04337',
  `course_id` int(11) DEFAULT NULL,
  `component` enum('CWTS','LTS','ROTC') DEFAULT 'CWTS',
  `year_level` varchar(30) DEFAULT '1st Year',
  `block_id` int(11) DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role`, `full_name`, `username`, `password_hash`, `student_id_number`, `course_id`, `component`, `year_level`, `block_id`, `avatar_url`, `email`, `phone`, `status`, `must_change_password`, `created_at`) VALUES
(1, 'admin', 'Engr. R. Villanueva (NSTP Director)', 'admin', '$2y$10$DiZAVcNHXQN03C6YDZLy8uLYIPrFy5F/KuNkUwEcZh4ChbatnG/KS', NULL, NULL, 'CWTS', NULL, NULL, NULL, 'nstp.director@seait.edu.ph', '0917-555-0100', 'active', 0, '2026-10-21 23:53:36'),
(2, 'instructor', 'Prof. Gina M. Reyes', 'prof.reyes', '$2y$10$8BaOzw25gaxaTk8.vpW.u.ou6KLD3mm34LVEVa8vCRJr28Q23ulQm', NULL, 1, 'CWTS', NULL, NULL, 'uploads/avatars/avatar_2_1792601846.jpg', 'gina.reyes@seait.edu.ph', '0917-555-0101', 'active', 0, '2026-10-21 23:53:36'),
(3, 'instructor', 'Prof. Marco L. Santos', 'prof.santos', '$2y$10$8BaOzw25gaxaTk8.vpW.u.ou6KLD3mm34LVEVa8vCRJr28Q23ulQm', NULL, 2, 'ROTC', NULL, NULL, NULL, 'marco.santos@seait.edu.ph', '0917-555-0102', 'active', 0, '2026-10-21 23:53:36'),
(4, 'student', 'Juan Miguel Dela Cruz', 'juan.delacruz', '$2y$10$sTR9YipbQZ0lZUl4/34B8eFoJ8lr2k3Y83QwzwvqT.MdV6XopSvmq', '2023-01001', 1, 'CWTS', '1st Year', 1, NULL, 'juan.delacruz@seait.edu.ph', '0918-100-1001', 'active', 0, '2026-10-21 23:53:36'),
(5, 'student', 'Maria Angelica Santos', 'maria.santos', '$2y$10$aB5YtJeRxFx5r/nL5pNwzemBvLZUym2pbBlHWTIqla9hLvqgpTQ7.', '2023-01002', 1, 'CWTS', '1st Year', 1, NULL, 'maria.santos@seait.edu.ph', '0918-100-1002', 'active', 0, '2026-10-21 23:53:36'),
(6, 'student', 'Mark Anthony Villanueva', 'mark.villanueva', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01003', 1, 'CWTS', '1st Year', 1, NULL, 'mark.villanueva@seait.edu.ph', '0918-100-1003', 'active', 1, '2026-10-21 23:53:36'),
(7, 'student', 'Princess Mae Mendoza', 'princess.mendoza', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01004', 1, 'CWTS', '1st Year', 1, NULL, 'princess.mendoza@seait.edu.ph', '0918-100-1004', 'active', 1, '2026-10-21 23:53:36'),
(8, 'student', 'Christian Jay Bautista', 'christian.bautista', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01005', 1, 'CWTS', '1st Year', 2, NULL, 'christian.bautista@seait.edu.ph', '0918-100-1005', 'active', 1, '2026-10-21 23:53:36'),
(9, 'student', 'Angela Rose Morales', 'angela.morales', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01006', 1, 'CWTS', '1st Year', 2, NULL, 'angela.morales@seait.edu.ph', '0918-100-1006', 'active', 1, '2026-10-21 23:53:36'),
(10, 'student', 'John Paul Aquino', 'john.aquino', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01007', 1, 'CWTS', '1st Year', 2, NULL, 'john.aquino@seait.edu.ph', '0918-100-1007', 'active', 1, '2026-10-21 23:53:36'),
(11, 'student', 'Joshua Ken Ramos', 'joshua.ramos', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01008', 2, 'ROTC', '1st Year', 3, NULL, 'joshua.ramos@seait.edu.ph', '0918-100-1008', 'active', 1, '2026-10-21 23:53:36'),
(12, 'student', 'Alyssa Nicole Fernandez', 'alyssa.fernandez', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01009', 2, 'ROTC', '1st Year', 3, NULL, 'alyssa.fernandez@seait.edu.ph', '0918-100-1009', 'active', 1, '2026-10-21 23:53:36'),
(13, 'student', 'Kurt Justine Navarro', 'kurt.navarro', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01010', 2, 'ROTC', '1st Year', 3, NULL, 'kurt.navarro@seait.edu.ph', '0918-100-1010', 'active', 1, '2026-10-21 23:53:36'),
(14, 'student', 'Anthony D. Alonzo', 'anthony.alonzo1011', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01011', 1, 'CWTS', '1st Year', 1, NULL, 'anthony.alonzo1011@seait.edu.ph', '0917-201-1001', 'active', 1, '2026-10-22 09:12:53'),
(15, 'student', 'Carissa G. Atienza', 'carissa.atienza1012', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01012', 1, 'CWTS', '1st Year', 1, NULL, 'carissa.atienza1012@seait.edu.ph', '0917-202-1002', 'active', 1, '2026-10-22 09:12:53'),
(16, 'student', 'Clarence Giselle M. Baylon', 'clarence.baylon1013', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01013', 1, 'CWTS', '2nd Year', 1, NULL, 'clarence.baylon1013@seait.edu.ph', '0917-203-1003', 'active', 1, '2026-10-22 09:12:53'),
(17, 'student', 'Denise R. Buenaventura', 'denise.buenaventura1014', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01014', 1, 'CWTS', '1st Year', 1, NULL, 'denise.buenaventura1014@seait.edu.ph', '0917-204-1004', 'active', 1, '2026-10-22 09:12:53'),
(18, 'student', 'Erica V. Carlos', 'erica.carlos1015', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01015', 1, 'CWTS', '1st Year', 1, NULL, 'erica.carlos1015@seait.edu.ph', '0917-205-1005', 'active', 1, '2026-10-22 09:12:53'),
(19, 'student', 'Genesis Karl C. Constantino', 'genesis.constantino1016', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01016', 1, 'CWTS', '1st Year', 1, NULL, 'genesis.constantino1016@seait.edu.ph', '0917-206-1006', 'active', 1, '2026-10-22 09:12:53'),
(20, 'student', 'Ian F. Datu', 'ian.datu1017', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01017', 1, 'CWTS', '2nd Year', 1, NULL, 'ian.datu1017@seait.edu.ph', '0917-207-1007', 'active', 1, '2026-10-22 09:12:53'),
(21, 'student', 'James L. Dela Rosa', 'james.delarosa1018', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01018', 1, 'CWTS', '1st Year', 1, NULL, 'james.delarosa1018@seait.edu.ph', '0917-208-1008', 'active', 1, '2026-10-22 09:12:53'),
(22, 'student', 'Jeanne Matthew P. Duran', 'jeanne.duran1019', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01019', 1, 'CWTS', '1st Year', 1, NULL, 'jeanne.duran1019@seait.edu.ph', '0917-209-1009', 'active', 1, '2026-10-22 09:12:53'),
(23, 'student', 'Joaquin T. Estrella', 'joaquin.estrella1020', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01020', 1, 'CWTS', '1st Year', 1, NULL, 'joaquin.estrella1020@seait.edu.ph', '0917-210-1010', 'active', 1, '2026-10-22 09:12:53'),
(24, 'student', 'Joyce B. Fonseca', 'joyce.fonseca1021', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01021', 1, 'CWTS', '2nd Year', 1, NULL, 'joyce.fonseca1021@seait.edu.ph', '0917-211-1011', 'active', 1, '2026-10-22 09:12:53'),
(25, 'student', 'Karylle Rommel E. Geronimo', 'karylle.geronimo1022', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01022', 1, 'CWTS', '1st Year', 1, NULL, 'karylle.geronimo1022@seait.edu.ph', '0917-212-1012', 'active', 1, '2026-10-22 09:12:53'),
(26, 'student', 'Kevin H. Ibanez', 'kevin.ibanez1023', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01023', 1, 'CWTS', '1st Year', 1, NULL, 'kevin.ibanez1023@seait.edu.ph', '0917-213-1013', 'active', 1, '2026-10-22 09:12:53'),
(27, 'student', 'Kyle N. Jocson', 'kyle.jocson1024', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01024', 1, 'CWTS', '1st Year', 1, NULL, 'kyle.jocson1024@seait.edu.ph', '0917-214-1014', 'active', 1, '2026-10-22 09:12:53'),
(28, 'student', 'Lester Yasmine S. Legaspi', 'lester.legaspi1025', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01025', 1, 'CWTS', '2nd Year', 1, NULL, 'lester.legaspi1025@seait.edu.ph', '0917-215-1015', 'active', 1, '2026-10-22 09:12:53'),
(29, 'student', 'Mae A. Macapagal', 'mae.macapagal1026', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01026', 1, 'CWTS', '1st Year', 1, NULL, 'mae.macapagal1026@seait.edu.ph', '0917-216-1016', 'active', 1, '2026-10-22 09:12:53'),
(30, 'student', 'Mark D. Manuel', 'mark.manuel1027', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01027', 1, 'CWTS', '1st Year', 1, NULL, 'mark.manuel1027@seait.edu.ph', '0917-217-1017', 'active', 1, '2026-10-22 09:12:53'),
(31, 'student', 'Michael Emmanuel G. Mendoza', 'michael.mendoza1028', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01028', 1, 'CWTS', '1st Year', 1, NULL, 'michael.mendoza1028@seait.edu.ph', '0917-218-1018', 'active', 1, '2026-10-22 09:12:53'),
(32, 'student', 'Nathaniel M. Nicolas', 'nathaniel.nicolas1029', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01029', 1, 'CWTS', '2nd Year', 1, NULL, 'nathaniel.nicolas1029@seait.edu.ph', '0917-219-1019', 'active', 1, '2026-10-22 09:12:53'),
(33, 'student', 'Paul R. Ortiz', 'paul.ortiz1030', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01030', 1, 'CWTS', '1st Year', 1, NULL, 'paul.ortiz1030@seait.edu.ph', '0917-220-1020', 'active', 1, '2026-10-22 09:12:53'),
(34, 'student', 'Rachel Jose V. Paredes', 'rachel.paredes1031', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01031', 1, 'CWTS', '1st Year', 1, NULL, 'rachel.paredes1031@seait.edu.ph', '0917-221-1021', 'active', 1, '2026-10-22 09:12:53'),
(35, 'student', 'Rica C. Policarpio', 'rica.policarpio1032', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01032', 1, 'CWTS', '1st Year', 1, NULL, 'rica.policarpio1032@seait.edu.ph', '0917-222-1022', 'active', 1, '2026-10-22 09:12:53'),
(36, 'student', 'Rommel F. Regala', 'rommel.regala1033', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01033', 1, 'CWTS', '2nd Year', 1, NULL, 'rommel.regala1033@seait.edu.ph', '0917-223-1023', 'active', 1, '2026-10-22 09:12:53'),
(37, 'student', 'Sabrina Mae L. Rosales', 'sabrina.rosales1034', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01034', 1, 'CWTS', '1st Year', 1, NULL, 'sabrina.rosales1034@seait.edu.ph', '0917-224-1024', 'active', 1, '2026-10-22 09:12:53'),
(38, 'student', 'Shania P. San Diego', 'shania.sandiego1035', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01035', 1, 'CWTS', '1st Year', 1, NULL, 'shania.sandiego1035@seait.edu.ph', '0917-225-1025', 'active', 1, '2026-10-22 09:12:53'),
(39, 'student', 'Stephen T. Serrano', 'stephen.serrano1036', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01036', 1, 'CWTS', '1st Year', 1, NULL, 'stephen.serrano1036@seait.edu.ph', '0917-226-1026', 'active', 1, '2026-10-22 09:12:53'),
(40, 'student', 'Trisha Renz B. Suarez', 'trisha.suarez1037', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01037', 1, 'CWTS', '2nd Year', 1, NULL, 'trisha.suarez1037@seait.edu.ph', '0917-227-1027', 'active', 1, '2026-10-22 09:12:53'),
(41, 'student', 'Vincent E. Tiu', 'vincent.tiu1038', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01038', 1, 'CWTS', '1st Year', 1, NULL, 'vincent.tiu1038@seait.edu.ph', '0917-228-1028', 'active', 1, '2026-10-22 09:12:53'),
(42, 'student', 'Zaira H. Valencia', 'zaira.valencia1039', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01039', 1, 'CWTS', '1st Year', 1, NULL, 'zaira.valencia1039@seait.edu.ph', '0917-229-1029', 'active', 1, '2026-10-22 09:12:53'),
(43, 'student', 'Angelo Tristan N. Villafuerte', 'angelo.villafuerte1040', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01040', 1, 'CWTS', '1st Year', 1, NULL, 'angelo.villafuerte1040@seait.edu.ph', '0917-230-1030', 'active', 1, '2026-10-22 09:12:53'),
(44, 'student', 'Bryan S. Yap', 'bryan.yap1041', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01041', 1, 'CWTS', '2nd Year', 1, NULL, 'bryan.yap1041@seait.edu.ph', '0917-231-1031', 'active', 1, '2026-10-22 09:12:53'),
(45, 'student', 'Christian A. Aguilar', 'christian.aguilar1042', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01042', 1, 'CWTS', '1st Year', 1, NULL, 'christian.aguilar1042@seait.edu.ph', '0917-232-1032', 'active', 1, '2026-10-22 09:12:53'),
(46, 'student', 'Darren Daniel D. Aquino', 'darren.aquino1043', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01043', 1, 'CWTS', '1st Year', 1, NULL, 'darren.aquino1043@seait.edu.ph', '0917-233-1033', 'active', 1, '2026-10-22 09:12:53'),
(47, 'student', 'Ella G. Balagtas', 'ella.balagtas1044', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01044', 1, 'CWTS', '1st Year', 1, NULL, 'ella.balagtas1044@seait.edu.ph', '0917-234-1034', 'active', 1, '2026-10-22 09:12:53'),
(48, 'student', 'Gabriel M. Bernal', 'gabriel.bernal1045', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01045', 1, 'CWTS', '2nd Year', 1, NULL, 'gabriel.bernal1045@seait.edu.ph', '0917-235-1035', 'active', 1, '2026-10-22 09:12:53'),
(49, 'student', 'Harold Jeanne R. Calma', 'harold.calma1046', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01046', 1, 'CWTS', '1st Year', 1, NULL, 'harold.calma1046@seait.edu.ph', '0917-236-1036', 'active', 1, '2026-10-22 09:12:53'),
(50, 'student', 'Jade V. Cayetano', 'jade.cayetano1047', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01047', 1, 'CWTS', '1st Year', 2, NULL, 'jade.cayetano1047@seait.edu.ph', '0917-237-1037', 'active', 1, '2026-10-22 09:12:53'),
(51, 'student', 'Jay C. Cruz', 'jay.cruz1048', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01048', 1, 'CWTS', '1st Year', 2, NULL, 'jay.cruz1048@seait.edu.ph', '0917-238-1038', 'active', 1, '2026-10-22 09:12:53'),
(52, 'student', 'Jillian Lawrence F. De Jesus', 'jillian.dejesus1049', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01049', 1, 'CWTS', '2nd Year', 2, NULL, 'jillian.dejesus1049@seait.edu.ph', '0917-239-1039', 'active', 1, '2026-10-22 09:12:53'),
(53, 'student', 'Joshua L. Dizon', 'joshua.dizon1050', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01050', 1, 'CWTS', '1st Year', 2, NULL, 'joshua.dizon1050@seait.edu.ph', '0917-240-1040', 'active', 1, '2026-10-22 09:12:53'),
(54, 'student', 'Karen P. Espina', 'karen.espina1051', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01051', 1, 'CWTS', '1st Year', 2, NULL, 'karen.espina1051@seait.edu.ph', '0917-241-1041', 'active', 1, '2026-10-22 09:12:53'),
(55, 'student', 'Kenneth Paula T. Farinas', 'kenneth.farinas1052', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01052', 1, 'CWTS', '1st Year', 2, NULL, 'kenneth.farinas1052@seait.edu.ph', '0917-242-1042', 'active', 1, '2026-10-22 09:12:53'),
(56, 'student', 'Kristine B. Galang', 'kristine.galang1053', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01053', 1, 'CWTS', '2nd Year', 2, NULL, 'kristine.galang1053@seait.edu.ph', '0917-243-1043', 'active', 1, '2026-10-22 09:12:53'),
(57, 'student', 'Leah E. Guevarra', 'leah.guevarra1054', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01054', 1, 'CWTS', '1st Year', 2, NULL, 'leah.guevarra1054@seait.edu.ph', '0917-244-1044', 'active', 1, '2026-10-22 09:12:53'),
(58, 'student', 'Luis Sophia H. Inocencio', 'luis.inocencio1055', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01055', 1, 'CWTS', '1st Year', 2, NULL, 'luis.inocencio1055@seait.edu.ph', '0917-245-1045', 'active', 1, '2026-10-22 09:12:53'),
(59, 'student', 'Marie N. Lagman', 'marie.lagman1056', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01056', 1, 'CWTS', '1st Year', 2, NULL, 'marie.lagman1056@seait.edu.ph', '0917-246-1046', 'active', 1, '2026-10-22 09:12:53'),
(60, 'student', 'Melvin S. Lorenzo', 'melvin.lorenzo1057', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01057', 1, 'CWTS', '2nd Year', 2, NULL, 'melvin.lorenzo1057@seait.edu.ph', '0917-247-1047', 'active', 1, '2026-10-22 09:12:53'),
(61, 'student', 'Nadine Carissa A. Malvar', 'nadine.malvar1058', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01058', 1, 'CWTS', '1st Year', 2, NULL, 'nadine.malvar1058@seait.edu.ph', '0917-248-1048', 'active', 1, '2026-10-22 09:12:53'),
(62, 'student', 'Patricia D. Mariano', 'patricia.mariano1059', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01059', 1, 'CWTS', '1st Year', 2, NULL, 'patricia.mariano1059@seait.edu.ph', '0917-249-1049', 'active', 1, '2026-10-22 09:12:53'),
(63, 'student', 'Precious G. Monzon', 'precious.monzon1060', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01060', 1, 'CWTS', '1st Year', 2, NULL, 'precious.monzon1060@seait.edu.ph', '0917-250-1050', 'active', 1, '2026-10-22 09:12:53'),
(64, 'student', 'Rey Jacob M. Oliva', 'rey.oliva1061', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01061', 1, 'CWTS', '2nd Year', 2, NULL, 'rey.oliva1061@seait.edu.ph', '0917-251-1051', 'active', 1, '2026-10-22 09:12:53'),
(65, 'student', 'Roel R. Pangan', 'roel.pangan1062', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01062', 1, 'CWTS', '1st Year', 2, NULL, 'roel.pangan1062@seait.edu.ph', '0917-252-1052', 'active', 1, '2026-10-22 09:12:53'),
(66, 'student', 'Roxanne V. Pecson', 'roxanne.pecson1063', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01063', 1, 'CWTS', '1st Year', 2, NULL, 'roxanne.pecson1063@seait.edu.ph', '0917-253-1053', 'active', 1, '2026-10-22 09:12:53'),
(67, 'student', 'Sean Kim C. Quijano', 'sean.quijano1064', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01064', 1, 'CWTS', '1st Year', 2, NULL, 'sean.quijano1064@seait.edu.ph', '0917-254-1054', 'active', 1, '2026-10-22 09:12:53'),
(68, 'student', 'Sophia F. Robles', 'sophia.robles1065', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01065', 1, 'CWTS', '2nd Year', 2, NULL, 'sophia.robles1065@seait.edu.ph', '0917-255-1055', 'active', 1, '2026-10-22 09:12:53'),
(69, 'student', 'Theresa L. Salcedo', 'theresa.salcedo1066', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01066', 1, 'CWTS', '1st Year', 2, NULL, 'theresa.salcedo1066@seait.edu.ph', '0917-256-1056', 'active', 1, '2026-10-22 09:12:53'),
(70, 'student', 'Veronica Nadine P. Sanchez', 'veronica.sanchez1067', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01067', 1, 'CWTS', '1st Year', 2, NULL, 'veronica.sanchez1067@seait.edu.ph', '0917-257-1057', 'active', 1, '2026-10-22 09:12:53'),
(71, 'student', 'Yvonne T. Simbulan', 'yvonne.simbulan1068', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01068', 1, 'CWTS', '1st Year', 2, NULL, 'yvonne.simbulan1068@seait.edu.ph', '0917-258-1058', 'active', 1, '2026-10-22 09:12:53'),
(72, 'student', 'Andre B. Tamayo', 'andre.tamayo1069', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01069', 1, 'CWTS', '2nd Year', 2, NULL, 'andre.tamayo1069@seait.edu.ph', '0917-259-1059', 'active', 1, '2026-10-22 09:12:53'),
(73, 'student', 'Benedict Samuel E. Trinidad', 'benedict.trinidad1070', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01070', 1, 'CWTS', '1st Year', 2, NULL, 'benedict.trinidad1070@seait.edu.ph', '0917-260-1060', 'active', 1, '2026-10-22 09:12:53'),
(74, 'student', 'Cedric H. Vega', 'cedric.vega1071', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01071', 1, 'CWTS', '1st Year', 2, NULL, 'cedric.vega1071@seait.edu.ph', '0917-261-1061', 'active', 1, '2026-10-22 09:12:53'),
(75, 'student', 'Daniel N. Villarin', 'daniel.villarin1072', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01072', 1, 'CWTS', '1st Year', 2, NULL, 'daniel.villarin1072@seait.edu.ph', '0917-262-1062', 'active', 1, '2026-10-22 09:12:53'),
(76, 'student', 'Dominic Angela S. Zulueta', 'dominic.zulueta1073', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01073', 1, 'CWTS', '2nd Year', 2, NULL, 'dominic.zulueta1073@seait.edu.ph', '0917-263-1063', 'active', 1, '2026-10-22 09:12:53'),
(77, 'student', 'Faith A. Almazan', 'faith.almazan1074', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01074', 1, 'CWTS', '1st Year', 2, NULL, 'faith.almazan1074@seait.edu.ph', '0917-264-1064', 'active', 1, '2026-10-22 09:12:53'),
(78, 'student', 'Grace D. Asuncion', 'grace.asuncion1075', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01075', 1, 'CWTS', '1st Year', 2, NULL, 'grace.asuncion1075@seait.edu.ph', '0917-265-1065', 'active', 1, '2026-10-22 09:12:53'),
(79, 'student', 'Ivan Gian G. Bautista', 'ivan.bautista1076', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01076', 1, 'CWTS', '1st Year', 2, NULL, 'ivan.bautista1076@seait.edu.ph', '0917-266-1066', 'active', 1, '2026-10-22 09:12:53'),
(80, 'student', 'Jason M. Briones', 'jason.briones1077', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01077', 1, 'CWTS', '2nd Year', 2, NULL, 'jason.briones1077@seait.edu.ph', '0917-267-1067', 'active', 1, '2026-10-22 09:12:53'),
(81, 'student', 'Jerome R. Carandang', 'jerome.carandang1078', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01078', 1, 'CWTS', '1st Year', 2, NULL, 'jerome.carandang1078@seait.edu.ph', '0917-268-1068', 'active', 1, '2026-10-22 09:12:53'),
(82, 'student', 'Jose Karen V. Concepcion', 'jose.concepcion1079', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01079', 1, 'CWTS', '1st Year', 2, NULL, 'jose.concepcion1079@seait.edu.ph', '0917-269-1069', 'active', 1, '2026-10-22 09:12:53'),
(83, 'student', 'Julian C. Dalisay', 'julian.dalisay1080', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01080', 1, 'CWTS', '1st Year', 2, NULL, 'julian.dalisay1080@seait.edu.ph', '0917-270-1070', 'active', 1, '2026-10-22 09:12:53'),
(84, 'student', 'Kayla F. Dela Pena', 'kayla.delapena1081', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01081', 1, 'CWTS', '2nd Year', 2, NULL, 'kayla.delapena1081@seait.edu.ph', '0917-271-1071', 'active', 1, '2026-10-22 09:12:53'),
(85, 'student', 'Kristel Mary L. Dumlao', 'kristel.dumlao1082', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01082', 1, 'CWTS', '1st Year', 2, NULL, 'kristel.dumlao1082@seait.edu.ph', '0917-272-1072', 'active', 1, '2026-10-22 09:12:53'),
(86, 'student', 'Lara P. Estrada', 'lara.estrada1083', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01083', 1, 'CWTS', '1st Year', 2, NULL, 'lara.estrada1083@seait.edu.ph', '0917-273-1073', 'active', 1, '2026-10-22 09:12:53'),
(87, 'student', 'Lorenz T. Flores', 'lorenz.flores1084', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01084', 2, 'ROTC', '1st Year', 3, NULL, 'lorenz.flores1084@seait.edu.ph', '0917-274-1074', 'active', 1, '2026-10-22 09:12:53'),
(88, 'student', 'Maria Roland B. Gatchalian', 'maria.gatchalian1085', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01085', 2, 'ROTC', '2nd Year', 3, NULL, 'maria.gatchalian1085@seait.edu.ph', '0917-275-1075', 'active', 1, '2026-10-22 09:12:53'),
(89, 'student', 'Matthew E. Hilario', 'matthew.hilario1086', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01086', 2, 'ROTC', '1st Year', 3, NULL, 'matthew.hilario1086@seait.edu.ph', '0917-276-1076', 'active', 1, '2026-10-22 09:12:53'),
(90, 'student', 'Mikaela H. Joaquin', 'mikaela.joaquin1087', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01087', 2, 'ROTC', '1st Year', 3, NULL, 'mikaela.joaquin1087@seait.edu.ph', '0917-277-1077', 'active', 1, '2026-10-22 09:12:53'),
(91, 'student', 'Nikki Xavier N. Ledesma', 'nikki.ledesma1088', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01088', 2, 'ROTC', '1st Year', 3, NULL, 'nikki.ledesma1088@seait.edu.ph', '0917-278-1078', 'active', 1, '2026-10-22 09:12:53'),
(92, 'student', 'Peter S. Mabini', 'peter.mabini1089', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01089', 2, 'ROTC', '2nd Year', 3, NULL, 'peter.mabini1089@seait.edu.ph', '0917-279-1079', 'active', 1, '2026-10-22 09:12:53'),
(93, 'student', 'Ramon A. Manlapaz', 'ramon.manlapaz1090', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01090', 2, 'ROTC', '1st Year', 3, NULL, 'ramon.manlapaz1090@seait.edu.ph', '0917-280-1080', 'active', 1, '2026-10-22 09:12:53'),
(94, 'student', 'Rina Ella D. Medrano', 'rina.medrano1091', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01091', 2, 'ROTC', '1st Year', 3, NULL, 'rina.medrano1091@seait.edu.ph', '0917-281-1081', 'active', 1, '2026-10-22 09:12:53'),
(95, 'student', 'Rose G. Nepomuceno', 'rose.nepomuceno1092', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01092', 2, 'ROTC', '1st Year', 3, NULL, 'rose.nepomuceno1092@seait.edu.ph', '0917-282-1082', 'active', 1, '2026-10-22 09:12:53'),
(96, 'student', 'Sandra M. Ortega', 'sandra.ortega1093', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01093', 2, 'ROTC', '2nd Year', 3, NULL, 'sandra.ortega1093@seait.edu.ph', '0917-283-1083', 'active', 1, '2026-10-22 09:12:53'),
(97, 'student', 'Sherwin Jonathan R. Paras', 'sherwin.paras1094', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01094', 2, 'ROTC', '1st Year', 3, NULL, 'sherwin.paras1094@seait.edu.ph', '0917-284-1084', 'active', 1, '2026-10-22 09:12:53'),
(98, 'student', 'Tanya V. Pineda', 'tanya.pineda1095', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01095', 2, 'ROTC', '1st Year', 3, NULL, 'tanya.pineda1095@seait.edu.ph', '0917-285-1085', 'active', 1, '2026-10-22 09:12:53'),
(99, 'student', 'Valerie C. Recto', 'valerie.recto1096', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01096', 2, 'ROTC', '1st Year', 3, NULL, 'valerie.recto1096@seait.edu.ph', '0917-286-1086', 'active', 1, '2026-10-22 09:12:53'),
(100, 'student', 'Xavier Lyka F. Roque', 'xavier.roque1097', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01097', 2, 'ROTC', '2nd Year', 3, NULL, 'xavier.roque1097@seait.edu.ph', '0917-287-1087', 'active', 1, '2026-10-22 09:12:53'),
(101, 'student', 'Althea L. Samson', 'althea.samson1098', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01098', 2, 'ROTC', '1st Year', 3, NULL, 'althea.samson1098@seait.edu.ph', '0917-288-1088', 'active', 1, '2026-10-22 09:12:53'),
(102, 'student', 'Ashley P. Sebastian', 'ashley.sebastian1099', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01099', 2, 'ROTC', '1st Year', 3, NULL, 'ashley.sebastian1099@seait.edu.ph', '0917-289-1089', 'active', 1, '2026-10-22 09:12:53'),
(103, 'student', 'Carlo Ramon T. Soriano', 'carlo.soriano1100', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01100', 2, 'ROTC', '1st Year', 3, NULL, 'carlo.soriano1100@seait.edu.ph', '0917-290-1090', 'active', 1, '2026-10-22 09:12:53'),
(104, 'student', 'Clarissa B. Tiongson', 'clarissa.tiongson1101', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01101', 2, 'ROTC', '2nd Year', 3, NULL, 'clarissa.tiongson1101@seait.edu.ph', '0917-291-1091', 'active', 1, '2026-10-22 09:12:53'),
(105, 'student', 'Dennis E. Valdez', 'dennis.valdez1102', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01102', 2, 'ROTC', '1st Year', 3, NULL, 'dennis.valdez1102@seait.edu.ph', '0917-292-1092', 'active', 1, '2026-10-22 09:12:53'),
(106, 'student', 'Erick Trisha H. Vicente', 'erick.vicente1103', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01103', 2, 'ROTC', '1st Year', 3, NULL, 'erick.vicente1103@seait.edu.ph', '0917-293-1093', 'active', 1, '2026-10-22 09:12:53'),
(107, 'student', 'Gian N. Yanga', 'gian.yanga1104', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01104', 2, 'ROTC', '1st Year', 3, NULL, 'gian.yanga1104@seait.edu.ph', '0917-294-1094', 'active', 1, '2026-10-22 09:12:53'),
(108, 'student', 'Irish S. Agbayani', 'irish.agbayani1105', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01105', 2, 'ROTC', '2nd Year', 3, NULL, 'irish.agbayani1105@seait.edu.ph', '0917-295-1095', 'active', 1, '2026-10-22 09:12:53'),
(109, 'student', 'Janelle Danica A. Antonio', 'janelle.antonio1106', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01106', 2, 'ROTC', '1st Year', 3, NULL, 'janelle.antonio1106@seait.edu.ph', '0917-296-1096', 'active', 1, '2026-10-22 09:12:53'),
(110, 'student', 'Jeff D. Baguio', 'jeff.baguio1107', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01107', 2, 'ROTC', '1st Year', 3, NULL, 'jeff.baguio1107@seait.edu.ph', '0917-297-1097', 'active', 1, '2026-10-22 09:12:53'),
(111, 'student', 'John G. Bernabe', 'john.bernabe1108', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01108', 2, 'ROTC', '1st Year', 3, NULL, 'john.bernabe1108@seait.edu.ph', '0917-298-1098', 'active', 1, '2026-10-22 09:12:53'),
(112, 'student', 'Juan Jean M. Calderon', 'juan.calderon1109', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01109', 2, 'ROTC', '2nd Year', 3, NULL, 'juan.calderon1109@seait.edu.ph', '0917-299-1099', 'active', 1, '2026-10-22 09:12:53'),
(113, 'student', 'Kate R. Catapang', 'kate.catapang1110', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01110', 2, 'ROTC', '1st Year', 3, NULL, 'kate.catapang1110@seait.edu.ph', '0917-300-1100', 'active', 1, '2026-10-22 09:12:53'),
(114, 'student', 'Kim V. Crisostomo', 'kim.crisostomo1111', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01111', 2, 'ROTC', '1st Year', 3, NULL, 'kim.crisostomo1111@seait.edu.ph', '0917-301-1101', 'active', 1, '2026-10-22 09:12:53'),
(115, 'student', 'Kyla Lara C. De Guzman', 'kyla.deguzman1112', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01112', 2, 'ROTC', '1st Year', 3, NULL, 'kyla.deguzman1112@seait.edu.ph', '0917-302-1102', 'active', 1, '2026-10-22 09:12:53'),
(116, 'student', 'Lianne F. Dimaculangan', 'lianne.dimaculangan1113', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01113', 2, 'ROTC', '2nd Year', 3, NULL, 'lianne.dimaculangan1113@seait.edu.ph', '0917-303-1103', 'active', 1, '2026-10-22 09:12:53'),
(117, 'student', 'Marco L. Esguerra', 'marco.esguerra1114', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01114', 2, 'ROTC', '1st Year', 3, NULL, 'marco.esguerra1114@seait.edu.ph', '0917-304-1104', 'active', 1, '2026-10-22 09:12:53'),
(118, 'student', 'Marvin Paul P. Fajardo', 'marvin.fajardo1115', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01115', 2, 'ROTC', '1st Year', 3, NULL, 'marvin.fajardo1115@seait.edu.ph', '0917-305-1105', 'active', 1, '2026-10-22 09:12:53'),
(119, 'student', 'Michelle T. Gacutan', 'michelle.gacutan1116', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01116', 2, 'ROTC', '1st Year', 3, NULL, 'michelle.gacutan1116@seait.edu.ph', '0917-306-1106', 'active', 1, '2026-10-22 09:12:53'),
(120, 'student', 'Neil B. Guerrero', 'neil.guerrero1117', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01117', 2, 'ROTC', '2nd Year', 3, NULL, 'neil.guerrero1117@seait.edu.ph', '0917-307-1107', 'active', 1, '2026-10-22 09:12:53'),
(121, 'student', 'Paula Sofia E. Infante', 'paula.infante1118', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01118', 2, 'ROTC', '1st Year', 3, NULL, 'paula.infante1118@seait.edu.ph', '0917-308-1108', 'active', 1, '2026-10-22 09:12:53'),
(122, 'student', 'Rafael H. Lacson', 'rafael.lacson1119', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01119', 2, 'ROTC', '1st Year', 3, NULL, 'rafael.lacson1119@seait.edu.ph', '0917-309-1109', 'active', 1, '2026-10-22 09:12:53'),
(123, 'student', 'Richard N. Lopez', 'richard.lopez1120', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01120', 2, 'ROTC', '1st Year', 3, NULL, 'richard.lopez1120@seait.edu.ph', '0917-310-1110', 'active', 1, '2026-10-22 09:12:53'),
(124, 'student', 'Ronald Camille S. Malabanan', 'ronald.malabanan1121', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01121', 3, 'LTS', '2nd Year', 4, NULL, 'ronald.malabanan1121@seait.edu.ph', '0917-311-1111', 'active', 1, '2026-10-22 09:12:53'),
(125, 'student', 'Samantha A. Marcos', 'samantha.marcos1122', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01122', 3, 'LTS', '1st Year', 4, NULL, 'samantha.marcos1122@seait.edu.ph', '0917-312-1112', 'active', 1, '2026-10-22 09:12:53'),
(126, 'student', 'Sharmaine D. Molina', 'sharmaine.molina1123', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01123', 3, 'LTS', '1st Year', 4, NULL, 'sharmaine.molina1123@seait.edu.ph', '0917-313-1113', 'active', 1, '2026-10-22 09:12:53'),
(127, 'student', 'Steven Ivan G. Ocampo', 'steven.ocampo1124', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01124', 3, 'LTS', '1st Year', 4, NULL, 'steven.ocampo1124@seait.edu.ph', '0917-314-1114', 'active', 1, '2026-10-22 09:12:53'),
(128, 'student', 'Tristan M. Palma', 'tristan.palma1125', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01125', 3, 'LTS', '2nd Year', 4, NULL, 'tristan.palma1125@seait.edu.ph', '0917-315-1115', 'active', 1, '2026-10-22 09:12:53'),
(129, 'student', 'Wendy R. Patricio', 'wendy.patricio1126', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01126', 3, 'LTS', '1st Year', 4, NULL, 'wendy.patricio1126@seait.edu.ph', '0917-316-1116', 'active', 1, '2026-10-22 09:12:53'),
(130, 'student', 'Zoe Kevin V. Quezon', 'zoe.quezon1127', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01127', 3, 'LTS', '1st Year', 4, NULL, 'zoe.quezon1127@seait.edu.ph', '0917-317-1117', 'active', 1, '2026-10-22 09:12:53'),
(131, 'student', 'Anna C. Rivera', 'anna.rivera1128', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01128', 3, 'LTS', '1st Year', 4, NULL, 'anna.rivera1128@seait.edu.ph', '0917-318-1118', 'active', 1, '2026-10-22 09:12:53'),
(132, 'student', 'Camille F. Salazar', 'camille.salazar1129', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01129', 3, 'LTS', '2nd Year', 4, NULL, 'camille.salazar1129@seait.edu.ph', '0917-319-1119', 'active', 1, '2026-10-22 09:12:53'),
(133, 'student', 'Christine Monica L. San Pedro', 'christine.sanpedro1130', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01130', 3, 'LTS', '1st Year', 4, NULL, 'christine.sanpedro1130@seait.edu.ph', '0917-320-1120', 'active', 1, '2026-10-22 09:12:53'),
(134, 'student', 'Dave P. Silva', 'dave.silva1131', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01131', 3, 'LTS', '1st Year', 4, NULL, 'dave.silva1131@seait.edu.ph', '0917-321-1121', 'active', 1, '2026-10-22 09:12:53'),
(135, 'student', 'Emmanuel T. Tagle', 'emmanuel.tagle1132', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01132', 3, 'LTS', '1st Year', 4, NULL, 'emmanuel.tagle1132@seait.edu.ph', '0917-322-1122', 'active', 1, '2026-10-22 09:12:53'),
(136, 'student', 'Gabrielle Samantha B. Torres', 'gabrielle.torres1133', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01133', 3, 'LTS', '2nd Year', 4, NULL, 'gabrielle.torres1133@seait.edu.ph', '0917-323-1123', 'active', 1, '2026-10-22 09:12:53'),
(137, 'student', 'Hazel E. Vasquez', 'hazel.vasquez1134', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01134', 3, 'LTS', '1st Year', 4, NULL, 'hazel.vasquez1134@seait.edu.ph', '0917-324-1124', 'active', 1, '2026-10-22 09:12:53'),
(138, 'student', 'Jamaica H. Villareal', 'jamaica.villareal1135', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01135', 3, 'LTS', '1st Year', 4, NULL, 'jamaica.villareal1135@seait.edu.ph', '0917-325-1125', 'active', 1, '2026-10-22 09:12:53'),
(139, 'student', 'Jean Andre N. Zobel', 'jean.zobel1136', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01136', 3, 'LTS', '1st Year', 4, NULL, 'jean.zobel1136@seait.edu.ph', '0917-326-1126', 'active', 1, '2026-10-22 09:12:53'),
(140, 'student', 'Joan S. Alfonso', 'joan.alfonso1137', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01137', 3, 'LTS', '2nd Year', 4, NULL, 'joan.alfonso1137@seait.edu.ph', '0917-327-1127', 'active', 1, '2026-10-22 09:12:53'),
(141, 'student', 'Jovelyn A. Arroyo', 'jovelyn.arroyo1138', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01138', 3, 'LTS', '1st Year', 4, NULL, 'jovelyn.arroyo1138@seait.edu.ph', '0917-328-1128', 'active', 1, '2026-10-22 09:12:53'),
(142, 'student', 'Karl Genesis D. Barretto', 'karl.barretto1139', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01139', 3, 'LTS', '1st Year', 4, NULL, 'karl.barretto1139@seait.edu.ph', '0917-329-1129', 'active', 1, '2026-10-22 09:12:53'),
(143, 'student', 'Kent G. Borja', 'kent.borja1140', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01140', 3, 'LTS', '1st Year', 4, NULL, 'kent.borja1140@seait.edu.ph', '0917-330-1130', 'active', 1, '2026-10-22 09:12:53'),
(144, 'student', 'Kurt M. Capili', 'kurt.capili1141', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01141', 3, 'LTS', '2nd Year', 4, NULL, 'kurt.capili1141@seait.edu.ph', '0917-331-1131', 'active', 1, '2026-10-22 09:12:53'),
(145, 'student', 'Leo Justine R. Collantes', 'leo.collantes1142', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01142', 3, 'LTS', '1st Year', 4, NULL, 'leo.collantes1142@seait.edu.ph', '0917-332-1132', 'active', 1, '2026-10-22 09:12:53'),
(146, 'student', 'Lyka V. Dacanay', 'lyka.dacanay1143', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01143', 3, 'LTS', '1st Year', 4, NULL, 'lyka.dacanay1143@seait.edu.ph', '0917-333-1133', 'active', 1, '2026-10-22 09:12:53'),
(147, 'student', 'Marjorie C. Dela Cruz', 'marjorie.delacruz1144', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01144', 3, 'LTS', '1st Year', 4, NULL, 'marjorie.delacruz1144@seait.edu.ph', '0917-334-1134', 'active', 1, '2026-10-22 09:12:53'),
(148, 'student', 'Mica Marvin F. Duarte', 'mica.duarte1145', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01145', 3, 'LTS', '2nd Year', 4, NULL, 'mica.duarte1145@seait.edu.ph', '0917-335-1135', 'active', 1, '2026-10-22 09:12:53'),
(149, 'student', 'Nathan L. Estanislao', 'nathan.estanislao1146', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01146', 3, 'LTS', '1st Year', 4, NULL, 'nathan.estanislao1146@seait.edu.ph', '0917-336-1136', 'active', 1, '2026-10-22 09:12:53'),
(150, 'student', 'Patrick P. Ferrer', 'patrick.ferrer1147', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01147', 3, 'LTS', '1st Year', 4, NULL, 'patrick.ferrer1147@seait.edu.ph', '0917-337-1137', 'active', 1, '2026-10-22 09:12:53'),
(151, 'student', 'Princess Roel T. Garcia', 'princess.garcia1148', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01148', 3, 'LTS', '1st Year', 4, NULL, 'princess.garcia1148@seait.edu.ph', '0917-338-1138', 'active', 1, '2026-10-22 09:12:53'),
(152, 'student', 'Rhea B. Hidalgo', 'rhea.hidalgo1149', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01149', 3, 'LTS', '2nd Year', 4, NULL, 'rhea.hidalgo1149@seait.edu.ph', '0917-339-1139', 'active', 1, '2026-10-22 09:12:53'),
(153, 'student', 'Roland E. Jimenez', 'roland.jimenez1150', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01150', 3, 'LTS', '1st Year', 4, NULL, 'roland.jimenez1150@seait.edu.ph', '0917-340-1140', 'active', 1, '2026-10-22 09:12:53'),
(154, 'student', 'Ryan William H. Lazaro', 'ryan.lazaro1151', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01151', 3, 'LTS', '1st Year', 4, NULL, 'ryan.lazaro1151@seait.edu.ph', '0917-341-1141', 'active', 1, '2026-10-22 09:12:53'),
(155, 'student', 'Shane N. Luna', 'shane.luna1152', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01152', 3, 'LTS', '1st Year', 4, NULL, 'shane.luna1152@seait.edu.ph', '0917-342-1142', 'active', 1, '2026-10-22 09:12:53'),
(156, 'student', 'Stephanie S. Mangahas', 'stephanie.mangahas1153', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01153', 3, 'LTS', '2nd Year', 4, NULL, 'stephanie.mangahas1153@seait.edu.ph', '0917-343-1143', 'active', 1, '2026-10-22 09:12:53'),
(157, 'student', 'Timothy Elijah A. Medina', 'timothy.medina1154', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01154', 3, 'LTS', '1st Year', 4, NULL, 'timothy.medina1154@seait.edu.ph', '0917-344-1144', 'active', 1, '2026-10-22 09:12:53'),
(158, 'student', 'Victor D. Navarro', 'victor.navarro1155', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01155', 3, 'LTS', '1st Year', 4, NULL, 'victor.navarro1155@seait.edu.ph', '0917-345-1145', 'active', 1, '2026-10-22 09:12:53'),
(159, 'student', 'Zachary G. Orosa', 'zachary.orosa1156', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01156', 3, 'LTS', '1st Year', 4, NULL, 'zachary.orosa1156@seait.edu.ph', '0917-346-1146', 'active', 1, '2026-10-22 09:12:53'),
(160, 'student', 'Angela John M. Paraiso', 'angela.paraiso1157', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01157', 3, 'LTS', '2nd Year', 4, NULL, 'angela.paraiso1157@seait.edu.ph', '0917-347-1147', 'active', 1, '2026-10-22 09:12:53'),
(161, 'student', 'Bianca R. Perez', 'bianca.perez1158', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01158', 3, 'LTS', '1st Year', 4, NULL, 'bianca.perez1158@seait.edu.ph', '0917-348-1148', 'active', 1, '2026-10-22 09:12:53'),
(162, 'student', 'Charlene V. Ramos', 'charlene.ramos1159', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01159', 3, 'LTS', '1st Year', 4, NULL, 'charlene.ramos1159@seait.edu.ph', '0917-349-1149', 'active', 1, '2026-10-22 09:12:53'),
(163, 'student', 'Darlene Luis C. Romualdez', 'darlene.romualdez1160', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01160', 3, 'LTS', '1st Year', 4, NULL, 'darlene.romualdez1160@seait.edu.ph', '0917-350-1150', 'active', 1, '2026-10-22 09:12:53'),
(164, 'student', 'Elijah F. Samonte', 'elijah.samonte1161', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01161', 4, 'CWTS', '2nd Year', 5, NULL, 'elijah.samonte1161@seait.edu.ph', '0917-351-1151', 'active', 1, '2026-10-22 09:12:53'),
(165, 'student', 'Francis L. Sarmiento', 'francis.sarmiento1162', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01162', 4, 'CWTS', '1st Year', 5, NULL, 'francis.sarmiento1162@seait.edu.ph', '0917-352-1152', 'active', 1, '2026-10-22 09:12:53'),
(166, 'student', 'Hannah Ralph P. Solis', 'hannah.solis1163', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01163', 4, 'CWTS', '1st Year', 5, NULL, 'hannah.solis1163@seait.edu.ph', '0917-353-1153', 'active', 1, '2026-10-22 09:12:53'),
(167, 'student', 'Jacob T. Teodoro', 'jacob.teodoro1164', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01164', 4, 'CWTS', '1st Year', 5, NULL, 'jacob.teodoro1164@seait.edu.ph', '0917-354-1154', 'active', 1, '2026-10-22 09:12:53'),
(168, 'student', 'Jasper B. Uy', 'jasper.uy1165', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01165', 4, 'CWTS', '2nd Year', 5, NULL, 'jasper.uy1165@seait.edu.ph', '0917-355-1155', 'active', 1, '2026-10-22 09:12:53'),
(169, 'student', 'Jessica Timothy E. Vergara', 'jessica.vergara1166', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01166', 4, 'CWTS', '1st Year', 5, NULL, 'jessica.vergara1166@seait.edu.ph', '0917-356-1156', 'active', 1, '2026-10-22 09:12:53'),
(170, 'student', 'Joseph H. Yabut', 'joseph.yabut1167', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01167', 4, 'CWTS', '1st Year', 5, NULL, 'joseph.yabut1167@seait.edu.ph', '0917-357-1157', 'active', 1, '2026-10-22 09:12:53'),
(171, 'student', 'Justine N. Acosta', 'justine.acosta1168', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01168', 4, 'CWTS', '1st Year', 5, NULL, 'justine.acosta1168@seait.edu.ph', '0917-358-1158', 'active', 1, '2026-10-22 09:12:53'),
(172, 'student', 'Keith Clarissa S. Angeles', 'keith.angeles1169', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01169', 4, 'CWTS', '2nd Year', 5, NULL, 'keith.angeles1169@seait.edu.ph', '0917-359-1159', 'active', 1, '2026-10-22 09:12:53'),
(173, 'student', 'Kristian A. Bacolod', 'kristian.bacolod1170', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01170', 4, 'CWTS', '1st Year', 5, NULL, 'kristian.bacolod1170@seait.edu.ph', '0917-360-1160', 'active', 1, '2026-10-22 09:12:53'),
(174, 'student', 'Lawrence D. Benitez', 'lawrence.benitez1171', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01171', 4, 'CWTS', '1st Year', 5, NULL, 'lawrence.benitez1171@seait.edu.ph', '0917-361-1161', 'active', 1, '2026-10-22 09:12:53'),
(175, 'student', 'Louise Jay G. Cabrera', 'louise.cabrera1172', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01172', 4, 'CWTS', '1st Year', 5, NULL, 'louise.cabrera1172@seait.edu.ph', '0917-362-1162', 'active', 1, '2026-10-22 09:12:53'),
(176, 'student', 'Maricar M. Castro', 'maricar.castro1173', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01173', 4, 'CWTS', '2nd Year', 5, NULL, 'maricar.castro1173@seait.edu.ph', '0917-363-1163', 'active', 1, '2026-10-22 09:12:53'),
(177, 'student', 'Maureen R. Cortez', 'maureen.cortez1174', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01174', 4, 'CWTS', '1st Year', 5, NULL, 'maureen.cortez1174@seait.edu.ph', '0917-364-1164', 'active', 1, '2026-10-22 09:12:53'),
(178, 'student', 'Monica Lance V. De Castro', 'monica.decastro1175', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01175', 4, 'CWTS', '1st Year', 5, NULL, 'monica.decastro1175@seait.edu.ph', '0917-365-1165', 'active', 1, '2026-10-22 09:12:53'),
(179, 'student', 'Noel C. Dimaano', 'noel.dimaano1176', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01176', 4, 'CWTS', '1st Year', 5, NULL, 'noel.dimaano1176@seait.edu.ph', '0917-366-1166', 'active', 1, '2026-10-22 09:12:53'),
(180, 'student', 'Philip F. Escobar', 'philip.escobar1177', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01177', 4, 'CWTS', '2nd Year', 5, NULL, 'philip.escobar1177@seait.edu.ph', '0917-367-1167', 'active', 1, '2026-10-22 09:12:53'),
(181, 'student', 'Renz Patrick L. Fabian', 'renz.fabian1178', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01178', 4, 'CWTS', '1st Year', 5, NULL, 'renz.fabian1178@seait.edu.ph', '0917-368-1168', 'active', 1, '2026-10-22 09:12:53'),
(182, 'student', 'Robyn P. Fuentes', 'robyn.fuentes1179', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01179', 4, 'CWTS', '1st Year', 5, NULL, 'robyn.fuentes1179@seait.edu.ph', '0917-369-1169', 'active', 1, '2026-10-22 09:12:53'),
(183, 'student', 'Rowena T. Gonzales', 'rowena.gonzales1180', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01180', 4, 'CWTS', '1st Year', 5, NULL, 'rowena.gonzales1180@seait.edu.ph', '0917-370-1170', 'active', 1, '2026-10-22 09:12:53'),
(184, 'student', 'Sarah Sherwin B. Imperial', 'sarah.imperial1181', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01181', 4, 'CWTS', '2nd Year', 5, NULL, 'sarah.imperial1181@seait.edu.ph', '0917-371-1171', 'active', 1, '2026-10-22 09:12:53'),
(185, 'student', 'Sofia E. Katigbak', 'sofia.katigbak1182', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01182', 4, 'CWTS', '1st Year', 5, NULL, 'sofia.katigbak1182@seait.edu.ph', '0917-372-1172', 'active', 1, '2026-10-22 09:12:53'),
(186, 'student', 'Terence H. Lobo', 'terence.lobo1183', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01183', 4, 'CWTS', '1st Year', 5, NULL, 'terence.lobo1183@seait.edu.ph', '0917-373-1173', 'active', 1, '2026-10-22 09:12:53'),
(187, 'student', 'Vanessa Bryan N. Magsaysay', 'vanessa.magsaysay1184', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01184', 4, 'CWTS', '1st Year', 5, NULL, 'vanessa.magsaysay1184@seait.edu.ph', '0917-374-1174', 'active', 1, '2026-10-22 09:12:53'),
(188, 'student', 'Yasmine S. Marcelo', 'yasmine.marcelo1185', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01185', 4, 'CWTS', '2nd Year', 5, NULL, 'yasmine.marcelo1185@seait.edu.ph', '0917-375-1175', 'active', 1, '2026-10-22 09:12:53'),
(189, 'student', 'Alyssa A. Mojica', 'alyssa.mojica1186', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01186', 4, 'CWTS', '1st Year', 5, NULL, 'alyssa.mojica1186@seait.edu.ph', '0917-376-1176', 'active', 1, '2026-10-22 09:12:53'),
(190, 'student', 'Beatrice Isaac D. Nolasco', 'beatrice.nolasco1187', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01187', 4, 'CWTS', '1st Year', 5, NULL, 'beatrice.nolasco1187@seait.edu.ph', '0917-377-1177', 'active', 1, '2026-10-22 09:12:53'),
(191, 'student', 'Cathleen G. Paguio', 'cathleen.paguio1188', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01188', 4, 'CWTS', '1st Year', 5, NULL, 'cathleen.paguio1188@seait.edu.ph', '0917-378-1178', 'active', 1, '2026-10-22 09:12:53'),
(192, 'student', 'Danica M. Pastor', 'danica.pastor1189', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01189', 4, 'CWTS', '2nd Year', 5, NULL, 'danica.pastor1189@seait.edu.ph', '0917-379-1179', 'active', 1, '2026-10-22 09:12:53'),
(193, 'student', 'Diana Kent R. Punzalan', 'diana.punzalan1190', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01190', 4, 'CWTS', '1st Year', 5, NULL, 'diana.punzalan1190@seait.edu.ph', '0917-380-1180', 'active', 1, '2026-10-22 09:12:53');
INSERT INTO `users` (`id`, `role`, `full_name`, `username`, `password_hash`, `student_id_number`, `course_id`, `component`, `year_level`, `block_id`, `avatar_url`, `email`, `phone`, `status`, `must_change_password`, `created_at`) VALUES
(194, 'student', 'Eunice V. Ricafort', 'eunice.ricafort1191', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01191', 4, 'CWTS', '1st Year', 5, NULL, 'eunice.ricafort1191@seait.edu.ph', '0917-381-1181', 'active', 1, '2026-10-22 09:12:53'),
(195, 'student', 'Giselle C. Rubio', 'giselle.rubio1192', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01192', 4, 'CWTS', '1st Year', 5, NULL, 'giselle.rubio1192@seait.edu.ph', '0917-382-1182', 'active', 1, '2026-10-22 09:12:53'),
(196, 'student', 'Isaac Mikaela F. San Miguel', 'isaac.sanmiguel1193', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01193', 4, 'CWTS', '2nd Year', 5, NULL, 'isaac.sanmiguel1193@seait.edu.ph', '0917-383-1183', 'active', 1, '2026-10-22 09:12:53'),
(197, 'student', 'Jasmine L. Silang', 'jasmine.silang1194', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01194', 4, 'CWTS', '1st Year', 5, NULL, 'jasmine.silang1194@seait.edu.ph', '0917-384-1184', 'active', 1, '2026-10-22 09:12:53'),
(198, 'student', 'Jericho P. Tadeo', 'jericho.tadeo1195', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01195', 4, 'CWTS', '1st Year', 5, NULL, 'jericho.tadeo1195@seait.edu.ph', '0917-385-1185', 'active', 1, '2026-10-22 09:12:53'),
(199, 'student', 'Jonathan Sabrina T. Torralba', 'jonathan.torralba1196', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01196', 4, 'CWTS', '1st Year', 5, NULL, 'jonathan.torralba1196@seait.edu.ph', '0917-386-1186', 'active', 1, '2026-10-22 09:12:53'),
(200, 'student', 'Julia B. Vargas', 'julia.vargas1197', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01197', 4, 'CWTS', '2nd Year', 5, NULL, 'julia.vargas1197@seait.edu.ph', '0917-387-1187', 'active', 1, '2026-10-22 09:12:53'),
(201, 'student', 'Katrina E. Villar', 'katrina.villar1198', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01198', 4, 'CWTS', '1st Year', 5, NULL, 'katrina.villar1198@seait.edu.ph', '0917-388-1188', 'active', 1, '2026-10-22 09:12:53'),
(202, 'student', 'Kimberly Alyssa H. Zamora', 'kimberly.zamora1199', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01199', 4, 'CWTS', '1st Year', 5, NULL, 'kimberly.zamora1199@seait.edu.ph', '0917-389-1189', 'active', 1, '2026-10-22 09:12:53'),
(203, 'student', 'Lance N. Alejandrino', 'lance.alejandrino1200', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01200', 4, 'CWTS', '1st Year', 5, NULL, 'lance.alejandrino1200@seait.edu.ph', '0917-390-1190', 'active', 1, '2026-10-22 09:12:53'),
(204, 'student', 'Liezel S. Arellano', 'liezel.arellano1201', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01201', 5, 'CWTS', '2nd Year', 6, NULL, 'liezel.arellano1201@seait.edu.ph', '0917-391-1191', 'active', 1, '2026-10-22 09:12:53'),
(205, 'student', 'Marcus Gabrielle A. Banez', 'marcus.banez1202', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01202', 5, 'CWTS', '1st Year', 6, NULL, 'marcus.banez1202@seait.edu.ph', '0917-392-1192', 'active', 1, '2026-10-22 09:12:53'),
(206, 'student', 'Mary D. Bonifacio', 'mary.bonifacio1203', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01203', 5, 'CWTS', '1st Year', 6, NULL, 'mary.bonifacio1203@seait.edu.ph', '0917-393-1193', 'active', 1, '2026-10-22 09:12:53'),
(207, 'student', 'Miguel G. Canlas', 'miguel.canlas1204', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01204', 5, 'CWTS', '1st Year', 6, NULL, 'miguel.canlas1204@seait.edu.ph', '0917-394-1194', 'active', 1, '2026-10-22 09:12:53'),
(208, 'student', 'Nicole Julian M. Clemente', 'nicole.clemente1205', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01205', 5, 'CWTS', '2nd Year', 6, NULL, 'nicole.clemente1205@seait.edu.ph', '0917-395-1195', 'active', 1, '2026-10-22 09:12:53'),
(209, 'student', 'Pauline R. Custodio', 'pauline.custodio1206', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01206', 5, 'CWTS', '1st Year', 6, NULL, 'pauline.custodio1206@seait.edu.ph', '0917-396-1196', 'active', 1, '2026-10-22 09:12:53'),
(210, 'student', 'Ralph V. Del Rosario', 'ralph.delrosario1207', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01207', 5, 'CWTS', '1st Year', 6, NULL, 'ralph.delrosario1207@seait.edu.ph', '0917-397-1197', 'active', 1, '2026-10-22 09:12:53'),
(211, 'student', 'Rico Mark C. Dorado', 'rico.dorado1208', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01208', 5, 'CWTS', '1st Year', 6, NULL, 'rico.dorado1208@seait.edu.ph', '0917-398-1198', 'active', 1, '2026-10-22 09:12:53'),
(212, 'student', 'Roselyn F. Espiritu', 'roselyn.espiritu1209', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01209', 5, 'CWTS', '2nd Year', 6, NULL, 'roselyn.espiritu1209@seait.edu.ph', '0917-399-1199', 'active', 1, '2026-10-22 09:12:53'),
(213, 'student', 'Samuel L. Fernando', 'samuel.fernando1210', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01210', 5, 'CWTS', '1st Year', 6, NULL, 'samuel.fernando1210@seait.edu.ph', '0917-400-1200', 'active', 1, '2026-10-22 09:12:53'),
(214, 'student', 'Sheila Robyn P. Gamboa', 'sheila.gamboa1211', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01211', 5, 'CWTS', '1st Year', 6, NULL, 'sheila.gamboa1211@seait.edu.ph', '0917-401-1201', 'active', 1, '2026-10-22 09:12:53'),
(215, 'student', 'Sunshine T. Herrera', 'sunshine.herrera1212', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01212', 5, 'CWTS', '1st Year', 6, NULL, 'sunshine.herrera1212@seait.edu.ph', '0917-402-1202', 'active', 1, '2026-10-22 09:12:53'),
(216, 'student', 'Troy B. Javier', 'troy.javier1213', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01213', 5, 'CWTS', '2nd Year', 6, NULL, 'troy.javier1213@seait.edu.ph', '0917-403-1203', 'active', 1, '2026-10-22 09:12:53'),
(217, 'student', 'William Wendy E. Laurel', 'william.laurel1214', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01214', 5, 'CWTS', '1st Year', 6, NULL, 'william.laurel1214@seait.edu.ph', '0917-404-1204', 'active', 1, '2026-10-22 09:12:53'),
(218, 'student', 'Adrian H. Lucero', 'adrian.lucero1215', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01215', 5, 'CWTS', '1st Year', 6, NULL, 'adrian.lucero1215@seait.edu.ph', '0917-405-1205', 'active', 1, '2026-10-22 09:12:53'),
(219, 'student', 'Anthony N. Manansala', 'anthony.manansala1216', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01216', 5, 'CWTS', '1st Year', 6, NULL, 'anthony.manansala1216@seait.edu.ph', '0917-406-1206', 'active', 1, '2026-10-22 09:12:53'),
(220, 'student', 'Carissa Dominic S. Mateo', 'carissa.mateo1217', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01217', 5, 'CWTS', '2nd Year', 6, NULL, 'carissa.mateo1217@seait.edu.ph', '0917-407-1207', 'active', 1, '2026-10-22 09:12:53'),
(221, 'student', 'Clarence A. Natividad', 'clarence.natividad1218', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01218', 5, 'CWTS', '1st Year', 6, NULL, 'clarence.natividad1218@seait.edu.ph', '0917-408-1208', 'active', 1, '2026-10-22 09:12:53'),
(222, 'student', 'Denise D. Ordonez', 'denise.ordonez1219', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01219', 5, 'CWTS', '1st Year', 6, NULL, 'denise.ordonez1219@seait.edu.ph', '0917-409-1209', 'active', 1, '2026-10-22 09:12:53'),
(223, 'student', 'Erica Joaquin G. Panlilio', 'erica.panlilio1220', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01220', 5, 'CWTS', '1st Year', 6, NULL, 'erica.panlilio1220@seait.edu.ph', '0917-410-1210', 'active', 1, '2026-10-22 09:12:53'),
(224, 'student', 'Genesis M. Peralta', 'genesis.peralta1221', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01221', 5, 'CWTS', '2nd Year', 6, NULL, 'genesis.peralta1221@seait.edu.ph', '0917-411-1211', 'active', 1, '2026-10-22 09:12:53'),
(225, 'student', 'Ian R. Ramirez', 'ian.ramirez1222', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01222', 5, 'CWTS', '1st Year', 6, NULL, 'ian.ramirez1222@seait.edu.ph', '0917-412-1212', 'active', 1, '2026-10-22 09:12:53'),
(226, 'student', 'James Louise V. Romero', 'james.romero1223', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01223', 5, 'CWTS', '1st Year', 6, NULL, 'james.romero1223@seait.edu.ph', '0917-413-1213', 'active', 1, '2026-10-22 09:12:53'),
(227, 'student', 'Jeanne C. Salvador', 'jeanne.salvador1224', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01224', 5, 'CWTS', '1st Year', 6, NULL, 'jeanne.salvador1224@seait.edu.ph', '0917-414-1214', 'active', 1, '2026-10-22 09:12:53'),
(228, 'student', 'Joaquin F. Santos', 'joaquin.santos1225', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01225', 5, 'CWTS', '2nd Year', 6, NULL, 'joaquin.santos1225@seait.edu.ph', '0917-415-1215', 'active', 1, '2026-10-22 09:12:53'),
(229, 'student', 'Joyce Rafael L. Soliman', 'joyce.soliman1226', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01226', 5, 'CWTS', '1st Year', 6, NULL, 'joyce.soliman1226@seait.edu.ph', '0917-416-1216', 'active', 1, '2026-10-22 09:12:53'),
(230, 'student', 'Karylle P. Tapia', 'karylle.tapia1227', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01227', 5, 'CWTS', '1st Year', 6, NULL, 'karylle.tapia1227@seait.edu.ph', '0917-417-1217', 'active', 1, '2026-10-22 09:12:53'),
(231, 'student', 'Kevin T. Umali', 'kevin.umali1228', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01228', 5, 'CWTS', '1st Year', 6, NULL, 'kevin.umali1228@seait.edu.ph', '0917-418-1218', 'active', 1, '2026-10-22 09:12:53'),
(232, 'student', 'Kyle Theresa B. Ventura', 'kyle.ventura1229', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01229', 5, 'CWTS', '2nd Year', 6, NULL, 'kyle.ventura1229@seait.edu.ph', '0917-419-1219', 'active', 1, '2026-10-22 09:12:53'),
(233, 'student', 'Lester E. Viray', 'lester.viray1230', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01230', 5, 'CWTS', '1st Year', 6, NULL, 'lester.viray1230@seait.edu.ph', '0917-420-1220', 'active', 1, '2026-10-22 09:12:53'),
(234, 'student', 'Mae H. Abueva', 'mae.abueva1231', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01231', 5, 'CWTS', '1st Year', 6, NULL, 'mae.abueva1231@seait.edu.ph', '0917-421-1221', 'active', 1, '2026-10-22 09:12:53'),
(235, 'student', 'Mark Clarence N. Amador', 'mark.amador1232', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01232', 5, 'CWTS', '1st Year', 6, NULL, 'mark.amador1232@seait.edu.ph', '0917-422-1222', 'active', 1, '2026-10-22 09:12:53'),
(236, 'student', 'Michael S. Azurin', 'michael.azurin1233', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01233', 5, 'CWTS', '2nd Year', 6, NULL, 'michael.azurin1233@seait.edu.ph', '0917-423-1223', 'active', 1, '2026-10-22 09:12:53'),
(237, 'student', 'Nathaniel A. Beltran', 'nathaniel.beltran1234', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01234', 5, 'CWTS', '1st Year', 6, NULL, 'nathaniel.beltran1234@seait.edu.ph', '0917-424-1224', 'active', 1, '2026-10-22 09:12:53'),
(238, 'student', 'Paul Jasper D. Caballero', 'paul.caballero1235', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01235', 5, 'CWTS', '1st Year', 6, NULL, 'paul.caballero1235@seait.edu.ph', '0917-425-1225', 'active', 1, '2026-10-22 09:12:53'),
(239, 'student', 'Rachel G. Castillo', 'rachel.castillo1236', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01236', 5, 'CWTS', '1st Year', 6, NULL, 'rachel.castillo1236@seait.edu.ph', '0917-426-1226', 'active', 1, '2026-10-22 09:12:53'),
(240, 'student', 'Rica M. Corpuz', 'rica.corpuz1237', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01237', 5, 'CWTS', '2nd Year', 6, NULL, 'rica.corpuz1237@seait.edu.ph', '0917-427-1227', 'active', 1, '2026-10-22 09:12:53'),
(241, 'student', 'Rommel Kyla R. Dayrit', 'rommel.dayrit1238', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01238', 5, 'CWTS', '1st Year', 6, NULL, 'rommel.dayrit1238@seait.edu.ph', '0917-428-1228', 'active', 1, '2026-10-22 09:12:53'),
(242, 'student', 'Sabrina V. Diaz', 'sabrina.diaz1239', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01239', 5, 'CWTS', '1st Year', 6, NULL, 'sabrina.diaz1239@seait.edu.ph', '0917-429-1229', 'active', 1, '2026-10-22 09:12:53'),
(243, 'student', 'Shania C. Enriquez', 'shania.enriquez1240', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01240', 5, 'CWTS', '1st Year', 6, NULL, 'shania.enriquez1240@seait.edu.ph', '0917-430-1230', 'active', 1, '2026-10-22 09:12:53'),
(244, 'student', 'Stephen Patricia F. Evangelista', 'stephen.evangelista1241', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01241', 1, 'CWTS', '2nd Year', 7, NULL, 'stephen.evangelista1241@seait.edu.ph', '0917-431-1231', 'active', 1, '2026-10-22 09:12:53'),
(245, 'student', 'Trisha L. Franco', 'trisha.franco1242', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01242', 1, 'CWTS', '1st Year', 7, NULL, 'trisha.franco1242@seait.edu.ph', '0917-432-1232', 'active', 1, '2026-10-22 09:12:53'),
(246, 'student', 'Vincent P. Gonzaga', 'vincent.gonzaga1243', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01243', 1, 'CWTS', '1st Year', 7, NULL, 'vincent.gonzaga1243@seait.edu.ph', '0917-433-1233', 'active', 1, '2026-10-22 09:12:53'),
(247, 'student', 'Zaira Sheila T. Ilagan', 'zaira.ilagan1244', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01244', 1, 'CWTS', '1st Year', 7, NULL, 'zaira.ilagan1244@seait.edu.ph', '0917-434-1234', 'active', 1, '2026-10-22 09:12:53'),
(248, 'student', 'Angelo B. Juan', 'angelo.juan1245', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01245', 1, 'CWTS', '2nd Year', 7, NULL, 'angelo.juan1245@seait.edu.ph', '0917-435-1235', 'active', 1, '2026-10-22 09:12:53'),
(249, 'student', 'Bryan E. Liwanag', 'bryan.liwanag1246', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01246', 1, 'CWTS', '1st Year', 7, NULL, 'bryan.liwanag1246@seait.edu.ph', '0917-436-1236', 'active', 1, '2026-10-22 09:12:53'),
(250, 'student', 'Christian Bianca H. Madrid', 'christian.madrid1247', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01247', 1, 'CWTS', '1st Year', 7, NULL, 'christian.madrid1247@seait.edu.ph', '0917-437-1237', 'active', 1, '2026-10-22 09:12:53'),
(251, 'student', 'Darren N. Marasigan', 'darren.marasigan1248', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01248', 1, 'CWTS', '1st Year', 7, NULL, 'darren.marasigan1248@seait.edu.ph', '0917-438-1238', 'active', 1, '2026-10-22 09:12:53'),
(252, 'student', 'Ella S. Miranda', 'ella.miranda1249', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01249', 1, 'CWTS', '2nd Year', 7, NULL, 'ella.miranda1249@seait.edu.ph', '0917-439-1239', 'active', 1, '2026-10-22 09:12:53'),
(253, 'student', 'Gabriel Irish A. Nieves', 'gabriel.nieves1250', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01250', 1, 'CWTS', '1st Year', 7, NULL, 'gabriel.nieves1250@seait.edu.ph', '0917-440-1240', 'active', 1, '2026-10-22 09:12:53'),
(254, 'student', 'Harold D. Paglinawan', 'harold.paglinawan1251', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01251', 1, 'CWTS', '1st Year', 7, NULL, 'harold.paglinawan1251@seait.edu.ph', '0917-441-1241', 'active', 1, '2026-10-22 09:12:53'),
(255, 'student', 'Jade G. Pascual', 'jade.pascual1252', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01252', 1, 'CWTS', '1st Year', 7, NULL, 'jade.pascual1252@seait.edu.ph', '0917-442-1242', 'active', 1, '2026-10-22 09:12:53'),
(256, 'student', 'Jay Kenneth M. Prado', 'jay.prado1253', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01253', 1, 'CWTS', '2nd Year', 7, NULL, 'jay.prado1253@seait.edu.ph', '0917-443-1243', 'active', 1, '2026-10-22 09:12:53'),
(257, 'student', 'Jillian R. Reyes', 'jillian.reyes1254', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01254', 1, 'CWTS', '1st Year', 7, NULL, 'jillian.reyes1254@seait.edu.ph', '0917-444-1244', 'active', 1, '2026-10-22 09:12:53'),
(258, 'student', 'Joshua V. Roxas', 'joshua.roxas1255', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01255', 1, 'CWTS', '1st Year', 7, NULL, 'joshua.roxas1255@seait.edu.ph', '0917-445-1245', 'active', 1, '2026-10-22 09:12:53'),
(259, 'student', 'Karen Miguel C. San Juan', 'karen.sanjuan1256', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01256', 1, 'CWTS', '1st Year', 7, NULL, 'karen.sanjuan1256@seait.edu.ph', '0917-446-1246', 'active', 1, '2026-10-22 09:12:53'),
(260, 'student', 'Kenneth F. Sibayan', 'kenneth.sibayan1257', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01257', 1, 'CWTS', '2nd Year', 7, NULL, 'kenneth.sibayan1257@seait.edu.ph', '0917-447-1247', 'active', 1, '2026-10-22 09:12:53'),
(261, 'student', 'Kristine L. Sy', 'kristine.sy1258', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01258', 1, 'CWTS', '1st Year', 7, NULL, 'kristine.sy1258@seait.edu.ph', '0917-448-1248', 'active', 1, '2026-10-22 09:12:53'),
(262, 'student', 'Leah Ryan P. Tomas', 'leah.tomas1259', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01259', 1, 'CWTS', '1st Year', 7, NULL, 'leah.tomas1259@seait.edu.ph', '0917-449-1249', 'active', 1, '2026-10-22 09:12:53'),
(263, 'student', 'Luis T. Valerio', 'luis.valerio1260', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01260', 1, 'CWTS', '1st Year', 7, NULL, 'luis.valerio1260@seait.edu.ph', '0917-450-1250', 'active', 1, '2026-10-22 09:12:53'),
(264, 'student', 'Marie B. Villanueva', 'marie.villanueva1261', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01261', 1, 'CWTS', '2nd Year', 7, NULL, 'marie.villanueva1261@seait.edu.ph', '0917-451-1251', 'active', 1, '2026-10-22 09:12:53'),
(265, 'student', 'Melvin Althea E. Zabala', 'melvin.zabala1262', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01262', 1, 'CWTS', '1st Year', 7, NULL, 'melvin.zabala1262@seait.edu.ph', '0917-452-1252', 'active', 1, '2026-10-22 09:12:53'),
(266, 'student', 'Nadine H. Alcantara', 'nadine.alcantara1263', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01263', 1, 'CWTS', '1st Year', 7, NULL, 'nadine.alcantara1263@seait.edu.ph', '0917-453-1253', 'active', 1, '2026-10-22 09:12:53'),
(267, 'student', 'Patricia N. Araneta', 'patricia.araneta1264', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01264', 1, 'CWTS', '1st Year', 7, NULL, 'patricia.araneta1264@seait.edu.ph', '0917-454-1254', 'active', 1, '2026-10-22 09:12:53'),
(268, 'student', 'Precious Gabriel S. Baltazar', 'precious.baltazar1265', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01265', 1, 'CWTS', '2nd Year', 7, NULL, 'precious.baltazar1265@seait.edu.ph', '0917-455-1255', 'active', 1, '2026-10-22 09:12:53'),
(269, 'student', 'Rey A. Blanco', 'rey.blanco1266', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01266', 1, 'CWTS', '1st Year', 7, NULL, 'rey.blanco1266@seait.edu.ph', '0917-456-1256', 'active', 1, '2026-10-22 09:12:53'),
(270, 'student', 'Roel D. Campos', 'roel.campos1267', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01267', 1, 'CWTS', '1st Year', 7, NULL, 'roel.campos1267@seait.edu.ph', '0917-457-1257', 'active', 1, '2026-10-22 09:12:53'),
(271, 'student', 'Roxanne Julia G. Chavez', 'roxanne.chavez1268', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01268', 1, 'CWTS', '1st Year', 7, NULL, 'roxanne.chavez1268@seait.edu.ph', '0917-458-1258', 'active', 1, '2026-10-22 09:12:53'),
(272, 'student', 'Sean M. Cunanan', 'sean.cunanan1269', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01269', 1, 'CWTS', '2nd Year', 7, NULL, 'sean.cunanan1269@seait.edu.ph', '0917-459-1259', 'active', 1, '2026-10-22 09:12:53'),
(273, 'student', 'Sophia R. De Vera', 'sophia.devera1270', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01270', 1, 'CWTS', '1st Year', 7, NULL, 'sophia.devera1270@seait.edu.ph', '0917-460-1260', 'active', 1, '2026-10-22 09:12:53'),
(274, 'student', 'Theresa Marjorie V. Dominguez', 'theresa.dominguez1271', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01271', 1, 'CWTS', '1st Year', 7, NULL, 'theresa.dominguez1271@seait.edu.ph', '0917-461-1261', 'active', 1, '2026-10-22 09:12:53'),
(275, 'student', 'Veronica C. Espinosa', 'veronica.espinosa1272', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01272', 1, 'CWTS', '1st Year', 7, NULL, 'veronica.espinosa1272@seait.edu.ph', '0917-462-1262', 'active', 1, '2026-10-22 09:12:53'),
(276, 'student', 'Yvonne F. Fernandez', 'yvonne.fernandez1273', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01273', 1, 'CWTS', '2nd Year', 7, NULL, 'yvonne.fernandez1273@seait.edu.ph', '0917-463-1263', 'active', 1, '2026-10-22 09:12:53'),
(277, 'student', 'Andre Rina L. Galvez', 'andre.galvez1274', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01274', 1, 'CWTS', '1st Year', 7, NULL, 'andre.galvez1274@seait.edu.ph', '0917-464-1264', 'active', 1, '2026-10-22 09:12:53'),
(278, 'student', 'Benedict P. Hernandez', 'benedict.hernandez1275', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01275', 1, 'CWTS', '1st Year', 7, NULL, 'benedict.hernandez1275@seait.edu.ph', '0917-465-1265', 'active', 1, '2026-10-22 09:12:53'),
(279, 'student', 'Cedric T. Jacinto', 'cedric.jacinto1276', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01276', 1, 'CWTS', '1st Year', 7, NULL, 'cedric.jacinto1276@seait.edu.ph', '0917-466-1266', 'active', 1, '2026-10-22 09:12:53'),
(280, 'student', 'Daniel Vincent B. Lapuz', 'daniel.lapuz1277', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01277', 1, 'CWTS', '2nd Year', 7, NULL, 'daniel.lapuz1277@seait.edu.ph', '0917-467-1267', 'active', 1, '2026-10-22 09:12:53'),
(281, 'student', 'Dominic E. Lucas', 'dominic.lucas1278', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01278', 1, 'CWTS', '1st Year', 7, NULL, 'dominic.lucas1278@seait.edu.ph', '0917-468-1268', 'active', 1, '2026-10-22 09:12:53'),
(282, 'student', 'Faith H. Manalo', 'faith.manalo1279', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01279', 1, 'CWTS', '1st Year', 7, NULL, 'faith.manalo1279@seait.edu.ph', '0917-469-1269', 'active', 1, '2026-10-22 09:12:53'),
(283, 'student', 'Grace Diana N. Martinez', 'grace.martinez1280', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01280', 1, 'CWTS', '1st Year', 7, NULL, 'grace.martinez1280@seait.edu.ph', '0917-470-1270', 'active', 1, '2026-10-22 09:12:53'),
(284, 'student', 'Ivan S. Moreno', 'ivan.moreno1281', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01281', 1, 'CWTS', '2nd Year', 8, NULL, 'ivan.moreno1281@seait.edu.ph', '0917-471-1271', 'active', 1, '2026-10-22 09:12:53'),
(285, 'student', 'Jason A. Ong', 'jason.ong1282', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01282', 1, 'CWTS', '1st Year', 8, NULL, 'jason.ong1282@seait.edu.ph', '0917-472-1272', 'active', 1, '2026-10-22 09:12:53'),
(286, 'student', 'Jerome Joan D. Pangilinan', 'jerome.pangilinan1283', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01283', 1, 'CWTS', '1st Year', 8, NULL, 'jerome.pangilinan1283@seait.edu.ph', '0917-473-1273', 'active', 1, '2026-10-22 09:12:53'),
(287, 'student', 'Jose G. Pena', 'jose.pena1284', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01284', 1, 'CWTS', '1st Year', 8, NULL, 'jose.pena1284@seait.edu.ph', '0917-474-1274', 'active', 1, '2026-10-22 09:12:53'),
(288, 'student', 'Julian M. Quirino', 'julian.quirino1285', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01285', 1, 'CWTS', '2nd Year', 8, NULL, 'julian.quirino1285@seait.edu.ph', '0917-475-1275', 'active', 1, '2026-10-22 09:12:53'),
(289, 'student', 'Kayla Lorenz R. Rodriguez', 'kayla.rodriguez1286', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01286', 1, 'CWTS', '1st Year', 8, NULL, 'kayla.rodriguez1286@seait.edu.ph', '0917-476-1276', 'active', 1, '2026-10-22 09:12:53'),
(290, 'student', 'Kristel V. Salonga', 'kristel.salonga1287', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01287', 1, 'CWTS', '1st Year', 8, NULL, 'kristel.salonga1287@seait.edu.ph', '0917-477-1277', 'active', 1, '2026-10-22 09:12:53'),
(291, 'student', 'Lara C. Santiago', 'lara.santiago1288', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01288', 1, 'CWTS', '1st Year', 8, NULL, 'lara.santiago1288@seait.edu.ph', '0917-478-1278', 'active', 1, '2026-10-22 09:12:53'),
(292, 'student', 'Lorenz Rachel F. Sison', 'lorenz.sison1289', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01289', 1, 'CWTS', '2nd Year', 8, NULL, 'lorenz.sison1289@seait.edu.ph', '0917-479-1279', 'active', 1, '2026-10-22 09:12:53'),
(293, 'student', 'Maria L. Tañada', 'maria.taada1290', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01290', 1, 'CWTS', '1st Year', 8, NULL, 'maria.taada1290@seait.edu.ph', '0917-480-1280', 'active', 1, '2026-10-22 09:12:53'),
(294, 'student', 'Matthew P. Tupas', 'matthew.tupas1291', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01291', 1, 'CWTS', '1st Year', 8, NULL, 'matthew.tupas1291@seait.edu.ph', '0917-481-1281', 'active', 1, '2026-10-22 09:12:53'),
(295, 'student', 'Mikaela Terence T. Velasquez', 'mikaela.velasquez1292', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01292', 1, 'CWTS', '1st Year', 8, NULL, 'mikaela.velasquez1292@seait.edu.ph', '0917-482-1282', 'active', 1, '2026-10-22 09:12:53'),
(296, 'student', 'Nikki B. Villegas', 'nikki.villegas1293', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01293', 1, 'CWTS', '2nd Year', 8, NULL, 'nikki.villegas1293@seait.edu.ph', '0917-483-1283', 'active', 1, '2026-10-22 09:12:53'),
(297, 'student', 'Peter E. Abella', 'peter.abella1294', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01294', 1, 'CWTS', '1st Year', 8, NULL, 'peter.abella1294@seait.edu.ph', '0917-484-1284', 'active', 1, '2026-10-22 09:12:53'),
(298, 'student', 'Ramon Christine H. Alvarez', 'ramon.alvarez1295', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01295', 1, 'CWTS', '1st Year', 8, NULL, 'ramon.alvarez1295@seait.edu.ph', '0917-485-1285', 'active', 1, '2026-10-22 09:12:53'),
(299, 'student', 'Rina N. Avila', 'rina.avila1296', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01296', 1, 'CWTS', '1st Year', 8, NULL, 'rina.avila1296@seait.edu.ph', '0917-486-1286', 'active', 1, '2026-10-22 09:12:53'),
(300, 'student', 'Rose S. Belmonte', 'rose.belmonte1297', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01297', 1, 'CWTS', '2nd Year', 8, NULL, 'rose.belmonte1297@seait.edu.ph', '0917-487-1287', 'active', 1, '2026-10-22 09:12:53'),
(301, 'student', 'Sandra Jason A. Bustos', 'sandra.bustos1298', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01298', 1, 'CWTS', '1st Year', 8, NULL, 'sandra.bustos1298@seait.edu.ph', '0917-488-1288', 'active', 1, '2026-10-22 09:12:53'),
(302, 'student', 'Sherwin D. Carpio', 'sherwin.carpio1299', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01299', 1, 'CWTS', '1st Year', 8, NULL, 'sherwin.carpio1299@seait.edu.ph', '0917-489-1289', 'active', 1, '2026-10-22 09:12:53'),
(303, 'student', 'Tanya G. Cordero', 'tanya.cordero1300', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01300', 1, 'CWTS', '1st Year', 8, NULL, 'tanya.cordero1300@seait.edu.ph', '0917-490-1290', 'active', 1, '2026-10-22 09:12:53'),
(304, 'student', 'Valerie Kyle M. David', 'valerie.david1301', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01301', 1, 'CWTS', '2nd Year', 8, NULL, 'valerie.david1301@seait.edu.ph', '0917-491-1291', 'active', 1, '2026-10-22 09:12:53'),
(305, 'student', 'Xavier R. Delgado', 'xavier.delgado1302', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01302', 1, 'CWTS', '1st Year', 8, NULL, 'xavier.delgado1302@seait.edu.ph', '0917-492-1292', 'active', 1, '2026-10-22 09:12:53'),
(306, 'student', 'Althea V. Ebdane', 'althea.ebdane1303', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01303', 1, 'CWTS', '1st Year', 8, NULL, 'althea.ebdane1303@seait.edu.ph', '0917-493-1293', 'active', 1, '2026-10-22 09:12:53'),
(307, 'student', 'Ashley Noel C. Eusebio', 'ashley.eusebio1304', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01304', 1, 'CWTS', '1st Year', 8, NULL, 'ashley.eusebio1304@seait.edu.ph', '0917-494-1294', 'active', 1, '2026-10-22 09:12:53'),
(308, 'student', 'Carlo F. Francisco', 'carlo.francisco1305', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01305', 1, 'CWTS', '2nd Year', 8, NULL, 'carlo.francisco1305@seait.edu.ph', '0917-495-1295', 'active', 1, '2026-10-22 09:12:53'),
(309, 'student', 'Clarissa L. Gomez', 'clarissa.gomez1306', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01306', 1, 'CWTS', '1st Year', 8, NULL, 'clarissa.gomez1306@seait.edu.ph', '0917-496-1296', 'active', 1, '2026-10-22 09:12:53'),
(310, 'student', 'Dennis Sharmaine P. Ignacio', 'dennis.ignacio1307', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01307', 1, 'CWTS', '1st Year', 8, NULL, 'dennis.ignacio1307@seait.edu.ph', '0917-497-1297', 'active', 1, '2026-10-22 09:12:53'),
(311, 'student', 'Erick T. Jose', 'erick.jose1308', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01308', 1, 'CWTS', '1st Year', 8, NULL, 'erick.jose1308@seait.edu.ph', '0917-498-1298', 'active', 1, '2026-10-22 09:12:53'),
(312, 'student', 'Gian B. Lim', 'gian.lim1309', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01309', 1, 'CWTS', '2nd Year', 8, NULL, 'gian.lim1309@seait.edu.ph', '0917-499-1299', 'active', 1, '2026-10-22 09:12:53'),
(313, 'student', 'Irish Benedict E. Macaraeg', 'irish.macaraeg1310', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01310', 1, 'CWTS', '1st Year', 8, NULL, 'irish.macaraeg1310@seait.edu.ph', '0917-500-1300', 'active', 1, '2026-10-22 09:12:53'),
(314, 'student', 'Janelle H. Maramot', 'janelle.maramot1311', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01311', 1, 'CWTS', '1st Year', 8, NULL, 'janelle.maramot1311@seait.edu.ph', '0917-501-1301', 'active', 1, '2026-10-22 09:12:53'),
(315, 'student', 'Jeff N. Mercado', 'jeff.mercado1312', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01312', 1, 'CWTS', '1st Year', 8, NULL, 'jeff.mercado1312@seait.edu.ph', '0917-502-1302', 'active', 1, '2026-10-22 09:12:53'),
(316, 'student', 'John Ian S. Nieto', 'john.nieto1313', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01313', 1, 'CWTS', '2nd Year', 8, NULL, 'john.nieto1313@seait.edu.ph', '0917-503-1303', 'active', 1, '2026-10-22 09:12:53'),
(317, 'student', 'Juan A. Padilla', 'juan.padilla1314', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01314', 1, 'CWTS', '1st Year', 8, NULL, 'juan.padilla1314@seait.edu.ph', '0917-504-1304', 'active', 1, '2026-10-22 09:12:53'),
(318, 'student', 'Kate D. Pascua', 'kate.pascua1315', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01315', 1, 'CWTS', '1st Year', 8, NULL, 'kate.pascua1315@seait.edu.ph', '0917-505-1305', 'active', 1, '2026-10-22 09:12:53'),
(319, 'student', 'Kim Keith G. Ponce', 'kim.ponce1316', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01316', 1, 'CWTS', '1st Year', 8, NULL, 'kim.ponce1316@seait.edu.ph', '0917-506-1306', 'active', 1, '2026-10-22 09:12:53'),
(320, 'student', 'Kyla M. Resurreccion', 'kyla.resurreccion1317', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01317', 1, 'CWTS', '2nd Year', 8, NULL, 'kyla.resurreccion1317@seait.edu.ph', '0917-507-1307', 'active', 1, '2026-10-22 09:12:53'),
(321, 'student', 'Lianne R. Rosario', 'lianne.rosario1318', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01318', 1, 'CWTS', '1st Year', 8, NULL, 'lianne.rosario1318@seait.edu.ph', '0917-508-1308', 'active', 1, '2026-10-22 09:12:53'),
(322, 'student', 'Marco Michelle V. San Jose', 'marco.sanjose1319', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01319', 1, 'CWTS', '1st Year', 8, NULL, 'marco.sanjose1319@seait.edu.ph', '0917-509-1309', 'active', 1, '2026-10-22 09:12:53'),
(323, 'student', 'Marvin C. Sevilla', 'marvin.sevilla1320', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01320', 1, 'CWTS', '1st Year', 8, NULL, 'marvin.sevilla1320@seait.edu.ph', '0917-510-1310', 'active', 1, '2026-10-22 09:12:53'),
(324, 'student', 'Michelle F. Sumulong', 'michelle.sumulong1321', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01321', 1, 'CWTS', '2nd Year', 9, NULL, 'michelle.sumulong1321@seait.edu.ph', '0917-511-1311', 'active', 1, '2026-10-22 09:12:53'),
(325, 'student', 'Neil Roxanne L. Tolentino', 'neil.tolentino1322', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01322', 1, 'CWTS', '1st Year', 9, NULL, 'neil.tolentino1322@seait.edu.ph', '0917-512-1312', 'active', 1, '2026-10-22 09:12:53'),
(326, 'student', 'Paula P. Valenzuela', 'paula.valenzuela1323', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01323', 1, 'CWTS', '1st Year', 9, NULL, 'paula.valenzuela1323@seait.edu.ph', '0917-513-1313', 'active', 1, '2026-10-22 09:12:53'),
(327, 'student', 'Rafael T. Villamor', 'rafael.villamor1324', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01324', 1, 'CWTS', '1st Year', 9, NULL, 'rafael.villamor1324@seait.edu.ph', '0917-514-1314', 'active', 1, '2026-10-22 09:12:53'),
(328, 'student', 'Richard Adrian B. Yulo', 'richard.yulo1325', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01325', 1, 'CWTS', '2nd Year', 9, NULL, 'richard.yulo1325@seait.edu.ph', '0917-515-1315', 'active', 1, '2026-10-22 09:12:53'),
(329, 'student', 'Ronald E. Alba', 'ronald.alba1326', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01326', 1, 'CWTS', '1st Year', 9, NULL, 'ronald.alba1326@seait.edu.ph', '0917-516-1316', 'active', 1, '2026-10-22 09:12:53'),
(330, 'student', 'Samantha H. Aragon', 'samantha.aragon1327', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01327', 1, 'CWTS', '1st Year', 9, NULL, 'samantha.aragon1327@seait.edu.ph', '0917-517-1317', 'active', 1, '2026-10-22 09:12:53'),
(331, 'student', 'Sharmaine Francis N. Baldo', 'sharmaine.baldo1328', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01328', 1, 'CWTS', '1st Year', 9, NULL, 'sharmaine.baldo1328@seait.edu.ph', '0917-518-1318', 'active', 1, '2026-10-22 09:12:53'),
(332, 'student', 'Steven S. Bernardo', 'steven.bernardo1329', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01329', 1, 'CWTS', '2nd Year', 9, NULL, 'steven.bernardo1329@seait.edu.ph', '0917-519-1319', 'active', 1, '2026-10-22 09:12:53'),
(333, 'student', 'Tristan A. Camacho', 'tristan.camacho1330', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01330', 1, 'CWTS', '1st Year', 9, NULL, 'tristan.camacho1330@seait.edu.ph', '0917-520-1320', 'active', 1, '2026-10-22 09:12:53'),
(334, 'student', 'Wendy Juan D. Cervantes', 'wendy.cervantes1331', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01331', 1, 'CWTS', '1st Year', 9, NULL, 'wendy.cervantes1331@seait.edu.ph', '0917-521-1321', 'active', 1, '2026-10-22 09:12:53'),
(335, 'student', 'Zoe G. Cuenco', 'zoe.cuenco1332', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01332', 1, 'CWTS', '1st Year', 9, NULL, 'zoe.cuenco1332@seait.edu.ph', '0917-522-1322', 'active', 1, '2026-10-22 09:12:53'),
(336, 'student', 'Anna M. De Leon', 'anna.deleon1333', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01333', 1, 'CWTS', '2nd Year', 9, NULL, 'anna.deleon1333@seait.edu.ph', '0917-523-1323', 'active', 1, '2026-10-22 09:12:53'),
(337, 'student', 'Camille Marie R. Domingo', 'camille.domingo1334', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01334', 1, 'CWTS', '1st Year', 9, NULL, 'camille.domingo1334@seait.edu.ph', '0917-524-1324', 'active', 1, '2026-10-22 09:12:53'),
(338, 'student', 'Christine V. Espino', 'christine.espino1335', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01335', 1, 'CWTS', '1st Year', 9, NULL, 'christine.espino1335@seait.edu.ph', '0917-525-1325', 'active', 1, '2026-10-22 09:12:53'),
(339, 'student', 'Dave C. Feliciano', 'dave.feliciano1336', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01336', 1, 'CWTS', '1st Year', 9, NULL, 'dave.feliciano1336@seait.edu.ph', '0917-526-1326', 'active', 1, '2026-10-22 09:12:53'),
(340, 'student', 'Emmanuel Rico F. Gallardo', 'emmanuel.gallardo1337', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01337', 1, 'CWTS', '2nd Year', 9, NULL, 'emmanuel.gallardo1337@seait.edu.ph', '0917-527-1327', 'active', 1, '2026-10-22 09:12:53'),
(341, 'student', 'Gabrielle L. Gutierrez', 'gabrielle.gutierrez1338', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01338', 1, 'CWTS', '1st Year', 9, NULL, 'gabrielle.gutierrez1338@seait.edu.ph', '0917-528-1328', 'active', 1, '2026-10-22 09:12:53'),
(342, 'student', 'Hazel P. Isidro', 'hazel.isidro1339', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01339', 1, 'CWTS', '1st Year', 9, NULL, 'hazel.isidro1339@seait.edu.ph', '0917-529-1329', 'active', 1, '2026-10-22 09:12:53'),
(343, 'student', 'Jamaica Victor T. Lajara', 'jamaica.lajara1340', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01340', 1, 'CWTS', '1st Year', 9, NULL, 'jamaica.lajara1340@seait.edu.ph', '0917-530-1330', 'active', 1, '2026-10-22 09:12:53'),
(344, 'student', 'Jean B. Lozada', 'jean.lozada1341', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01341', 1, 'CWTS', '2nd Year', 9, NULL, 'jean.lozada1341@seait.edu.ph', '0917-531-1331', 'active', 1, '2026-10-22 09:12:53'),
(345, 'student', 'Joan E. Manahan', 'joan.manahan1342', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01342', 1, 'CWTS', '1st Year', 9, NULL, 'joan.manahan1342@seait.edu.ph', '0917-532-1332', 'active', 1, '2026-10-22 09:12:53'),
(346, 'student', 'Jovelyn Dennis H. Marquez', 'jovelyn.marquez1343', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01343', 1, 'CWTS', '1st Year', 9, NULL, 'jovelyn.marquez1343@seait.edu.ph', '0917-533-1333', 'active', 1, '2026-10-22 09:12:53'),
(347, 'student', 'Karl N. Morales', 'karl.morales1344', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01344', 1, 'CWTS', '1st Year', 9, NULL, 'karl.morales1344@seait.edu.ph', '0917-534-1334', 'active', 1, '2026-10-22 09:12:53'),
(348, 'student', 'Kent S. Oliveros', 'kent.oliveros1345', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01345', 1, 'CWTS', '2nd Year', 9, NULL, 'kent.oliveros1345@seait.edu.ph', '0917-535-1335', 'active', 1, '2026-10-22 09:12:53'),
(349, 'student', 'Kurt Jillian A. Panganiban', 'kurt.panganiban1346', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01346', 1, 'CWTS', '1st Year', 9, NULL, 'kurt.panganiban1346@seait.edu.ph', '0917-536-1336', 'active', 1, '2026-10-22 09:12:53'),
(350, 'student', 'Leo D. Pelaez', 'leo.pelaez1347', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01347', 1, 'CWTS', '1st Year', 9, NULL, 'leo.pelaez1347@seait.edu.ph', '0917-537-1337', 'active', 1, '2026-10-22 09:12:53'),
(351, 'student', 'Lyka G. Quinto', 'lyka.quinto1348', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01348', 1, 'CWTS', '1st Year', 9, NULL, 'lyka.quinto1348@seait.edu.ph', '0917-538-1338', 'active', 1, '2026-10-22 09:12:53'),
(352, 'student', 'Marjorie Liezel M. Roces', 'marjorie.roces1349', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01349', 1, 'CWTS', '2nd Year', 9, NULL, 'marjorie.roces1349@seait.edu.ph', '0917-539-1339', 'active', 1, '2026-10-22 09:12:53'),
(353, 'student', 'Mica R. Salgado', 'mica.salgado1350', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01350', 1, 'CWTS', '1st Year', 9, NULL, 'mica.salgado1350@seait.edu.ph', '0917-540-1340', 'active', 1, '2026-10-22 09:12:53'),
(354, 'student', 'Nathan V. Sandoval', 'nathan.sandoval1351', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01351', 1, 'CWTS', '1st Year', 9, NULL, 'nathan.sandoval1351@seait.edu.ph', '0917-541-1341', 'active', 1, '2026-10-22 09:12:53'),
(355, 'student', 'Patrick Princess C. Singson', 'patrick.singson1352', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01352', 1, 'CWTS', '1st Year', 9, NULL, 'patrick.singson1352@seait.edu.ph', '0917-542-1342', 'active', 1, '2026-10-22 09:12:53'),
(356, 'student', 'Princess F. Tan', 'princess.tan1353', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01353', 1, 'CWTS', '2nd Year', 9, NULL, 'princess.tan1353@seait.edu.ph', '0917-543-1343', 'active', 1, '2026-10-22 09:12:53'),
(357, 'student', 'Rhea L. Tuazon', 'rhea.tuazon1354', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01354', 1, 'CWTS', '1st Year', 9, NULL, 'rhea.tuazon1354@seait.edu.ph', '0917-544-1344', 'active', 1, '2026-10-22 09:12:53'),
(358, 'student', 'Roland Tanya P. Velasco', 'roland.velasco1355', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01355', 1, 'CWTS', '1st Year', 9, NULL, 'roland.velasco1355@seait.edu.ph', '0917-545-1345', 'active', 1, '2026-10-22 09:12:53'),
(359, 'student', 'Ryan T. Villasenor', 'ryan.villasenor1356', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01356', 1, 'CWTS', '1st Year', 9, NULL, 'ryan.villasenor1356@seait.edu.ph', '0917-546-1346', 'active', 1, '2026-10-22 09:12:53'),
(360, 'student', 'Shane B. Abad', 'shane.abad1357', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01357', 1, 'CWTS', '2nd Year', 9, NULL, 'shane.abad1357@seait.edu.ph', '0917-547-1347', 'active', 1, '2026-10-22 09:12:53'),
(361, 'student', 'Stephanie Christian E. Alonzo', 'stephanie.alonzo1358', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01358', 1, 'CWTS', '1st Year', 9, NULL, 'stephanie.alonzo1358@seait.edu.ph', '0917-548-1348', 'active', 1, '2026-10-22 09:12:53'),
(362, 'student', 'Timothy H. Atienza', 'timothy.atienza1359', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01359', 1, 'CWTS', '1st Year', 9, NULL, 'timothy.atienza1359@seait.edu.ph', '0917-549-1349', 'active', 1, '2026-10-22 09:12:53'),
(363, 'student', 'Victor N. Baylon', 'victor.baylon1360', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01360', 1, 'CWTS', '1st Year', 9, NULL, 'victor.baylon1360@seait.edu.ph', '0917-550-1350', 'active', 1, '2026-10-22 09:12:53'),
(364, 'student', 'Zachary Jasmine S. Buenaventura', 'zachary.buenaventura1361', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01361', 2, 'ROTC', '2nd Year', 10, NULL, 'zachary.buenaventura1361@seait.edu.ph', '0917-551-1351', 'active', 1, '2026-10-22 09:12:53'),
(365, 'student', 'Angela A. Carlos', 'angela.carlos1362', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01362', 2, 'ROTC', '1st Year', 10, NULL, 'angela.carlos1362@seait.edu.ph', '0917-552-1352', 'active', 1, '2026-10-22 09:12:53'),
(366, 'student', 'Bianca D. Constantino', 'bianca.constantino1363', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01363', 2, 'ROTC', '1st Year', 10, NULL, 'bianca.constantino1363@seait.edu.ph', '0917-553-1353', 'active', 1, '2026-10-22 09:12:53'),
(367, 'student', 'Charlene Kurt G. Datu', 'charlene.datu1364', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01364', 2, 'ROTC', '1st Year', 10, NULL, 'charlene.datu1364@seait.edu.ph', '0917-554-1354', 'active', 1, '2026-10-22 09:12:53'),
(368, 'student', 'Darlene M. Dela Rosa', 'darlene.delarosa1365', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01365', 2, 'ROTC', '2nd Year', 10, NULL, 'darlene.delarosa1365@seait.edu.ph', '0917-555-1355', 'active', 1, '2026-10-22 09:12:53'),
(369, 'student', 'Elijah R. Duran', 'elijah.duran1366', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01366', 2, 'ROTC', '1st Year', 10, NULL, 'elijah.duran1366@seait.edu.ph', '0917-556-1356', 'active', 1, '2026-10-22 09:12:53'),
(370, 'student', 'Francis Nikki V. Estrella', 'francis.estrella1367', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01367', 2, 'ROTC', '1st Year', 10, NULL, 'francis.estrella1367@seait.edu.ph', '0917-557-1357', 'active', 1, '2026-10-22 09:12:53'),
(371, 'student', 'Hannah C. Fonseca', 'hannah.fonseca1368', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01368', 2, 'ROTC', '1st Year', 10, NULL, 'hannah.fonseca1368@seait.edu.ph', '0917-558-1358', 'active', 1, '2026-10-22 09:12:53'),
(372, 'student', 'Jacob F. Geronimo', 'jacob.geronimo1369', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01369', 2, 'ROTC', '2nd Year', 10, NULL, 'jacob.geronimo1369@seait.edu.ph', '0917-559-1359', 'active', 1, '2026-10-22 09:12:53'),
(373, 'student', 'Jasper Shania L. Ibanez', 'jasper.ibanez1370', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01370', 2, 'ROTC', '1st Year', 10, NULL, 'jasper.ibanez1370@seait.edu.ph', '0917-560-1360', 'active', 1, '2026-10-22 09:12:53'),
(374, 'student', 'Jessica P. Jocson', 'jessica.jocson1371', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01371', 2, 'ROTC', '1st Year', 10, NULL, 'jessica.jocson1371@seait.edu.ph', '0917-561-1361', 'active', 1, '2026-10-22 09:12:53'),
(375, 'student', 'Joseph T. Legaspi', 'joseph.legaspi1372', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01372', 2, 'ROTC', '1st Year', 10, NULL, 'joseph.legaspi1372@seait.edu.ph', '0917-562-1362', 'active', 1, '2026-10-22 09:12:53'),
(376, 'student', 'Justine Beatrice B. Macapagal', 'justine.macapagal1373', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01373', 2, 'ROTC', '2nd Year', 10, NULL, 'justine.macapagal1373@seait.edu.ph', '0917-563-1363', 'active', 1, '2026-10-22 09:12:53'),
(377, 'student', 'Keith E. Manuel', 'keith.manuel1374', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01374', 2, 'ROTC', '1st Year', 10, NULL, 'keith.manuel1374@seait.edu.ph', '0917-564-1364', 'active', 1, '2026-10-22 09:12:53'),
(378, 'student', 'Kristian H. Mendoza', 'kristian.mendoza1375', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01375', 2, 'ROTC', '1st Year', 10, NULL, 'kristian.mendoza1375@seait.edu.ph', '0917-565-1365', 'active', 1, '2026-10-22 09:12:53'),
(379, 'student', 'Lawrence Hazel N. Nicolas', 'lawrence.nicolas1376', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01376', 2, 'ROTC', '1st Year', 10, NULL, 'lawrence.nicolas1376@seait.edu.ph', '0917-566-1366', 'active', 1, '2026-10-22 09:12:53'),
(380, 'student', 'Louise S. Ortiz', 'louise.ortiz1377', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01377', 2, 'ROTC', '2nd Year', 10, NULL, 'louise.ortiz1377@seait.edu.ph', '0917-567-1367', 'active', 1, '2026-10-22 09:12:53'),
(381, 'student', 'Maricar A. Paredes', 'maricar.paredes1378', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01378', 2, 'ROTC', '1st Year', 10, NULL, 'maricar.paredes1378@seait.edu.ph', '0917-568-1368', 'active', 1, '2026-10-22 09:12:53'),
(382, 'student', 'Maureen Kayla D. Policarpio', 'maureen.policarpio1379', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01379', 2, 'ROTC', '1st Year', 10, NULL, 'maureen.policarpio1379@seait.edu.ph', '0917-569-1369', 'active', 1, '2026-10-22 09:12:53'),
(383, 'student', 'Monica G. Regala', 'monica.regala1380', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01380', 2, 'ROTC', '1st Year', 10, NULL, 'monica.regala1380@seait.edu.ph', '0917-570-1370', 'active', 1, '2026-10-22 09:12:53'),
(384, 'student', 'Noel M. Rosales', 'noel.rosales1381', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01381', 2, 'ROTC', '2nd Year', 10, NULL, 'noel.rosales1381@seait.edu.ph', '0917-571-1371', 'active', 1, '2026-10-22 09:12:53'),
(385, 'student', 'Philip Michael R. San Diego', 'philip.sandiego1382', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01382', 2, 'ROTC', '1st Year', 10, NULL, 'philip.sandiego1382@seait.edu.ph', '0917-572-1372', 'active', 1, '2026-10-22 09:12:53');
INSERT INTO `users` (`id`, `role`, `full_name`, `username`, `password_hash`, `student_id_number`, `course_id`, `component`, `year_level`, `block_id`, `avatar_url`, `email`, `phone`, `status`, `must_change_password`, `created_at`) VALUES
(386, 'student', 'Renz V. Serrano', 'renz.serrano1383', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01383', 2, 'ROTC', '1st Year', 10, NULL, 'renz.serrano1383@seait.edu.ph', '0917-573-1373', 'active', 1, '2026-10-22 09:12:53'),
(387, 'student', 'Robyn C. Suarez', 'robyn.suarez1384', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01384', 2, 'ROTC', '1st Year', 10, NULL, 'robyn.suarez1384@seait.edu.ph', '0917-574-1374', 'active', 1, '2026-10-22 09:12:53'),
(388, 'student', 'Rowena Rowena F. Tiu', 'rowena.tiu1385', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01385', 2, 'ROTC', '2nd Year', 10, NULL, 'rowena.tiu1385@seait.edu.ph', '0917-575-1375', 'active', 1, '2026-10-22 09:12:53'),
(389, 'student', 'Sarah L. Valencia', 'sarah.valencia1386', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01386', 2, 'ROTC', '1st Year', 10, NULL, 'sarah.valencia1386@seait.edu.ph', '0917-576-1376', 'active', 1, '2026-10-22 09:12:53'),
(390, 'student', 'Sofia P. Villafuerte', 'sofia.villafuerte1387', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01387', 2, 'ROTC', '1st Year', 10, NULL, 'sofia.villafuerte1387@seait.edu.ph', '0917-577-1377', 'active', 1, '2026-10-22 09:12:53'),
(391, 'student', 'Terence Zoe T. Yap', 'terence.yap1388', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01388', 2, 'ROTC', '1st Year', 10, NULL, 'terence.yap1388@seait.edu.ph', '0917-578-1378', 'active', 1, '2026-10-22 09:12:53'),
(392, 'student', 'Vanessa B. Aguilar', 'vanessa.aguilar1389', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01389', 2, 'ROTC', '2nd Year', 10, NULL, 'vanessa.aguilar1389@seait.edu.ph', '0917-579-1379', 'active', 1, '2026-10-22 09:12:53'),
(393, 'student', 'Yasmine E. Aquino', 'yasmine.aquino1390', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01390', 2, 'ROTC', '1st Year', 10, NULL, 'yasmine.aquino1390@seait.edu.ph', '0917-580-1380', 'active', 1, '2026-10-22 09:12:53'),
(394, 'student', 'Alyssa Faith H. Balagtas', 'alyssa.balagtas1391', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01391', 2, 'ROTC', '1st Year', 10, NULL, 'alyssa.balagtas1391@seait.edu.ph', '0917-581-1381', 'active', 1, '2026-10-22 09:12:53'),
(395, 'student', 'Beatrice N. Bernal', 'beatrice.bernal1392', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01392', 2, 'ROTC', '1st Year', 10, NULL, 'beatrice.bernal1392@seait.edu.ph', '0917-582-1382', 'active', 1, '2026-10-22 09:12:53'),
(396, 'student', 'Cathleen S. Calma', 'cathleen.calma1393', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01393', 2, 'ROTC', '2nd Year', 10, NULL, 'cathleen.calma1393@seait.edu.ph', '0917-583-1383', 'active', 1, '2026-10-22 09:12:53'),
(397, 'student', 'Danica Joyce A. Cayetano', 'danica.cayetano1394', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01394', 2, 'ROTC', '1st Year', 10, NULL, 'danica.cayetano1394@seait.edu.ph', '0917-584-1384', 'active', 1, '2026-10-22 09:12:53'),
(398, 'student', 'Diana D. Cruz', 'diana.cruz1395', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01395', 2, 'ROTC', '1st Year', 10, NULL, 'diana.cruz1395@seait.edu.ph', '0917-585-1385', 'active', 1, '2026-10-22 09:12:53'),
(399, 'student', 'Eunice G. De Jesus', 'eunice.dejesus1396', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01396', 2, 'ROTC', '1st Year', 10, NULL, 'eunice.dejesus1396@seait.edu.ph', '0917-586-1386', 'active', 1, '2026-10-22 09:12:53'),
(400, 'student', 'Giselle Maricar M. Dizon', 'giselle.dizon1397', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01397', 2, 'ROTC', '2nd Year', 10, NULL, 'giselle.dizon1397@seait.edu.ph', '0917-587-1387', 'active', 1, '2026-10-22 09:12:53'),
(401, 'student', 'Isaac R. Espina', 'isaac.espina1398', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01398', 2, 'ROTC', '1st Year', 10, NULL, 'isaac.espina1398@seait.edu.ph', '0917-588-1388', 'active', 1, '2026-10-22 09:12:53'),
(402, 'student', 'Jasmine V. Farinas', 'jasmine.farinas1399', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01399', 2, 'ROTC', '1st Year', 10, NULL, 'jasmine.farinas1399@seait.edu.ph', '0917-589-1389', 'active', 1, '2026-10-22 09:12:53'),
(403, 'student', 'Jericho Richard C. Galang', 'jericho.galang1400', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01400', 2, 'ROTC', '1st Year', 10, NULL, 'jericho.galang1400@seait.edu.ph', '0917-590-1390', 'active', 1, '2026-10-22 09:12:53'),
(404, 'student', 'Jonathan F. Guevarra', 'jonathan.guevarra1401', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01401', 3, 'LTS', '2nd Year', 11, NULL, 'jonathan.guevarra1401@seait.edu.ph', '0917-591-1391', 'active', 1, '2026-10-22 09:12:53'),
(405, 'student', 'Julia L. Inocencio', 'julia.inocencio1402', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01402', 3, 'LTS', '1st Year', 11, NULL, 'julia.inocencio1402@seait.edu.ph', '0917-592-1392', 'active', 1, '2026-10-22 09:12:53'),
(406, 'student', 'Katrina Veronica P. Lagman', 'katrina.lagman1403', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01403', 3, 'LTS', '1st Year', 11, NULL, 'katrina.lagman1403@seait.edu.ph', '0917-593-1393', 'active', 1, '2026-10-22 09:12:53'),
(407, 'student', 'Kimberly T. Lorenzo', 'kimberly.lorenzo1404', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01404', 3, 'LTS', '1st Year', 11, NULL, 'kimberly.lorenzo1404@seait.edu.ph', '0917-594-1394', 'active', 1, '2026-10-22 09:12:53'),
(408, 'student', 'Lance B. Malvar', 'lance.malvar1405', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01405', 3, 'LTS', '2nd Year', 11, NULL, 'lance.malvar1405@seait.edu.ph', '0917-595-1395', 'active', 1, '2026-10-22 09:12:53'),
(409, 'student', 'Liezel Denise E. Mariano', 'liezel.mariano1406', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01406', 3, 'LTS', '1st Year', 11, NULL, 'liezel.mariano1406@seait.edu.ph', '0917-596-1396', 'active', 1, '2026-10-22 09:12:53'),
(410, 'student', 'Marcus H. Monzon', 'marcus.monzon1407', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01407', 3, 'LTS', '1st Year', 11, NULL, 'marcus.monzon1407@seait.edu.ph', '0917-597-1397', 'active', 1, '2026-10-22 09:12:53'),
(411, 'student', 'Mary N. Oliva', 'mary.oliva1408', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01408', 3, 'LTS', '1st Year', 11, NULL, 'mary.oliva1408@seait.edu.ph', '0917-598-1398', 'active', 1, '2026-10-22 09:12:53'),
(412, 'student', 'Miguel Jessica S. Pangan', 'miguel.pangan1409', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01409', 3, 'LTS', '2nd Year', 11, NULL, 'miguel.pangan1409@seait.edu.ph', '0917-599-1399', 'active', 1, '2026-10-22 09:12:53'),
(413, 'student', 'Nicole A. Pecson', 'nicole.pecson1410', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01410', 3, 'LTS', '1st Year', 11, NULL, 'nicole.pecson1410@seait.edu.ph', '0917-600-1400', 'active', 1, '2026-10-22 09:12:53'),
(414, 'student', 'Pauline D. Quijano', 'pauline.quijano1411', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01411', 3, 'LTS', '1st Year', 11, NULL, 'pauline.quijano1411@seait.edu.ph', '0917-601-1401', 'active', 1, '2026-10-22 09:12:53'),
(415, 'student', 'Ralph Lianne G. Robles', 'ralph.robles1412', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01412', 3, 'LTS', '1st Year', 11, NULL, 'ralph.robles1412@seait.edu.ph', '0917-602-1402', 'active', 1, '2026-10-22 09:12:53'),
(416, 'student', 'Rico M. Salcedo', 'rico.salcedo1413', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01413', 3, 'LTS', '2nd Year', 11, NULL, 'rico.salcedo1413@seait.edu.ph', '0917-603-1403', 'active', 1, '2026-10-22 09:12:53'),
(417, 'student', 'Roselyn R. Sanchez', 'roselyn.sanchez1414', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01414', 3, 'LTS', '1st Year', 11, NULL, 'roselyn.sanchez1414@seait.edu.ph', '0917-604-1404', 'active', 1, '2026-10-22 09:12:53'),
(418, 'student', 'Samuel Precious V. Simbulan', 'samuel.simbulan1415', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01415', 3, 'LTS', '1st Year', 11, NULL, 'samuel.simbulan1415@seait.edu.ph', '0917-605-1405', 'active', 1, '2026-10-22 09:12:53'),
(419, 'student', 'Sheila C. Tamayo', 'sheila.tamayo1416', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01416', 3, 'LTS', '1st Year', 11, NULL, 'sheila.tamayo1416@seait.edu.ph', '0917-606-1406', 'active', 1, '2026-10-22 09:12:53'),
(420, 'student', 'Sunshine F. Trinidad', 'sunshine.trinidad1417', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01417', 3, 'LTS', '2nd Year', 11, NULL, 'sunshine.trinidad1417@seait.edu.ph', '0917-607-1407', 'active', 1, '2026-10-22 09:12:53'),
(421, 'student', 'Troy Sunshine L. Vega', 'troy.vega1418', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01418', 3, 'LTS', '1st Year', 11, NULL, 'troy.vega1418@seait.edu.ph', '0917-608-1408', 'active', 1, '2026-10-22 09:12:53'),
(422, 'student', 'William P. Villarin', 'william.villarin1419', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01419', 3, 'LTS', '1st Year', 11, NULL, 'william.villarin1419@seait.edu.ph', '0917-609-1409', 'active', 1, '2026-10-22 09:12:53'),
(423, 'student', 'Adrian T. Zulueta', 'adrian.zulueta1420', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01420', 3, 'LTS', '1st Year', 11, NULL, 'adrian.zulueta1420@seait.edu.ph', '0917-610-1410', 'active', 1, '2026-10-22 09:12:53'),
(424, 'student', 'Anthony Charlene B. Almazan', 'anthony.almazan1421', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01421', 3, 'LTS', '2nd Year', 11, NULL, 'anthony.almazan1421@seait.edu.ph', '0917-611-1411', 'active', 1, '2026-10-22 09:12:53'),
(425, 'student', 'Carissa E. Asuncion', 'carissa.asuncion1422', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01422', 3, 'LTS', '1st Year', 11, NULL, 'carissa.asuncion1422@seait.edu.ph', '0917-612-1412', 'active', 1, '2026-10-22 09:12:53'),
(426, 'student', 'Clarence H. Bautista', 'clarence.bautista1423', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01423', 3, 'LTS', '1st Year', 11, NULL, 'clarence.bautista1423@seait.edu.ph', '0917-613-1413', 'active', 1, '2026-10-22 09:12:53'),
(427, 'student', 'Denise Janelle N. Briones', 'denise.briones1424', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01424', 3, 'LTS', '1st Year', 11, NULL, 'denise.briones1424@seait.edu.ph', '0917-614-1414', 'active', 1, '2026-10-22 09:12:53'),
(428, 'student', 'Erica S. Carandang', 'erica.carandang1425', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01425', 3, 'LTS', '2nd Year', 11, NULL, 'erica.carandang1425@seait.edu.ph', '0917-615-1415', 'active', 1, '2026-10-22 09:12:53'),
(429, 'student', 'Genesis A. Concepcion', 'genesis.concepcion1426', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01426', 3, 'LTS', '1st Year', 11, NULL, 'genesis.concepcion1426@seait.edu.ph', '0917-616-1416', 'active', 1, '2026-10-22 09:12:53'),
(430, 'student', 'Ian Kristine D. Dalisay', 'ian.dalisay1427', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01427', 3, 'LTS', '1st Year', 11, NULL, 'ian.dalisay1427@seait.edu.ph', '0917-617-1417', 'active', 1, '2026-10-22 09:12:53'),
(431, 'student', 'James G. Dela Pena', 'james.delapena1428', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01428', 3, 'LTS', '1st Year', 11, NULL, 'james.delapena1428@seait.edu.ph', '0917-618-1418', 'active', 1, '2026-10-22 09:12:53'),
(432, 'student', 'Jeanne M. Dumlao', 'jeanne.dumlao1429', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01429', 3, 'LTS', '2nd Year', 11, NULL, 'jeanne.dumlao1429@seait.edu.ph', '0917-619-1419', 'active', 1, '2026-10-22 09:12:53'),
(433, 'student', 'Joaquin Nicole R. Estrada', 'joaquin.estrada1430', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01430', 3, 'LTS', '1st Year', 11, NULL, 'joaquin.estrada1430@seait.edu.ph', '0917-620-1420', 'active', 1, '2026-10-22 09:12:53'),
(434, 'student', 'Joyce V. Flores', 'joyce.flores1431', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01431', 3, 'LTS', '1st Year', 11, NULL, 'joyce.flores1431@seait.edu.ph', '0917-621-1421', 'active', 1, '2026-10-22 09:12:53'),
(435, 'student', 'Karylle C. Gatchalian', 'karylle.gatchalian1432', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01432', 3, 'LTS', '1st Year', 11, NULL, 'karylle.gatchalian1432@seait.edu.ph', '0917-622-1422', 'active', 1, '2026-10-22 09:12:53'),
(436, 'student', 'Kevin Shane F. Hilario', 'kevin.hilario1433', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01433', 3, 'LTS', '2nd Year', 11, NULL, 'kevin.hilario1433@seait.edu.ph', '0917-623-1423', 'active', 1, '2026-10-22 09:12:53'),
(437, 'student', 'Kyle L. Joaquin', 'kyle.joaquin1434', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01434', 3, 'LTS', '1st Year', 11, NULL, 'kyle.joaquin1434@seait.edu.ph', '0917-624-1424', 'active', 1, '2026-10-22 09:12:53'),
(438, 'student', 'Lester P. Ledesma', 'lester.ledesma1435', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01435', 3, 'LTS', '1st Year', 11, NULL, 'lester.ledesma1435@seait.edu.ph', '0917-625-1425', 'active', 1, '2026-10-22 09:12:53'),
(439, 'student', 'Mae Ashley T. Mabini', 'mae.mabini1436', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01436', 3, 'LTS', '1st Year', 11, NULL, 'mae.mabini1436@seait.edu.ph', '0917-626-1426', 'active', 1, '2026-10-22 09:12:53'),
(440, 'student', 'Mark B. Manlapaz', 'mark.manlapaz1437', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01437', 3, 'LTS', '2nd Year', 11, NULL, 'mark.manlapaz1437@seait.edu.ph', '0917-627-1427', 'active', 1, '2026-10-22 09:12:53'),
(441, 'student', 'Michael E. Medrano', 'michael.medrano1438', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01438', 3, 'LTS', '1st Year', 11, NULL, 'michael.medrano1438@seait.edu.ph', '0917-628-1428', 'active', 1, '2026-10-22 09:12:53'),
(442, 'student', 'Nathaniel Harold H. Nepomuceno', 'nathaniel.nepomuceno1439', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01439', 3, 'LTS', '1st Year', 11, NULL, 'nathaniel.nepomuceno1439@seait.edu.ph', '0917-629-1429', 'active', 1, '2026-10-22 09:12:53'),
(443, 'student', 'Paul N. Ortega', 'paul.ortega1440', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01440', 3, 'LTS', '1st Year', 11, NULL, 'paul.ortega1440@seait.edu.ph', '0917-630-1430', 'active', 1, '2026-10-22 09:12:53'),
(444, 'student', 'Rachel S. Paras', 'rachel.paras1441', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01441', 4, 'CWTS', '2nd Year', 12, NULL, 'rachel.paras1441@seait.edu.ph', '0917-631-1431', 'active', 1, '2026-10-22 09:12:53'),
(445, 'student', 'Rica Katrina A. Pineda', 'rica.pineda1442', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01442', 4, 'CWTS', '1st Year', 12, NULL, 'rica.pineda1442@seait.edu.ph', '0917-632-1432', 'active', 1, '2026-10-22 09:12:53'),
(446, 'student', 'Rommel D. Recto', 'rommel.recto1443', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01443', 4, 'CWTS', '1st Year', 12, NULL, 'rommel.recto1443@seait.edu.ph', '0917-633-1433', 'active', 1, '2026-10-22 09:12:53'),
(447, 'student', 'Sabrina G. Roque', 'sabrina.roque1444', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01444', 4, 'CWTS', '1st Year', 12, NULL, 'sabrina.roque1444@seait.edu.ph', '0917-634-1434', 'active', 1, '2026-10-22 09:12:53'),
(448, 'student', 'Shania Mica M. Samson', 'shania.samson1445', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01445', 4, 'CWTS', '2nd Year', 12, NULL, 'shania.samson1445@seait.edu.ph', '0917-635-1435', 'active', 1, '2026-10-22 09:12:53'),
(449, 'student', 'Stephen R. Sebastian', 'stephen.sebastian1446', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01446', 4, 'CWTS', '1st Year', 12, NULL, 'stephen.sebastian1446@seait.edu.ph', '0917-636-1436', 'active', 1, '2026-10-22 09:12:53'),
(450, 'student', 'Trisha V. Soriano', 'trisha.soriano1447', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01447', 4, 'CWTS', '1st Year', 12, NULL, 'trisha.soriano1447@seait.edu.ph', '0917-637-1437', 'active', 1, '2026-10-22 09:12:53'),
(451, 'student', 'Vincent Rose C. Tiongson', 'vincent.tiongson1448', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01448', 4, 'CWTS', '1st Year', 12, NULL, 'vincent.tiongson1448@seait.edu.ph', '0917-638-1438', 'active', 1, '2026-10-22 09:12:53'),
(452, 'student', 'Zaira F. Valdez', 'zaira.valdez1449', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01449', 4, 'CWTS', '2nd Year', 12, NULL, 'zaira.valdez1449@seait.edu.ph', '0917-639-1439', 'active', 1, '2026-10-22 09:12:53'),
(453, 'student', 'Angelo L. Vicente', 'angelo.vicente1450', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01450', 4, 'CWTS', '1st Year', 12, NULL, 'angelo.vicente1450@seait.edu.ph', '0917-640-1440', 'active', 1, '2026-10-22 09:12:53'),
(454, 'student', 'Bryan Zaira P. Yanga', 'bryan.yanga1451', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01451', 4, 'CWTS', '1st Year', 12, NULL, 'bryan.yanga1451@seait.edu.ph', '0917-641-1441', 'active', 1, '2026-10-22 09:12:53'),
(455, 'student', 'Christian T. Agbayani', 'christian.agbayani1452', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01452', 4, 'CWTS', '1st Year', 12, NULL, 'christian.agbayani1452@seait.edu.ph', '0917-642-1442', 'active', 1, '2026-10-22 09:12:53'),
(456, 'student', 'Darren B. Antonio', 'darren.antonio1453', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01453', 4, 'CWTS', '2nd Year', 12, NULL, 'darren.antonio1453@seait.edu.ph', '0917-643-1443', 'active', 1, '2026-10-22 09:12:53'),
(457, 'student', 'Ella Eunice E. Baguio', 'ella.baguio1454', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01454', 4, 'CWTS', '1st Year', 12, NULL, 'ella.baguio1454@seait.edu.ph', '0917-644-1444', 'active', 1, '2026-10-22 09:12:53'),
(458, 'student', 'Gabriel H. Bernabe', 'gabriel.bernabe1455', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01455', 4, 'CWTS', '1st Year', 12, NULL, 'gabriel.bernabe1455@seait.edu.ph', '0917-645-1445', 'active', 1, '2026-10-22 09:12:53'),
(459, 'student', 'Harold N. Calderon', 'harold.calderon1456', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01456', 4, 'CWTS', '1st Year', 12, NULL, 'harold.calderon1456@seait.edu.ph', '0917-646-1446', 'active', 1, '2026-10-22 09:12:53'),
(460, 'student', 'Jade Jovelyn S. Catapang', 'jade.catapang1457', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01457', 4, 'CWTS', '2nd Year', 12, NULL, 'jade.catapang1457@seait.edu.ph', '0917-647-1447', 'active', 1, '2026-10-22 09:12:53'),
(461, 'student', 'Jay A. Crisostomo', 'jay.crisostomo1458', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01458', 4, 'CWTS', '1st Year', 12, NULL, 'jay.crisostomo1458@seait.edu.ph', '0917-648-1448', 'active', 1, '2026-10-22 09:12:53'),
(462, 'student', 'Jillian D. De Guzman', 'jillian.deguzman1459', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01459', 4, 'CWTS', '1st Year', 12, NULL, 'jillian.deguzman1459@seait.edu.ph', '0917-649-1449', 'active', 1, '2026-10-22 09:12:53'),
(463, 'student', 'Joshua Maria G. Dimaculangan', 'joshua.dimaculangan1460', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01460', 4, 'CWTS', '1st Year', 12, NULL, 'joshua.dimaculangan1460@seait.edu.ph', '0917-650-1450', 'active', 1, '2026-10-22 09:12:53'),
(464, 'student', 'Karen M. Esguerra', 'karen.esguerra1461', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01461', 4, 'CWTS', '2nd Year', 12, NULL, 'karen.esguerra1461@seait.edu.ph', '0917-651-1451', 'active', 1, '2026-10-22 09:12:53'),
(465, 'student', 'Kenneth R. Fajardo', 'kenneth.fajardo1462', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01462', 4, 'CWTS', '1st Year', 12, NULL, 'kenneth.fajardo1462@seait.edu.ph', '0917-652-1452', 'active', 1, '2026-10-22 09:12:53'),
(466, 'student', 'Kristine Rica V. Gacutan', 'kristine.gacutan1463', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01463', 4, 'CWTS', '1st Year', 12, NULL, 'kristine.gacutan1463@seait.edu.ph', '0917-653-1453', 'active', 1, '2026-10-22 09:12:53'),
(467, 'student', 'Leah C. Guerrero', 'leah.guerrero1464', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01464', 4, 'CWTS', '1st Year', 12, NULL, 'leah.guerrero1464@seait.edu.ph', '0917-654-1454', 'active', 1, '2026-10-22 09:12:53'),
(468, 'student', 'Luis F. Infante', 'luis.infante1465', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01465', 4, 'CWTS', '2nd Year', 12, NULL, 'luis.infante1465@seait.edu.ph', '0917-655-1455', 'active', 1, '2026-10-22 09:12:53'),
(469, 'student', 'Marie Vanessa L. Lacson', 'marie.lacson1466', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01466', 4, 'CWTS', '1st Year', 12, NULL, 'marie.lacson1466@seait.edu.ph', '0917-656-1456', 'active', 1, '2026-10-22 09:12:53'),
(470, 'student', 'Melvin P. Lopez', 'melvin.lopez1467', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01467', 4, 'CWTS', '1st Year', 12, NULL, 'melvin.lopez1467@seait.edu.ph', '0917-657-1457', 'active', 1, '2026-10-22 09:12:53'),
(471, 'student', 'Nadine T. Malabanan', 'nadine.malabanan1468', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01468', 4, 'CWTS', '1st Year', 12, NULL, 'nadine.malabanan1468@seait.edu.ph', '0917-658-1458', 'active', 1, '2026-10-22 09:12:53'),
(472, 'student', 'Patricia Dave B. Marcos', 'patricia.marcos1469', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01469', 4, 'CWTS', '2nd Year', 12, NULL, 'patricia.marcos1469@seait.edu.ph', '0917-659-1459', 'active', 1, '2026-10-22 09:12:53'),
(473, 'student', 'Precious E. Molina', 'precious.molina1470', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01470', 4, 'CWTS', '1st Year', 12, NULL, 'precious.molina1470@seait.edu.ph', '0917-660-1460', 'active', 1, '2026-10-22 09:12:53'),
(474, 'student', 'Rey H. Ocampo', 'rey.ocampo1471', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01471', 4, 'CWTS', '1st Year', 12, NULL, 'rey.ocampo1471@seait.edu.ph', '0917-661-1461', 'active', 1, '2026-10-22 09:12:53'),
(475, 'student', 'Roel Jerome N. Palma', 'roel.palma1472', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01472', 4, 'CWTS', '1st Year', 12, NULL, 'roel.palma1472@seait.edu.ph', '0917-662-1462', 'active', 1, '2026-10-22 09:12:53'),
(476, 'student', 'Roxanne S. Patricio', 'roxanne.patricio1473', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01473', 4, 'CWTS', '2nd Year', 12, NULL, 'roxanne.patricio1473@seait.edu.ph', '0917-663-1463', 'active', 1, '2026-10-22 09:12:53'),
(477, 'student', 'Sean A. Quezon', 'sean.quezon1474', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01474', 4, 'CWTS', '1st Year', 12, NULL, 'sean.quezon1474@seait.edu.ph', '0917-664-1464', 'active', 1, '2026-10-22 09:12:53'),
(478, 'student', 'Sophia Lester D. Rivera', 'sophia.rivera1475', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01475', 4, 'CWTS', '1st Year', 12, NULL, 'sophia.rivera1475@seait.edu.ph', '0917-665-1465', 'active', 1, '2026-10-22 09:12:53'),
(479, 'student', 'Theresa G. Salazar', 'theresa.salazar1476', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01476', 4, 'CWTS', '1st Year', 12, NULL, 'theresa.salazar1476@seait.edu.ph', '0917-666-1466', 'active', 1, '2026-10-22 09:12:53'),
(480, 'student', 'Veronica M. San Pedro', 'veronica.sanpedro1477', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01477', 4, 'CWTS', '2nd Year', 12, NULL, 'veronica.sanpedro1477@seait.edu.ph', '0917-667-1467', 'active', 1, '2026-10-22 09:12:53'),
(481, 'student', 'Yvonne Philip R. Silva', 'yvonne.silva1478', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01478', 4, 'CWTS', '1st Year', 12, NULL, 'yvonne.silva1478@seait.edu.ph', '0917-668-1468', 'active', 1, '2026-10-22 09:12:53'),
(482, 'student', 'Andre V. Tagle', 'andre.tagle1479', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01479', 4, 'CWTS', '1st Year', 12, NULL, 'andre.tagle1479@seait.edu.ph', '0917-669-1469', 'active', 1, '2026-10-22 09:12:53'),
(483, 'student', 'Benedict C. Torres', 'benedict.torres1480', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01480', 4, 'CWTS', '1st Year', 12, NULL, 'benedict.torres1480@seait.edu.ph', '0917-670-1470', 'active', 1, '2026-10-22 09:12:53'),
(484, 'student', 'Cedric Steven F. Vasquez', 'cedric.vasquez1481', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01481', 5, 'CWTS', '2nd Year', 13, NULL, 'cedric.vasquez1481@seait.edu.ph', '0917-671-1471', 'active', 1, '2026-10-22 09:12:53'),
(485, 'student', 'Daniel L. Villareal', 'daniel.villareal1482', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01482', 5, 'CWTS', '1st Year', 13, NULL, 'daniel.villareal1482@seait.edu.ph', '0917-672-1472', 'active', 1, '2026-10-22 09:12:53'),
(486, 'student', 'Dominic P. Zobel', 'dominic.zobel1483', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01483', 5, 'CWTS', '1st Year', 13, NULL, 'dominic.zobel1483@seait.edu.ph', '0917-673-1473', 'active', 1, '2026-10-22 09:12:53'),
(487, 'student', 'Faith Cedric T. Alfonso', 'faith.alfonso1484', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01484', 5, 'CWTS', '1st Year', 13, NULL, 'faith.alfonso1484@seait.edu.ph', '0917-674-1474', 'active', 1, '2026-10-22 09:12:53'),
(488, 'student', 'Grace B. Arroyo', 'grace.arroyo1485', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01485', 5, 'CWTS', '2nd Year', 13, NULL, 'grace.arroyo1485@seait.edu.ph', '0917-675-1475', 'active', 1, '2026-10-22 09:12:53'),
(489, 'student', 'Ivan E. Barretto', 'ivan.barretto1486', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01486', 5, 'CWTS', '1st Year', 13, NULL, 'ivan.barretto1486@seait.edu.ph', '0917-676-1476', 'active', 1, '2026-10-22 09:12:53'),
(490, 'student', 'Jason James H. Borja', 'jason.borja1487', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01487', 5, 'CWTS', '1st Year', 13, NULL, 'jason.borja1487@seait.edu.ph', '0917-677-1477', 'active', 1, '2026-10-22 09:12:53'),
(491, 'student', 'Jerome N. Capili', 'jerome.capili1488', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01488', 5, 'CWTS', '1st Year', 13, NULL, 'jerome.capili1488@seait.edu.ph', '0917-678-1478', 'active', 1, '2026-10-22 09:12:53'),
(492, 'student', 'Jose S. Collantes', 'jose.collantes1489', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01489', 5, 'CWTS', '2nd Year', 13, NULL, 'jose.collantes1489@seait.edu.ph', '0917-679-1479', 'active', 1, '2026-10-22 09:12:53'),
(493, 'student', 'Julian Kristian A. Dacanay', 'julian.dacanay1490', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01490', 5, 'CWTS', '1st Year', 13, NULL, 'julian.dacanay1490@seait.edu.ph', '0917-680-1480', 'active', 1, '2026-10-22 09:12:53'),
(494, 'student', 'Kayla D. Dela Cruz', 'kayla.delacruz1491', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01491', 5, 'CWTS', '1st Year', 13, NULL, 'kayla.delacruz1491@seait.edu.ph', '0917-681-1481', 'active', 1, '2026-10-22 09:12:53'),
(495, 'student', 'Kristel G. Duarte', 'kristel.duarte1492', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01492', 5, 'CWTS', '1st Year', 13, NULL, 'kristel.duarte1492@seait.edu.ph', '0917-682-1482', 'active', 1, '2026-10-22 09:12:53'),
(496, 'student', 'Lara Neil M. Estanislao', 'lara.estanislao1493', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01493', 5, 'CWTS', '2nd Year', 13, NULL, 'lara.estanislao1493@seait.edu.ph', '0917-683-1483', 'active', 1, '2026-10-22 09:12:53'),
(497, 'student', 'Lorenz R. Ferrer', 'lorenz.ferrer1494', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01494', 5, 'CWTS', '1st Year', 13, NULL, 'lorenz.ferrer1494@seait.edu.ph', '0917-684-1484', 'active', 1, '2026-10-22 09:12:53'),
(498, 'student', 'Maria V. Garcia', 'maria.garcia1495', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01495', 5, 'CWTS', '1st Year', 13, NULL, 'maria.garcia1495@seait.edu.ph', '0917-685-1485', 'active', 1, '2026-10-22 09:12:53'),
(499, 'student', 'Matthew Sean C. Hidalgo', 'matthew.hidalgo1496', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01496', 5, 'CWTS', '1st Year', 13, NULL, 'matthew.hidalgo1496@seait.edu.ph', '0917-686-1486', 'active', 1, '2026-10-22 09:12:53'),
(500, 'student', 'Mikaela F. Jimenez', 'mikaela.jimenez1497', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01497', 5, 'CWTS', '2nd Year', 13, NULL, 'mikaela.jimenez1497@seait.edu.ph', '0917-687-1487', 'active', 1, '2026-10-22 09:12:53'),
(501, 'student', 'Nikki L. Lazaro', 'nikki.lazaro1498', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01498', 5, 'CWTS', '1st Year', 13, NULL, 'nikki.lazaro1498@seait.edu.ph', '0917-688-1488', 'active', 1, '2026-10-22 09:12:53'),
(502, 'student', 'Peter Anthony P. Luna', 'peter.luna1499', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01499', 5, 'CWTS', '1st Year', 13, NULL, 'peter.luna1499@seait.edu.ph', '0917-689-1489', 'active', 1, '2026-10-22 09:12:53'),
(503, 'student', 'Ramon T. Mangahas', 'ramon.mangahas1500', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01500', 5, 'CWTS', '1st Year', 13, NULL, 'ramon.mangahas1500@seait.edu.ph', '0917-690-1490', 'active', 1, '2026-10-22 09:12:53'),
(504, 'student', 'Rina B. Medina', 'rina.medina1501', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01501', 5, 'CWTS', '2nd Year', 13, NULL, 'rina.medina1501@seait.edu.ph', '0917-691-1491', 'active', 1, '2026-10-22 09:12:53'),
(505, 'student', 'Rose Hannah E. Navarro', 'rose.navarro1502', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01502', 5, 'CWTS', '1st Year', 13, NULL, 'rose.navarro1502@seait.edu.ph', '0917-692-1492', 'active', 1, '2026-10-22 09:12:53'),
(506, 'student', 'Sandra H. Orosa', 'sandra.orosa1503', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01503', 5, 'CWTS', '1st Year', 13, NULL, 'sandra.orosa1503@seait.edu.ph', '0917-693-1493', 'active', 1, '2026-10-22 09:12:53'),
(507, 'student', 'Sherwin N. Paraiso', 'sherwin.paraiso1504', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01504', 5, 'CWTS', '1st Year', 13, NULL, 'sherwin.paraiso1504@seait.edu.ph', '0917-694-1494', 'active', 1, '2026-10-22 09:12:53'),
(508, 'student', 'Tanya Kate S. Perez', 'tanya.perez1505', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01505', 5, 'CWTS', '2nd Year', 13, NULL, 'tanya.perez1505@seait.edu.ph', '0917-695-1495', 'active', 1, '2026-10-22 09:12:53'),
(509, 'student', 'Valerie A. Ramos', 'valerie.ramos1506', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01506', 5, 'CWTS', '1st Year', 13, NULL, 'valerie.ramos1506@seait.edu.ph', '0917-696-1496', 'active', 1, '2026-10-22 09:12:53'),
(510, 'student', 'Xavier D. Romualdez', 'xavier.romualdez1507', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01507', 5, 'CWTS', '1st Year', 13, NULL, 'xavier.romualdez1507@seait.edu.ph', '0917-697-1497', 'active', 1, '2026-10-22 09:12:53'),
(511, 'student', 'Althea Melvin G. Samonte', 'althea.samonte1508', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01508', 5, 'CWTS', '1st Year', 13, NULL, 'althea.samonte1508@seait.edu.ph', '0917-698-1498', 'active', 1, '2026-10-22 09:12:53'),
(512, 'student', 'Ashley M. Sarmiento', 'ashley.sarmiento1509', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01509', 5, 'CWTS', '2nd Year', 13, NULL, 'ashley.sarmiento1509@seait.edu.ph', '0917-699-1499', 'active', 1, '2026-10-22 09:12:53'),
(513, 'student', 'Carlo R. Solis', 'carlo.solis1510', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01510', 5, 'CWTS', '1st Year', 13, NULL, 'carlo.solis1510@seait.edu.ph', '0917-700-1500', 'active', 1, '2026-10-22 09:12:53'),
(514, 'student', 'Mark Laurence Molina', 'mark.molina', '$2y$10$5m9Y6SfoQIOZ2o4ZuANf7eDdbBCIvPBUBKGKNDWEHjm7ytzITEy46', '2023-01641', 5, 'CWTS', '1st Year', 13, NULL, NULL, NULL, 'active', 0, '2026-10-22 09:47:34'),
(515, 'student', 'Adrian Magsaysay', 'adrian.magsaysay1642', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01642', 5, 'CWTS', '1st Year', 13, NULL, 'adrian.magsaysay1642@seait.edu.ph', '0918-555-1642', 'active', 1, '2026-10-22 15:14:41'),
(516, 'student', 'Bea Quirino', 'bea.quirino1643', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01643', 5, 'CWTS', '1st Year', 13, NULL, 'bea.quirino1643@seait.edu.ph', '0918-555-1643', 'active', 1, '2026-10-22 15:14:41'),
(517, 'student', 'Carlos Osmena', 'carlos.osmena1644', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01644', 5, 'CWTS', '1st Year', 13, NULL, 'carlos.osmena1644@seait.edu.ph', '0918-555-1644', 'active', 1, '2026-10-22 15:14:41'),
(518, 'student', 'Diana Laurel', 'diana.laurel1645', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01645', 5, 'CWTS', '1st Year', 13, NULL, 'diana.laurel1645@seait.edu.ph', '0918-555-1645', 'active', 1, '2026-10-22 15:14:41'),
(519, 'student', 'Enzo Roxas', 'enzo.roxas1646', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01646', 5, 'CWTS', '1st Year', 13, NULL, 'enzo.roxas1646@seait.edu.ph', '0918-555-1646', 'active', 1, '2026-10-22 15:14:41'),
(520, 'student', 'Fiona Macapagal', 'fiona.macapagal1647', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01647', 5, 'CWTS', '1st Year', 13, NULL, 'fiona.macapagal1647@seait.edu.ph', '0918-555-1647', 'active', 1, '2026-10-22 15:14:41'),
(521, 'student', 'Gabriel Garcia', 'gabriel.garcia1648', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01648', 5, 'CWTS', '1st Year', 13, NULL, 'gabriel.garcia1648@seait.edu.ph', '0918-555-1648', 'active', 1, '2026-10-22 15:14:41'),
(522, 'student', 'Hannah Aguinaldo', 'hannah.aguinaldo1649', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01649', 5, 'CWTS', '1st Year', 13, NULL, 'hannah.aguinaldo1649@seait.edu.ph', '0918-555-1649', 'active', 1, '2026-10-22 15:14:41'),
(523, 'student', 'Ivan Bonifacio', 'ivan.bonifacio1650', '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S', '2023-01650', 5, 'CWTS', '1st Year', 13, NULL, 'ivan.bonifacio1650@seait.edu.ph', '0918-555-1650', 'active', 1, '2026-10-22 15:14:41'),
(524, 'instructor', 'ikaw', 'prof.ikaw', '$2y$10$rKNHwlM8bnYGL/WbyjQzUu0TuR4YDVZed6Zu1xd0rfpP0oW3dn0He', NULL, NULL, 'CWTS', '1st Year', NULL, NULL, NULL, NULL, 'active', 0, '2026-10-22 15:21:00'),
(525, 'instructor', 'ako', 'prof.ako', '$2y$10$PMc.UW13Q1ETXnJNoMAroe.l1G315P1W8mfqAh51YpBwST4OQlJW2', NULL, NULL, 'CWTS', '1st Year', NULL, NULL, NULL, NULL, 'active', 0, '2026-10-22 15:22:02');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_act_block` (`block_id`),
  ADD KEY `fk_act_creator` (`created_by`);

--
-- Indexes for table `activity_documents`
--
ALTER TABLE `activity_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ad_activity` (`activity_id`),
  ADD KEY `idx_ad_type` (`doc_type`),
  ADD KEY `fk_ad_uploader` (`uploaded_by`);

--
-- Indexes for table `activity_submissions`
--
ALTER TABLE `activity_submissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_act_student` (`activity_id`,`student_id`),
  ADD KEY `fk_as_student` (`student_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_att_student` (`student_id`),
  ADD KEY `idx_att_block_date` (`block_id`,`session_date`),
  ADD KEY `fk_att_marker` (`marked_by`),
  ADD KEY `idx_att_activity` (`activity_id`),
  ADD KEY `idx_att_status` (`status`),
  ADD KEY `idx_att_time_in` (`time_in`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_user` (`user_id`);

--
-- Indexes for table `blocks`
--
ALTER TABLE `blocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_course_block` (`course_id`,`block_number`),
  ADD UNIQUE KEY `uk_block_name` (`block_name`),
  ADD KEY `idx_blocks_instructor` (`instructor_id`);

--
-- Indexes for table `community_activities`
--
ALTER TABLE `community_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ca_block` (`block_id`),
  ADD KEY `idx_ca_date` (`activity_date`),
  ADD KEY `idx_ca_status` (`status`),
  ADD KEY `idx_ca_type` (`activity_type`),
  ADD KEY `fk_ca_creator` (`created_by`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `instructor_blocks`
--
ALTER TABLE `instructor_blocks`
  ADD PRIMARY KEY (`instructor_id`,`block_id`),
  ADD KEY `fk_ib_block` (`block_id`);

--
-- Indexes for table `learning_resources`
--
ALTER TABLE `learning_resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lr_block` (`block_id`),
  ADD KEY `idx_lr_category` (`category_id`),
  ADD KEY `idx_lr_uploader` (`uploaded_by`),
  ADD KEY `idx_lr_status` (`status`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_msg_parent` (`parent_id`),
  ADD KEY `idx_msg_receiver` (`receiver_id`,`is_read`),
  ADD KEY `fk_msg_sender` (`sender_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_target` (`target_role`,`target_block_id`),
  ADD KEY `fk_notif_block` (`target_block_id`);

--
-- Indexes for table `notification_comments`
--
ALTER TABLE `notification_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nc_notif` (`notification_id`),
  ADD KEY `fk_nc_user` (`user_id`);

--
-- Indexes for table `notification_reads`
--
ALTER TABLE `notification_reads`
  ADD PRIMARY KEY (`user_id`,`notification_id`),
  ADD KEY `fk_nr_notif` (`notification_id`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_quiz_block` (`block_id`),
  ADD KEY `fk_quiz_creator` (`created_by`);

--
-- Indexes for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_qa_quiz_student` (`quiz_id`,`student_id`),
  ADD KEY `fk_qa_student` (`student_id`);

--
-- Indexes for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_qq_quiz` (`quiz_id`);

--
-- Indexes for table `requirements`
--
ALTER TABLE `requirements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_req_block` (`block_id`),
  ADD KEY `idx_req_type` (`requirement_type`,`linked_id`),
  ADD KEY `fk_req_creator` (`created_by`);

--
-- Indexes for table `resource_categories`
--
ALTER TABLE `resource_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `fk_rc_creator` (`created_by`);

--
-- Indexes for table `service_hours`
--
ALTER TABLE `service_hours`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sh_student` (`student_id`),
  ADD KEY `idx_sh_activity` (`community_activity_id`),
  ADD KEY `fk_sh_recorder` (`recorded_by`);

--
-- Indexes for table `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `student_id_number` (`student_id_number`),
  ADD KEY `fk_sp_course` (`course_id`),
  ADD KEY `fk_sp_block` (`block_id`);

--
-- Indexes for table `student_requirements`
--
ALTER TABLE `student_requirements`
  ADD PRIMARY KEY (`requirement_id`,`student_id`),
  ADD KEY `idx_sr_student` (`student_id`,`status`),
  ADD KEY `fk_sr_verifier` (`verified_by`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `student_id_number` (`student_id_number`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_block` (`block_id`),
  ADD KEY `idx_users_course` (`course_id`),
  ADD KEY `idx_users_student_id` (`student_id_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `activity_documents`
--
ALTER TABLE `activity_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `activity_submissions`
--
ALTER TABLE `activity_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=116;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=173;

--
-- AUTO_INCREMENT for table `blocks`
--
ALTER TABLE `blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `community_activities`
--
ALTER TABLE `community_activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `learning_resources`
--
ALTER TABLE `learning_resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notification_comments`
--
ALTER TABLE `notification_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `requirements`
--
ALTER TABLE `requirements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `resource_categories`
--
ALTER TABLE `resource_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `service_hours`
--
ALTER TABLE `service_hours`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=526;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `fk_act_block` FOREIGN KEY (`block_id`) REFERENCES `blocks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_act_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `activity_documents`
--
ALTER TABLE `activity_documents`
  ADD CONSTRAINT `fk_ad_activity` FOREIGN KEY (`activity_id`) REFERENCES `community_activities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ad_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `activity_submissions`
--
ALTER TABLE `activity_submissions`
  ADD CONSTRAINT `fk_as_activity` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_as_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_att_block` FOREIGN KEY (`block_id`) REFERENCES `blocks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_att_marker` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blocks`
--
ALTER TABLE `blocks`
  ADD CONSTRAINT `fk_blocks_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_blocks_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `community_activities`
--
ALTER TABLE `community_activities`
  ADD CONSTRAINT `fk_ca_block` FOREIGN KEY (`block_id`) REFERENCES `blocks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ca_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `instructor_blocks`
--
ALTER TABLE `instructor_blocks`
  ADD CONSTRAINT `fk_ib_block` FOREIGN KEY (`block_id`) REFERENCES `blocks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ib_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `learning_resources`
--
ALTER TABLE `learning_resources`
  ADD CONSTRAINT `fk_lr_block` FOREIGN KEY (`block_id`) REFERENCES `blocks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_lr_category` FOREIGN KEY (`category_id`) REFERENCES `resource_categories` (`id`),
  ADD CONSTRAINT `fk_lr_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_msg_parent` FOREIGN KEY (`parent_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_block` FOREIGN KEY (`target_block_id`) REFERENCES `blocks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_comments`
--
ALTER TABLE `notification_comments`
  ADD CONSTRAINT `fk_nc_notif` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_nc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_reads`
--
ALTER TABLE `notification_reads`
  ADD CONSTRAINT `fk_nr_notif` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_nr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `fk_quiz_block` FOREIGN KEY (`block_id`) REFERENCES `blocks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_quiz_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD CONSTRAINT `fk_qa_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_qa_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD CONSTRAINT `fk_qq_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `requirements`
--
ALTER TABLE `requirements`
  ADD CONSTRAINT `fk_req_block` FOREIGN KEY (`block_id`) REFERENCES `blocks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_req_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `resource_categories`
--
ALTER TABLE `resource_categories`
  ADD CONSTRAINT `fk_rc_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_hours`
--
ALTER TABLE `service_hours`
  ADD CONSTRAINT `fk_sh_activity` FOREIGN KEY (`community_activity_id`) REFERENCES `community_activities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sh_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sh_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD CONSTRAINT `fk_sp_block` FOREIGN KEY (`block_id`) REFERENCES `blocks` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sp_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_requirements`
--
ALTER TABLE `student_requirements`
  ADD CONSTRAINT `fk_sr_req` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sr_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sr_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
