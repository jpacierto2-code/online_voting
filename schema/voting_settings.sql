CREATE TABLE IF NOT EXISTS voting_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    is_open TINYINT(1) NOT NULL DEFAULT 1,
    results_published TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO voting_settings (is_open, results_published)
SELECT 1, 0
WHERE NOT EXISTS (
    SELECT 1 FROM voting_settings
);