-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 18, 2026 at 03:27 PM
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
-- Database: `f1_2026_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `drivers`
--

CREATE TABLE `drivers` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `team_id` int(11) DEFAULT NULL,
  `points` int(11) DEFAULT 0,
  `previous_position` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `drivers`
--

INSERT INTO `drivers` (`id`, `first_name`, `last_name`, `team_id`, `points`, `previous_position`) VALUES
(1, 'Lando', 'Norris', 1, 0, 0),
(2, 'Oscar', 'Piastri', 1, 0, 0),
(3, 'Max', 'Verstappen', 2, 0, 0),
(4, 'Isack', 'Hadjar', 2, 0, 0),
(5, 'Charles', 'Leclerc', 3, 0, 0),
(6, 'Lewis', 'Hamilton', 3, 0, 0),
(7, 'George', 'Russell', 4, 0, 0),
(8, 'Kimi', 'Antonelli', 4, 0, 0),
(9, 'Fernando', 'Alonso', 5, 0, 0),
(10, 'Lance', 'Stroll', 5, 0, 0),
(11, 'Alex', 'Albon', 6, 0, 0),
(12, 'Carlos', 'Sainz', 6, 0, 0),
(13, 'Liam', 'Lawson', 7, 0, 0),
(14, 'Arvid', 'Lindblad', 7, 0, 0),
(15, 'Esteban', 'Ocon', 8, 0, 0),
(16, 'Ollie', 'Bearman', 8, 0, 0),
(17, 'Pierre', 'Gasly', 9, 0, 0),
(18, 'Jack', 'Doohan', 9, 0, 0),
(19, 'Nico', 'Hülkenberg', 10, 0, 0),
(20, 'Gabriel', 'Bortoleto', 10, 0, 0),
(21, 'Sergio', 'Perez', 11, 0, 0),
(22, 'Valtteri', 'Bottas', 11, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `races`
--

CREATE TABLE `races` (
  `id` int(11) NOT NULL,
  `round` int(11) NOT NULL,
  `country` varchar(50) NOT NULL,
  `circuit_name` varchar(100) NOT NULL,
  `race_date` date NOT NULL,
  `status` enum('Upcoming','Completed','Cancelled') DEFAULT 'Upcoming',
  `track_length` varchar(50) DEFAULT '-',
  `laps` int(11) DEFAULT 0,
  `lap_record` varchar(50) DEFAULT '-'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `races`
--

INSERT INTO `races` (`id`, `round`, `country`, `circuit_name`, `race_date`, `status`, `track_length`, `laps`, `lap_record`) VALUES
(1, 1, 'Australia', 'Albert Park Grand Prix Circuit', '2026-03-06', 'Upcoming', '5.278', 58, '1.19.813'),
(2, 2, 'China', 'Shanghai International Circuit', '2026-03-13', 'Upcoming', '5.451', 56, '1.32.238'),
(3, 3, 'Japan', 'Suzuka Circuit', '2026-03-27', 'Upcoming', '5.807', 53, '1.30.965'),
(4, 4, 'Bahrain', 'Bahrain International Circuit', '2026-04-10', 'Upcoming', '5.412', 57, '1.31.447'),
(5, 5, 'Saudi Arabia', 'Jeddah Corniche Circuit', '2026-04-17', 'Upcoming', '6.174', 50, '1.30.734');

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `color` varchar(20) NOT NULL,
  `points` int(11) DEFAULT 0,
  `previous_position` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`id`, `name`, `color`, `points`, `previous_position`) VALUES
(1, 'McLaren', '#FF8000', 0, 0),
(2, 'Red Bull Racing', '#3671C6', 0, 0),
(3, 'Scuderia Ferrari', '#E80020', 0, 0),
(4, 'Mercedes-AMG', '#27F4D2', 0, 0),
(5, 'Aston Martin', '#229971', 0, 0),
(6, 'Williams Racing', '#005AFF', 0, 0),
(7, 'Racing Bulls (VCARB)', '#6692FF', 0, 0),
(8, 'Haas F1 Team', '#B6BABD', 0, 0),
(9, 'Alpine F1 Team', '#FF87BC', 0, 0),
(10, 'Audi F1 Team', '#F50537', 0, 0),
(11, 'Cadillac Racing', '#D4AF37', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'F1', '$2y$10$V1KCmFWf8gOjpcvSKHKz3OXF7IwNKGjwk1KK69uesVAt5F7pmCRRC', 'admin'),
(2, 'NongFluk', '$2y$10$30CsNp02sczpN.DadSmPgeFlj9l34w7I6hIDYdlJmAPHrrd3XhLai', 'user'),
(3, 'F2', '$2y$10$RQ6V.7WOuCE7/QfHCeE9ueyPWq1pNncv1lL/xV5CRrVZXEcLUJinm', 'admin');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `drivers`
--
ALTER TABLE `drivers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `team_id` (`team_id`);

--
-- Indexes for table `races`
--
ALTER TABLE `races`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `drivers`
--
ALTER TABLE `drivers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `races`
--
ALTER TABLE `races`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `drivers`
--
ALTER TABLE `drivers`
  ADD CONSTRAINT `drivers_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
