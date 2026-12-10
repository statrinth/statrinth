-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 10, 2026 at 04:21 AM
-- Server version: 10.6.28-MariaDB-cll-lve
-- PHP Version: 8.4.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

--
-- Database: `statrinth_statrinth`
--

-- --------------------------------------------------------

--
-- Table structure for table `metadata`
--

CREATE TABLE `metadata` (
  `indexing_status` smallint(5) UNSIGNED DEFAULT NULL,
  `last_update` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_failed_update` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `error_msg` varchar(256) DEFAULT NULL,
  `retry_info` varchar(256) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `project_id` char(8) NOT NULL,
  `project_name` longtext NOT NULL,
  `project_slug` longtext NOT NULL,
  `downloads` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `last_indexed` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `statistics`
--

CREATE TABLE `statistics` (
  `game_version` longtext NOT NULL,
  `downloads` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `collection_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `versions`
--

CREATE TABLE `versions` (
  `version_index` int(10) UNSIGNED NOT NULL,
  `discontinued` tinyint(1) NOT NULL DEFAULT 0,
  `version_id` longtext NOT NULL,
  `project_id` longtext NOT NULL,
  `version_name` longtext NOT NULL,
  `first_game_version` longtext DEFAULT NULL,
  `last_game_version` longtext DEFAULT NULL,
  `game_versions` longtext DEFAULT NULL,
  `version_type` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`project_id`);

--
-- Indexes for table `versions`
--
ALTER TABLE `versions`
  ADD PRIMARY KEY (`version_index`),
  ADD UNIQUE KEY `version_id` (`version_id`) USING HASH;

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `versions`
--
ALTER TABLE `versions`
  MODIFY `version_index` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
COMMIT;
