-- campuslostnfound.sql
-- Rebuilds the Campus Lost and Found database from scratch (tables, sample data,
-- views, stored procedures and triggers). Built from the Phase 3 schema and data
-- and the Phase 4 programming objects. For local development only.
-- Passwords are fake and stored as SHA-256 hashes (pass1 .. pass15 by UserID).
--
-- Load with:  mysql -u root < sql/campuslostnfound.sql

CREATE DATABASE IF NOT EXISTS campuslostnfound
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE campuslostnfound;

SET foreign_key_checks = 0;
DROP VIEW IF EXISTS location_summary_view;
DROP PROCEDURE IF EXISTS review_claim;
DROP PROCEDURE IF EXISTS login_user;
DROP VIEW IF EXISTS item_details_view;
DROP VIEW IF EXISTS pending_claims_view;
DROP VIEW IF EXISTS unclaimed_items_view;
DROP PROCEDURE IF EXISTS add_found_item;
DROP PROCEDURE IF EXISTS delete_item;
DROP PROCEDURE IF EXISTS update_item_status;
DROP PROCEDURE IF EXISTS item_stats;
DROP TABLE IF EXISTS ItemHistory;
DROP TABLE IF EXISTS Claim;
DROP TABLE IF EXISTS Item;
DROP TABLE IF EXISTS Location;
DROP TABLE IF EXISTS User;
SET foreign_key_checks = 1;

CREATE TABLE User (
  UserID INT NOT NULL AUTO_INCREMENT,
  FirstName VARCHAR(50) NOT NULL,
  LastName VARCHAR(50) NOT NULL,
  Email VARCHAR(100) NOT NULL,
  Password VARCHAR(255) NOT NULL,
  Role ENUM('regular', 'staff') NOT NULL DEFAULT 'regular',
  PRIMARY KEY (UserID),
  UNIQUE (Email)
);

CREATE TABLE Location (
  LocationID INT NOT NULL AUTO_INCREMENT,
  Building VARCHAR(50) NOT NULL,
  RoomOrArea VARCHAR(50) NOT NULL,
  PRIMARY KEY (LocationID),
  UNIQUE (Building, RoomOrArea)
);

CREATE TABLE Item (
  ItemID INT NOT NULL AUTO_INCREMENT,
  Description VARCHAR(255) NOT NULL,
  Category VARCHAR(30) NOT NULL,
  Color VARCHAR(20) NOT NULL,
  Status ENUM('lost', 'found', 'claimed', 'returned') NOT NULL,
  DateReported DATE NOT NULL,
  PhotoURL VARCHAR(255),
  ReportedBy INT NOT NULL,
  LocationID INT,
  PRIMARY KEY (ItemID),
  FOREIGN KEY (ReportedBy) REFERENCES User (UserID),
  FOREIGN KEY (LocationID) REFERENCES Location (LocationID),
  CHECK (Status = 'lost' OR LocationID IS NOT NULL)
);

CREATE TABLE Claim (
  ClaimID INT NOT NULL AUTO_INCREMENT,
  UserID INT NOT NULL,
  ItemID INT NOT NULL,
  ClaimDate DATE NOT NULL,
  Status ENUM('pending', 'approved', 'denied') NOT NULL DEFAULT 'pending',
  ProofDetails VARCHAR(500) NOT NULL,
  VerifiedBy INT,
  VerifiedDate DATE,
  PRIMARY KEY (ClaimID),
  UNIQUE (UserID, ItemID),
  FOREIGN KEY (UserID) REFERENCES User (UserID),
  FOREIGN KEY (ItemID) REFERENCES Item (ItemID),
  FOREIGN KEY (VerifiedBy) REFERENCES User (UserID),
  CHECK (VerifiedBy IS NULL OR VerifiedBy <> UserID)
);

CREATE TABLE ItemHistory (
  HistoryID INT AUTO_INCREMENT PRIMARY KEY,
  ItemID INT NOT NULL,
  ActionType ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
  OldStatus VARCHAR(20),
  NewStatus VARCHAR(20),
  OldDescription VARCHAR(255),
  NewDescription VARCHAR(255),
  ChangedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO User (UserID, FirstName, LastName, Email, Password, Role) VALUES
(1, 'Maria', 'Lopez', 'mlopez12@csub.edu', SHA2('pass1', 256), 'regular'),
(2, 'Kevin', 'Tran', 'ktran3@csub.edu', SHA2('pass2', 256), 'regular'),
(3, 'Aaliyah', 'Johnson', 'ajohnson7@csub.edu', SHA2('pass3', 256), 'regular'),
(4, 'Daniel', 'Kim', 'dkim2@csub.edu', SHA2('pass4', 256), 'regular'),
(5, 'Sofia', 'Ramirez', 'sramirez9@csub.edu', SHA2('pass5', 256), 'regular'),
(6, 'Ethan', 'Patel', 'epatel4@csub.edu', SHA2('pass6', 256), 'regular'),
(7, 'Hannah', 'Nguyen', 'hnguyen6@csub.edu', SHA2('pass7', 256), 'regular'),
(8, 'Marcus', 'Brown', 'mbrown@csub.edu', SHA2('pass8', 256), 'regular'),
(9, 'Priya', 'Sharma', 'psharma@csub.edu', SHA2('pass9', 256), 'regular'),
(10, 'Jacob', 'Martinez', 'jmartinez8@csub.edu', SHA2('pass10', 256), 'regular'),
(11, 'Emily', 'Chen', 'echen10@csub.edu', SHA2('pass11', 256), 'regular'),
(12, 'Linda', 'Garcia', 'lgarcia@csub.edu', SHA2('pass12', 256), 'staff'),
(13, 'Robert', 'Wilson', 'rwilson@csub.edu', SHA2('pass13', 256), 'staff'),
(14, 'Angela', 'Reyes', 'areyes@csub.edu', SHA2('pass14', 256), 'staff'),
(15, 'Thomas', 'Moore', 'tmoore@csub.edu', SHA2('pass15', 256), 'staff');

INSERT INTO Location (LocationID, Building, RoomOrArea) VALUES
(1, 'Walter Stiern Library', 'Front Desk'),
(2, 'Student Union', 'Information Desk'),
(3, 'Student Recreation Center', 'Front Desk'),
(4, 'Science III', 'Main Office'),
(5, 'Dorothy Donahoe Hall', 'Main Office'),
(6, 'Icardo Center', 'Ticket Office'),
(7, 'Runner Cafe', 'Front Counter');

INSERT INTO Item (ItemID, Description, Category, Color, Status, DateReported, PhotoURL, ReportedBy, LocationID) VALUES
(1, 'Black umbrella with a wooden handle', 'Accessories', 'Black', 'found', '2026-09-02', 'photos/item1.jpg', 12, 1),
(2, 'Black leather wallet', 'Wallets', 'Black', 'returned', '2026-09-08', 'photos/item2.jpg', 15, 5),
(3, 'TI-84 graphing calculator', 'Electronics', 'Black', 'found', '2026-09-10', 'photos/item3.jpg', 15, 4),
(4, 'Black backpack with a calculus textbook inside', 'Bags', 'Black', 'lost', '2026-09-14', NULL, 4, NULL),
(5, 'Black backpack with a math textbook inside', 'Bags', 'Black', 'found', '2026-09-15', 'photos/item5.jpg', 12, 1),
(6, 'Green metal water bottle', 'Bottles', 'Green', 'found', '2026-09-18', 'photos/item6.jpg', 14, 3),
(7, 'Organic chemistry textbook', 'Books', 'White', 'returned', '2026-09-22', 'photos/item7.jpg', 12, 1),
(8, 'Silver iPhone in a clear case', 'Electronics', 'Silver', 'lost', '2026-10-02', NULL, 5, NULL),
(9, 'Silver iPhone with a clear case', 'Electronics', 'Silver', 'found', '2026-10-03', 'photos/item9.jpg', 13, 2),
(10, 'Wireless earbuds in a white charging case', 'Electronics', 'White', 'found', '2026-10-06', 'photos/item10.jpg', 13, 2),
(11, 'USB-C laptop charger', 'Electronics', 'White', 'claimed', '2026-10-08', 'photos/item11.jpg', 13, 2),
(12, 'Gold necklace with a heart pendant', 'Accessories', 'Gold', 'claimed', '2026-10-09', 'photos/item12.jpg', 14, 6),
(13, 'Gray CSUB hoodie', 'Clothing', 'Gray', 'lost', '2026-10-12', 'photos/item13.jpg', 6, NULL),
(14, 'Gray CSUB hoodie, size M', 'Clothing', 'Gray', 'found', '2026-10-13', 'photos/item14.jpg', 14, 3),
(15, 'Blue zip-up jacket', 'Clothing', 'Blue', 'returned', '2026-10-15', 'photos/item15.jpg', 15, 7),
(16, 'Black card holder with a student ID', 'Wallets', 'Black', 'found', '2026-10-19', 'photos/item16.jpg', 12, 5),
(17, 'Car keys on a red lanyard', 'Keys', 'Red', 'lost', '2026-10-20', NULL, 7, NULL),
(18, 'Set of keys on a red lanyard', 'Keys', 'Red', 'found', '2026-10-21', 'photos/item18.jpg', 15, 4),
(19, 'Brown leather wallet', 'Wallets', 'Brown', 'lost', '2026-10-22', NULL, 10, NULL);

INSERT INTO Claim (ClaimID, UserID, ItemID, ClaimDate, Status, ProofDetails, VerifiedBy, VerifiedDate) VALUES
(1, 3, 2, '2026-09-09', 'approved', 'My CSUB ID and a debit card with my name on it are inside.', 15, '2026-09-09'),
(2, 2, 7, '2026-09-23', 'approved', 'My name is on the inside cover and chapter 4 is highlighted.', 14, '2026-09-24'),
(3, 1, 12, '2026-10-10', 'approved', 'The back of the heart says M.L. and the clasp is a little bent.', 13, '2026-10-14'),
(4, 11, 12, '2026-10-11', 'denied', 'It is a gold necklace with a heart. I lost it near the gym.', 13, '2026-10-14'),
(5, 6, 14, '2026-10-14', 'denied', 'It is a size L and has a name tag sewn inside the collar.', 14, '2026-10-15'),
(6, 13, 15, '2026-10-16', 'approved', 'There is a parking receipt in the left pocket of the jacket.', 12, '2026-10-16'),
(7, 10, 10, '2026-10-16', 'pending', 'The case has the initials JM written in pen on the bottom.', NULL, NULL),
(8, 8, 10, '2026-10-18', 'pending', 'They show up as Marcus Earbuds in my phone Bluetooth settings.', NULL, NULL),
(9, 5, 9, '2026-10-19', 'pending', 'My lock screen is a photo of my dog and I can unlock it.', NULL, NULL),
(10, 9, 11, '2026-10-20', 'approved', 'There is blue tape on the cable with my office number on it.', 12, '2026-10-21'),
(11, 2, 3, '2026-10-21', 'pending', 'My initials KT are on the back and the battery cover is cracked.', NULL, NULL),
(12, 7, 18, '2026-10-22', 'pending', 'There is a Toyota key fob, a house key, and a guitar keychain.', NULL, NULL);

CREATE VIEW unclaimed_items_view AS
SELECT i.ItemID, i.Description, i.Category, i.Color,
       l.Building, l.RoomOrArea, i.DateReported,
       DATEDIFF(CURDATE(), i.DateReported) AS DaysWaiting
FROM Item i
JOIN Location l ON i.LocationID = l.LocationID
WHERE i.Status = 'found';

CREATE VIEW item_details_view AS
SELECT i.ItemID, i.Description, i.Category, i.Color,
       i.Status, i.DateReported,
       CONCAT(u.FirstName, ' ', u.LastName) AS ReportedByName,
       u.Email AS ReporterEmail,
       l.Building, l.RoomOrArea
FROM Item i
JOIN User u ON i.ReportedBy = u.UserID
LEFT JOIN Location l ON i.LocationID = l.LocationID;

CREATE VIEW pending_claims_view AS
SELECT c.ClaimID, c.ClaimDate,
       CONCAT(u.FirstName, ' ', u.LastName) AS ClaimantName,
       u.Email AS ClaimantEmail,
       i.ItemID, i.Description, i.Category, c.ProofDetails,
       DATEDIFF(CURDATE(), c.ClaimDate) AS DaysPending
FROM Claim c
JOIN User u ON c.UserID = u.UserID
JOIN Item i ON c.ItemID = i.ItemID
WHERE c.Status = 'pending';

DELIMITER //

CREATE PROCEDURE add_found_item(
  IN p_description VARCHAR(255),
  IN p_category VARCHAR(30),
  IN p_color VARCHAR(20),
  IN p_date_reported DATE,
  IN p_photo_url VARCHAR(255),
  IN p_reported_by INT,
  IN p_location_id INT
)
BEGIN
  DECLARE v_staff_count INT DEFAULT 0;
  DECLARE v_location_count INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;
  START TRANSACTION;
  SELECT COUNT(*) INTO v_staff_count FROM User
   WHERE UserID = p_reported_by AND Role = 'staff';
  IF v_staff_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Found items must be reported by a staff user';
  END IF;
  SELECT COUNT(*) INTO v_location_count FROM Location WHERE LocationID = p_location_id;
  IF v_location_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A valid drop-off location is required';
  END IF;
  INSERT INTO Item (Description, Category, Color, Status, DateReported, PhotoURL, ReportedBy, LocationID)
  VALUES (p_description, p_category, p_color, 'found', p_date_reported, p_photo_url, p_reported_by, p_location_id);
  COMMIT;
  SELECT LAST_INSERT_ID() AS NewItemID;
END //

CREATE PROCEDURE delete_item(IN p_item_id INT)
BEGIN
  DECLARE v_item_count INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;
  START TRANSACTION;
  SELECT COUNT(*) INTO v_item_count FROM Item WHERE ItemID = p_item_id;
  IF v_item_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Item does not exist';
  END IF;
  DELETE FROM Item WHERE ItemID = p_item_id;
  COMMIT;
END //

CREATE PROCEDURE update_item_status(IN p_item_id INT, IN p_new_status VARCHAR(20))
BEGIN
  DECLARE v_item_count INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;
  START TRANSACTION;
  SELECT COUNT(*) INTO v_item_count FROM Item WHERE ItemID = p_item_id;
  IF v_item_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Item does not exist';
  END IF;
  IF p_new_status NOT IN ('lost', 'found', 'claimed', 'returned') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid item status';
  END IF;
  UPDATE Item SET Status = p_new_status WHERE ItemID = p_item_id;
  COMMIT;
END //

CREATE PROCEDURE item_stats(IN p_start_date DATE, IN p_end_date DATE)
BEGIN
  IF p_start_date IS NULL OR p_end_date IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Start date and end date are required';
  END IF;
  IF p_start_date > p_end_date THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Start date cannot be after end date';
  END IF;
  SELECT COUNT(DISTINCT i.ItemID) AS TotalItemsReported,
         COUNT(DISTINCT c.ItemID) AS ItemsWithClaims,
         ROUND(COUNT(DISTINCT c.ItemID) / NULLIF(COUNT(DISTINCT i.ItemID), 0) * 100, 2) AS ClaimRatePercent
  FROM Item i
  LEFT JOIN Claim c ON c.ItemID = i.ItemID
  WHERE i.DateReported BETWEEN p_start_date AND p_end_date;

  SELECT Category, COUNT(*) AS TimesReported
  FROM Item
  WHERE DateReported BETWEEN p_start_date AND p_end_date
  GROUP BY Category
  ORDER BY TimesReported DESC, Category
  LIMIT 1;

  SELECT l.Building, l.RoomOrArea, COUNT(*) AS ItemsReceived
  FROM Item i
  JOIN Location l ON i.LocationID = l.LocationID
  WHERE i.DateReported BETWEEN p_start_date AND p_end_date
    AND i.LocationID IS NOT NULL
  GROUP BY l.LocationID, l.Building, l.RoomOrArea
  ORDER BY ItemsReceived DESC, l.Building
  LIMIT 1;
END //

DELIMITER ;

CREATE TRIGGER trg_item_after_insert
AFTER INSERT ON Item
FOR EACH ROW
INSERT INTO ItemHistory (ItemID, ActionType, NewStatus, NewDescription)
VALUES (NEW.ItemID, 'INSERT', NEW.Status, NEW.Description);

CREATE TRIGGER trg_item_after_update
AFTER UPDATE ON Item
FOR EACH ROW
INSERT INTO ItemHistory (ItemID, ActionType, OldStatus, NewStatus, OldDescription, NewDescription)
VALUES (NEW.ItemID, 'UPDATE', OLD.Status, NEW.Status, OLD.Description, NEW.Description);

CREATE TRIGGER trg_item_after_delete
AFTER DELETE ON Item
FOR EACH ROW
INSERT INTO ItemHistory (ItemID, ActionType, OldStatus, OldDescription)
VALUES (OLD.ItemID, 'DELETE', OLD.Status, OLD.Description);

-- Phase 5 objects.
-- Phase 5 database objects for the staff side.
-- Run once on Artemis:  mariadb campuslostnfound < sql/phase5_staff.sql
-- Safe to run again: every object uses CREATE OR REPLACE.

-- Items held and total items at each drop-off location.
-- Used by the staff dashboard and the Locations page.
CREATE OR REPLACE VIEW location_summary_view AS
SELECT l.LocationID, l.Building, l.RoomOrArea,
       COUNT(i.ItemID) AS TotalItems,
       COALESCE(SUM(i.Status = 'found'), 0) AS ItemsHeld,
       COALESCE(SUM(i.Status = 'claimed'), 0) AS AwaitingPickup
FROM Location l
LEFT JOIN Item i ON i.LocationID = l.LocationID
GROUP BY l.LocationID, l.Building, l.RoomOrArea;

DELIMITER //

-- Approves or denies a pending claim in one transaction.
-- Approving also marks the item as claimed and denies the other pending claims on it.
CREATE OR REPLACE PROCEDURE review_claim(
    IN p_claim_id INT,
    IN p_staff_id INT,
    IN p_decision VARCHAR(10)
)
BEGIN
    DECLARE v_item_id INT DEFAULT NULL;
    DECLARE v_claimant INT DEFAULT NULL;
    DECLARE v_claim_status VARCHAR(10) DEFAULT NULL;
    DECLARE v_item_status VARCHAR(10) DEFAULT NULL;
    DECLARE v_role VARCHAR(10) DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_decision IS NULL OR p_decision NOT IN ('approved', 'denied') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Decision must be approved or denied.';
    END IF;

    START TRANSACTION;

    SELECT Role INTO v_role FROM `User` WHERE UserID = p_staff_id;
    IF v_role IS NULL OR v_role <> 'staff' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only staff can review claims.';
    END IF;

    SELECT ItemID INTO v_item_id FROM Claim WHERE ClaimID = p_claim_id;
    IF v_item_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Claim not found.';
    END IF;

    -- Lock the item first, as the regular-user claim form does.
    SELECT Status INTO v_item_status FROM Item WHERE ItemID = v_item_id FOR UPDATE;
    SELECT UserID, Status INTO v_claimant, v_claim_status
    FROM Claim WHERE ClaimID = p_claim_id AND ItemID = v_item_id FOR UPDATE;
    IF v_claim_status IS NULL OR v_claim_status <> 'pending' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This claim has already been reviewed.';
    END IF;
    IF v_claimant = p_staff_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'You cannot review your own claim.';
    END IF;

    IF p_decision = 'approved' AND (v_item_status IS NULL OR v_item_status <> 'found') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only items with status found can be approved.';
    END IF;
    IF p_decision = 'approved' AND EXISTS (
        SELECT 1 FROM Claim WHERE ItemID = v_item_id
          AND UserID = p_staff_id AND Status = 'pending'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Another staff member must review this item because you have a pending claim.';
    END IF;

    UPDATE Claim
    SET Status = p_decision, VerifiedBy = p_staff_id, VerifiedDate = CURDATE()
    WHERE ClaimID = p_claim_id;

    IF p_decision = 'approved' THEN
        -- Fires trg_item_after_update, which logs the change in ItemHistory.
        UPDATE Item SET Status = 'claimed' WHERE ItemID = v_item_id;

        UPDATE Claim
        SET Status = 'denied', VerifiedBy = p_staff_id, VerifiedDate = CURDATE()
        WHERE ItemID = v_item_id AND Status = 'pending';
    END IF;

    COMMIT;
END//

-- Business rules that a CHECK constraint cannot enforce because they need other rows:
-- only staff can verify a claim, and an item can have only one approved claim.
CREATE OR REPLACE TRIGGER trg_claim_before_update
BEFORE UPDATE ON Claim
FOR EACH ROW
BEGIN
    IF NEW.VerifiedBy IS NOT NULL
       AND (SELECT Role FROM `User` WHERE UserID = NEW.VerifiedBy) <> 'staff' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only staff can verify claims.';
    END IF;

    IF NEW.Status = 'approved' AND OLD.Status <> 'approved'
       AND EXISTS (SELECT 1 FROM Claim
                   WHERE ItemID = NEW.ItemID AND Status = 'approved'
                     AND ClaimID <> NEW.ClaimID) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This item already has an approved claim.';
    END IF;
END//

DELIMITER ;

-- Phase 5 login procedure. Does not change existing tables or accounts.
DELIMITER //
CREATE OR REPLACE PROCEDURE login_user(
    IN p_email VARCHAR(100),
    IN p_password VARCHAR(1024)
)
BEGIN
    SELECT UserID, Role
    FROM `User`
    WHERE Email = p_email AND Password = SHA2(p_password, 256);
END//
DELIMITER ;
