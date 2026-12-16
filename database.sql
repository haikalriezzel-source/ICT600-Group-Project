-- =====================================================================
-- SportRent - University Sports Equipment & Court Reservation System
-- Complete Database Schema & Realistic Sample Seed Data
-- Compatible with MySQL 8+ / MariaDB (XAMPP / Laragon)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `sportrent_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sportrent_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `facilityapproval`;
DROP TABLE IF EXISTS `facilitybooking`;
DROP TABLE IF EXISTS `facility`;
DROP TABLE IF EXISTS `returnrecord`;
DROP TABLE IF EXISTS `loanapproval`;
DROP TABLE IF EXISTS `loanequipment`;
DROP TABLE IF EXISTS `equipment`;
DROP TABLE IF EXISTS `student`;
DROP TABLE IF EXISTS `admin`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. admin
-- ---------------------------------------------------------------------
CREATE TABLE `admin` (
  `adminID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `password` VARCHAR(255) NOT NULL,
  `adminName` VARCHAR(100) NOT NULL,
  `adminPhone` VARCHAR(20) NOT NULL,
  `adminEmail` VARCHAR(120) NOT NULL,
  `adminRole` VARCHAR(60) NOT NULL DEFAULT 'Sports Officer',
  `adminDepartment` VARCHAR(100) NOT NULL DEFAULT 'University Sports Centre',
  PRIMARY KEY (`adminID`),
  UNIQUE KEY `uq_admin_email` (`adminEmail`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. student
-- ---------------------------------------------------------------------
CREATE TABLE `student` (
  `studentID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `password` VARCHAR(255) NOT NULL,
  `studentName` VARCHAR(100) NOT NULL,
  `studentDOB` DATE NOT NULL,
  `studentEmail` VARCHAR(120) NOT NULL,
  `phoneNumber` VARCHAR(20) NOT NULL,
  `accountStatus` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`studentID`),
  UNIQUE KEY `uq_student_email` (`studentEmail`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. equipment
-- ---------------------------------------------------------------------
CREATE TABLE `equipment` (
  `equipmentID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `equipmentName` VARCHAR(120) NOT NULL,
  `brandModel` VARCHAR(120) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `quantityAvailable` INT NOT NULL DEFAULT 0,
  `equipmentImage` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`equipmentID`),
  KEY `idx_equipment_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. loanequipment
-- ---------------------------------------------------------------------
CREATE TABLE `loanequipment` (
  `loanID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `studentID` INT UNSIGNED NOT NULL,
  `equipmentID` INT UNSIGNED NOT NULL,
  `startDate` DATE NOT NULL,
  `endDate` DATE NOT NULL,
  `loanQuantity` INT NOT NULL,
  `studentNote` TEXT NULL,
  `loanStatus` ENUM('Pending', 'Approved', 'Rejected', 'Picked Up', 'Returned', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`loanID`),
  KEY `idx_loan_student` (`studentID`),
  KEY `idx_loan_equipment` (`equipmentID`),
  KEY `idx_loan_status` (`loanStatus`),
  CONSTRAINT `fk_loan_student` FOREIGN KEY (`studentID`) REFERENCES `student` (`studentID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_loan_equipment` FOREIGN KEY (`equipmentID`) REFERENCES `equipment` (`equipmentID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. loanapproval
-- ---------------------------------------------------------------------
CREATE TABLE `loanapproval` (
  `LoanApprovalID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `loanID` INT UNSIGNED NOT NULL,
  `adminID` INT UNSIGNED NOT NULL,
  `approvalStatus` ENUM('Approved', 'Rejected') NOT NULL,
  `adminRemark` TEXT NULL,
  `decisionDate` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`LoanApprovalID`),
  KEY `idx_loanapproval_loan` (`loanID`),
  KEY `idx_loanapproval_admin` (`adminID`),
  CONSTRAINT `fk_loanapproval_loan` FOREIGN KEY (`loanID`) REFERENCES `loanequipment` (`loanID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_loanapproval_admin` FOREIGN KEY (`adminID`) REFERENCES `admin` (`adminID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. returnrecord
-- ---------------------------------------------------------------------
CREATE TABLE `returnrecord` (
  `returnID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `loanID` INT UNSIGNED NOT NULL,
  `returnQuantity` INT NOT NULL,
  `returnDate` DATE NOT NULL,
  `equipmentCondition` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`returnID`),
  KEY `idx_return_loan` (`loanID`),
  CONSTRAINT `fk_return_loan` FOREIGN KEY (`loanID`) REFERENCES `loanequipment` (`loanID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. facility
-- ---------------------------------------------------------------------
CREATE TABLE `facility` (
  `facilityID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `facilityName` VARCHAR(120) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `location` VARCHAR(150) NOT NULL,
  `capacity` INT NOT NULL DEFAULT 4,
  `operationHours` VARCHAR(100) NOT NULL DEFAULT '08:00 - 22:00',
  `facilityStatus` ENUM('Open', 'Maintenance') NOT NULL DEFAULT 'Open',
  `facilityImage` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`facilityID`),
  KEY `idx_facility_category` (`category`),
  KEY `idx_facility_status` (`facilityStatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. facilitybooking
-- ---------------------------------------------------------------------
CREATE TABLE `facilitybooking` (
  `bookingID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `studentID` INT UNSIGNED NOT NULL,
  `facilityID` INT UNSIGNED NOT NULL,
  `bookingDate` DATE NOT NULL,
  `startTime` TIME NOT NULL,
  `endTime` TIME NOT NULL,
  `purpose` VARCHAR(255) NOT NULL,
  `numberOfParticipants` INT NOT NULL DEFAULT 2,
  `bookingStatus` ENUM('Pending', 'Approved', 'Rejected', 'Checked In', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`bookingID`),
  KEY `idx_booking_student` (`studentID`),
  KEY `idx_booking_facility_date` (`facilityID`, `bookingDate`),
  KEY `idx_booking_status` (`bookingStatus`),
  CONSTRAINT `fk_booking_student` FOREIGN KEY (`studentID`) REFERENCES `student` (`studentID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_facility` FOREIGN KEY (`facilityID`) REFERENCES `facility` (`facilityID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. facilityapproval
-- ---------------------------------------------------------------------
CREATE TABLE `facilityapproval` (
  `FacApprovalID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bookingID` INT UNSIGNED NOT NULL,
  `adminID` INT UNSIGNED NOT NULL,
  `approvalStatus` ENUM('Approved', 'Rejected') NOT NULL,
  `adminRemark` TEXT NULL,
  `decisionDate` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`FacApprovalID`),
  KEY `idx_facapproval_booking` (`bookingID`),
  KEY `idx_facapproval_admin` (`adminID`),
  CONSTRAINT `fk_facapproval_booking` FOREIGN KEY (`bookingID`) REFERENCES `facilitybooking` (`bookingID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_facapproval_admin` FOREIGN KEY (`adminID`) REFERENCES `admin` (`adminID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SAMPLE SEED DATA
-- Default Credentials:
--   Admin   : admin@sportrent.edu.my   / admin123
--   Student : aisyah@student.edu.my    / student123
--   Student : farhan@student.edu.my    / student123
-- =====================================================================

-- 1 Default Admin
INSERT INTO `admin` (`password`, `adminName`, `adminPhone`, `adminEmail`, `adminRole`, `adminDepartment`) VALUES
('$2y$10$lrcSt4s9Hd/08UjRmWegOOHeYeiEuJ3chMU/yrSMWoZWnjBh1ZpAm', 'Encik Hakim Razak', '012-3456789', 'admin@sportrent.edu.my', 'Head Sports Officer', 'Campus Sports & Recreation Centre');

-- 2 Sample Students
INSERT INTO `student` (`password`, `studentName`, `studentDOB`, `studentEmail`, `phoneNumber`, `accountStatus`) VALUES
('$2y$10$aYLuI/Ln0JujANZ8QccINe5wT.X5nxAJM3dQGWsmnzQyaluNWdWE2', 'Nur Aisyah Binti Ahmad', '2003-05-14', 'aisyah@student.edu.my', '013-8824510', 'Active'),
('$2y$10$aYLuI/Ln0JujANZ8QccINe5wT.X5nxAJM3dQGWsmnzQyaluNWdWE2', 'Muhammad Farhan Bin Ismail', '2002-11-22', 'farhan@student.edu.my', '017-6649201', 'Active');

-- 6 Sports Equipment Items
INSERT INTO `equipment` (`equipmentName`, `brandModel`, `category`, `quantityAvailable`, `equipmentImage`) VALUES
('Pro Badminton Racket Set', 'Yonex Astrox 88D Play (Pair + Shuttlecocks)', 'Badminton', 10, 'uploads/equipment/badminton_racket.svg'),
('Official Indoor Basketball', 'Molten BG4500 Size 7 Composite', 'Basketball', 8, 'uploads/equipment/basketball.svg'),
('Match Futsal Ball', 'Nike Premier Team Low-Bounce Size 4', 'Futsal', 12, 'uploads/equipment/futsal_ball.svg'),
('Graphite Tennis Racket', 'Wilson Clash 100 v2 + 3 Balls', 'Tennis', 6, 'uploads/equipment/tennis_racket.svg'),
('Competition Volleyball', 'Mikasa V200W FIVB Approved', 'Volleyball', 7, 'uploads/equipment/volleyball.svg'),
('Table Tennis Pro Kit', 'Butterfly Timo Boll 2-Paddle & Net Set', 'Table Tennis', 0, 'uploads/equipment/table_tennis.svg');

-- 3 Sports Courts
INSERT INTO `facility` (`facilityName`, `category`, `location`, `capacity`, `operationHours`, `facilityStatus`, `facilityImage`) VALUES
('Indoor Badminton Court A', 'Badminton', 'Sports Complex Hall 1, Level 1', 4, '08:00 - 22:00', 'Open', 'uploads/courts/badminton_court.svg'),
('Main Hardwood Basketball Arena', 'Basketball', 'Sports Complex Main Arena', 12, '08:00 - 22:00', 'Open', 'uploads/courts/basketball_court.svg'),
('Covered Futsal Pitch 1', 'Futsal', 'Outdoor Recreation Zone B', 14, '08:00 - 22:00', 'Open', 'uploads/courts/futsal_court.svg');

-- Sample Equipment Loan Requests
INSERT INTO `loanequipment` (`loanID`, `studentID`, `equipmentID`, `startDate`, `endDate`, `loanQuantity`, `studentNote`, `loanStatus`) VALUES
(101, 1, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 2, 'For Faculty of Computing friendly badminton doubles match.', 'Pending'),
(102, 2, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 1, 'Evening basketball team scrimmage.', 'Approved'),
(103, 1, 4, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 1, 'Weekend tennis club practice.', 'Returned'),
(104, 2, 3, DATE_ADD(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), 3, 'Inter-college futsal warm-up.', 'Rejected');

-- Sample Loan Approvals
INSERT INTO `loanapproval` (`loanID`, `adminID`, `approvalStatus`, `adminRemark`) VALUES
(102, 1, 'Approved', 'Approved. Please collect at Sports Counter B with your Student ID.'),
(103, 1, 'Approved', 'Approved for weekend club training.'),
(104, 1, 'Rejected', 'Requested quantity exceeds single-student futsal match limit during tournament week. Please re-apply for up to 2 balls.');

-- Sample Return Record
INSERT INTO `returnrecord` (`loanID`, `returnQuantity`, `returnDate`, `equipmentCondition`) VALUES
(103, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Good - Strings intact and clean');

-- Sample Facility Bookings
INSERT INTO `facilitybooking` (`bookingID`, `studentID`, `facilityID`, `bookingDate`, `startTime`, `endTime`, `purpose`, `numberOfParticipants`, `bookingStatus`) VALUES
(101, 1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00:00', '17:00:00', 'Badminton doubles training session', 4, 'Pending'),
(102, 2, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00', '19:00:00', 'Engineering vs IT friendly basketball game', 10, 'Approved'),
(103, 1, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '20:00:00', '21:00:00', 'Residential college futsal practice', 10, 'Approved'),
(104, 2, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:00:00', '11:00:00', 'Morning singles practice', 2, 'Completed');

-- Sample Facility Approvals
INSERT INTO `facilityapproval` (`bookingID`, `adminID`, `approvalStatus`, `adminRemark`) VALUES
(102, 1, 'Approved', 'Court confirmed. Please wear non-marking indoor court shoes.'),
(103, 1, 'Approved', 'Floodlights will be turned on 10 minutes before slot start.'),
(104, 1, 'Approved', 'Approved and verified check-in.');
