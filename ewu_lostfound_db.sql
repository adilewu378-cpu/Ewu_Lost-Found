DROP DATABASE IF EXISTS ewu_lostfound_db;
CREATE DATABASE ewu_lostfound_db;
USE ewu_lostfound_db;

-- 1. Users Table (Managed Uniquely by ewu_id)
CREATE TABLE Users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    ewu_id VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'Student',
    CONSTRAINT chk_role CHECK (role IN ('Student', 'Admin'))
);

-- 2. Categories Table
CREATE TABLE Categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(50) NOT NULL UNIQUE
);

-- 3. Locations Table
CREATE TABLE Locations (
    location_id INT PRIMARY KEY AUTO_INCREMENT,
    area_name VARCHAR(100) NOT NULL UNIQUE
);

-- 4. Items Table (Stores both Found submissions and Lost requests)
CREATE TABLE Items (
    item_id INT PRIMARY KEY AUTO_INCREMENT,
    item_name VARCHAR(100) NOT NULL,
    category_id INT NOT NULL,
    location_id INT NOT NULL,
    report_type VARCHAR(10) NOT NULL,
    item_date DATE NOT NULL,
    secret_description TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    student_id VARCHAR(20) NOT NULL,
    CONSTRAINT chk_type CHECK (report_type IN ('Lost', 'Found')),
    CONSTRAINT chk_status CHECK (status IN ('Pending', 'In_Office', 'Granted')),
    FOREIGN KEY (category_id) REFERENCES Categories(category_id) ON DELETE RESTRICT,
    FOREIGN KEY (location_id) REFERENCES Locations(location_id) ON DELETE RESTRICT,
    FOREIGN KEY (student_id) REFERENCES Users(ewu_id) ON DELETE CASCADE
);

-- 5. Handover / Granted Records Table
CREATE TABLE Granted_Records (
    grant_id INT PRIMARY KEY AUTO_INCREMENT,
    found_item_id INT NOT NULL UNIQUE,
    lost_item_id INT NOT NULL UNIQUE,
    receiver_student_id VARCHAR(20) NOT NULL,
    finder_student_id VARCHAR(20) NOT NULL,
    granted_date DATE NOT NULL,
    FOREIGN KEY (found_item_id) REFERENCES Items(item_id) ON DELETE CASCADE,
    FOREIGN KEY (lost_item_id) REFERENCES Items(item_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_student_id) REFERENCES Users(ewu_id) ON DELETE CASCADE,
    FOREIGN KEY (finder_student_id) REFERENCES Users(ewu_id) ON DELETE CASCADE
);

-- =========================================================================
-- VIEW 1: Public_Office_Items_View (For Students - Hides secret_description)
-- =========================================================================
CREATE VIEW Public_Office_Items_View AS
SELECT 
    i.item_id,
    i.item_name,
    c.category_name,
    i.category_id,
    l.area_name,
    i.location_id,
    i.item_date,
    i.status,
    i.student_id AS finder_id
FROM Items i
JOIN Categories c ON i.category_id = c.category_id
JOIN Locations l ON i.location_id = l.location_id
WHERE i.report_type = 'Found' AND i.status = 'In_Office';

-- =========================================================================
-- VIEW 2: Granted_Items_View (For Admin Granted Tab)
-- =========================================================================
CREATE VIEW Granted_Items_View AS
SELECT 
    g.grant_id,
    f.item_id AS found_id,
    f.item_name,
    c.category_name,
    l.area_name,
    f.item_date,
    u_rec.ewu_id AS receiver_id,
    u_rec.full_name AS receiver_name,
    u_rec.phone AS receiver_phone,
    u_find.ewu_id AS finder_id,
    u_find.full_name AS finder_name,
    g.granted_date
FROM Granted_Records g
JOIN Items f ON g.found_item_id = f.item_id
JOIN Categories c ON f.category_id = c.category_id
JOIN Locations l ON f.location_id = l.location_id
JOIN Users u_rec ON g.receiver_student_id = u_rec.ewu_id
JOIN Users u_find ON g.finder_student_id = u_find.ewu_id;

-- =========================================================================
-- DEMO DATA (1 Admin + 2 Students for Testing)
-- =========================================================================
INSERT INTO Users (ewu_id, full_name, phone, email, password, role) VALUES
('ADMIN-01', 'EWU Security Officer', '01711000000', 'admin@ewubd.edu', '1234', 'Admin'),
('2023-1-60-010', 'Rafi Ahmed', '01712345678', 'rafi@std.ewubd.edu', '1234', 'Student'),
('2023-1-60-025', 'Tanha Islam', '01819876543', 'tanha@std.ewubd.edu', '1234', 'Student');

INSERT INTO Categories (category_name) VALUES 
('Electronics'), ('ID & Cards'), ('Books & Notes'), ('Wallet & Bags');

INSERT INTO Locations (area_name) VALUES 
('Library 4th Floor'), ('FUB Canteen'), ('Ground Floor Courtyard'), ('Computer Lab 302');

-- Demo 1: Tanha (2023-1-60-025) found a Calculator and Admin approved it to 'In_Office'
INSERT INTO Items (item_name, category_id, location_id, report_type, item_date, secret_description, status, student_id) VALUES
('Casio fx-991EX Calculator', 1, 1, 'Found', '2026-11-16', 'Back cover has ID 0010 scratched with compass', 'In_Office', '2023-1-60-025');

-- Demo 2: Rafi (2023-1-60-010) submitted a Lost Request for the same Calculator (Matches Category, Location, Name, Date)
INSERT INTO Items (item_name, category_id, location_id, report_type, item_date, secret_description, status, student_id) VALUES
('Casio fx-991EX Calculator', 1, 1, 'Lost', '2026-11-16', 'I scratched 0010 on the back of my calculator', 'Pending', '2023-1-60-010');

-- Demo 3: Tanha also submitted a Pending Found Wallet (Waiting for Admin to Approve in 'View Requests')
INSERT INTO Items (item_name, category_id, location_id, report_type, item_date, secret_description, status, student_id) VALUES
('Black Leather Wallet', 4, 2, 'Found', '2026-11-17', 'Contains 500 Taka note and a university bus token', 'Pending', '2023-1-60-025');

CREATE TABLE IF NOT EXISTS Item_Status_Audit (
  audit_id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT,
  old_status VARCHAR(30),
  new_status VARCHAR(30),
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS Item_Delete_Audit (
  audit_id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT,
  report_type VARCHAR(10),
  student_id VARCHAR(30),
  item_name VARCHAR(100),
  last_status VARCHAR(30),
  deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

DROP TRIGGER IF EXISTS after_item_status_update;
DROP TRIGGER IF EXISTS after_item_delete;

DELIMITER //
CREATE TRIGGER after_item_status_update
AFTER UPDATE ON Items
FOR EACH ROW
BEGIN
  IF OLD.status <> NEW.status THEN
    INSERT INTO Item_Status_Audit (item_id, old_status, new_status)
    VALUES (OLD.item_id, OLD.status, NEW.status);
  END IF;
END //

CREATE TRIGGER after_item_delete
AFTER DELETE ON Items
FOR EACH ROW
BEGIN
  INSERT INTO Item_Delete_Audit (item_id, report_type, student_id, item_name, last_status)
  VALUES (OLD.item_id, OLD.report_type, OLD.student_id, OLD.item_name, OLD.status);
END //
DELIMITER ;

DROP PROCEDURE IF EXISTS get_granted_between;

DELIMITER //
CREATE PROCEDURE get_granted_between(IN p_from DATE, IN p_to DATE)
BEGIN
  SELECT * FROM Granted_Items_View
  WHERE granted_date BETWEEN p_from AND p_to
  ORDER BY grant_id DESC;
END //
DELIMITER ;
