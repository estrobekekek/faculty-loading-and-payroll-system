-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 04:55 PM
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
-- Database: `faculty_loading_payroll`
--

-- --------------------------------------------------------

--
-- Table structure for table `faculty`
--

CREATE TABLE `faculty` (
  `id` int(11) NOT NULL,
  `employee_no` varchar(30) NOT NULL,
  `fullname` varchar(120) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `department` varchar(80) NOT NULL,
  `position` varchar(80) NOT NULL DEFAULT 'Instructor',
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('Active','On Leave','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faculty`
--

INSERT INTO `faculty` (`id`, `employee_no`, `fullname`, `email`, `department`, `position`, `hourly_rate`, `status`, `created_at`) VALUES
(1, '12345', 'Shekainna Faith Alferez', 'alferezshekainna@gmail.com', 'Department of Computer Studies', 'Contractual', 232.81, 'Active', '2026-10-04 10:15:23'),
(2, '2', 'Kai Alferez', 'bloberijam@gmail.com', 'Department of General Teacher Training', 'Instructor I', 700.00, 'Active', '2026-10-28 10:53:37');

-- --------------------------------------------------------

--
-- Table structure for table `payroll`
--

CREATE TABLE `payroll` (
  `id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `period` char(7) NOT NULL,
  `total_hours` decimal(8,2) NOT NULL DEFAULT 0.00,
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gross_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `deductions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('Draft','Approved','Paid') NOT NULL DEFAULT 'Draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll`
--

INSERT INTO `payroll` (`id`, `faculty_id`, `period`, `total_hours`, `hourly_rate`, `gross_pay`, `deductions`, `net_pay`, `status`, `created_at`) VALUES
(1, 1, '2026-10', 12.00, 232.81, 2793.72, 335.25, 2458.47, 'Draft', '2026-10-04 10:18:44');

-- --------------------------------------------------------

--
-- Table structure for table `teaching_loads`
--

CREATE TABLE `teaching_loads` (
  `id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `subject_code` varchar(30) NOT NULL,
  `subject_title` varchar(120) NOT NULL,
  `section` varchar(40) DEFAULT NULL,
  `units` decimal(4,1) NOT NULL DEFAULT 3.0,
  `hours_per_week` decimal(5,2) NOT NULL DEFAULT 3.00,
  `schedule` varchar(80) DEFAULT NULL,
  `term` varchar(40) NOT NULL DEFAULT '1st Semester 2026-2027',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teaching_loads`
--

INSERT INTO `teaching_loads` (`id`, `faculty_id`, `subject_code`, `subject_title`, `section`, `units`, `hours_per_week`, `schedule`, `term`, `created_at`) VALUES
(1, 1, 'IT312', 'Networking 2', 'BSIT 3F', 3.0, 3.00, 'TF 1-2:30', '1st Semester 2026-2027', '2026-10-04 10:18:29');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','payroll','faculty') NOT NULL DEFAULT 'admin',
  `faculty_id` int(11) DEFAULT NULL,
  `approved` tinyint(1) NOT NULL DEFAULT 1,
  `otp_code` varchar(6) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `role`, `faculty_id`, `approved`, `otp_code`, `otp_expiry`, `is_verified`, `created_at`) VALUES
(1, 'Shekainna Faith Alferez', 'alferezshekainna@gmail.com', '$2y$10$GHx4YAKk5bM9MWY1C537.uPYBF/q15i3WLJDgIwprh0j2tu6urVp2', 'admin', NULL, 1, NULL, NULL, 1, '2026-09-29 11:00:47'),
(4, 'Kai Alferez', 'bloberijam@gmail.com', '$2y$10$BL.DdSTeXZ5rM7.aLCs/5ObgTlrSlsylohZT0sC7ksvbB5OAFTtBq', 'faculty', 2, 1, NULL, NULL, 1, '2026-10-28 10:51:12'),
(5, 'Levi Ackerman', 'estroberikeyk@gmail.com', '$2y$10$0oZskbsPsgo78DE1x7B6aOK4i7R/bdJU0l9oz.02UcFsqGq4Ngjqy', 'payroll', NULL, 1, NULL, NULL, 1, '2026-10-28 11:01:04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `faculty`
--
ALTER TABLE `faculty`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_no` (`employee_no`);

--
-- Indexes for table `payroll`
--
ALTER TABLE `payroll`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_faculty_period` (`faculty_id`,`period`);

--
-- Indexes for table `teaching_loads`
--
ALTER TABLE `teaching_loads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_load_faculty` (`faculty_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `faculty`
--
ALTER TABLE `faculty`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payroll`
--
ALTER TABLE `payroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `teaching_loads`
--
ALTER TABLE `teaching_loads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `payroll`
--
ALTER TABLE `payroll`
  ADD CONSTRAINT `fk_pay_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teaching_loads`
--
ALTER TABLE `teaching_loads`
  ADD CONSTRAINT `fk_load_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
