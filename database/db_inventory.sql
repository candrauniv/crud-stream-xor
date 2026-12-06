-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2026 at 12:32 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_inventory`
--

-- --------------------------------------------------------

--
-- Table structure for table `devices`
--

CREATE TABLE `devices` (
  `id` int(11) NOT NULL,
  `hostname` text NOT NULL,
  `ip_address` text NOT NULL,
  `vendor` text NOT NULL,
  `location` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `devices`
--

INSERT INTO `devices` (`id`, `hostname`, `ip_address`, `vendor`, `location`) VALUES
(9, 'DSUvRDx3Yx8DDQ==', 'cF1fR14NAxwK', 'DwsGAA8=', 'DQUPSSw='),
(10, 'DSUvRD10HAMD', 'cF1fR14NAxwCBA==', 'CREMHgtK', 'DQUPSSw='),
(11, 'DSUvRDx3Yx8DBQ==', 'cF1fR14NAxwC', 'DwsGAA8=', 'DQUPSS8='),
(12, 'DSUvRDx3Yx8DBg==', 'cF1fR14NAxwB', 'CxEDAB5GQw==', 'DQUPSS8='),
(13, 'DSUvRD10HAIA', 'cF1fR14NAxwA', 'CREMHgtK', 'DQUPSS8='),
(14, 'DSUvRD10HAIH', 'cF1fR14NAxwH', 'Ag0eCgE=', 'DQUPSS8='),
(15, 'DSUvRDx3Yx8DAQ==', 'cF1fR14NAxwG', 'DwsGAA8=', 'DQUPSS8='),
(16, 'DSUvRD10HAIF', 'cF1fR14NAxwF', 'CREMHgtK', 'DQUPSSw='),
(17, 'DSUvRDx3Yx8DAw==', 'cF1fR14NAxwE', 'CxEDAB5GQw==', 'DQUPSSw='),
(18, 'DSUvRD10HAIL', 'cF1fR14NAxwL', 'Ag0eCgE=', 'DQUPSSw=');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `devices`
--
ALTER TABLE `devices`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `devices`
--
ALTER TABLE `devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
