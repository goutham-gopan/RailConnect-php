-- phpMyAdmin SQL Dump
-- RAILCONNECT - Railway Ticket Booking & Management System
-- Updated schema & consistent seed data

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE DATABASE IF NOT EXISTS `db_miniproject` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_miniproject`;

DROP TABLE IF EXISTS `tbl_payment`;
DROP TABLE IF EXISTS `tbl_booking`;
DROP TABLE IF EXISTS `tbl_seat`;
DROP TABLE IF EXISTS `tbl_traincompartment`;
DROP TABLE IF EXISTS `tbl_trainstation`;
DROP TABLE IF EXISTS `tbl_boggy`;
DROP TABLE IF EXISTS `tbl_compartment`;
DROP TABLE IF EXISTS `tbl_train`;
DROP TABLE IF EXISTS `tbl_station`;
DROP TABLE IF EXISTS `tbl_complaint`;
DROP TABLE IF EXISTS `tbl_feedback`;
DROP TABLE IF EXISTS `tbl_user`;
DROP TABLE IF EXISTS `tbl_place`;
DROP TABLE IF EXISTS `tbl_district`;
DROP TABLE IF EXISTS `tbl_state`;
DROP TABLE IF EXISTS `tbl_category`;
DROP TABLE IF EXISTS `tbl_admin`;

-- --------------------------------------------------------
-- Table structure for table `tbl_admin`
-- --------------------------------------------------------

CREATE TABLE `tbl_admin` (
  `admin_id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_name` varchar(60) NOT NULL,
  `admin_email` varchar(60) NOT NULL,
  `admin_password` varchar(255) NOT NULL,
  PRIMARY KEY (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_admin` (`admin_id`, `admin_name`, `admin_email`, `admin_password`) VALUES
(7, 'Abhinav', 'abhinav@gmail.com', 'Abhinav123'),
(8, 'Goutham', 'gou@gmail.com', 'Gou12345'),
(9, 'Jayadev', 'jd@gmail.com', '12121');

-- --------------------------------------------------------
-- Table structure for table `tbl_state`
-- --------------------------------------------------------

CREATE TABLE `tbl_state` (
  `state_id` int(11) NOT NULL AUTO_INCREMENT,
  `state_name` varchar(60) NOT NULL,
  PRIMARY KEY (`state_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_state` (`state_id`, `state_name`) VALUES
(5, 'Kerala'),
(6, 'Tamil Nadu'),
(7, 'Maharashtra');

-- --------------------------------------------------------
-- Table structure for table `tbl_district`
-- --------------------------------------------------------

CREATE TABLE `tbl_district` (
  `district_id` int(11) NOT NULL AUTO_INCREMENT,
  `district_name` varchar(60) NOT NULL,
  `state_id` int(11) NOT NULL,
  PRIMARY KEY (`district_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_district` (`district_id`, `district_name`, `state_id`) VALUES
(1, 'Ernakulam', 5),
(2, 'Chennai', 6),
(3, 'Mumbai', 7),
(4, 'Kozhikode', 5),
(5, 'Thiruvananthapuram', 5);

-- --------------------------------------------------------
-- Table structure for table `tbl_place`
-- --------------------------------------------------------

CREATE TABLE `tbl_place` (
  `place_id` int(11) NOT NULL AUTO_INCREMENT,
  `place_name` varchar(60) NOT NULL,
  `district_id` int(11) NOT NULL,
  PRIMARY KEY (`place_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_place` (`place_id`, `place_name`, `district_id`) VALUES
(1, 'Aluva', 1),
(2, 'Muvattupuzha', 1),
(4, 'Kothamangalam', 1),
(5, 'Piravom', 1),
(6, 'Kakkanad', 1),
(7, 'T. Nagar', 2),
(8, 'Kazhakkoottam', 5);

-- --------------------------------------------------------
-- Table structure for table `tbl_user`
-- --------------------------------------------------------

CREATE TABLE `tbl_user` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_name` varchar(60) NOT NULL,
  `user_email` varchar(60) NOT NULL,
  `user_contact` varchar(60) NOT NULL,
  `user_address` varchar(200) NOT NULL,
  `user_photo` varchar(200) NOT NULL,
  `user_password` varchar(255) NOT NULL,
  `place_id` int(11) NOT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_user` (`user_id`, `user_name`, `user_email`, `user_contact`, `user_address`, `user_photo`, `user_password`, `place_id`) VALUES
(1, 'Goutham Gopan', 'goutham10@gmail.com', '9745005271', 'Muvattupuzha, Ernakulam', 'IMG_20240615_154002.jpg', '9745005271', 2),
(5, 'Abhinav', 'abhinav@gmail.com', '7736626742', 'Kothamangalam, Ernakulam', 'IMG_20240615_154002.jpg', '596666', 4),
(6, 'Krishna', 'krishna@gmail.com', '8155678888', 'Aluva, Ernakulam', 'IMG_20240615_154002.jpg', '666555', 1),
(8, 'Rayan', 'rayan@gmail.com', '9876543210', 'Piravom, Ernakulam', '1000283794.jpg', '12121', 5);

-- --------------------------------------------------------
-- Table structure for table `tbl_station`
-- --------------------------------------------------------

CREATE TABLE `tbl_station` (
  `station_id` int(11) NOT NULL AUTO_INCREMENT,
  `station_name` varchar(60) NOT NULL,
  `district_id` int(11) NOT NULL,
  PRIMARY KEY (`station_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_station` (`station_id`, `station_name`, `district_id`) VALUES
(1, 'Ernakulam Junction', 1),
(2, 'Piravom Road', 1),
(3, 'Aluva Railway Station', 1),
(4, 'Chennai Central', 2),
(5, 'Kozhikode Main', 4),
(6, 'Thiruvananthapuram Central', 5);

-- --------------------------------------------------------
-- Table structure for table `tbl_train`
-- --------------------------------------------------------

CREATE TABLE `tbl_train` (
  `train_id` int(11) NOT NULL AUTO_INCREMENT,
  `train_name` varchar(60) NOT NULL,
  `train_number` varchar(60) NOT NULL,
  `train_details` varchar(200) NOT NULL,
  PRIMARY KEY (`train_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_train` (`train_id`, `train_name`, `train_number`, `train_details`) VALUES
(1, 'Vande Bharat Express', '20634', 'Superfast Express - Daily Service'),
(2, 'Venad Express', '16302', 'Intercity Express - Morning Service'),
(3, 'Chennai Mail', '12624', 'Overnight Superfast Express');

-- --------------------------------------------------------
-- Table structure for table `tbl_boggy`
-- --------------------------------------------------------

CREATE TABLE `tbl_boggy` (
  `boggy_id` int(11) NOT NULL AUTO_INCREMENT,
  `boggy_number` varchar(60) NOT NULL,
  `train_id` int(11) NOT NULL,
  PRIMARY KEY (`boggy_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_boggy` (`boggy_id`, `boggy_number`, `train_id`) VALUES
(1, 'B1', 1),
(2, 'B2', 1),
(3, 'S1', 2),
(4, 'S2', 2),
(5, 'A1', 3);

-- --------------------------------------------------------
-- Table structure for table `tbl_compartment`
-- --------------------------------------------------------

CREATE TABLE `tbl_compartment` (
  `compartment_id` int(11) NOT NULL AUTO_INCREMENT,
  `compartment_name` varchar(60) NOT NULL,
  PRIMARY KEY (`compartment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_compartment` (`compartment_id`, `compartment_name`) VALUES
(1, 'AC Chair Car'),
(2, 'Sleeper (SL)'),
(3, 'AC 3 Tier (3A)'),
(4, 'General (GN)');

-- --------------------------------------------------------
-- Table structure for table `tbl_traincompartment`
-- --------------------------------------------------------

CREATE TABLE `tbl_traincompartment` (
  `traincompartment_id` int(11) NOT NULL AUTO_INCREMENT,
  `boggy_id` int(11) NOT NULL,
  `compartment_id` int(11) NOT NULL,
  PRIMARY KEY (`traincompartment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_traincompartment` (`traincompartment_id`, `boggy_id`, `compartment_id`) VALUES
(1, 1, 1),
(2, 2, 1),
(3, 3, 2),
(4, 4, 4),
(5, 5, 3);

-- --------------------------------------------------------
-- Table structure for table `tbl_seat`
-- --------------------------------------------------------

CREATE TABLE `tbl_seat` (
  `seat_id` int(11) NOT NULL AUTO_INCREMENT,
  `seat_number` varchar(20) NOT NULL,
  `traincompartment_id` int(11) NOT NULL,
  PRIMARY KEY (`seat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_seat` (`seat_id`, `seat_number`, `traincompartment_id`) VALUES
(1, '1', 1),
(2, '2', 1),
(3, '3', 1),
(4, '4', 1),
(5, '5', 2),
(6, '6', 2),
(7, '1', 3),
(8, '2', 3),
(9, '3', 3),
(10, '1', 4),
(11, '2', 4),
(12, '1', 5),
(13, '2', 5),
(14, '5', 1),
(15, '6', 1),
(16, '7', 1),
(17, '8', 1),
(18, '9', 1),
(19, '10', 1),
(20, '11', 1),
(21, '12', 1),
(22, '13', 1),
(23, '14', 1),
(24, '15', 1),
(25, '16', 1),
(26, '1', 2),
(27, '2', 2),
(28, '3', 2),
(29, '4', 2),
(30, '7', 2),
(31, '8', 2),
(32, '9', 2),
(33, '10', 2),
(34, '11', 2),
(35, '12', 2),
(36, '4', 3),
(37, '5', 3),
(38, '6', 3),
(39, '7', 3),
(40, '8', 3),
(41, '9', 3),
(42, '10', 3),
(43, '11', 3),
(44, '12', 3),
(45, '13', 3),
(46, '14', 3),
(47, '15', 3),
(48, '16', 3),
(49, '3', 4),
(50, '4', 4),
(51, '5', 4),
(52, '6', 4),
(53, '7', 4),
(54, '8', 4),
(55, '9', 4),
(56, '10', 4),
(57, '11', 4),
(58, '12', 4),
(59, '3', 5),
(60, '4', 5),
(61, '5', 5),
(62, '6', 5),
(63, '7', 5),
(64, '8', 5),
(65, '9', 5),
(66, '10', 5),
(67, '11', 5),
(68, '12', 5),
(69, '13', 5),
(70, '14', 5),
(71, '15', 5),
(72, '16', 5),
(73, '17', 1),
(74, '18', 1),
(75, '19', 1),
(76, '20', 1),
(77, '21', 1),
(78, '22', 1),
(79, '23', 1),
(80, '24', 1),
(81, '25', 1),
(82, '26', 1),
(83, '27', 1),
(84, '28', 1),
(85, '29', 1),
(86, '30', 1),
(87, '31', 1),
(88, '32', 1),
(89, '33', 1),
(90, '34', 1),
(91, '35', 1),
(92, '36', 1),
(93, '37', 1),
(94, '38', 1),
(95, '39', 1),
(96, '40', 1),
(97, '13', 2),
(98, '14', 2),
(99, '15', 2),
(100, '16', 2),
(101, '17', 2),
(102, '18', 2),
(103, '19', 2),
(104, '20', 2),
(105, '21', 2),
(106, '22', 2),
(107, '23', 2),
(108, '24', 2),
(109, '25', 2),
(110, '26', 2),
(111, '27', 2),
(112, '28', 2),
(113, '29', 2),
(114, '30', 2),
(115, '31', 2),
(116, '32', 2),
(117, '33', 2),
(118, '34', 2),
(119, '35', 2),
(120, '36', 2),
(121, '37', 2),
(122, '38', 2),
(123, '39', 2),
(124, '40', 2),
(125, '17', 3),
(126, '18', 3),
(127, '19', 3),
(128, '20', 3),
(129, '21', 3),
(130, '22', 3),
(131, '23', 3),
(132, '24', 3),
(133, '25', 3),
(134, '26', 3),
(135, '27', 3),
(136, '28', 3),
(137, '29', 3),
(138, '30', 3),
(139, '31', 3),
(140, '32', 3),
(141, '33', 3),
(142, '34', 3),
(143, '35', 3),
(144, '36', 3),
(145, '37', 3),
(146, '38', 3),
(147, '39', 3),
(148, '40', 3),
(149, '13', 4),
(150, '14', 4),
(151, '15', 4),
(152, '16', 4),
(153, '17', 4),
(154, '18', 4),
(155, '19', 4),
(156, '20', 4),
(157, '21', 4),
(158, '22', 4),
(159, '23', 4),
(160, '24', 4),
(161, '25', 4),
(162, '26', 4),
(163, '27', 4),
(164, '28', 4),
(165, '29', 4),
(166, '30', 4),
(167, '31', 4),
(168, '32', 4),
(169, '17', 5),
(170, '18', 5),
(171, '19', 5),
(172, '20', 5),
(173, '21', 5),
(174, '22', 5),
(175, '23', 5),
(176, '24', 5),
(177, '25', 5),
(178, '26', 5),
(179, '27', 5),
(180, '28', 5),
(181, '29', 5),
(182, '30', 5),
(183, '31', 5),
(184, '32', 5),
(185, '41', 1),
(186, '42', 1),
(187, '43', 1),
(188, '44', 1),
(189, '45', 1),
(190, '46', 1),
(191, '47', 1),
(192, '48', 1),
(193, '49', 1),
(194, '50', 1),
(195, '51', 1),
(196, '52', 1),
(197, '53', 1),
(198, '54', 1),
(199, '55', 1),
(200, '56', 1),
(201, '57', 1),
(202, '58', 1),
(203, '59', 1),
(204, '60', 1),
(205, '61', 1),
(206, '62', 1),
(207, '63', 1),
(208, '64', 1),
(209, '65', 1),
(210, '66', 1),
(211, '67', 1),
(212, '68', 1),
(213, '69', 1),
(214, '70', 1),
(215, '71', 1),
(216, '72', 1),
(217, '41', 2),
(218, '42', 2),
(219, '43', 2),
(220, '44', 2),
(221, '45', 2),
(222, '46', 2),
(223, '47', 2),
(224, '48', 2),
(225, '49', 2),
(226, '50', 2),
(227, '51', 2),
(228, '52', 2),
(229, '53', 2),
(230, '54', 2),
(231, '55', 2),
(232, '56', 2),
(233, '57', 2),
(234, '58', 2),
(235, '59', 2),
(236, '60', 2),
(237, '61', 2),
(238, '62', 2),
(239, '63', 2),
(240, '64', 2),
(241, '65', 2),
(242, '66', 2),
(243, '67', 2),
(244, '68', 2),
(245, '69', 2),
(246, '70', 2),
(247, '71', 2),
(248, '72', 2),
(249, '41', 3),
(250, '42', 3),
(251, '43', 3),
(252, '44', 3),
(253, '45', 3),
(254, '46', 3),
(255, '47', 3),
(256, '48', 3),
(257, '49', 3),
(258, '50', 3),
(259, '51', 3),
(260, '52', 3),
(261, '53', 3),
(262, '54', 3),
(263, '55', 3),
(264, '56', 3),
(265, '57', 3),
(266, '58', 3),
(267, '59', 3),
(268, '60', 3),
(269, '61', 3),
(270, '62', 3),
(271, '63', 3),
(272, '64', 3),
(273, '65', 3),
(274, '66', 3),
(275, '67', 3),
(276, '68', 3),
(277, '69', 3),
(278, '70', 3),
(279, '71', 3),
(280, '72', 3),
(281, '33', 4),
(282, '34', 4),
(283, '35', 4),
(284, '36', 4),
(285, '37', 4),
(286, '38', 4),
(287, '39', 4),
(288, '40', 4),
(289, '41', 4),
(290, '42', 4),
(291, '43', 4),
(292, '44', 4),
(293, '45', 4),
(294, '46', 4),
(295, '47', 4),
(296, '48', 4),
(297, '49', 4),
(298, '50', 4),
(299, '51', 4),
(300, '52', 4),
(301, '53', 4),
(302, '54', 4),
(303, '55', 4),
(304, '56', 4),
(305, '57', 4),
(306, '58', 4),
(307, '59', 4),
(308, '60', 4),
(309, '61', 4),
(310, '62', 4),
(311, '63', 4),
(312, '64', 4),
(313, '65', 4),
(314, '66', 4),
(315, '67', 4),
(316, '68', 4),
(317, '69', 4),
(318, '70', 4),
(319, '71', 4),
(320, '72', 4),
(321, '33', 5),
(322, '34', 5),
(323, '35', 5),
(324, '36', 5),
(325, '37', 5),
(326, '38', 5),
(327, '39', 5),
(328, '40', 5),
(329, '41', 5),
(330, '42', 5),
(331, '43', 5),
(332, '44', 5),
(333, '45', 5),
(334, '46', 5),
(335, '47', 5),
(336, '48', 5),
(337, '49', 5),
(338, '50', 5),
(339, '51', 5),
(340, '52', 5),
(341, '53', 5),
(342, '54', 5),
(343, '55', 5),
(344, '56', 5),
(345, '57', 5),
(346, '58', 5),
(347, '59', 5),
(348, '60', 5),
(349, '61', 5),
(350, '62', 5),
(351, '63', 5),
(352, '64', 5),
(353, '65', 5),
(354, '66', 5),
(355, '67', 5),
(356, '68', 5),
(357, '69', 5),
(358, '70', 5),
(359, '71', 5),
(360, '72', 5);

-- --------------------------------------------------------
-- Table structure for table `tbl_trainstation`
-- --------------------------------------------------------

CREATE TABLE `tbl_trainstation` (
  `trainstation_id` int(11) NOT NULL AUTO_INCREMENT,
  `fromstation_id` int(11) NOT NULL,
  `tostation_id` int(11) NOT NULL,
  `train_id` int(11) NOT NULL,
  `trainstation_ticketprice` int(11) NOT NULL,
  PRIMARY KEY (`trainstation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_trainstation` (`trainstation_id`, `fromstation_id`, `tostation_id`, `train_id`, `trainstation_ticketprice`) VALUES
(1, 1, 6, 1, 550),
(2, 1, 5, 1, 480),
(3, 2, 6, 2, 180),
(4, 1, 4, 3, 720),
(5, 3, 5, 2, 240);

-- --------------------------------------------------------
-- Table structure for table `tbl_booking`
-- --------------------------------------------------------

CREATE TABLE `tbl_booking` (
  `booking_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `booking_date` varchar(60) NOT NULL,
  `booking_status` int(11) NOT NULL DEFAULT 1,
  `payment_id` int(11) NOT NULL DEFAULT 0,
  `booking_amount` int(11) NOT NULL,
  `booking_count` int(11) NOT NULL,
  `trainstation_id` int(11) NOT NULL,
  `seat_id` int(11) NOT NULL,
  `booking_todate` varchar(60) NOT NULL,
  PRIMARY KEY (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_booking` (`booking_id`, `user_id`, `booking_date`, `booking_status`, `payment_id`, `booking_amount`, `booking_count`, `trainstation_id`, `seat_id`, `booking_todate`) VALUES
(1, 1, '2026-12-01', 1, 1, 550, 1, 1, 1, '2026-12-10'),
(2, 5, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 2, 550, 1, 1, 2, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(3, 5, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 2, 550, 1, 1, 3, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(4, 6, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 3, 550, 1, 1, 15, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(5, 6, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 3, 550, 1, 1, 18, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(6, 8, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 0, 0, 550, 1, 1, 22, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(7, 5, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 4, 550, 1, 1, 28, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(8, 6, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 5, 550, 1, 1, 102, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(9, 8, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 6, 480, 1, 2, 4, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(10, 8, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 6, 480, 1, 2, 16, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(11, 5, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 7, 180, 1, 3, 7, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(12, 5, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 7, 180, 1, 3, 8, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(13, 6, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 8, 180, 1, 3, 38, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(14, 6, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 8, 180, 1, 3, 52, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(15, 8, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 9, 720, 1, 4, 12, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(16, 8, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 9, 720, 1, 4, 61, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(17, 5, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 10, 240, 1, 5, 9, DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
(18, 6, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 11, 550, 1, 1, 14, DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '%Y-%m-%d')),
(19, 6, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 11, 550, 1, 1, 20, DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '%Y-%m-%d')),
(20, 8, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 12, 550, 1, 1, 30, DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '%Y-%m-%d'));

-- --------------------------------------------------------
-- Table structure for table `tbl_payment`
-- --------------------------------------------------------

CREATE TABLE `tbl_payment` (
  `payment_id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_ids` varchar(255) NOT NULL,
  `user_id` int(11) NOT NULL,
  `payment_amount` int(11) NOT NULL,
  `payment_method` varchar(40) NOT NULL,
  `payment_ref` varchar(80) NOT NULL,
  `payment_status` int(11) NOT NULL DEFAULT 1,
  `payment_date` varchar(60) NOT NULL,
  PRIMARY KEY (`payment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_payment` (`payment_id`, `booking_ids`, `user_id`, `payment_amount`, `payment_method`, `payment_ref`, `payment_status`, `payment_date`) VALUES
(1, '1', 1, 550, 'UPI (goutham@okaxis)', 'RC20261201A1B2C3', 1, '2026-12-01 10:30:00'),
(2, '2,3', 5, 1100, 'Card (•••• 4242)', 'RC20261218B10203', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(3, '4,5', 6, 1100, 'UPI (krishna@ybl)', 'RC20261218C40506', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(4, '7', 5, 550, 'Net Banking (SBI)', 'RC20261218D70809', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(5, '8', 6, 550, 'UPI (krishna@ybl)', 'RC20261218E11213', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(6, '9,10', 8, 960, 'Card (•••• 1111)', 'RC20261218F14151', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(7, '11,12', 5, 360, 'UPI (abhinav@okaxis)', 'RC20261218G16171', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(8, '13,14', 6, 360, 'UPI (krishna@ybl)', 'RC20261218H18192', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(9, '15,16', 8, 1440, 'Net Banking (HDFC)', 'RC20261218J20212', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(10, '17', 5, 240, 'UPI (abhinav@okaxis)', 'RC20261218K22232', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(11, '18,19', 6, 1100, 'Card (•••• 9999)', 'RC20261218L24252', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')),
(12, '20', 8, 550, 'UPI (rayan@paytm)', 'RC20261218M26272', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s'));

-- --------------------------------------------------------
-- Table structure for table `tbl_complaint`
-- --------------------------------------------------------

CREATE TABLE `tbl_complaint` (
  `complaint_id` int(11) NOT NULL AUTO_INCREMENT,
  `complaint_content` varchar(500) NOT NULL,
  `complaint_date` varchar(60) NOT NULL,
  `complaint_status` int(11) NOT NULL DEFAULT 0,
  `complaint_replay` varchar(500) NOT NULL DEFAULT '',
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`complaint_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_complaint` (`complaint_id`, `complaint_content`, `complaint_date`, `complaint_status`, `complaint_replay`, `user_id`) VALUES
(1, 'AC cooling in coach B1 was low during the afternoon trip.', '2026-12-01', 1, 'Thank you for reporting. Maintenance team has inspected coach B1.', 1);

-- --------------------------------------------------------
-- Table structure for table `tbl_feedback`
-- --------------------------------------------------------

CREATE TABLE `tbl_feedback` (
  `feedback_id` int(11) NOT NULL AUTO_INCREMENT,
  `feedback_content` varchar(500) NOT NULL,
  `user_id` int(11) NOT NULL,
  `feedback_date` varchar(60) NOT NULL,
  PRIMARY KEY (`feedback_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tbl_feedback` (`feedback_id`, `feedback_content`, `user_id`, `feedback_date`) VALUES
(1, 'Excellent booking experience and punctual train service.', 1, '2026-12-01');

-- --------------------------------------------------------
-- Table structure for table `tbl_category` (legacy unused table kept for compatibility)
-- --------------------------------------------------------

CREATE TABLE `tbl_category` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(60) NOT NULL,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
