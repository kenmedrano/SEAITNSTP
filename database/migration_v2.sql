-- ============================================================================
-- SEAIT NSTP (ACT System) - Feature Expansion Migration v2.0 (Idempotent)
-- Adds the 5 Proposed Features:
--   1. Learning Management (resource_categories, learning_resources)
--   2. NSTP Activity Record Management (community_activities, activity_documents)
--   3. Communication & Engagement (notifications extensions, notification_comments)
--   4. QR Attendance Tracking (attendance extensions: activity_id, time_in, time_out, scan_method)
--   5. Student Monitoring & Compliance Tracking (requirements, student_requirements, service_hours, system_settings)
-- ============================================================================

USE `seait_nstp`;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- FEATURE 1: LEARNING MANAGEMENT
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `resource_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `created_by` INT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rc_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `learning_resources` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `block_id` INT DEFAULT NULL COMMENT 'NULL = all blocks of the instructor',
    `uploaded_by` INT NOT NULL,
    `category_id` INT NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `resource_type` ENUM('module','instructional_material','assignment_guide','activity_guideline','other') NOT NULL DEFAULT 'module',
    `file_path` VARCHAR(255) NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `file_size` INT NOT NULL DEFAULT 0,
    `file_ext` VARCHAR(20) NOT NULL DEFAULT 'pdf',
    `download_count` INT NOT NULL DEFAULT 0,
    `status` ENUM('published','draft') NOT NULL DEFAULT 'published',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_lr_block` (`block_id`),
    INDEX `idx_lr_category` (`category_id`),
    INDEX `idx_lr_uploader` (`uploaded_by`),
    INDEX `idx_lr_status` (`status`),
    CONSTRAINT `fk_lr_block` FOREIGN KEY (`block_id`) REFERENCES `blocks`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_lr_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_lr_category` FOREIGN KEY (`category_id`) REFERENCES `resource_categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- FEATURE 2: NSTP ACTIVITY RECORD MANAGEMENT
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `community_activities` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `block_id` INT DEFAULT NULL COMMENT 'NULL = all blocks of the instructor',
    `created_by` INT NOT NULL,
    `activity_type` ENUM('outreach_program','literacy_activity','drill','seminar','community_engagement','other') NOT NULL DEFAULT 'outreach_program',
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `venue` VARCHAR(180) NOT NULL DEFAULT 'SEAIT Campus, Tupi',
    `activity_date` DATE NOT NULL,
    `time_start` TIME NOT NULL DEFAULT '08:00:00',
    `time_end` TIME NOT NULL DEFAULT '12:00:00',
    `grace_minutes` INT NOT NULL DEFAULT 15,
    `service_hours` DECIMAL(5,2) NOT NULL DEFAULT 4.00,
    `status` ENUM('scheduled','ongoing','completed','cancelled') NOT NULL DEFAULT 'scheduled',
    `is_archived` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_ca_block` (`block_id`),
    INDEX `idx_ca_date` (`activity_date`),
    INDEX `idx_ca_status` (`status`),
    INDEX `idx_ca_type` (`activity_type`),
    CONSTRAINT `fk_ca_block` FOREIGN KEY (`block_id`) REFERENCES `blocks`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ca_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_documents` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `activity_id` INT NOT NULL,
    `doc_type` ENUM('attendance_sheet','accomplishment_report','photo','certificate','other') NOT NULL DEFAULT 'photo',
    `title` VARCHAR(180) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `uploaded_by` INT NOT NULL,
    `visible_to_students` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_ad_activity` (`activity_id`),
    INDEX `idx_ad_type` (`doc_type`),
    CONSTRAINT `fk_ad_activity` FOREIGN KEY (`activity_id`) REFERENCES `community_activities`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ad_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- FEATURE 3: COMMUNICATION AND ENGAGEMENT
-- ----------------------------------------------------------------------------
ALTER TABLE `notifications`
    ADD COLUMN IF NOT EXISTS `sender_role` VARCHAR(30) NOT NULL DEFAULT 'admin' AFTER `sender_name`,
    ADD COLUMN IF NOT EXISTS `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `sender_role`,
    ADD COLUMN IF NOT EXISTS `allow_comments` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_pinned`,
    ADD COLUMN IF NOT EXISTS `community_activity_id` INT DEFAULT NULL AFTER `allow_comments`,
    ADD COLUMN IF NOT EXISTS `reminder_window` VARCHAR(20) DEFAULT NULL AFTER `community_activity_id`;

CREATE TABLE IF NOT EXISTS `notification_comments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `notification_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `comment` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_nc_notif` (`notification_id`),
    CONSTRAINT `fk_nc_notif` FOREIGN KEY (`notification_id`) REFERENCES `notifications`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_nc_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- FEATURE 4: QR ATTENDANCE TRACKING
-- ----------------------------------------------------------------------------
ALTER TABLE `attendance`
    ADD COLUMN IF NOT EXISTS `activity_id` INT DEFAULT NULL AFTER `session_date`,
    ADD COLUMN IF NOT EXISTS `time_in` DATETIME DEFAULT NULL AFTER `activity_id`,
    ADD COLUMN IF NOT EXISTS `time_out` DATETIME DEFAULT NULL AFTER `time_in`,
    ADD COLUMN IF NOT EXISTS `scan_method` ENUM('qr','manual') NOT NULL DEFAULT 'manual' AFTER `status`;

-- Replace old unique key uk_attendance_session with composite key including activity_id
ALTER TABLE `attendance`
    DROP INDEX IF EXISTS `uk_attendance_session`,
    ADD UNIQUE KEY IF NOT EXISTS `uk_attendance_session` (`student_id`, `block_id`, `session_date`, `activity_id`),
    ADD INDEX IF NOT EXISTS `idx_att_activity` (`activity_id`),
    ADD INDEX IF NOT EXISTS `idx_att_status` (`status`),
    ADD INDEX IF NOT EXISTS `idx_att_time_in` (`time_in`);

-- ----------------------------------------------------------------------------
-- FEATURE 5: STUDENT MONITORING AND COMPLIANCE TRACKING
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `requirements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `block_id` INT DEFAULT NULL COMMENT 'NULL = all blocks',
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `requirement_type` ENUM('activity','quiz','document','community_activity','other') NOT NULL DEFAULT 'other',
    `linked_id` INT DEFAULT NULL,
    `due_date` DATE DEFAULT NULL,
    `created_by` INT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_req_block` (`block_id`),
    INDEX `idx_req_type` (`requirement_type`, `linked_id`),
    CONSTRAINT `fk_req_block` FOREIGN KEY (`block_id`) REFERENCES `blocks`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_req_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_requirements` (
    `requirement_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `status` ENUM('pending','completed') NOT NULL DEFAULT 'pending',
    `completed_at` DATETIME DEFAULT NULL,
    `verified_by` INT DEFAULT NULL,
    PRIMARY KEY (`requirement_id`, `student_id`),
    INDEX `idx_sr_student` (`student_id`, `status`),
    CONSTRAINT `fk_sr_req` FOREIGN KEY (`requirement_id`) REFERENCES `requirements`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sr_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sr_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_hours` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `source` ENUM('attendance','manual') NOT NULL DEFAULT 'attendance',
    `community_activity_id` INT DEFAULT NULL,
    `hours` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `reason` VARCHAR(255) DEFAULT NULL,
    `recorded_by` INT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_sh_student` (`student_id`),
    INDEX `idx_sh_activity` (`community_activity_id`),
    CONSTRAINT `fk_sh_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sh_activity` FOREIGN KEY (`community_activity_id`) REFERENCES `community_activities`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sh_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
    `setting_key` VARCHAR(80) PRIMARY KEY,
    `setting_value` VARCHAR(255) NOT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED / DEMO DATA (§6)
-- ============================================================================

-- 1. System Settings
INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('required_service_hours', '54'),
('absence_alert_threshold', '3');

-- 2. Resource Categories (4 default categories)
INSERT IGNORE INTO `resource_categories` (`id`, `name`, `created_by`) VALUES
(1, 'Modules', 1),
(2, 'Instructional Materials', 1),
(3, 'Activity Guidelines', 1),
(4, 'Forms and Templates', 1);

-- 3. Sample Learning Resources (3 sample resources)
INSERT IGNORE INTO `learning_resources` (`id`, `block_id`, `uploaded_by`, `category_id`, `title`, `description`, `resource_type`, `file_path`, `file_name`, `file_size`, `file_ext`, `download_count`, `status`, `created_at`) VALUES
(1, NULL, 2, 1, 'NSTP Common Module 1: RA 9163 & Good Citizenship Values', 'Official SEAIT NSTP Common Module covering the National Service Training Program Act of 2001, Philippine Constitution Preamble, and core citizenship values.', 'module', 'uploads/resources/sample_nstp_module_1.pdf', 'SEAIT_NSTP_Module_1_RA9163.pdf', 145200, 'pdf', 28, 'published', '2026-10-15 09:00:00'),
(2, 1, 2, 3, 'CWTS Field Immersion & Community Outreach Safety Guidelines', 'Mandatory field protocol, dress code, emergency contacts, and accomplishment report rubric for Barangay Crossing Rubber & Poblacion outreach.', 'activity_guideline', 'uploads/resources/sample_field_safety_guide.pdf', 'CWTS_Field_Immersion_Guidelines.pdf', 98400, 'pdf', 19, 'published', '2026-10-16 10:30:00'),
(3, 3, 3, 2, 'ROTC Military Courtesy, Discipline & Formation Drill Manual', 'Standard cadet handbook on ranks, salute protocol, platoon drill commands, and civic defense readiness.', 'instructional_material', 'uploads/resources/sample_rotc_drill_manual.pdf', 'ROTC_Cadet_Drill_Manual.pdf', 210500, 'pdf', 15, 'published', '2026-10-16 14:00:00'),
(4, NULL, 2, 4, 'NSTP Parent Waiver & Medical Clearance Form', 'Printable parental consent and medical fitness form required prior to off-campus community service deployment.', 'other', 'uploads/resources/sample_parent_waiver_form.pdf', 'SEAIT_NSTP_Waiver_Template.pdf', 64100, 'pdf', 34, 'published', '2026-10-17 08:15:00');

-- 4. Four Scheduled Community Activities of different types (1 past, 1 today, 2 upcoming)
INSERT IGNORE INTO `community_activities` (`id`, `block_id`, `created_by`, `activity_type`, `title`, `description`, `venue`, `activity_date`, `time_start`, `time_end`, `grace_minutes`, `service_hours`, `status`, `is_archived`, `created_at`) VALUES
(1, 1, 2, 'outreach_program', 'Brgy. Poblacion Watershed Tree Planting & Clean-Up Drive', 'Planted 250 mahogany and narra seedlings along the Tupi watershed buffer zone in partnership with the MENRO and Barangay Council.', 'Brgy. Poblacion Watershed Area, Tupi', '2026-10-17', '07:30:00', '11:30:00', 15, 8.00, 'completed', 0, '2026-10-10 09:00:00'),
(2, 1, 2, 'seminar', 'SEAIT NSTP Disaster Risk Reduction & Basic Life Support Seminar', 'Hands-on DRRM training, earthquake drill simulation, and first-aid bandaging workshop with Tupi MDRRMO responders.', 'SEAIT Municipal Covered Court, Tupi', CURDATE(), '08:00:00', '12:00:00', 15, 6.00, 'ongoing', 0, '2026-10-18 10:00:00'),
(3, 2, 2, 'literacy_activity', 'Barangay Crossing Rubber Youth Digital & Reading Literacy Camp', 'Peer tutoring and computer literacy session for barangay out-of-school youth and elementary learners.', 'Brgy. Crossing Rubber Multi-Purpose Hall, Tupi', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', '12:00:00', 15, 6.00, 'scheduled', 0, '2026-10-19 11:00:00'),
(4, 3, 3, 'drill', 'ROTC Tactical Field Formation & Civic Defense Readiness Drill', 'Platoon close-order drill, rescue knot-tying, and emergency command post setup.', 'SEAIT Grandstand & Athletic Oval', DATE_ADD(CURDATE(), INTERVAL 5 DAY), '07:00:00', '12:00:00', 15, 8.00, 'scheduled', 0, '2026-10-19 15:00:00');

-- 5. Sample Activity Documents
INSERT IGNORE INTO `activity_documents` (`id`, `activity_id`, `doc_type`, `title`, `file_path`, `file_name`, `uploaded_by`, `visible_to_students`, `created_at`) VALUES
(1, 1, 'accomplishment_report', 'Brgy. Poblacion Tree Planting Post-Activity Accomplishment Report', 'uploads/documents/sample_accomplishment_report.pdf', 'Poblacion_Tree_Planting_Accomplishment_Report.pdf', 2, 1, '2026-10-17 15:30:00'),
(2, 1, 'attendance_sheet', 'Signed Field Attendance Sheet - BSIT-01', 'uploads/documents/sample_attendance_sheet.pdf', 'BSIT01_Signed_Attendance_Oct17.pdf', 2, 1, '2026-10-17 16:00:00'),
(3, 1, 'photo', 'Field Action Photo - Seedling Distribution', 'assets/images/seait_logo.png', 'Watershed_Seedling_Photo.png', 2, 1, '2026-10-17 16:10:00'),
(4, 2, 'certificate', 'Certificate of Participation Template - DRRM Seminar', 'uploads/documents/sample_certificate_template.pdf', 'DRRM_Seminar_Certificate.pdf', 2, 1, '2026-10-20 09:00:00');

-- 6. Update existing attendance rows with realistic time_in / time_out / scan_method and link Oct 17 to Community Activity #1
UPDATE `attendance`
SET `activity_id` = 1,
    `time_in` = '2026-10-17 07:28:00',
    `time_out` = '2026-10-17 11:35:00',
    `scan_method` = 'qr'
WHERE `session_date` = '2026-10-17' AND `block_id` = 1 AND `status` = 'Present';

UPDATE `attendance`
SET `time_in` = CONCAT(`session_date`, ' 07:55:00'),
    `time_out` = CONCAT(`session_date`, ' 12:02:00'),
    `scan_method` = 'qr'
WHERE `time_in` IS NULL AND `status` = 'Present';

UPDATE `attendance`
SET `time_in` = CONCAT(`session_date`, ' 08:22:00'),
    `time_out` = CONCAT(`session_date`, ' 12:00:00'),
    `scan_method` = 'qr'
WHERE `time_in` IS NULL AND `status` = 'Late';

-- Add Today's live QR attendance scans for Community Activity #2 (DRRM Seminar)
INSERT IGNORE INTO `attendance` (`student_id`, `block_id`, `session_date`, `activity_id`, `time_in`, `time_out`, `status`, `scan_method`, `remarks`, `marked_by`) VALUES
(4, 1, CURDATE(), 2, CONCAT(CURDATE(), ' 07:52:10'), CONCAT(CURDATE(), ' 12:04:18'), 'Present', 'qr', 'QR ID Check-In & Check-Out', 2),
(6, 1, CURDATE(), 2, CONCAT(CURDATE(), ' 08:19:45'), NULL, 'Late', 'qr', 'QR ID Check-In (Arrived after 15m grace)', 2),
(7, 1, CURDATE(), 2, CONCAT(CURDATE(), ' 07:58:00'), CONCAT(CURDATE(), ' 12:01:12'), 'Present', 'qr', 'QR ID Check-In & Check-Out', 2);

-- Ensure Student #5 (Maria Angelica Santos, 2023-01002) has >= 3 Absences so she appears on the At-Risk List
INSERT IGNORE INTO `attendance` (`student_id`, `block_id`, `session_date`, `activity_id`, `status`, `scan_method`, `remarks`, `marked_by`) VALUES
(5, 1, '2026-09-19', NULL, 'Absent', 'manual', 'Unexcused absence', 2),
(5, 1, '2026-09-26', NULL, 'Absent', 'manual', 'Unexcused absence', 2),
(5, 1, CURDATE(), 2, 'Absent', 'manual', 'Did not attend DRRM Seminar', 2);

-- 7. Seed 3 Requirements per Block (Blocks 1, 2, 3, 4, 5, 6)
INSERT IGNORE INTO `requirements` (`id`, `block_id`, `title`, `description`, `requirement_type`, `linked_id`, `due_date`, `created_by`) VALUES
(1, 1, 'Submit Parental Consent & Medical Clearance', 'Signed NSTP waiver and medical clearance uploaded or submitted to instructor.', 'document', NULL, '2026-10-25', 2),
(2, 1, 'Complete Activity 1: Tree Planting Reflection', 'Graded reflection report for Barangay Poblacion tree planting.', 'activity', 1, '2026-10-28', 2),
(3, 1, 'Pass Quiz 1: RA 9163 & Citizenship', 'Complete the NSTP Common Module Quiz 1.', 'quiz', 1, '2026-11-10', 2),
(4, 2, 'Submit Parental Consent & Medical Clearance', 'Signed NSTP waiver and medical clearance.', 'document', NULL, '2026-10-25', 2),
(5, 2, 'Complete Digital Literacy Outreach Log', 'Submit mentoring session documentation.', 'activity', 3, '2026-10-30', 2),
(6, 2, 'Pass Quiz 1: RA 9163 & Citizenship', 'Complete the NSTP Common Module Quiz 1.', 'quiz', 3, '2026-11-10', 2),
(7, 3, 'ROTC Physical Fitness & Medical Waiver', 'Submit medical fitness clearance for tactical drills.', 'document', NULL, '2026-10-25', 3),
(8, 3, 'Complete Military Courtesy & RA 9163 Worksheet', 'Submit tactical drill inspection report.', 'activity', 4, '2026-10-29', 3),
(9, 3, 'Pass ROTC Basic Military & Civic Defense Quiz', 'Complete the ROTC module assessment.', 'quiz', 4, '2026-11-10', 3),
(10, 4, 'LTS Literacy Teaching Lesson Plan', 'Submit reading literacy lesson plan for barangay children.', 'document', NULL, '2026-11-05', 2),
(11, 5, 'CWTS Livelihood & Entrepreneurship Proposal', 'Submit barangay micro-enterprise action plan.', 'document', NULL, '2026-11-05', 3),
(12, 6, 'CWTS Sustainable Agriculture Field Log', 'Submit organic nursery propagation logbook.', 'document', NULL, '2026-11-05', 3);

-- 8. Seed Student Requirements (Make Student #4 Juan Miguel Dela Cruz 100% Complete, others In Progress / Incomplete)
INSERT IGNORE INTO `student_requirements` (`requirement_id`, `student_id`, `status`, `completed_at`, `verified_by`) VALUES
(1, 4, 'completed', '2026-10-16 09:00:00', 2),
(2, 4, 'completed', '2026-10-18 14:20:00', 2),
(3, 4, 'completed', '2026-10-19 10:15:00', 2),
(2, 5, 'completed', '2026-10-18 16:05:00', 2),
(1, 6, 'completed', '2026-10-17 11:00:00', 2),
(1, 7, 'completed', '2026-10-17 11:05:00', 2);

-- 9. Seed Service Hours (Make Student #4 have >= 54 hours so he shows "Complete", others "In Progress", Student #5 "Incomplete" / At-Risk)
INSERT IGNORE INTO `service_hours` (`id`, `student_id`, `source`, `community_activity_id`, `hours`, `reason`, `recorded_by`, `created_at`) VALUES
(1, 4, 'attendance', 1, 8.00, 'Completed Brgy. Poblacion Tree Planting & Clean-Up Drive', 2, '2026-10-17 11:40:00'),
(2, 4, 'attendance', 2, 6.00, 'Completed DRRM & Basic Life Support Seminar', 2, NOW()),
(3, 4, 'manual', NULL, 40.00, 'Credited CWTS Phase 1 Civic Welfare Immersion & Campus Brigada Eskwela Hours', 2, '2026-10-18 15:00:00'),
(4, 6, 'attendance', 1, 8.00, 'Completed Brgy. Poblacion Tree Planting & Clean-Up Drive', 2, '2026-10-17 11:40:00'),
(5, 6, 'manual', NULL, 16.00, 'Campus Clean-Up & Sorting Drive Credit', 2, '2026-10-18 15:10:00'),
(6, 7, 'attendance', 1, 8.00, 'Completed Brgy. Poblacion Tree Planting & Clean-Up Drive', 2, '2026-10-17 11:40:00'),
(7, 7, 'attendance', 2, 6.00, 'Completed DRRM & Basic Life Support Seminar', 2, NOW()),
(8, 8, 'manual', NULL, 12.00, 'Barangay Digital Literacy Prep Workshop', 2, '2026-10-18 16:00:00'),
(9, 11, 'manual', NULL, 18.00, 'ROTC Weekend Parade & Grandstand Formation', 3, '2026-10-18 16:30:00');

-- 10. Update existing notifications with pin & comment settings and seed a sample comment
UPDATE `notifications` SET `is_pinned` = 1, `allow_comments` = 1, `sender_role` = 'admin' WHERE `id` = 1;
UPDATE `notifications` SET `is_pinned` = 1, `allow_comments` = 1, `sender_role` = 'instructor' WHERE `id` = 2;
UPDATE `notifications` SET `is_pinned` = 0, `allow_comments` = 0, `sender_role` = 'admin' WHERE `id` = 3;

INSERT IGNORE INTO `notification_comments` (`id`, `notification_id`, `user_id`, `comment`, `created_at`) VALUES
(1, 2, 4, 'Noted po Maam Reyes! Our group will bring extra trash bags and gardening gloves for the watershed tree planting.', '2026-10-18 09:25:00'),
(2, 2, 2, 'Great initiative, Juan Miguel! See everyone at 7:30 AM sharp.', '2026-10-18 09:40:00');

SET FOREIGN_KEY_CHECKS = 1;
