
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
