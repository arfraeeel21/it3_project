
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
