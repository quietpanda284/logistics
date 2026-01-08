-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 20, 2025 at 04:15 PM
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
-- Database: `logistics_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `goods`
--

CREATE TABLE `goods` (
  `good_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `weight_per_unit_kg` int(11) NOT NULL,
  `size_per_unit_m3` int(11) NOT NULL,
  `is_hazardous` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `goods`
--

INSERT INTO `goods` (`good_id`, `name`, `weight_per_unit_kg`, `size_per_unit_m3`, `is_hazardous`) VALUES
(1, 'Box of Paper', 20, 1, 0),
(2, 'Drum of Oil', 200, 2, 1),
(3, 'Crate of Fireworks', 50, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `job_id` int(11) NOT NULL,
  `good_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `pickup_site_id` int(11) NOT NULL,
  `dropoff_site_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `deadline_date` date NOT NULL,
  `assigned_vehicle_id` int(11) DEFAULT NULL,
  `job_status` enum('Pending','In Transit','Completed','Cancelled') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`job_id`, `good_id`, `quantity`, `pickup_site_id`, `dropoff_site_id`, `start_date`, `deadline_date`, `assigned_vehicle_id`, `job_status`, `created_at`) VALUES
(1, 1, 50, 1, 2, '2025-11-20', '2025-11-25', NULL, 'Pending', '2025-12-20 05:18:59'),
(2, 2, 10, 2, 1, '2025-11-22', '2025-11-28', NULL, 'Pending', '2025-12-20 05:18:59');

-- --------------------------------------------------------

--
-- Table structure for table `sites`
--

CREATE TABLE `sites` (
  `site_id` int(11) NOT NULL,
  `site_name` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sites`
--

INSERT INTO `sites` (`site_id`, `site_name`, `address`, `contact_phone`, `latitude`, `longitude`) VALUES
(1, 'Liverpool HQ', '12 Dock Road, Liverpool', '0151 123 4567', 53.40840000, -2.99160000),
(2, 'Manchester Depot', 'Trafford Park, Manchester', '0161 987 6543', 53.47020000, -2.29360000);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `vehicle_id` int(11) NOT NULL,
  `registration_plate` varchar(20) NOT NULL,
  `type_id` int(11) NOT NULL,
  `home_site_id` int(11) NOT NULL,
  `current_status` enum('Available','On Job','Maintenance') DEFAULT 'Available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`vehicle_id`, `registration_plate`, `type_id`, `home_site_id`, `current_status`) VALUES
(1, 'LIV-01', 1, 1, 'Available'),
(2, 'MAN-02', 3, 2, 'Available');

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_types`
--

CREATE TABLE `vehicle_types` (
  `type_id` int(11) NOT NULL,
  `type_name` varchar(50) NOT NULL,
  `max_weight_kg` int(11) NOT NULL,
  `max_space_m3` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicle_types`
--

INSERT INTO `vehicle_types` (`type_id`, `type_name`, `max_weight_kg`, `max_space_m3`) VALUES
(1, 'LWB Transit', 1500, 10),
(2, 'Luton', 2500, 18),
(3, 'HGV', 15000, 60);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `goods`
--
ALTER TABLE `goods`
  ADD PRIMARY KEY (`good_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`job_id`),
  ADD KEY `good_id` (`good_id`),
  ADD KEY `pickup_site_id` (`pickup_site_id`),
  ADD KEY `dropoff_site_id` (`dropoff_site_id`),
  ADD KEY `assigned_vehicle_id` (`assigned_vehicle_id`);

--
-- Indexes for table `sites`
--
ALTER TABLE `sites`
  ADD PRIMARY KEY (`site_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`vehicle_id`),
  ADD UNIQUE KEY `registration_plate` (`registration_plate`),
  ADD KEY `type_id` (`type_id`),
  ADD KEY `home_site_id` (`home_site_id`);

--
-- Indexes for table `vehicle_types`
--
ALTER TABLE `vehicle_types`
  ADD PRIMARY KEY (`type_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `goods`
--
ALTER TABLE `goods`
  MODIFY `good_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `job_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sites`
--
ALTER TABLE `sites`
  MODIFY `site_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `vehicle_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vehicle_types`
--
ALTER TABLE `vehicle_types`
  MODIFY `type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `jobs`
--
ALTER TABLE `jobs`
  ADD CONSTRAINT `jobs_ibfk_1` FOREIGN KEY (`good_id`) REFERENCES `goods` (`good_id`),
  ADD CONSTRAINT `jobs_ibfk_2` FOREIGN KEY (`pickup_site_id`) REFERENCES `sites` (`site_id`),
  ADD CONSTRAINT `jobs_ibfk_3` FOREIGN KEY (`dropoff_site_id`) REFERENCES `sites` (`site_id`),
  ADD CONSTRAINT `jobs_ibfk_4` FOREIGN KEY (`assigned_vehicle_id`) REFERENCES `vehicles` (`vehicle_id`);

--
-- Constraints for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD CONSTRAINT `vehicles_ibfk_1` FOREIGN KEY (`type_id`) REFERENCES `vehicle_types` (`type_id`),
  ADD CONSTRAINT `vehicles_ibfk_2` FOREIGN KEY (`home_site_id`) REFERENCES `sites` (`site_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
