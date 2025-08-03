-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 04, 2025 at 12:02 AM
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
-- Database: `order`
--

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `equipmentID` int(11) NOT NULL,
  `equipmentName` varchar(100) NOT NULL,
  `equipmentType` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`equipmentID`, `equipmentName`, `equipmentType`, `price`) VALUES
(1, 'Water Flow Meter', 'Measurement Tool', 250.01),
(2, 'Pipe Wrench 24-inch', 'Plumbing Tool', 120.50),
(3, 'Safety Helmet', 'Personal Protective Equipment', 45.00),
(4, 'Reflective Safety Vest', 'Personal Protective Equipment', 35.00),
(5, 'PVC Pipe 4-inch', 'Plumbing Material', 25.00),
(6, 'Ductile Iron Pipe 6-inch', 'Plumbing Material', 340.00),
(7, 'Ball Valve 2-inch', 'Valve', 60.00),
(8, 'Gate Valve 6-inch', 'Valve', 280.00),
(9, 'Submersible Pump', 'Pump Equipment', 980.00),
(10, 'Pipe Leak Clamp 4-inch', 'Repair Kit', 150.00),
(11, 'Hydraulic Pipe Cutter', 'Plumbing Tool', 1200.00),
(12, 'Copper Pipe Fittings Set', 'Plumbing Material', 180.00),
(13, 'Rubber Gasket', 'Accessory', 12.00),
(14, 'Water Pressure Gauge', 'Measurement Tool', 80.00),
(15, 'Pipe Joint Compound', 'Plumbing Material', 25.00),
(16, 'Heavy Duty Gloves', 'Personal Protective Equipment', 20.00),
(17, 'High-Visibility Jacket', 'Personal Protective Equipment', 95.00),
(18, 'Torque Wrench', 'Plumbing Tool', 320.00),
(19, 'Service Saddle Clamp', 'Repair Kit', 110.00),
(20, 'Steel Pipe 3-inch', 'Plumbing Material', 150.00),
(21, 'Fitting', '', 3.80),
(22, 'Traffic Cone', 'Safety Equipment', 28.00),
(23, 'Warning Sign Board', 'Safety Equipment', 65.00),
(24, 'Backhoe Maintenance Kit', 'Machinery Kit', 1500.00),
(25, 'Hose Reel', 'Water Equipment', 220.00),
(26, 'Portable Generator', 'Power Equipment', 2500.00),
(27, 'Electric Drill', 'Power Tool', 450.00),
(28, 'Pipe Locator Device', 'Measurement Tool', 2100.00),
(30, 'Chlorine Test Kit', 'Testing Equipment', 90.00),
(31, 'Manhole Cover', 'Infrastructure', 430.00),
(32, 'Smart Flow Meter', 'Measurement Tool', 890.00),
(33, 'Mini Pipe Cutter', 'Plumbing Tool', 85.00),
(34, 'Thread Seal Tape Dispenser', 'Plumbing Tool', 25.00),
(35, 'Face Shield', 'Personal Protective Equipment', 40.00),
(36, 'Ear Protection Muff', 'Personal Protective Equipment', 30.00),
(37, 'HDPE Pipe 2-inch', 'Plumbing Material', 18.00),
(38, 'CPVC Elbow Fittings', 'Plumbing Material', 9.50),
(39, 'Check Valve 2-inch', 'Valve', 110.00),
(40, 'Butterfly Valve 8-inch', 'Valve', 420.00),
(41, 'Centrifugal Pump', 'Pump Equipment', 1350.00),
(42, 'Booster Pump', 'Pump Equipment', 2450.00),
(43, 'Emergency Pipe Repair Tape', 'Repair Kit', 45.00),
(44, 'Compression Coupling Kit', 'Repair Kit', 98.00),
(45, 'O-Ring Seal', 'Accessory', 3.00),
(46, 'Pipe Support Bracket', 'Accessory', 14.00),
(47, 'Concrete Chamber Ring', 'Infrastructure', 370.00),
(48, 'Valve Chamber Cover', 'Infrastructure', 290.00),
(49, 'LED Barricade Light', 'Safety Equipment', 55.00),
(50, 'Safety Harness', 'Safety Equipment', 210.00),
(51, 'Excavator Service Kit', 'Machinery Kit', 1680.00),
(52, 'Hydraulic Jack Maintenance Set', 'Machinery Kit', 1150.00),
(53, 'Water Hose Nozzle Gun', 'Water Equipment', 35.00),
(54, 'Water Purifier Cartridge', 'Water Equipment', 140.00),
(55, 'Solar Work Light', 'Power Equipment', 320.00),
(56, 'Portable Power Station', 'Power Equipment', 1980.00),
(57, 'Cordless Impact Wrench', 'Power Tool', 680.00),
(59, 'pH Meter', 'Testing Equipment', 75.00),
(60, 'Turbidity Tube', 'Testing Equipment', 60.00),
(61, 'Digital Water Level Sensor', 'Measurement Tool', 540.00),
(62, 'Pipe Leak Clamp 4-inch', 'Repair Kit', 150.00),
(63, 'Pipe Leak Clamp 10-inch', 'Repair Kit', 20.00),
(64, 'Angle Grinder 5-inch', 'Power Tool', 220.00);

-- --------------------------------------------------------

--
-- Table structure for table `message`
--

CREATE TABLE `message` (
  `msgID` int(11) NOT NULL,
  `senderID` int(11) NOT NULL,
  `time` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `orderID` int(11) NOT NULL,
  `userID` int(11) DEFAULT NULL,
  `orderDate` date NOT NULL DEFAULT current_timestamp(),
  `receiveDate` date NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `remarks` enum('In Progress','Delivered') DEFAULT 'In Progress'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`orderID`, `userID`, `orderDate`, `receiveDate`, `status`, `remarks`) VALUES
(105, 3, '2025-08-03', '2025-08-10', 'Approved', 'In Progress'),
(107, 3, '2025-08-03', '2025-08-10', 'Approved', 'In Progress'),
(109, 3, '2025-08-03', '2025-08-10', 'Rejected', 'In Progress'),
(111, 3, '2025-08-03', '2025-08-10', 'Approved', 'Delivered'),
(128, 8, '2025-08-01', '2025-08-03', 'Approved', 'Delivered'),
(132, 8, '2025-08-02', '2025-08-10', 'Approved', 'In Progress'),
(133, 9, '2025-08-04', '2025-08-10', 'Pending', ''),
(137, 3, '2025-08-03', '2025-08-10', 'Pending', ''),
(138, 8, '2025-08-04', '2025-08-10', 'Pending', ''),
(148, 3, '2025-08-03', '0000-00-00', 'Pending', 'In Progress');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `itemID` int(11) NOT NULL,
  `orderID` int(11) DEFAULT NULL,
  `equipmentID` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `totalPrice` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`itemID`, `orderID`, `equipmentID`, `quantity`, `totalPrice`) VALUES
(12, 105, 1, 1, 250.01),
(13, 107, 2, 1, 120.50),
(15, 109, 7, 1, 60.00),
(16, 111, 10, 1, 150.00),
(17, 111, 9, 1, 980.00),
(18, 111, 21, 1, 3.80),
(68, 128, 1, 1, 250.01),
(69, 128, 2, 1, 120.50),
(91, 133, 63, 2, 60.00),
(92, 133, 49, 3, 220.00),
(93, 133, 59, 1, 75.00),
(94, 132, 41, 3, 5400.00),
(101, 132, 1, 2, 750.03),
(103, 138, 27, 1, 450.00),
(105, 137, 10, 1, 150.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `userID` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phoneNo` int(15) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(10) NOT NULL,
  `role` enum('pic','supervisor','admin') NOT NULL,
  `subCompany` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`userID`, `name`, `phoneNo`, `email`, `password`, `role`, `subCompany`) VALUES
(1, 'Ilyana Zahira binti Ismail', 138301760, 'iilyanazahiraismail@gmail.com', 'admin1234', 'admin', 'HQ'),
(2, 'Ismail bin Rusmin', 133275441, 'ismailrusmin@gmail.com', 'super1234', 'supervisor', 'HQ'),
(3, 'Sazana Sulaiman', 193565304, 'zaza@gmail.com', 'pic1234', 'pic', 'KKB'),
(8, 'Muhd Asyraf', 192681312, 'icap@gmail.com', 'pic12345', 'pic', 'Banting'),
(9, 'Saiful Abdullah', 142447074, 'saiful@gmail.com', 'pic123', 'pic', 'Kuantan');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`equipmentID`);

--
-- Indexes for table `message`
--
ALTER TABLE `message`
  ADD PRIMARY KEY (`msgID`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`orderID`),
  ADD KEY `userID` (`userID`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`itemID`),
  ADD KEY `orderID` (`orderID`),
  ADD KEY `equipmentID` (`equipmentID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`userID`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `equipmentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `orderID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=149;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `itemID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=128;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `userID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`userID`) REFERENCES `users` (`userID`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`orderID`) REFERENCES `orders` (`orderID`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`equipmentID`) REFERENCES `equipment` (`equipmentID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
