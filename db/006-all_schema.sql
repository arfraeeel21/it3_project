
CREATE DATABASE IF NOT EXISTS tropa_ambagan;
USE tropa_ambagan;

-- USERS TABLE
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','member') DEFAULT 'member',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME NULL,
    last_logout DATETIME NULL
);

-- MEMBERS TABLE
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    contact VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
);

-- CONTRIBUTIONS TABLE
CREATE TABLE IF NOT EXISTS contributions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT,
    amount DECIMAL(10,2),
    contribution_date DATE,
    FOREIGN KEY (member_id) REFERENCES members(id)
);

-- PAYMENTS TABLE
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT,
    amount_paid DECIMAL(10,2),
    payment_date DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id)
);

-- EXPENSES TABLE
CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    description VARCHAR(255),
    amount DECIMAL(10,2),
    expense_date DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- EVENTS TABLE
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_name VARCHAR(100),
    event_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ACTIVITY LOGS TABLE
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);


USE tropa_ambagan;

-- Register user
INSERT INTO users (username, password, role)
VALUES (?, ?, 'member');

-- Login
SELECT * FROM users
WHERE username = ?;

-- Display all users
SELECT * FROM users
ORDER BY id DESC;

-- Search user
SELECT * FROM users
WHERE username LIKE ?;

-- View one user
SELECT * FROM users
WHERE id = ?;

-- Update user
UPDATE users
SET username = ?, role = ?
WHERE id = ?;

-- Change password
UPDATE users
SET password = ?
WHERE id = ?;

-- Delete user
DELETE FROM users
WHERE id = ?;

-- Update login time
UPDATE users
SET last_login = NOW()
WHERE id = ?;

-- Update logout time
UPDATE users
SET last_logout = NOW()
WHERE id = ?;

-- Count all users
SELECT COUNT(*) AS total_users FROM users;

-- Count admins
SELECT COUNT(*) AS total_admins
FROM users WHERE role = 'admin';

-- Count member accounts
SELECT COUNT(*) AS total_member_accounts
FROM users WHERE role = 'member';


USE tropa_ambagan;

-- Add member
INSERT INTO members (name, contact)
VALUES (?, ?);

-- Display all members
SELECT * FROM members
ORDER BY id DESC;

-- Search member
SELECT * FROM members
WHERE name LIKE ? OR contact LIKE ?;

-- View one member
SELECT * FROM members
WHERE id = ?;

-- Update member
UPDATE members
SET name = ?, contact = ?, updated_at = NOW()
WHERE id = ?;

-- Delete member
DELETE FROM members
WHERE id = ?;

-- Count members
SELECT COUNT(*) AS total_members
FROM members;


-- Total contributions
SELECT SUM(amount) AS total_contributions
FROM contributions;

-- Contributions per member
SELECT m.name,
    SUM(c.amount) AS total_contributed
FROM members m
LEFT JOIN contributions c ON m.id = c.member_id
GROUP BY m.id, m.name;

-- Contributions this month
SELECT SUM(amount) AS monthly_contributions
FROM contributions
WHERE MONTH(contribution_date) = MONTH(CURDATE())
AND YEAR(contribution_date) = YEAR(CURDATE());


-- Total contributions
SELECT SUM(amount) AS total_contributions
FROM contributions;

-- Total payments
SELECT SUM(amount_paid) AS total_payments
FROM payments;

-- Total expenses
SELECT SUM(amount) AS total_expenses
FROM expenses;

-- Remaining balance
SELECT
    (SELECT SUM(amount_paid) FROM payments)
    -
    (SELECT SUM(amount) FROM expenses)
    AS remaining_balance;

-- Monthly contributions
SELECT SUM(amount) AS monthly_contributions
FROM contributions
WHERE MONTH(contribution_date) = MONTH(CURDATE())
AND YEAR(contribution_date) = YEAR(CURDATE());

-- Monthly payments
SELECT SUM(amount_paid) AS monthly_payments
FROM payments
WHERE MONTH(payment_date) = MONTH(CURDATE())
AND YEAR(payment_date) = YEAR(CURDATE());

-- Monthly expenses
SELECT SUM(amount) AS monthly_expenses
FROM expenses
WHERE MONTH(expense_date) = MONTH(CURDATE())
AND YEAR(expense_date) = YEAR(CURDATE());

-- Members with payment totals
SELECT
    m.id,
    m.name,
    SUM(p.amount_paid) AS total_paid
FROM members m
LEFT JOIN payments p ON m.id = p.member_id
GROUP BY m.id, m.name;

-- Members with contribution totals
SELECT
    m.id,
    m.name,
    SUM(c.amount) AS total_contributed
FROM members m
LEFT JOIN contributions c ON m.id = c.member_id
GROUP BY m.id, m.name;

-- Total money collected
SELECT SUM(amount_paid) AS total_collected
FROM payments;

-- Total money spent
SELECT SUM(amount) AS total_spent
FROM expenses;