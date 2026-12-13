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