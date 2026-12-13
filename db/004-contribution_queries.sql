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