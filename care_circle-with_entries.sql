-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 06, 2026 at 09:45 PM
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
-- Database: `care_circle`
--

-- --------------------------------------------------------

--
-- Table structure for table `ai_insights`
--

CREATE TABLE `ai_insights` (
  `insight_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `baseline_id` int(11) DEFAULT NULL,
  `trend_summary` text NOT NULL,
  `risk_level` enum('LOW','MEDIUM','HIGH') DEFAULT 'LOW',
  `alert_needed` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ai_insights`
--

INSERT INTO `ai_insights` (`insight_id`, `resident_id`, `baseline_id`, `trend_summary`, `risk_level`, `alert_needed`, `created_at`) VALUES
(1, 2, 1, 'AI Alert: Blood sugar spike detected (130.00).', 'HIGH', 1, '2026-04-06 09:50:57'),
(2, 2, 1, 'AI Alert: Blood sugar spike detected (150.00).', 'HIGH', 1, '2026-04-06 09:51:27'),
(3, 1, 3, 'Hypertension Alert: Systolic BP (160) is elevated. | Fever Detected: Temp is 50.00°C.', 'HIGH', 1, '2026-04-06 09:56:24'),
(4, 1, 3, 'Hypertension Alert: Systolic BP (170) is elevated. | Fever Detected: Temp is 67.00°C.', 'HIGH', 1, '2026-04-06 09:56:39');

-- --------------------------------------------------------

--
-- Table structure for table `caregiver_assignments`
--

CREATE TABLE `caregiver_assignments` (
  `assignment_id` int(11) NOT NULL,
  `caregiver_user_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `assigned_zone` varchar(50) DEFAULT NULL,
  `current_task` varchar(100) DEFAULT NULL,
  `shift` varchar(50) DEFAULT NULL,
  `status` varchar(30) DEFAULT 'On Duty',
  `assigned_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `caregiver_assignments`
--

INSERT INTO `caregiver_assignments` (`assignment_id`, `caregiver_user_id`, `resident_id`, `assigned_zone`, `current_task`, `shift`, `status`, `assigned_date`) VALUES
(2, 4, 2, NULL, NULL, 'Afternoon', 'On Duty', '2026-04-05');

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `alert_id` int(11) NOT NULL,
  `caregiver_id` int(11) DEFAULT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `medication_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'MISSED',
  `scheduled_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_logs`
--

INSERT INTO `email_logs` (`alert_id`, `caregiver_id`, `resident_id`, `medication_id`, `status`, `scheduled_at`, `created_at`) VALUES
(1, 3, 1, 4, 'MISSED', '2026-04-06 09:19:19', '2026-04-06 11:40:30'),
(2, 3, 1, 5, 'MISSED', '2026-04-06 17:44:07', '2026-04-06 11:40:30'),
(3, 3, 3, 6, 'MISSED', '2026-04-06 17:47:17', '2026-04-06 11:40:30'),
(4, 3, 3, 7, 'MISSED', '2026-04-06 17:52:49', '2026-04-06 11:40:30'),
(5, 3, 2, 8, 'MISSED', '2026-04-06 18:04:30', '2026-04-06 11:40:30'),
(6, 3, 1, 9, 'MISSED', '2026-04-06 18:16:48', '2026-04-06 11:40:30'),
(7, 3, 1, 10, 'MISSED', '2026-04-06 18:18:44', '2026-04-06 11:40:30'),
(9, 3, 1, 5, 'MISSED', '2026-04-06 17:44:07', '2026-04-06 11:51:12');

-- --------------------------------------------------------

--
-- Table structure for table `family_links`
--

CREATE TABLE `family_links` (
  `link_id` int(11) NOT NULL,
  `family_user_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `relationship` varchar(50) NOT NULL,
  `account_status` enum('PENDING','APPROVED','REJECTED') DEFAULT 'PENDING',
  `requested_at` datetime DEFAULT current_timestamp(),
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `family_links`
--

INSERT INTO `family_links` (`link_id`, `family_user_id`, `resident_id`, `relationship`, `account_status`, `requested_at`, `approved_by`, `approved_at`) VALUES
(1, 8, 1, 'Sister', 'PENDING', '2026-04-06 12:23:58', NULL, NULL),
(2, 10, 1, 'Sister', 'PENDING', '2026-04-06 12:24:44', NULL, NULL),
(3, 12, 1, 'Sister', 'PENDING', '2026-04-06 12:30:59', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `health_records`
--

CREATE TABLE `health_records` (
  `record_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `caregiver_user_id` int(11) NOT NULL,
  `blood_pressure_systolic` int(11) DEFAULT NULL,
  `blood_pressure_diastolic` int(11) DEFAULT NULL,
  `blood_sugar` decimal(5,2) DEFAULT NULL,
  `temperature` decimal(4,2) DEFAULT NULL,
  `heart_rate` int(11) DEFAULT NULL,
  `mood` varchar(50) DEFAULT NULL,
  `activity_level` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `overall_status` enum('NORMAL','ABNORMAL','CRITICAL') DEFAULT 'NORMAL',
  `abnormal_flags` varchar(255) DEFAULT NULL,
  `recorded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `health_records`
--

INSERT INTO `health_records` (`record_id`, `resident_id`, `caregiver_user_id`, `blood_pressure_systolic`, `blood_pressure_diastolic`, `blood_sugar`, `temperature`, `heart_rate`, `mood`, `activity_level`, `notes`, `overall_status`, `abnormal_flags`, `recorded_at`) VALUES
(1, 2, 3, 120, 90, 100.00, 50.00, 90, 'Neutral', NULL, NULL, 'ABNORMAL', 'TEMPERATURE', '2026-03-30 15:06:33'),
(3, 1, 3, 160, 90, 99.00, 60.00, 90, 'Sad', NULL, NULL, 'ABNORMAL', 'BP,TEMPERATURE', '2026-04-06 09:26:57'),
(4, 1, 3, 160, 99, 99.00, 50.00, 90, 'Sad', NULL, NULL, 'ABNORMAL', 'BP,TEMPERATURE', '2026-04-06 09:31:02'),
(6, 2, 3, 140, 98, 95.00, 88.00, 89, NULL, NULL, NULL, 'ABNORMAL', 'BP,TEMPERATURE', '2026-04-06 09:46:38'),
(7, 2, 3, 140, 50, 23.00, 34.00, 233, NULL, NULL, NULL, 'CRITICAL', 'BP,BLOOD_SUGAR,TEMPERATURE,HEART_RATE', '2026-04-06 09:47:23'),
(8, 2, 3, 120, 80, 130.00, 36.00, 73, NULL, NULL, NULL, 'NORMAL', NULL, '2026-04-06 09:50:57'),
(9, 2, 3, 140, 70, 150.00, 34.00, 73, NULL, NULL, NULL, 'ABNORMAL', 'BLOOD_SUGAR,TEMPERATURE', '2026-04-06 09:51:27'),
(10, 1, 3, 170, 80, 78.00, 67.00, 100, NULL, NULL, NULL, 'ABNORMAL', 'BP,TEMPERATURE', '2026-04-06 09:56:39');

-- --------------------------------------------------------

--
-- Table structure for table `medications`
--

CREATE TABLE `medications` (
  `medication_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `medication_name` varchar(100) NOT NULL,
  `dosage` varchar(50) NOT NULL,
  `scheduled_time` time NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `instructions` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medications`
--

INSERT INTO `medications` (`medication_id`, `resident_id`, `medication_name`, `dosage`, `scheduled_time`, `start_date`, `end_date`, `instructions`) VALUES
(2, 2, 'novafen', '300', '01:58:00', '2026-04-15', '2026-04-22', 'take with foods'),
(4, 1, 'Advil', '500mg', '09:20:00', '2026-04-06', '2026-04-06', 'Take after food'),
(5, 1, 'Metformin', '500', '10:33:00', '2026-04-05', '2026-04-06', NULL),
(8, 2, 'Morphin', '100', '11:00:00', '2026-04-06', '2026-04-06', NULL),
(9, 1, 'Aspirin', '500', '11:19:00', '2026-04-03', '2026-04-05', NULL),
(10, 1, 'Tylenol', '700', '11:19:00', '2026-04-01', '2026-04-03', NULL),
(12, 2, 'blood thinner', '100', '11:49:00', '2026-03-31', '2026-04-06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `medication_logs`
--

CREATE TABLE `medication_logs` (
  `log_id` int(11) NOT NULL,
  `medication_id` int(11) NOT NULL,
  `caregiver_user_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `scheduled_datetime` datetime NOT NULL,
  `given_datetime` datetime DEFAULT NULL,
  `status` enum('PENDING','GIVEN','MISSED') DEFAULT 'PENDING',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medication_logs`
--

INSERT INTO `medication_logs` (`log_id`, `medication_id`, `caregiver_user_id`, `resident_id`, `scheduled_datetime`, `given_datetime`, `status`, `notes`) VALUES
(2, 2, 4, 2, '2026-04-05 19:59:18', '2026-04-05 21:59:18', 'MISSED', NULL),
(4, 4, 3, 1, '2026-04-06 09:19:19', NULL, 'MISSED', NULL),
(5, 5, 3, 1, '2026-04-06 17:44:07', NULL, 'MISSED', NULL),
(8, 8, 3, 2, '2026-04-06 18:04:30', NULL, 'MISSED', NULL),
(9, 9, 3, 1, '2026-04-06 18:16:48', NULL, 'MISSED', NULL),
(10, 10, 3, 1, '2026-04-06 18:18:44', NULL, 'MISSED', NULL),
(12, 12, 3, 2, '2026-04-06 18:48:57', NULL, 'MISSED', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `report_id` int(11) NOT NULL,
  `generated_by` int(11) NOT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `report_type` enum('HEALTH_IRREGULARITY','MEDICATION_SUMMARY') NOT NULL,
  `report_period` enum('MONTHLY','YEARLY') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `summary` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`report_id`, `generated_by`, `resident_id`, `report_type`, `report_period`, `start_date`, `end_date`, `summary`, `created_at`) VALUES
(1, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-12-01', '2026-12-31', NULL, '2026-03-30 15:04:14'),
(2, 1, NULL, 'MEDICATION_SUMMARY', 'YEARLY', '2026-01-01', '2026-12-31', NULL, '2026-03-30 15:04:26'),
(6, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-03-01', '2026-03-31', NULL, '2026-04-06 08:59:41'),
(7, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-03-01', '2026-03-31', NULL, '2026-04-06 09:14:53'),
(8, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-12-01', '2026-12-31', NULL, '2026-04-06 09:17:59'),
(9, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-03-01', '2026-03-31', NULL, '2026-04-06 09:19:56'),
(10, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-12-01', '2026-12-31', NULL, '2026-04-06 09:20:07'),
(11, 1, NULL, 'MEDICATION_SUMMARY', 'YEARLY', '2026-01-01', '2026-12-31', NULL, '2026-04-06 09:20:16'),
(12, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-03-01', '2026-03-31', NULL, '2026-04-06 09:20:25'),
(13, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-04-01', '2026-04-30', NULL, '2026-04-06 09:20:29'),
(14, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-12-01', '2026-12-31', NULL, '2026-04-06 10:06:01'),
(15, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-03-01', '2026-03-31', NULL, '2026-04-06 10:06:09'),
(16, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-03-01', '2026-03-31', NULL, '2026-04-06 10:06:12'),
(17, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-04-01', '2026-04-30', NULL, '2026-04-06 10:06:24'),
(18, 1, NULL, 'MEDICATION_SUMMARY', 'MONTHLY', '2026-12-01', '2026-12-31', NULL, '2026-04-06 10:12:45'),
(19, 1, NULL, 'MEDICATION_SUMMARY', 'YEARLY', '2026-01-01', '2026-12-31', NULL, '2026-04-06 10:12:51');

-- --------------------------------------------------------

--
-- Table structure for table `residents`
--

CREATE TABLE `residents` (
  `resident_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `phn` varchar(30) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `emergency_phone` varchar(20) DEFAULT NULL,
  `status` varchar(30) DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `residents`
--

INSERT INTO `residents` (`resident_id`, `user_id`, `phn`, `date_of_birth`, `room_number`, `emergency_phone`, `status`) VALUES
(1, 1, '123456', NULL, '101', '999999', 'Active'),
(2, 2, '9876523444', '1971-01-20', '101', 'Dylan\n2365743432\nRel', 'Active'),
(3, 5, '9876653453', '1986-01-06', NULL, 'N/A', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `resident_baselines`
--

CREATE TABLE `resident_baselines` (
  `baseline_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `avg_systolic_bp` decimal(5,2) DEFAULT NULL,
  `avg_diastolic_bp` decimal(5,2) DEFAULT NULL,
  `avg_blood_sugar` decimal(5,2) DEFAULT NULL,
  `avg_temperature` decimal(4,2) DEFAULT NULL,
  `avg_heart_rate` decimal(5,2) DEFAULT NULL,
  `based_on_last_n_records` int(11) DEFAULT 7,
  `baseline_updated_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resident_baselines`
--

INSERT INTO `resident_baselines` (`baseline_id`, `resident_id`, `avg_systolic_bp`, `avg_diastolic_bp`, `avg_blood_sugar`, `avg_temperature`, `avg_heart_rate`, `based_on_last_n_records`, `baseline_updated_at`) VALUES
(1, 2, 132.00, 77.60, 99.60, 48.40, 111.60, 7, '2026-04-06 09:51:27'),
(3, 1, 163.33, 89.67, 92.00, 59.00, 93.33, 7, '2026-04-06 09:56:39');

-- --------------------------------------------------------

--
-- Table structure for table `self_reports`
--

CREATE TABLE `self_reports` (
  `self_report_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `mood` varchar(50) DEFAULT NULL,
  `pain_level` int(11) DEFAULT NULL,
  `appetite` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `self_reports`
--

INSERT INTO `self_reports` (`self_report_id`, `resident_id`, `mood`, `pain_level`, `appetite`, `notes`, `created_at`) VALUES
(1, 2, 'Neutral', 6, 'Good', NULL, '2026-03-30 15:02:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `role` enum('ADMIN','CAREGIVER','FAMILY','RESIDENT') NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `role`, `full_name`, `email`, `password_hash`, `phone`, `profile_picture`, `created_at`) VALUES
(1, 'ADMIN', 'Fatemeh', 'test@test.com', '123', '123456', NULL, '2026-03-23 12:43:35'),
(2, 'RESIDENT', 'John doe', 'john@email.com', '123', '1234456671', NULL, '2026-03-30 14:57:49'),
(3, 'CAREGIVER', 'Alisha', 'caregiver@email.com', '123', '01234454546', NULL, '2026-03-30 15:03:51'),
(4, 'FAMILY', 'Dylan', 'family@email.com', '123', '2367543324', NULL, '2026-03-30 15:09:46'),
(5, 'RESIDENT', 'Raman', 'raman@email.com', '123', '2343545645', NULL, '2026-04-06 10:24:28'),
(8, 'FAMILY', 'Raman', 'family2@email.com', '123', NULL, 'default.png', '2026-04-06 12:23:58'),
(10, 'FAMILY', 'Ramandeep Kaur', 'family22@email.com', '123', NULL, 'default.png', '2026-04-06 12:24:44'),
(12, 'FAMILY', 'Fatemeh', 'familyFatemeh@email.com', '123', NULL, 'default.png', '2026-04-06 12:30:59');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_insights`
--
ALTER TABLE `ai_insights`
  ADD PRIMARY KEY (`insight_id`),
  ADD KEY `resident_id` (`resident_id`),
  ADD KEY `baseline_id` (`baseline_id`);

--
-- Indexes for table `caregiver_assignments`
--
ALTER TABLE `caregiver_assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `caregiver_user_id` (`caregiver_user_id`),
  ADD KEY `resident_id` (`resident_id`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`alert_id`);

--
-- Indexes for table `family_links`
--
ALTER TABLE `family_links`
  ADD PRIMARY KEY (`link_id`),
  ADD KEY `family_user_id` (`family_user_id`),
  ADD KEY `resident_id` (`resident_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `health_records`
--
ALTER TABLE `health_records`
  ADD PRIMARY KEY (`record_id`),
  ADD KEY `resident_id` (`resident_id`),
  ADD KEY `caregiver_user_id` (`caregiver_user_id`);

--
-- Indexes for table `medications`
--
ALTER TABLE `medications`
  ADD PRIMARY KEY (`medication_id`),
  ADD KEY `resident_id` (`resident_id`);

--
-- Indexes for table `medication_logs`
--
ALTER TABLE `medication_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `medication_id` (`medication_id`),
  ADD KEY `caregiver_user_id` (`caregiver_user_id`),
  ADD KEY `resident_id` (`resident_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `generated_by` (`generated_by`),
  ADD KEY `resident_id` (`resident_id`);

--
-- Indexes for table `residents`
--
ALTER TABLE `residents`
  ADD PRIMARY KEY (`resident_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `phn` (`phn`);

--
-- Indexes for table `resident_baselines`
--
ALTER TABLE `resident_baselines`
  ADD PRIMARY KEY (`baseline_id`),
  ADD KEY `resident_id` (`resident_id`);

--
-- Indexes for table `self_reports`
--
ALTER TABLE `self_reports`
  ADD PRIMARY KEY (`self_report_id`),
  ADD KEY `resident_id` (`resident_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_insights`
--
ALTER TABLE `ai_insights`
  MODIFY `insight_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `caregiver_assignments`
--
ALTER TABLE `caregiver_assignments`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `alert_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `family_links`
--
ALTER TABLE `family_links`
  MODIFY `link_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `health_records`
--
ALTER TABLE `health_records`
  MODIFY `record_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `medications`
--
ALTER TABLE `medications`
  MODIFY `medication_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `medication_logs`
--
ALTER TABLE `medication_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `residents`
--
ALTER TABLE `residents`
  MODIFY `resident_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `resident_baselines`
--
ALTER TABLE `resident_baselines`
  MODIFY `baseline_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `self_reports`
--
ALTER TABLE `self_reports`
  MODIFY `self_report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ai_insights`
--
ALTER TABLE `ai_insights`
  ADD CONSTRAINT `ai_insights_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`),
  ADD CONSTRAINT `ai_insights_ibfk_2` FOREIGN KEY (`baseline_id`) REFERENCES `resident_baselines` (`baseline_id`);

--
-- Constraints for table `caregiver_assignments`
--
ALTER TABLE `caregiver_assignments`
  ADD CONSTRAINT `caregiver_assignments_ibfk_1` FOREIGN KEY (`caregiver_user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `caregiver_assignments_ibfk_2` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`);

--
-- Constraints for table `family_links`
--
ALTER TABLE `family_links`
  ADD CONSTRAINT `family_links_ibfk_1` FOREIGN KEY (`family_user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `family_links_ibfk_2` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`),
  ADD CONSTRAINT `family_links_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `health_records`
--
ALTER TABLE `health_records`
  ADD CONSTRAINT `health_records_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`),
  ADD CONSTRAINT `health_records_ibfk_2` FOREIGN KEY (`caregiver_user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `medications`
--
ALTER TABLE `medications`
  ADD CONSTRAINT `medications_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`);

--
-- Constraints for table `medication_logs`
--
ALTER TABLE `medication_logs`
  ADD CONSTRAINT `medication_logs_ibfk_1` FOREIGN KEY (`medication_id`) REFERENCES `medications` (`medication_id`),
  ADD CONSTRAINT `medication_logs_ibfk_2` FOREIGN KEY (`caregiver_user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `medication_logs_ibfk_3` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`);

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`generated_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`);

--
-- Constraints for table `residents`
--
ALTER TABLE `residents`
  ADD CONSTRAINT `residents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `resident_baselines`
--
ALTER TABLE `resident_baselines`
  ADD CONSTRAINT `resident_baselines_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`);

--
-- Constraints for table `self_reports`
--
ALTER TABLE `self_reports`
  ADD CONSTRAINT `self_reports_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
