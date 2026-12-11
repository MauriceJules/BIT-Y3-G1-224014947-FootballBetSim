-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 11, 2026 at 10:08 AM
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
-- Database: `football_sim`
--

-- --------------------------------------------------------

--
-- Table structure for table `leaderboard`
--

CREATE TABLE `leaderboard` (
  `board_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `total_points` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leaderboard`
--

INSERT INTO `leaderboard` (`board_id`, `user_id`, `total_points`, `updated_at`) VALUES
(1, 1, 0, '2026-12-11 11:07:57'),
(2, 2, 6, '2026-12-11 11:07:57'),
(3, 3, 3, '2026-12-11 11:07:57'),
(4, 4, 9, '2026-12-11 11:07:57'),
(8, 5, 0, '2026-12-11 11:07:57');

-- --------------------------------------------------------

--
-- Table structure for table `matches`
--

CREATE TABLE `matches` (
  `match_id` int(10) UNSIGNED NOT NULL,
  `home_team` varchar(50) NOT NULL,
  `away_team` varchar(50) NOT NULL,
  `match_date` datetime NOT NULL,
  `home_score` tinyint(3) UNSIGNED DEFAULT NULL,
  `away_score` tinyint(3) UNSIGNED DEFAULT NULL,
  `status` enum('scheduled','finished') NOT NULL DEFAULT 'scheduled'
) ;

--
-- Dumping data for table `matches`
--

INSERT INTO `matches` (`match_id`, `home_team`, `away_team`, `match_date`, `home_score`, `away_score`, `status`) VALUES
(1, 'Rayon Sports', 'APR FC', '2026-12-06 11:06:21', 2, 1, 'finished'),
(2, 'Kiyovu SC', 'Police FC', '2026-12-07 11:06:21', 0, 0, 'finished'),
(3, 'AS Kigali', 'Mukura VS', '2026-12-09 11:06:21', 1, 3, 'finished'),
(4, 'Musanze FC', 'Gasogi United', '2026-12-12 11:06:21', NULL, NULL, 'scheduled'),
(5, 'Bugesera FC', 'Marines FC', '2026-12-13 11:06:21', NULL, NULL, 'scheduled'),
(6, 'APR FC', 'Kiyovu SC', '2026-12-14 11:06:21', NULL, NULL, 'scheduled'),
(7, 'Rayon Sports', 'Police FC', '2026-12-16 11:06:21', NULL, NULL, 'scheduled');

-- --------------------------------------------------------

--
-- Table structure for table `predictions`
--

CREATE TABLE `predictions` (
  `prediction_id` int(10) UNSIGNED NOT NULL,
  `match_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `predicted_outcome` enum('home','draw','away') NOT NULL,
  `points` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `predictions`
--

INSERT INTO `predictions` (`prediction_id`, `match_id`, `user_id`, `predicted_outcome`, `points`, `submitted_at`) VALUES
(1, 1, 2, 'home', 3, '2026-12-11 11:06:21'),
(2, 2, 2, 'away', 0, '2026-12-11 11:06:21'),
(3, 3, 2, 'away', 3, '2026-12-11 11:06:21'),
(4, 4, 2, 'home', 0, '2026-12-11 11:06:21'),
(5, 1, 3, 'draw', 0, '2026-12-11 11:06:21'),
(6, 2, 3, 'draw', 3, '2026-12-11 11:06:21'),
(7, 3, 3, 'home', 0, '2026-12-11 11:06:21'),
(8, 4, 3, 'away', 0, '2026-12-11 11:06:21'),
(9, 1, 4, 'home', 3, '2026-12-11 11:06:21'),
(10, 2, 4, 'draw', 3, '2026-12-11 11:06:21'),
(11, 3, 4, 'away', 3, '2026-12-11 11:06:21'),
(12, 5, 4, 'draw', 0, '2026-12-11 11:06:21');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `username` varchar(24) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'admin', 'admin@footballsim.test', '$2y$10$grgoW57gDBxsxc7d1G5IC.RvWqy/CKPFhhxB91qJ73qdYUukmxyG6', 'admin', '2026-12-11 11:06:21'),
(2, 'alice', 'alice@footballsim.test', '$2y$10$4kqoAxgedPmzvsOyRqaOQuHztUHE00OHcG/EE/s4w/F10LMVORCNC', 'user', '2026-12-11 11:06:21'),
(3, 'bob', 'bob@footballsim.test', '$2y$10$4kqoAxgedPmzvsOyRqaOQuHztUHE00OHcG/EE/s4w/F10LMVORCNC', 'user', '2026-12-11 11:06:21'),
(4, 'carol', 'carol@footballsim.test', '$2y$10$4kqoAxgedPmzvsOyRqaOQuHztUHE00OHcG/EE/s4w/F10LMVORCNC', 'user', '2026-12-11 11:06:21'),
(5, 'Demo', 'demo@gmail.com', '$2y$10$PcLY2Az0WwK7pXj6sthGweI.o6XNNSOkXiHXIsUO9A824l1QC2LCC', 'user', '2026-12-11 11:07:22');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `leaderboard`
--
ALTER TABLE `leaderboard`
  ADD PRIMARY KEY (`board_id`),
  ADD UNIQUE KEY `uq_leaderboard_user` (`user_id`);

--
-- Indexes for table `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`match_id`),
  ADD KEY `idx_matches_date` (`match_date`);

--
-- Indexes for table `predictions`
--
ALTER TABLE `predictions`
  ADD PRIMARY KEY (`prediction_id`),
  ADD UNIQUE KEY `uq_prediction_user_match` (`user_id`,`match_id`),
  ADD KEY `idx_predictions_match` (`match_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `leaderboard`
--
ALTER TABLE `leaderboard`
  MODIFY `board_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `matches`
--
ALTER TABLE `matches`
  MODIFY `match_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `predictions`
--
ALTER TABLE `predictions`
  MODIFY `prediction_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `leaderboard`
--
ALTER TABLE `leaderboard`
  ADD CONSTRAINT `fk_board_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `predictions`
--
ALTER TABLE `predictions`
  ADD CONSTRAINT `fk_pred_match` FOREIGN KEY (`match_id`) REFERENCES `matches` (`match_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pred_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
